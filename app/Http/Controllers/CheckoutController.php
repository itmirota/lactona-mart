<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingOrigin;
use App\Services\RajaOngkirService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(private readonly RajaOngkirService $rajaOngkir) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.productId' => ['required', 'integer', 'exists:products,id'],
            'items.*.skuId' => ['required', 'integer', 'exists:product_skus,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.variants' => ['nullable', 'array'],
            'items.*.variants.*' => ['required', 'integer'],
            'shipping_origin_id' => [
                'required',
                'integer',
                Rule::exists('shipping_origins', 'id')->where('is_active', true),
            ],
            'shipping_quote_token' => ['nullable', 'string', 'max:100'],
            'shipping_rate_key' => ['nullable', 'string', 'max:100'],
        ]);

        $order = DB::transaction(function () use ($validated) {
            $orderItems = [];
            $normalizedCartItems = [];
            $subtotalAmount = 0;
            $quoteTotalWeightGrams = 0;
            $hasCompleteWeights = true;

            foreach ($validated['items'] as $item) {
                $product = Product::query()
                    ->where('is_active', true)
                    ->with([
                        'variantTypes.variants',
                        'skus.options.variantType',
                        'skus.options.variant',
                        'currentDiscounts.sizeVariants',
                    ])
                    ->find($item['productId']);

                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu produk sudah tidak tersedia.',
                    ]);
                }

                $selectedVariants = $item['variants'] ?? [];
                $variantLabels = [];
                $variantTypes = $product->variantTypes
                    ->where('is_active', true)
                    ->values();

                // Pastikan pilihan varian yang dikirim sesuai dengan tipe varian produk.
                if (count($selectedVariants) !== $variantTypes->count()) {
                    throw ValidationException::withMessages([
                        'items' => "Silakan pilih seluruh varian untuk produk {$product->name}.",
                    ]);
                }

                $normalizedSelections = [];

                foreach ($variantTypes as $type) {
                    $selectedId = $selectedVariants[$type->id] ?? null;

                    if (! $selectedId) {
                        throw ValidationException::withMessages([
                            'items' => "Silakan pilih varian {$type->name} untuk produk {$product->name}.",
                        ]);
                    }

                    $variant = $type->variants->firstWhere('id', (int) $selectedId);

                    if (! $variant || ! $variant->is_active) {
                        throw ValidationException::withMessages([
                            'items' => "Varian {$type->name} pada produk {$product->name} tidak valid atau sudah tidak tersedia.",
                        ]);
                    }

                    $normalizedSelections[(int) $type->id] = (int) $variant->id;
                    $variantLabels[] = $type->name.': '.$variant->name;
                }

                // Cari SKU aktif yang memiliki kombinasi varian persis seperti pilihan pelanggan.
                $sku = $product->skus
                    ->where('is_active', true)
                    ->first(function ($candidate) use ($normalizedSelections) {
                        if ($candidate->options->count() !== count($normalizedSelections)) {
                            return false;
                        }

                        foreach ($normalizedSelections as $typeId => $variantId) {
                            $matches = $candidate->options->contains(
                                fn ($option) => (int) $option->variant_type_id === $typeId
                                    && (int) $option->product_variant_id === $variantId
                            );

                            if (! $matches) {
                                return false;
                            }
                        }

                        return true;
                    });

                if (! $sku) {
                    throw ValidationException::withMessages([
                        'items' => "Kombinasi varian produk {$product->name} tidak tersedia.",
                    ]);
                }

                if ((int) $sku->id !== (int) $item['skuId']) {
                    throw ValidationException::withMessages([
                        'items' => "SKU produk {$product->name} tidak sesuai dengan pilihan varian. Perbarui keranjang lalu coba lagi.",
                    ]);
                }

                // Pemeriksaan tambahan: seluruh opsi pada SKU harus masih memiliki
                // relasi varian yang valid dan berstatus aktif.
                $hasUnavailableOption = $sku->options->contains(function ($option) {
                    return ! $option->variant
                        || ! $option->variant->is_active
                        || ! $option->variantType;
                });

                if ($hasUnavailableOption) {
                    throw ValidationException::withMessages([
                        'items' => "Salah satu varian produk {$product->name} sudah tidak tersedia. Silakan perbarui keranjang.",
                    ]);
                }

                // Harga dasar selalu berasal dari SKU, bukan products.price atau variants.price.
                $price = (int) $sku->price;

                // Diskon hanya diterapkan jika SKU terpilih memenuhi aturan promo ukuran.
                $discount = $product->currentDiscount;

                if ($discount && $discount->appliesToSku($sku)) {
                    $price = $discount->discountedPriceForSku($sku);
                }

                $quantity = (int) $item['quantity'];
                $subtotal = $price * $quantity;

                $subtotalAmount += $subtotal;
                $normalizedCartItems[] = [
                    'product_id' => (int) $product->id,
                    'sku_id' => (int) $sku->id,
                    'quantity' => $quantity,
                ];

                if (is_numeric($sku->weight_grams) && (int) $sku->weight_grams > 0) {
                    $quoteTotalWeightGrams += (int) $sku->weight_grams * $quantity;
                } else {
                    $hasCompleteWeights = false;
                }

                $orderItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'variant_label' => implode(' / ', $variantLabels) ?: null,
                    'unit_price' => $price,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ];
            }

            $shippingDetails = [
                'cost' => 0,
                'courier' => null,
                'service' => null,
                'etd' => null,
                'destination_id' => null,
                'destination' => null,
                'origin_id' => null,
                'origin_name' => null,
                'origin_address' => null,
                'origin_area_id' => null,
                'origin_destination' => null,
            ];
            $selectedOriginId = $validated['shipping_origin_id'] ?? null;

            if ($selectedOriginId !== null) {
                $selectedOrigin = ShippingOrigin::query()
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->find((int) $selectedOriginId);

                if (! $selectedOrigin) {
                    throw ValidationException::withMessages([
                        'shipping_origin_id' => 'Lokasi pengiriman sudah tidak aktif. Pilih lokasi lain.',
                    ]);
                }

                $shippingDetails = [
                    ...$shippingDetails,
                    'origin_id' => (int) $selectedOrigin->id,
                    'origin_name' => $selectedOrigin->name,
                    'origin_address' => $selectedOrigin->address,
                    'origin_area_id' => $selectedOrigin->rajaongkir_destination_id,
                    'origin_destination' => $selectedOrigin->rajaongkir_destination,
                ];
            }

            $quoteToken = $validated['shipping_quote_token'] ?? null;
            $rateKey = $validated['shipping_rate_key'] ?? null;

            if (($quoteToken === null) !== ($rateKey === null)) {
                throw ValidationException::withMessages([
                    'shipping' => 'Pilih layanan ongkir dari estimasi terbaru atau hitung ulang ongkir.',
                ]);
            }

            if ($quoteToken !== null) {
                $quote = Cache::get($this->rajaOngkir->quoteCacheKey($quoteToken));

                if (! is_array($quote)
                    || ! $hasCompleteWeights
                    || ! is_numeric($quote['origin_id'] ?? null)
                    || ! is_numeric($quote['origin_area_id'] ?? null)
                    || ! is_numeric($quote['destination_id'] ?? null)
                    || ! is_numeric($quote['weight_grams'] ?? null)) {
                    throw ValidationException::withMessages([
                        'shipping' => 'Estimasi ongkir sudah kedaluwarsa atau berat produk belum lengkap. Hitung ulang ongkir sebelum melanjutkan.',
                    ]);
                }

                $quotedOrigin = ShippingOrigin::query()
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->find((int) $quote['origin_id']);

                if (! $quotedOrigin
                    || (int) $selectedOriginId !== (int) $quotedOrigin->id
                    || ! hash_equals(
                        (string) ($quote['origin_fingerprint'] ?? ''),
                        $this->rajaOngkir->originFingerprint($quotedOrigin)
                    )) {
                    throw ValidationException::withMessages([
                        'shipping' => 'Lokasi asal berubah setelah ongkir dihitung. Pilih lokasi dan hitung ulang ongkir.',
                    ]);
                }

                $currentFingerprint = $this->rajaOngkir->cartFingerprint(
                    $normalizedCartItems,
                    (int) $quote['destination_id'],
                    $quoteTotalWeightGrams,
                    (int) $quote['origin_id'],
                    (int) $quote['origin_area_id']
                );

                if (! hash_equals((string) ($quote['fingerprint'] ?? ''), $currentFingerprint)
                    || (int) $quote['weight_grams'] !== $quoteTotalWeightGrams) {
                    throw ValidationException::withMessages([
                        'shipping' => 'Keranjang berubah setelah ongkir dihitung. Hitung ulang ongkir sebelum melanjutkan.',
                    ]);
                }

                $selectedRate = collect($quote['rates'] ?? [])->firstWhere('key', $rateKey);

                if (! is_array($selectedRate)) {
                    throw ValidationException::withMessages([
                        'shipping' => 'Layanan ongkir yang dipilih tidak ditemukan. Hitung ulang ongkir lalu pilih layanan.',
                    ]);
                }

                $shippingDetails = [
                    'cost' => (int) $selectedRate['cost'],
                    'courier' => (string) $selectedRate['courier'],
                    'service' => (string) $selectedRate['service'],
                    'etd' => (string) $selectedRate['etd'],
                    'destination_id' => (int) $quote['destination_id'],
                    'destination' => (string) ($quote['destination_label'] ?? ''),
                    'origin_id' => (int) $quote['origin_id'],
                    'origin_name' => (string) ($quote['origin_name'] ?? ''),
                    'origin_address' => (string) ($quote['origin_address'] ?? ''),
                    'origin_area_id' => (int) $quote['origin_area_id'],
                    'origin_destination' => (string) ($quote['origin_destination'] ?? ''),
                ];
            }

            $totalAmount = $subtotalAmount + $shippingDetails['cost'];

            // Buat pesanan terlebih dahulu menggunakan nomor sementara.
            $order = Order::create([
                'order_number' => 'TEMP-'.Str::uuid(),
                'customer_name' => $validated['name'],
                'customer_phone' => $validated['phone'],
                'customer_address' => $validated['address'],
                'subtotal_amount' => $subtotalAmount,
                'shipping_cost' => $shippingDetails['cost'],
                'shipping_courier' => $shippingDetails['courier'],
                'shipping_service' => $shippingDetails['service'],
                'shipping_etd' => $shippingDetails['etd'],
                'shipping_destination_id' => $shippingDetails['destination_id'],
                'shipping_destination' => $shippingDetails['destination'],
                'shipping_origin_id' => $shippingDetails['origin_id'],
                'shipping_origin_name' => $shippingDetails['origin_name'],
                'shipping_origin_address' => $shippingDetails['origin_address'],
                'shipping_origin_destination_id' => $shippingDetails['origin_area_id'],
                'shipping_origin_destination' => $shippingDetails['origin_destination'],
                'total_amount' => $totalAmount,
                'status' => 'Menunggu Konfirmasi',
            ]);

            // Bentuk nomor pesanan berdasarkan ID database.
            $orderNumber = 'LM-'.now()->format('Ymd').'-'.
                str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);

            $order->update([
                'order_number' => $orderNumber,
            ]);

            $order->items()->createMany($orderItems);

            // Catat status awal pesanan.
            $order->statusHistories()->create([
                'user_id' => null,
                'old_status' => null,
                'new_status' => $order->status,
            ]);

            return $order;
        });

        if (! empty($validated['shipping_quote_token'])) {
            Cache::forget($this->rajaOngkir->quoteCacheKey($validated['shipping_quote_token']));
        }

        $order->load('items');

        return response()->json([
            'success' => true,
            'order_number' => $order->order_number,
            'subtotal_amount' => (float) $order->subtotal_amount,
            'shipping_cost' => (int) $order->shipping_cost,
            'shipping_courier' => $order->shipping_courier,
            'shipping_service' => $order->shipping_service,
            'shipping_etd' => $order->shipping_etd,
            'shipping_destination' => $order->shipping_destination,
            'shipping_origin_name' => $order->shipping_origin_name,
            'shipping_origin_address' => $order->shipping_origin_address,
            'shipping_origin_destination' => $order->shipping_origin_destination,
            'total_amount' => (float) $order->total_amount,
            'items' => $order->items->map(fn ($orderItem): array => [
                'product_name' => $orderItem->product_name,
                'variant_label' => $orderItem->variant_label,
                'quantity' => (int) $orderItem->quantity,
                'unit_price' => (int) $orderItem->unit_price,
                'subtotal' => (int) $orderItem->subtotal,
            ])->all(),
        ]);
    }
}

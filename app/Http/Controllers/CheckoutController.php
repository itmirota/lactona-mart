<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingOrigin;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use App\Services\AdminDashboardNotificationService;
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
    public function __construct(
        private readonly RajaOngkirService $rajaOngkir,
        private readonly AdminDashboardNotificationService $dashboardNotifications
    ) {}

    public function validateVoucher(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'voucher_code' => ['required', 'string', 'max:80'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.productId' => ['required', 'integer', 'exists:products,id'],
            'items.*.skuId' => ['required', 'integer', 'exists:product_skus,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $code = strtoupper(trim($validated['voucher_code']));
        $voucher = Voucher::whereJsonContains('codes', $code)->first();

        if (! $voucher) {
            throw ValidationException::withMessages(['voucher_code' => 'Kode voucher tidak ditemukan.']);
        }

        $usedCount = VoucherUsage::query()
            ->where('voucher_id', $voucher->id)
            ->where('code', $code)
            ->count();

        $reservedCount = DB::table('voucher_reservations')
            ->where('voucher_id', $voucher->id)
            ->where('code', $code)
            ->where('status', 'reserved')
            ->count();

        $voucherUnavailable = $voucher->isReusable()
            ? ($voucher->max_uses !== null && ($usedCount + $reservedCount) >= $voucher->max_uses)
            : ($usedCount > 0 || $reservedCount > 0);

        if ($voucherUnavailable) {
            throw ValidationException::withMessages([
                'voucher_code' => $voucher->isReusable()
                    ? 'Kuota voucher sedang habis atau sudah dipesan oleh pelanggan lain.'
                    : 'Kode voucher sudah digunakan atau sedang dipesan oleh pelanggan lain.',
            ]);
        }

        $discount = $voucher->discount()
            ->where('is_active', true)
            ->where('promotion_type', 'voucher')
            ->where('starts_at', '<=', now())
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->with(['products', 'categories'])
            ->first();

        if (! $discount) {
            throw ValidationException::withMessages(['voucher_code' => 'Voucher belum aktif atau masa berlakunya sudah berakhir.']);
        }

        $productIds = $discount->products->modelKeys();
        $categoryIds = $discount->categories->modelKeys();
        $eligibleSubtotal = 0;
        $eligibleItems = [];

        foreach ($validated['items'] as $item) {
            $product = Product::query()->where('is_active', true)->find($item['productId']);
            $sku = $product?->skus()->where('is_active', true)->find($item['skuId']);

            if (! $product || ! $sku || (int) $sku->product_id !== (int) $product->id) {
                throw ValidationException::withMessages(['items' => 'Keranjang berisi produk atau SKU yang tidak valid. Perbarui keranjang.']);
            }

            $matches = in_array((int) $product->id, $productIds, true)
                || in_array((int) ($product->category_id ?? 0), $categoryIds, true);

            if ($matches) {
                $eligibleSubtotal += (int) $sku->price * (int) $item['quantity'];
                $eligibleItems[] = [
                    'product_id' => (int) $product->id,
                    'sku_id' => (int) $sku->id,
                ];
            }
        }

        if ($eligibleSubtotal < (int) $discount->min_purchase) {
            throw ValidationException::withMessages([
                'voucher_code' => 'Minimum belanja untuk voucher ini adalah Rp '.number_format((int) $discount->min_purchase, 0, ',', '.').'.',
            ]);
        }

        $discountAmount = $discount->discount_type === 'percentage'
            ? (int) round($eligibleSubtotal * ((float) $discount->discount_value / 100))
            : min($eligibleSubtotal, (int) $discount->discount_value);

        if ($discount->max_discount !== null && $discount->discount_type === 'percentage') {
            $discountAmount = min($discountAmount, (int) $discount->max_discount);
        }

        if ($discountAmount <= 0) {
            throw ValidationException::withMessages(['voucher_code' => 'Voucher tidak memberikan potongan pada produk di keranjang.']);
        }

        return response()->json([
            'success' => true,
            'voucher_code' => $code,
            'promotion_name' => $discount->promotion_name,
            'eligible_subtotal' => $eligibleSubtotal,
            'eligible_items' => $eligibleItems,
            'discount_amount' => $discountAmount,
            'message' => 'Voucher berhasil diterapkan.',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:2000'],
            'voucher_code' => ['nullable', 'string', 'max:80'],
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
            $voucher = null;
            $voucherDiscount = null;
            $voucherCode = strtoupper(trim((string) ($validated['voucher_code'] ?? '')));
            $voucherEligibleSubtotal = 0;

            if ($voucherCode !== '') {
                $voucher = Voucher::query()
                    ->whereJsonContains('codes', $voucherCode)
                    ->lockForUpdate()
                    ->first();

                if (! $voucher) {
                    throw ValidationException::withMessages(['voucher_code' => 'Kode voucher tidak ditemukan.']);
                }

                $usedCount = VoucherUsage::query()
                    ->where('voucher_id', $voucher->id)
                    ->where('code', $voucherCode)
                    ->count();

                $reservedCount = DB::table('voucher_reservations')
                    ->where('voucher_id', $voucher->id)
                    ->where('code', $voucherCode)
                    ->where('status', 'reserved')
                    ->count();

                $voucherUnavailable = $voucher->isReusable()
                    ? ($voucher->max_uses !== null && ($usedCount + $reservedCount) >= $voucher->max_uses)
                    : ($usedCount > 0 || $reservedCount > 0);

                if ($voucherUnavailable) {
                    throw ValidationException::withMessages([
                        'voucher_code' => $voucher->isReusable()
                            ? 'Kuota voucher sedang habis atau sudah dipesan oleh pelanggan lain.'
                            : 'Kode voucher sudah digunakan atau sedang dipesan oleh pelanggan lain.',
                    ]);
                }

                $voucherDiscount = $voucher->discount()
                    ->where('is_active', true)
                    ->where('promotion_type', 'voucher')
                    ->where('starts_at', '<=', now())
                    ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
                    ->with(['products', 'categories'])
                    ->first();

                if (! $voucherDiscount) {
                    throw ValidationException::withMessages(['voucher_code' => 'Voucher belum aktif atau masa berlakunya sudah berakhir.']);
                }
            }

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

                // Harga normal selalu berasal dari SKU.
                $originalPrice = (int) $sku->price;
                $price = $originalPrice;
                $quantity = (int) $item['quantity'];

                // Snapshot informasi diskon produk.
                $productDiscountName = null;
                $productDiscountType = null;
                $productDiscountValue = null;
                $productDiscountAmount = 0;

                // Voucher yang valid menggantikan diskon produk;
                // keduanya tidak ditumpuk.
                $matchesVoucherTarget = false;

                if ($voucherDiscount) {
                    $eligibleProductIds = $voucherDiscount->products->modelKeys();
                    $eligibleCategoryIds = $voucherDiscount->categories->modelKeys();

                    $matchesVoucherTarget =
                        in_array((int) $product->id, $eligibleProductIds, true)
                        || in_array((int) ($product->category_id ?? 0), $eligibleCategoryIds, true);

                    if ($matchesVoucherTarget) {
                        $voucherEligibleSubtotal += $originalPrice * $quantity;
                    }
                }

                // Produk di luar cakupan voucher tetap menggunakan diskon produk.
                if (! $matchesVoucherTarget) {
                    $discount = $product->currentDiscount;

                    if (
                        $discount
                        && ($discount->promotion_type ?? 'product') === 'product'
                        && $discount->appliesToSku($sku)
                    ) {
                        $price = (int) $discount->discountedPriceForSku($sku);

                        $productDiscountAmount = max(0, $originalPrice - $price);
                        $productDiscountName = $discount->promotion_name;
                        $productDiscountType = $discount->discount_type;
                        $productDiscountValue = $discount->discount_value;
                    }
                }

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

                    'original_unit_price' => $originalPrice,
                    'unit_price' => $price,
                    'product_discount_amount' => $productDiscountAmount,
                    'product_discount_name' => $productDiscountName,
                    'product_discount_type' => $productDiscountType,
                    'product_discount_value' => $productDiscountValue,

                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ];
            }

            // Kunci seluruh SKU dalam urutan ID agar checkout bersamaan tidak
            // dapat mengambil stok yang sama melebihi jumlah tersedia.
            $skuQuantities = collect($normalizedCartItems)
                ->groupBy('sku_id')
                ->map(fn ($rows) => (int) $rows->sum('quantity'))
                ->sortKeys();

            $lockedSkus = DB::table('product_skus')
                ->whereIn('id', $skuQuantities->keys()->all())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($lockedSkus->count() !== $skuQuantities->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Salah satu SKU sudah tidak tersedia. Perbarui keranjang.',
                ]);
            }

            $skuReservationRows = [];

            foreach ($skuQuantities as $skuId => $requestedQuantity) {
                $lockedSku = $lockedSkus->get($skuId);

                if (! $lockedSku || ! $lockedSku->is_active) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu varian produk sudah tidak aktif. Perbarui keranjang.',
                    ]);
                }

                $alreadyReserved = (int) DB::table('order_sku_reservations')
                    ->where('product_sku_id', $skuId)
                    ->where('status', 'reserved')
                    ->sum('quantity');

                $availableStock = (int) $lockedSku->stock - $alreadyReserved;

                if ($availableStock < $requestedQuantity) {
                    throw ValidationException::withMessages([
                        'items' => 'Stok hanya tersisa: '.max(0, $availableStock).'.',
                    ]);
                }

                $skuReservationRows[] = [
                    'product_sku_id' => (int) $skuId,
                    'quantity' => (int) $requestedQuantity,
                ];
            }

            $voucherDiscountAmount = 0;
            if ($voucherDiscount) {
                if ($voucherEligibleSubtotal <= 0) {
                    throw ValidationException::withMessages([
                        'voucher_code' => 'Voucher tidak berlaku untuk produk yang ada di keranjang.',
                    ]);
                }

                if ($voucherEligibleSubtotal < (int) $voucherDiscount->min_purchase) {
                    throw ValidationException::withMessages([
                        'voucher_code' => 'Minimum belanja untuk voucher ini adalah Rp '.number_format((int) $voucherDiscount->min_purchase, 0, ',', '.').'.',
                    ]);
                }

                $voucherDiscountAmount = $voucherDiscount->discountedPriceForAmount($voucherEligibleSubtotal);
                $voucherDiscountAmount = $voucherEligibleSubtotal - $voucherDiscountAmount;

                if ($voucherDiscount->discount_type === 'percentage' && $voucherDiscount->max_discount !== null) {
                    $rawDiscount = (int) round($voucherEligibleSubtotal * ((float) $voucherDiscount->discount_value / 100));
                    $voucherDiscountAmount = min($rawDiscount, (int) $voucherDiscount->max_discount, $voucherEligibleSubtotal);
                }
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

            $totalAmount = max(0, $subtotalAmount - $voucherDiscountAmount) + $shippingDetails['cost'];

            // Buat pesanan terlebih dahulu menggunakan nomor sementara.
            $order = Order::create([
                'order_number' => 'TEMP-'.Str::uuid(),
                'customer_name' => $validated['name'],
                'customer_phone' => $validated['phone'],
                'customer_address' => $validated['address'],
                'subtotal_amount' => $subtotalAmount,
                'voucher_code' => $voucher ? $voucherCode : null,
                'voucher_discount_amount' => $voucherDiscountAmount,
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
                'expires_at' => now()->addMinutes(2),
            ]);

            // Bentuk nomor pesanan berdasarkan ID database.
            $orderNumber = 'LM-'.now()->format('Ymd').'-'.
                str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);

            $order->update([
                'order_number' => $orderNumber,
            ]);

            $order->items()->createMany($orderItems);

            // Reservasi stok SKU berlaku sampai pesanan diproses atau dibatalkan.
            foreach ($skuReservationRows as $reservation) {
                DB::table('order_sku_reservations')->insert([
                    'order_id' => $order->id,
                    'product_sku_id' => $reservation['product_sku_id'],
                    'quantity' => $reservation['quantity'],
                    'status' => 'reserved',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Kuota voucher ikut direservasi saat checkout, tetapi belum
            // menjadi penggunaan permanen sampai admin memilih Diproses.
            if ($voucher) {
                DB::table('voucher_reservations')->insert([
                    'voucher_id' => $voucher->id,
                    'order_id' => $order->id,
                    'code' => $voucherCode,
                    'status' => 'reserved',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Catat status awal pesanan.
            $order->statusHistories()->create([
                'user_id' => null,
                'old_status' => null,
                'new_status' => $order->status,
            ]);

            $this->dashboardNotifications->notifyNewOrder($order);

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
            'voucher_code' => $order->voucher_code,
            'voucher_discount_amount' => (int) $order->voucher_discount_amount,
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

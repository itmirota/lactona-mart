<?php

namespace App\Http\Controllers;

use App\Models\ProductSku;
use App\Models\ShippingOrigin;
use App\Services\RajaOngkirService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class RajaOngkirShippingController extends Controller
{
    public function __construct(private readonly RajaOngkirService $rajaOngkir) {}

    public function destinations(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:3', 'max:100'],
        ]);

        try {
            return response()->json([
                'destinations' => $this->rajaOngkir->searchDestinations($validated['query']),
            ]);
        } catch (Throwable $exception) {
            Log::warning('RajaOngkir destination search failed.', [
                'exception' => $exception::class,
            ]);

            return response()->json([
                'message' => 'Layanan pencarian wilayah sedang tidak tersedia. Coba lagi sebentar.',
            ], 503);
        }
    }

    public function origins(): JsonResponse
    {
        $origins = ShippingOrigin::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (ShippingOrigin $origin): array => [
                'id' => (int) $origin->id,
                'name' => $origin->name,
                'destination' => $origin->rajaongkir_destination,
                'is_default' => (bool) $origin->is_default,
            ])
            ->values();

        return response()->json(['origins' => $origins]);
    }

    public function estimate(Request $request): JsonResponse
    {
        if (! $this->rajaOngkir->isConfigured()) {
            return response()->json([
                'message' => 'Pengaturan API RajaOngkir dan titik asal pengiriman belum lengkap.',
            ], 503);
        }

        $validated = $request->validate([
            'origin_id' => [
                'required',
                'integer',
                Rule::exists('shipping_origins', 'id')->where('is_active', true),
            ],
            'destination_id' => ['required', 'integer', 'min:1'],
            'destination_label' => ['required', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.sku_id' => ['required', 'integer', 'exists:product_skus,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $origin = ShippingOrigin::query()
            ->where('is_active', true)
            ->findOrFail((int) $validated['origin_id']);

        $skus = ProductSku::query()
            ->with('product')
            ->whereIn('id', collect($validated['items'])->pluck('sku_id')->unique())
            ->get()
            ->keyBy('id');

        $totalWeightGrams = 0;
        $normalizedItems = [];

        foreach ($validated['items'] as $item) {
            $sku = $skus->get((int) $item['sku_id']);

            if (! $sku
                || (int) $sku->product_id !== (int) $item['product_id']
                || ! $sku->is_active
                || ! $sku->product?->is_active) {
                throw ValidationException::withMessages([
                    'items' => 'Salah satu kombinasi produk sudah tidak tersedia. Segarkan halaman lalu coba lagi.',
                ]);
            }

            if (! is_numeric($sku->weight_grams) || (int) $sku->weight_grams < 1) {
                throw ValidationException::withMessages([
                    'items' => 'Berat kirim SKU "'.$sku->product->name.'" belum diatur. Admin perlu melengkapi berat produk sebelum ongkir dapat dihitung.',
                ]);
            }

            $quantity = (int) $item['quantity'];
            $totalWeightGrams += (int) $sku->weight_grams * $quantity;
            $normalizedItems[] = [
                'product_id' => (int) $item['product_id'],
                'sku_id' => (int) $item['sku_id'],
                'quantity' => $quantity,
            ];
        }

        try {
            $originAreaId = $this->rajaOngkir->resolveOriginId($origin);
            $rates = $this->rajaOngkir->calculateRates(
                $originAreaId,
                (int) $validated['destination_id'],
                $totalWeightGrams
            );
        } catch (Throwable $exception) {
            Log::warning('RajaOngkir rate calculation failed.', [
                'exception' => $exception::class,
                'weight_grams' => $totalWeightGrams,
                'origin_id' => $origin->id,
            ]);

            return response()->json([
                'message' => 'Estimasi ongkir belum bisa diambil. Periksa alamat dan coba lagi.',
            ], 503);
        }

        $quoteToken = Str::random(48);
        $fingerprint = $this->rajaOngkir->cartFingerprint(
            $normalizedItems,
            (int) $validated['destination_id'],
            $totalWeightGrams,
            (int) $origin->id,
            $originAreaId
        );

        Cache::put($this->rajaOngkir->quoteCacheKey($quoteToken), [
            'origin_id' => (int) $origin->id,
            'origin_area_id' => $originAreaId,
            'origin_name' => $origin->name,
            'origin_address' => $origin->address,
            'origin_destination' => $origin->rajaongkir_destination,
            'origin_fingerprint' => $this->rajaOngkir->originFingerprint($origin),
            'destination_id' => (int) $validated['destination_id'],
            'destination_label' => $validated['destination_label'],
            'weight_grams' => $totalWeightGrams,
            'fingerprint' => $fingerprint,
            'rates' => $rates,
        ], now()->addMinutes(20));

        return response()->json([
            'quote_token' => $quoteToken,
            'weight_grams' => $totalWeightGrams,
            'destination_label' => $validated['destination_label'],
            'rates' => $rates,
        ]);
    }
}

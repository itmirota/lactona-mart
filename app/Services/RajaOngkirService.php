<?php

namespace App\Services;

use App\Models\ShippingCourier;
use App\Models\ShippingOrigin;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class RajaOngkirService
{
    /**
     * @param  array<int, array{product_id: int, sku_id: int, quantity: int}>  $items
     */
    public function cartFingerprint(
        array $items,
        int $destinationId,
        int $weightGrams,
        int $originId,
        int $originAreaId
    ): string {
        $normalizedItems = array_map(fn (array $item): array => [
            'product_id' => (int) $item['product_id'],
            'sku_id' => (int) $item['sku_id'],
            'quantity' => (int) $item['quantity'],
        ], $items);

        usort($normalizedItems, fn (array $left, array $right): int => [
            $left['product_id'],
            $left['sku_id'],
            $left['quantity'],
        ] <=> [
            $right['product_id'],
            $right['sku_id'],
            $right['quantity'],
        ]);

        return hash('sha256', json_encode([
            'destination_id' => $destinationId,
            'weight_grams' => $weightGrams,
            'origin_id' => $originId,
            'origin_area_id' => $originAreaId,
            'items' => $normalizedItems,
        ], JSON_THROW_ON_ERROR));
    }

    public function originFingerprint(ShippingOrigin $origin): string
    {
        return hash('sha256', json_encode([
            'id' => (int) $origin->id,
            'name' => $origin->name,
            'address' => $origin->address,
            'destination_id' => $origin->rajaongkir_destination_id,
            'destination' => $origin->rajaongkir_destination,
            'query' => $origin->rajaongkir_query,
            'is_active' => (bool) $origin->is_active,
        ], JSON_THROW_ON_ERROR));
    }

    public function quoteCacheKey(string $token): string
    {
        return 'rajaongkir.shipping-quote.'.hash('sha256', $token);
    }

    /** @return array<int, array{id: int, label: string, province: string, city: string, district: string, subdistrict: string, zip_code: string}> */
    public function searchDestinations(string $query): array
    {
        $this->ensureApiKeyIsConfigured();

        $cacheKey = 'rajaongkir.destinations.'.sha1(mb_strtolower(trim($query)));

        return Cache::remember($cacheKey, now()->addHours(12), function () use ($query): array {
            $response = Http::acceptJson()
                ->withHeaders(['key' => config('services.rajaongkir.key')])
                ->connectTimeout(5)
                ->timeout(12)
                ->get($this->baseUrl().'/destination/domestic-destination', [
                    'search' => trim($query),
                    'limit' => 10,
                    'offset' => 0,
                ]);

            if (! $response->successful() || $response->json('meta.status') === 'error') {
                Log::warning('RajaOngkir destination search returned an error.', [
                    'http_status' => $response->status(),
                    'provider_code' => $response->json('meta.code'),
                    'provider_message' => mb_substr((string) $response->json('meta.message', ''), 0, 250),
                ]);

                throw new RuntimeException('RajaOngkir destination search failed.');
            }

            $destinations = $response->json('data');

            if (! is_array($destinations)) {
                return [];
            }

            return collect($destinations)
                ->filter(fn (mixed $destination): bool => is_array($destination)
                    && is_numeric($destination['id'] ?? null)
                    && filled($destination['label'] ?? null))
                ->map(fn (array $destination): array => [
                    'id' => (int) $destination['id'],
                    'label' => (string) $destination['label'],
                    'province' => (string) ($destination['province_name'] ?? ''),
                    'city' => (string) ($destination['city_name'] ?? ''),
                    'district' => (string) ($destination['district_name'] ?? ''),
                    'subdistrict' => (string) ($destination['subdistrict_name'] ?? ''),
                    'zip_code' => (string) ($destination['zip_code'] ?? ''),
                ])
                ->values()
                ->all();
        });
    }

    /** @return array<int, array{key: string, courier: string, courier_code: string, service: string, description: string, cost: int, etd: string}> */
    public function calculateRates(int $originAreaId, int $destinationId, int $weightGrams): array
    {
        $this->ensureApiKeyIsConfigured();

        $enabledCourierCodes = ShippingCourier::query()
            ->where('is_enabled', true)
            ->orderBy('sort_order')
            ->pluck('code')
            ->map(fn (string $code): string => strtolower($code))
            ->values();

        if ($enabledCourierCodes->isEmpty()) {
            throw new RuntimeException('No RajaOngkir couriers are enabled.');
        }

        $response = Http::asForm()
            ->acceptJson()
            ->withHeaders(['key' => config('services.rajaongkir.key')])
            ->connectTimeout(5)
            ->timeout(15)
            ->post($this->baseUrl().'/calculate/domestic-cost', [
                'origin' => $originAreaId,
                'destination' => $destinationId,
                'weight' => $weightGrams,
                'courier' => $enabledCourierCodes->implode(':'),
                'price' => 'lowest',
            ]);

        if (! $response->successful() || $response->json('meta.status') === 'error') {
            $providerMessage = trim((string) $response->json('meta.message', ''));
            $providerCode = $response->json('meta.code');

            Log::warning('RajaOngkir rate calculation returned an error.', [
                'http_status' => $response->status(),
                'provider_code' => $providerCode,
                'provider_message' => mb_substr($providerMessage, 0, 250),
                'origin_area_id' => $originAreaId,
                'destination_id' => $destinationId,
                'weight_grams' => $weightGrams,
                'couriers' => $enabledCourierCodes->all(),
            ]);

            if ((int) $providerCode === 400
                && str_contains(mb_strtolower($providerMessage), 'not found')) {
                return [];
            }

            throw new RuntimeException('RajaOngkir rate calculation failed.');
        }

        $rates = $response->json('data');

        if (! is_array($rates)) {
            return [];
        }

        return collect($rates)
            ->filter(fn (mixed $rate): bool => is_array($rate)
                && is_numeric($rate['cost'] ?? null)
                && filled($rate['code'] ?? null)
                && $enabledCourierCodes->contains(strtolower((string) $rate['code']))
                && filled($rate['service'] ?? null))
            ->map(function (array $rate, int $index): array {
                $courierCode = (string) $rate['code'];
                $service = (string) $rate['service'];
                $cost = (int) round((float) $rate['cost']);
                $etd = (string) ($rate['etd'] ?? '');

                return [
                    'key' => sha1(implode('|', [$courierCode, $service, $cost, $etd, $index])),
                    'courier' => strtolower($courierCode) === 'jne'
                        ? 'JNE'
                        : (string) ($rate['name'] ?? strtoupper($courierCode)),
                    'courier_code' => $courierCode,
                    'service' => $service,
                    'description' => (string) ($rate['description'] ?? ''),
                    'cost' => $cost,
                    'etd' => $etd,
                ];
            })
            ->values()
            ->all();
    }

    public function isConfigured(): bool
    {
        return filled(config('services.rajaongkir.key'))
            && ShippingOrigin::query()->where('is_active', true)->exists();
    }

    public function resolveOriginId(ShippingOrigin $origin): int
    {
        $configuredId = $origin->rajaongkir_destination_id;

        if (is_numeric($configuredId) && (int) $configuredId > 0) {
            return (int) $configuredId;
        }

        $originQuery = trim((string) $origin->rajaongkir_query);

        if ($originQuery === '') {
            throw new RuntimeException('RajaOngkir origin location is not configured.');
        }

        return $this->resolveOriginQuery($originQuery);
    }

    private function resolveOriginQuery(string $originQuery): int
    {
        $destinations = collect($this->searchDestinations($originQuery));

        if ($destinations->count() === 1) {
            return (int) $destinations->first()['id'];
        }

        $exactZipMatches = $destinations->filter(
            fn (array $destination): bool => $destination['zip_code'] === $originQuery
        );

        if ($exactZipMatches->count() === 1) {
            return (int) $exactZipMatches->first()['id'];
        }

        $exactLabelMatches = $destinations->filter(
            fn (array $destination): bool => mb_strtolower($destination['label']) === mb_strtolower($originQuery)
        );

        if ($exactLabelMatches->count() === 1) {
            return (int) $exactLabelMatches->first()['id'];
        }

        $labelMatches = $destinations->filter(
            fn (array $destination): bool => str_contains(
                mb_strtolower($destination['label']),
                mb_strtolower($originQuery)
            )
        );

        if ($labelMatches->count() === 1) {
            return (int) $labelMatches->first()['id'];
        }

        throw new RuntimeException('RajaOngkir origin location is ambiguous. Configure its destination ID.');
    }

    private function ensureApiKeyIsConfigured(): void
    {
        if (! filled(config('services.rajaongkir.key'))) {
            throw new RuntimeException('RajaOngkir API key is not configured.');
        }
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.rajaongkir.base_url'), '/');
    }
}

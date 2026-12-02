<?php

namespace Database\Seeders;

use App\Models\ShippingCourier;
use Illuminate\Database\Seeder;

class ShippingCourierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $configuredCodes = collect(explode(':', (string) config('services.rajaongkir.initial_couriers', 'jne:jnt:spx')))
            ->map(fn (string $code): string => strtolower(trim($code)))
            ->filter()
            ->all();

        foreach (ShippingCourier::CATALOG as $sortOrder => $courier) {
            ShippingCourier::query()->firstOrCreate(
                ['code' => $courier['code']],
                [
                    'name' => $courier['name'],
                    'is_enabled' => in_array($courier['code'], $configuredCodes, true),
                    'sort_order' => $sortOrder + 1,
                ]
            );
        }
    }
}

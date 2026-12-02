<?php

use App\Models\ShippingCourier;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('shipping_couriers', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 100);
            $table->boolean('is_enabled')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $initialCodes = collect(explode(':', (string) config('services.rajaongkir.initial_couriers', 'jne:jnt:spx')))
            ->map(fn (string $code): string => strtolower(trim($code)))
            ->filter()
            ->all();
        $now = now();

        DB::table('shipping_couriers')->insert(array_map(
            fn (array $courier, int $index): array => [
                'code' => $courier['code'],
                'name' => $courier['name'],
                'is_enabled' => in_array($courier['code'], $initialCodes, true),
                'sort_order' => $index + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            ShippingCourier::CATALOG,
            array_keys(ShippingCourier::CATALOG)
        ));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipping_couriers');
    }
};

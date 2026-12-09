<?php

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
        Schema::create('shipping_origins', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->text('address')->nullable();
            $table->unsignedBigInteger('rajaongkir_destination_id')->nullable();
            $table->string('rajaongkir_destination');
            $table->string('rajaongkir_query', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
            $table->index('is_default');
        });

        $configuredOriginId = config('services.rajaongkir.origin_id');
        $configuredOriginQuery = trim((string) config('services.rajaongkir.origin_query'));
        $hasConfiguredOriginId = is_numeric($configuredOriginId) && (int) $configuredOriginId > 0;

        if ($hasConfiguredOriginId || $configuredOriginQuery !== '') {
            $originName = $configuredOriginQuery !== ''
                ? 'Lactona Mart - '.mb_substr($configuredOriginQuery, 0, 120)
                : 'Lokasi Utama Lactona Mart';

            DB::table('shipping_origins')->insert([
                'name' => mb_substr($originName, 0, 150),
                'address' => null,
                'rajaongkir_destination_id' => $hasConfiguredOriginId ? (int) $configuredOriginId : null,
                'rajaongkir_destination' => $configuredOriginQuery !== ''
                    ? mb_substr($configuredOriginQuery, 0, 255)
                    : 'Area RajaOngkir '.$configuredOriginId,
                'rajaongkir_query' => $hasConfiguredOriginId ? null : mb_substr($configuredOriginQuery, 0, 100),
                'is_active' => true,
                'is_default' => true,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipping_origins');
    }
};

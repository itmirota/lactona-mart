<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_skus', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                ->constrained('products')
                ->cascadeOnDelete();

            $table->string('sku')->unique();
            $table->unsignedInteger('price');
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();
        });

        Schema::create('product_sku_options', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_sku_id')
                ->constrained('product_skus')
                ->cascadeOnDelete();

            $table->foreignId('variant_type_id')
                ->constrained('product_variant_types')
                ->cascadeOnDelete();

            $table->foreignId('product_variant_id')
                ->constrained('product_variants')
                ->cascadeOnDelete();

            $table->unique(
                ['product_sku_id', 'variant_type_id'],
                'sku_type_unique'
            );

            $table->unique(
                ['product_sku_id', 'product_variant_id'],
                'sku_variant_unique'
            );

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_sku_options');
        Schema::dropIfExists('product_skus');
    }
};

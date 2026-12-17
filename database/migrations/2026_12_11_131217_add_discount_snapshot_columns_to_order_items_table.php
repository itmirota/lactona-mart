<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('original_unit_price', 15, 2)->nullable()->after('unit_price');
            $table->decimal('product_discount_amount', 15, 2)->default(0)->after('original_unit_price');
            $table->string('product_discount_name')->nullable()->after('product_discount_amount');
            $table->string('product_discount_type')->nullable()->after('product_discount_name');
            $table->decimal('product_discount_value', 15, 2)->nullable()->after('product_discount_type');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn([
                'original_unit_price',
                'product_discount_amount',
                'product_discount_name',
                'product_discount_type',
                'product_discount_value',
            ]);
        });
    }
};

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
        Schema::table('product_skus', function (Blueprint $table): void {
            $table->unsignedInteger('weight_grams')->nullable()->after('stock');
        });

        if (Schema::hasColumn('products', 'weight_grams')) {
            DB::table('product_skus')
                ->join('products', 'products.id', '=', 'product_skus.product_id')
                ->whereNull('product_skus.weight_grams')
                ->whereNotNull('products.weight_grams')
                ->where('products.weight_grams', '>', 0)
                ->update([
                    'product_skus.weight_grams' => DB::raw('products.weight_grams'),
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_skus', function (Blueprint $table): void {
            $table->dropColumn('weight_grams');
        });
    }
};

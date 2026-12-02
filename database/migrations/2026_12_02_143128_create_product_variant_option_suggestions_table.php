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
        Schema::create('product_variant_option_suggestions', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 16);
            $table->string('name', 100);
            $table->string('normalized_name', 100);
            $table->timestamps();
            $table->unique(['type', 'normalized_name'], 'variant_option_suggestions_type_name_unique');
        });

        $existingOptions = DB::table('product_variant_types as variant_types')
            ->join('product_variants', 'product_variants.variant_type_id', '=', 'variant_types.id')
            ->whereRaw('LOWER(TRIM(variant_types.name)) IN (?, ?, ?, ?, ?, ?)', [
                'rasa',
                'ukuran',
                'gramasi',
                'berat',
                'size',
                'weight',
            ])
            ->whereNotNull('product_variants.name')
            ->whereRaw('CHAR_LENGTH(TRIM(product_variants.name)) BETWEEN 1 AND 100')
            ->selectRaw("CASE WHEN LOWER(TRIM(variant_types.name)) = 'rasa' THEN 'taste' ELSE 'size' END as type, TRIM(product_variants.name) as name, LOWER(TRIM(product_variants.name)) as normalized_name")
            ->distinct()
            ->get();

        foreach ($existingOptions as $option) {
            DB::table('product_variant_option_suggestions')->insertOrIgnore([
                'type' => $option->type,
                'name' => $option->name,
                'normalized_name' => $option->normalized_name,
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
        Schema::dropIfExists('product_variant_option_suggestions');
    }
};

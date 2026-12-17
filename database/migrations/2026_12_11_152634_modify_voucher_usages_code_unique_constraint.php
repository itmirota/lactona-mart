
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cari unique index yang hanya menggunakan kolom code.
        $indexes = collect(DB::select('SHOW INDEX FROM voucher_usages'));

        $uniqueCodeIndexes = $indexes
            ->filter(fn ($index) => (int) $index->Non_unique === 0)
            ->groupBy('Key_name')
            ->filter(function ($columns) {
                return $columns->pluck('Column_name')
                    ->values()
                    ->all() === ['code'];
            });

        // Hapus unique index code dengan nama aktual dari database.
        foreach ($uniqueCodeIndexes as $indexName => $columns) {
            Schema::table('voucher_usages', function (Blueprint $table) use ($indexName) {
                $table->dropUnique($indexName);
            });
        }

        // Refresh daftar index setelah perubahan.
        $indexes = collect(DB::select('SHOW INDEX FROM voucher_usages'));
        $existingNames = $indexes->pluck('Key_name')->unique()->all();

        if (! in_array('voucher_usages_code_index', $existingNames, true)) {
            Schema::table('voucher_usages', function (Blueprint $table) {
                $table->index('code', 'voucher_usages_code_index');
            });
        }

        if (! in_array('voucher_usages_voucher_code_index', $existingNames, true)) {
            Schema::table('voucher_usages', function (Blueprint $table) {
                $table->index(
                    ['voucher_id', 'code'],
                    'voucher_usages_voucher_code_index'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::table('voucher_usages', function (Blueprint $table) {
            $table->dropIndex('voucher_usages_code_index');
            $table->dropIndex('voucher_usages_voucher_code_index');
        });

        // Rollback hanya berhasil jika tidak ada kode duplikat.
        Schema::table('voucher_usages', function (Blueprint $table) {
            $table->unique('code', 'voucher_usages_code_unique');
        });
    }
};

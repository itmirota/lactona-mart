<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->string('usage_type', 20)
                ->default('single')
                ->after('codes');

            $table->unsignedInteger('max_uses')
                ->nullable()
                ->after('usage_type');
        });

        Schema::table('voucher_usages', function (Blueprint $table) {
            $table->dropUnique('voucher_usages_code_unique');

            $table->index('code', 'voucher_usages_code_index');
        });
    }

    public function down(): void
    {
        Schema::table('voucher_usages', function (Blueprint $table) {
            $table->dropIndex('voucher_usages_code_index');

            $table->unique('code', 'voucher_usages_code_unique');
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropColumn(['usage_type', 'max_uses']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Voucher batches
        if (!Schema::hasTable('vouchers')) {
            Schema::create('vouchers', function (Blueprint $table) {
                $table->id();
                $table->string('event_name', 160);
                $table->text('description')->nullable();
                $table->string('code_prefix', 20)->nullable();
                $table->unsignedInteger('total_vouchers');
                $table->json('codes');
                $table->timestamps();
            });
        }

        // 2. Kolom tambahan product_discounts
        if (!Schema::hasColumn('product_discounts', 'promotion_type')) {
            Schema::table('product_discounts', function (Blueprint $table) {
                $table->string('promotion_type', 20)
                    ->default('product')
                    ->after('promotion_name');
            });
        }

        if (!Schema::hasColumn('product_discounts', 'max_discount')) {
            Schema::table('product_discounts', function (Blueprint $table) {
                $table->unsignedBigInteger('max_discount')
                    ->nullable()
                    ->after('discount_value');
            });
        }

        if (!Schema::hasColumn('product_discounts', 'min_purchase')) {
            Schema::table('product_discounts', function (Blueprint $table) {
                $table->unsignedBigInteger('min_purchase')
                    ->default(0)
                    ->after('max_discount');
            });
        }

        if (!Schema::hasColumn('product_discounts', 'voucher_id')) {
            Schema::table('product_discounts', function (Blueprint $table) {
                $table->foreignId('voucher_id')
                    ->nullable()
                    ->unique()
                    ->constrained('vouchers')
                    ->nullOnDelete();
            });
        }

        // 3. Kategori diskon
        if (!Schema::hasTable('discount_product_categories')) {
            Schema::create('discount_product_categories', function (Blueprint $table) {
                $table->foreignId('discount_id')
                    ->constrained('product_discounts')
                    ->cascadeOnDelete();

                $table->foreignId('category_product_id')
                    ->constrained('category_product')
                    ->cascadeOnDelete();

                $table->timestamps();

                $table->unique(
                    ['discount_id', 'category_product_id'],
                    'discount_category_unique'
                );
            });
        } else {
            // Tambahkan foreign key kategori yang belum tersedia
            $foreignKeys = collect(DB::select("
                SELECT CONSTRAINT_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'discount_product_categories'
                AND REFERENCED_TABLE_NAME IS NOT NULL
            "))->pluck('CONSTRAINT_NAME')->all();

            if (!in_array('discount_product_categories_category_product_id_foreign', $foreignKeys)) {
                Schema::table('discount_product_categories', function (Blueprint $table) {
                    $table->foreign('category_product_id',
                        'discount_product_categories_category_product_id_foreign'
                    )->references('id')
                     ->on('category_product')
                     ->cascadeOnDelete();
                });
            }

            // Tambahkan unique constraint jika belum tersedia
            $uniqueExists = DB::select("
                SELECT INDEX_NAME
                FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'discount_product_categories'
                AND INDEX_NAME = 'discount_category_unique'
            ");

            if (empty($uniqueExists)) {
                Schema::table('discount_product_categories', function (Blueprint $table) {
                    $table->unique(
                        ['discount_id', 'category_product_id'],
                        'discount_category_unique'
                    );
                });
            }
        }

        // 4. Riwayat penggunaan voucher
        if (!Schema::hasTable('voucher_usages')) {
            Schema::create('voucher_usages', function (Blueprint $table) {
                $table->id();

                $table->foreignId('voucher_id')
                    ->constrained('vouchers')
                    ->restrictOnDelete();

                $table->string('code', 80)->unique();

                $table->foreignId('order_id')
                    ->nullable()
                    ->unique()
                    ->constrained('orders')
                    ->nullOnDelete();

                $table->timestamp('redeemed_at');
                $table->timestamps();
            });
        }

        // 5. Kolom voucher pada orders
        if (!Schema::hasColumn('orders', 'voucher_code')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('voucher_code', 80)
                    ->nullable()
                    ->after('subtotal_amount');
            });
        }

        if (!Schema::hasColumn('orders', 'voucher_discount_amount')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unsignedBigInteger('voucher_discount_amount')
                    ->default(0)
                    ->after('voucher_code');
            });
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'voucher_discount_amount')) {
                $table->dropColumn('voucher_discount_amount');
            }

            if (Schema::hasColumn('orders', 'voucher_code')) {
                $table->dropColumn('voucher_code');
            }
        });

        Schema::dropIfExists('voucher_usages');
        Schema::dropIfExists('discount_product_categories');

        if (Schema::hasColumn('product_discounts', 'voucher_id')) {
            Schema::table('product_discounts', function (Blueprint $table) {
                $table->dropConstrainedForeignId('voucher_id');
            });
        }

        Schema::table('product_discounts', function (Blueprint $table) {
            $columns = ['promotion_type', 'max_discount', 'min_purchase'];

            foreach ($columns as $column) {
                if (Schema::hasColumn('product_discounts', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::dropIfExists('vouchers');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->after('status')->index();
        });

        Schema::create('order_sku_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_sku_id')->constrained('product_skus')->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('status', 20)->default('reserved');
            $table->timestamps();
            $table->unique(['order_id', 'product_sku_id'], 'order_sku_reservation_unique');
            $table->index(['product_sku_id', 'status'], 'sku_reservation_status_index');
        });

        Schema::create('voucher_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('code', 80);
            $table->string('status', 20)->default('reserved');
            $table->timestamps();
            $table->unique('order_id', 'voucher_reservation_order_unique');
            $table->index(['voucher_id', 'code', 'status'], 'voucher_reservation_quota_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_reservations');
        Schema::dropIfExists('order_sku_reservations');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['expires_at']);
            $table->dropColumn('expires_at');
        });
    }
};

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
        Schema::table('orders', function (Blueprint $table): void {
            $table->decimal('subtotal_amount', 15, 2)->default(0)->after('customer_address');
            $table->unsignedInteger('shipping_cost')->default(0)->after('subtotal_amount');
            $table->string('shipping_courier')->nullable()->after('shipping_cost');
            $table->string('shipping_service')->nullable()->after('shipping_courier');
            $table->string('shipping_etd', 50)->nullable()->after('shipping_service');
            $table->unsignedBigInteger('shipping_destination_id')->nullable()->after('shipping_etd');
            $table->string('shipping_destination')->nullable()->after('shipping_destination_id');
        });

        DB::table('orders')->update([
            'subtotal_amount' => DB::raw('total_amount'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn([
                'subtotal_amount',
                'shipping_cost',
                'shipping_courier',
                'shipping_service',
                'shipping_etd',
                'shipping_destination_id',
                'shipping_destination',
            ]);
        });
    }
};

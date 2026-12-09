<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('shipping_origin_id')
                ->nullable()
                ->after('shipping_destination')
                ->constrained('shipping_origins')
                ->nullOnDelete();
            $table->string('shipping_origin_name', 150)->nullable()->after('shipping_origin_id');
            $table->text('shipping_origin_address')->nullable()->after('shipping_origin_name');
            $table->unsignedBigInteger('shipping_origin_destination_id')->nullable()->after('shipping_origin_address');
            $table->string('shipping_origin_destination')->nullable()->after('shipping_origin_destination_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('shipping_origin_id');
            $table->dropColumn([
                'shipping_origin_name',
                'shipping_origin_address',
                'shipping_origin_destination_id',
                'shipping_origin_destination',
            ]);
        });
    }
};

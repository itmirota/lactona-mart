<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'customer_name',
        'customer_phone',
        'customer_address',
        'subtotal_amount',
        'voucher_code',
        'voucher_discount_amount',
        'shipping_cost',
        'shipping_courier',
        'shipping_service',
        'shipping_etd',
        'shipping_destination_id',
        'shipping_destination',
        'shipping_origin_id',
        'shipping_origin_name',
        'shipping_origin_address',
        'shipping_origin_destination_id',
        'shipping_origin_destination',
        'total_amount',
        'status',
        'expires_at',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'expires_at' => 'immutable_datetime',
        'subtotal_amount' => 'decimal:2',
        'shipping_cost' => 'integer',
        'voucher_discount_amount' => 'integer',
        'shipping_destination_id' => 'integer',
        'shipping_origin_id' => 'integer',
        'shipping_origin_destination_id' => 'integer',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function voucherUsage()
    {
        return $this->hasOne(VoucherUsage::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }
}

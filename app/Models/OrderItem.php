<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'product_name',
        'variant_label',

        // Snapshot harga dan diskon produk
        'original_unit_price',
        'unit_price',
        'product_discount_amount',
        'product_discount_name',
        'product_discount_type',
        'product_discount_value',

        'quantity',
        'subtotal',
    ];

    protected $casts = [
        'original_unit_price' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'product_discount_amount' => 'decimal:2',
        'product_discount_value' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingOrigin extends Model
{
    protected $fillable = [
        'name',
        'address',
        'rajaongkir_destination_id',
        'rajaongkir_destination',
        'rajaongkir_query',
        'is_active',
        'is_default',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'rajaongkir_destination_id' => 'integer',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}

<?php

namespace App\Models;

use Database\Factories\ShippingCourierFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShippingCourier extends Model
{
    /** @use HasFactory<ShippingCourierFactory> */
    use HasFactory;

    /** @var array<int, array{code: string, name: string}> */
    public const CATALOG = [
        ['code' => 'jne', 'name' => 'JNE'],
        ['code' => 'sicepat', 'name' => 'SiCepat'],
        ['code' => 'ide', 'name' => 'IDExpress'],
        ['code' => 'sap', 'name' => 'SAP Express'],
        ['code' => 'jnt', 'name' => 'J&T Express'],
        ['code' => 'ninja', 'name' => 'Ninja Xpress'],
        ['code' => 'tiki', 'name' => 'TIKI'],
        ['code' => 'lion', 'name' => 'Lion Parcel'],
        ['code' => 'anteraja', 'name' => 'Anteraja'],
        ['code' => 'pos', 'name' => 'POS Indonesia'],
        ['code' => 'ncs', 'name' => 'NCS'],
        ['code' => 'rex', 'name' => 'Royal Express (REX)'],
        ['code' => 'rpx', 'name' => 'RPX'],
        ['code' => 'sentral', 'name' => 'Sentral Cargo'],
        ['code' => 'star', 'name' => 'Star Cargo'],
        ['code' => 'wahana', 'name' => 'Wahana Express'],
        ['code' => 'dse', 'name' => 'DSE'],
        ['code' => 'spx', 'name' => 'SPX Express'],
    ];

    protected $fillable = [
        'code',
        'name',
        'is_enabled',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Voucher extends Model
{
    protected $fillable = [
        'event_name',
        'description',
        'code_prefix',
        'total_vouchers',
        'codes',
        'usage_type',
        'max_uses',
    ];

    protected function casts(): array
    {
        return [
            'codes' => 'array',
            'total_vouchers' => 'integer',
            'max_uses' => 'integer',
        ];
    }

    public function discount(): HasOne
    {
        return $this->hasOne(ProductDiscount::class);
    }

    public function usages(): HasMany
    {
        return $this->hasMany(VoucherUsage::class);
    }

    public function usedCount(): int
    {
        return $this->usages()->count();
    }

    public function remainingUses(): ?int
    {
        if ($this->max_uses === null) {
            return null;
        }

        return max(0, $this->max_uses - $this->usedCount());
    }

    public function isReusable(): bool
    {
        return $this->usage_type === 'reusable';
    }

    public function canBeUsed(): bool
    {
        if ($this->isReusable()) {
            return $this->max_uses === null || $this->usedCount() < $this->max_uses;
        }

        return ! $this->usages()->exists();
    }
}

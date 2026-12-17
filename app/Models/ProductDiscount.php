<?php

namespace App\Models;

use Database\Factories\ProductDiscountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ProductDiscount extends Model
{
    /** @use HasFactory<ProductDiscountFactory> */
    use HasFactory;

    protected $fillable = [
        'promotion_name',
        'promotion_type',
        'voucher_id',
        'max_discount',
        'min_purchase',
        'description',
        'discount_type',
        'discount_value',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'max_discount' => 'integer',
            'min_purchase' => 'integer',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'is_active' => 'boolean',
        ];
    }


    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(
            CategoryProduct::class,
            'discount_product_categories',
            'discount_id',
            'category_product_id'
        )->withTimestamps();
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'discount_product', 'discount_id', 'product_id')
            ->withTimestamps();
    }

    /**
     * Ukuran yang secara khusus dipilih untuk setiap produk dalam promo.
     * Tidak adanya baris untuk suatu produk berarti seluruh SKU produk tersebut ikut promo.
     */
    public function sizeVariants(): BelongsToMany
    {
        return $this->belongsToMany(
            ProductVariant::class,
            'discount_product_variants',
            'discount_id',
            'product_variant_id'
        )->withPivot('product_id')->withTimestamps();
    }

    public function hasSizeRestrictionForProduct(int $productId): bool
    {
        $variants = $this->relationLoaded('sizeVariants')
            ? $this->getRelation('sizeVariants')
            : $this->sizeVariants()->get();
        $variants->loadMissing('variantType');

        return $variants->contains(
            fn (ProductVariant $variant): bool => (int) $variant->pivot->product_id === $productId
                && $variant->is_active
                && $variant->variantType?->is_active
        );
    }

    public function appliesToSku(ProductSku $sku): bool
    {
        if (($this->promotion_type ?? 'product') !== 'product') {
            return false;
        }
        $variants = $this->relationLoaded('sizeVariants')
            ? $this->getRelation('sizeVariants')
            : $this->sizeVariants()->get();
        $variants->loadMissing('variantType');

        $selectedSizeIds = $variants
            ->filter(fn (ProductVariant $variant): bool => (int) $variant->pivot->product_id === (int) $sku->product_id
                && $variant->is_active
                && $variant->variantType?->is_active)
            ->modelKeys();

        // Tidak ada ukuran yang dipilih untuk produk ini: promo berlaku ke semua SKU.
        if ($selectedSizeIds === []) {
            return true;
        }

        $sku->loadMissing('options.variantType');

        return $sku->options->contains(function (ProductSkuOption $option) use ($selectedSizeIds): bool {
            return mb_strtolower(trim((string) $option->variantType?->name)) === 'ukuran'
                && in_array((int) $option->product_variant_id, $selectedSizeIds, true);
        });
    }

    public function discountedPriceForAmount(int|float $price): int
    {
        $price = max(0, (int) round($price));

        $amount = $this->discount_type === 'percentage'
            ? (int) round($price * ((float) $this->discount_value / 100))
            : min($price, (int) $this->discount_value);

        return max(0, $price - $amount);
    }

    public function discountedPriceForSku(ProductSku $sku): int
    {
        return $this->discountedPriceForAmount($sku->price);
    }

    /**
     * Dipertahankan untuk kompatibilitas tampilan lama yang masih memakai harga produk.
     */
    public function discountedPriceFor(Product $product): int
    {
        return $this->discountedPriceForAmount($product->price);
    }

    public function getStatusAttribute(): string
    {
        if (! $this->is_active) {
            return 'Nonaktif';
        }

        if ($this->starts_at->isFuture()) {
            return 'Akan Datang';
        }

        if ($this->ends_at && $this->ends_at->isPast()) {
            return 'Berakhir';
        }

        return 'Aktif';
    }
}

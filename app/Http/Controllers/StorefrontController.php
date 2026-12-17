<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductDiscount;
use App\Models\ProductSku;
use App\Models\ProductVariant;
use App\Models\ProductVariantType;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class StorefrontController extends Controller
{
    public function home(): View
    {
        $products = Product::with(['category', 'currentDiscounts.sizeVariants', 'skus'])
            ->where('is_active', true)
            ->latest()
            ->take(4)
            ->get();

        return view('home', compact('products'));
    }

    public function products(): View
    {
        $products = Product::with(['category', 'currentDiscounts.sizeVariants', 'skus'])
            ->where('is_active', true)
            ->latest()
            ->paginate(12);

        return view('produk', compact('products'));
    }

    public function about(): View
    {
        $activeProducts = Product::query()
            ->where('is_active', true)
            ->get(['id', 'name']);

        return view('about', compact('activeProducts'));
    }

    public function cartProducts(): JsonResponse
    {
        $products = Product::query()
            ->where('is_active', true)
            ->with([
            'currentDiscounts.sizeVariants',
            'variantTypes.variants' => fn ($query) => $query->where('is_active', true),
            'skus.options.variantType',
            'skus.options.variant',
        ])
            ->latest()
            ->get();

        $cartProducts = $products->map(function (Product $product): array {
            /** @var ProductDiscount|null $discount */
            $discount = $product->currentDiscounts
                ->first(fn (ProductDiscount $item): bool => $item->promotion_type === 'product');

            $skus = $product->skus
                ->where('is_active', true)
                ->map(function (ProductSku $sku) use ($discount): array {
                    $applies = $discount !== null && $discount->appliesToSku($sku);

                    return [
                        'id' => $sku->id,
                        'sku' => $sku->sku,
                        'price' => (int) $sku->price,
                        'stock' => (int) $sku->stock,
                        'isActive' => (bool) $sku->is_active,
                        'discount' => $applies ? [
                            'promotion_type' => $discount->promotion_type,
                            'promotion_name' => $discount->promotion_name,
                            'description' => $discount->description,
                            'type' => $discount->discount_type,
                            'value' => (float) $discount->discount_value,
                        ] : null,
                        'discountedPrice' => $applies
                            ? $discount->discountedPriceForSku($sku)
                            : (int) $sku->price,
                        'options' => $sku->options->map(fn ($option): array => [
                            'variantTypeId' => $option->variant_type_id,
                            'variantId' => $option->product_variant_id,
                            'typeName' => $option->variantType?->name,
                            'name' => $option->variant?->name,
                        ])->values()->all(),
                    ];
                })
                ->values()
                ->all();

            // Jangan kirim diskon produk secara global jika promo hanya berlaku pada ukuran tertentu.
            $hasSizeRestriction = $discount?->hasSizeRestrictionForProduct((int) $product->id) ?? false;

            return [
                'id' => $product->id,
                'name' => $product->name,
                'image' => $product->image_url,
                'price' => (int) round((float) $product->price),
                'discount' => $discount && ! $hasSizeRestriction ? [
                    'promotion_type' => $discount->promotion_type,
                    'type' => $discount->discount_type,
                    'value' => (float) $discount->discount_value,
                ] : null,
                'variantTypes' => $product->variantTypes
                    ->where('is_active', true)
                    ->map(function (ProductVariantType $type): array {
                        return [
                            'id' => $type->id,
                            'name' => $type->name,
                            'affectsPrice' => $type->affects_price,
                            'variants' => $type->variants
                                ->map(function (ProductVariant $variant): array {
                                    return [
                                        'id' => $variant->id,
                                        'name' => $variant->name,
                                        'price' => (int) $variant->price,
                                        'image' => $variant->image ? Storage::url($variant->image) : null,
                                    ];
                                })
                                ->values()
                                ->all(),
                        ];
                    })
                    ->filter(fn (array $type): bool => $type['variants'] !== [])
                    ->values()
                    ->all(),
                'skus' => $skus,
            ];
        });

        return response()->json($cartProducts->values());
    }

    public function detail(?Product $product = null): View
    {
        if (! $product || ! $product->exists) {
            $product = Product::where('is_active', true)
                ->with([
                    'category',
                    'currentDiscounts.sizeVariants',
                    'variantTypes.variants',
                    'skus.options.variantType',
                    'skus.options.variant',
                ])
                ->first();

            if (! $product) {
                abort(404);
            }
        } else {
            abort_unless($product->is_active, 404);

            $product->loadMissing([
                'category',
                'currentDiscounts.sizeVariants',
                'variantTypes.variants',
                'skus.options.variantType',
                'skus.options.variant',
            ]);
        }

        $nutritionFactSections = Product::nutritionFactSections();

        return view('detail', compact('nutritionFactSections', 'product'));
    }
}

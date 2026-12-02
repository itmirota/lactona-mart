<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductDiscount;
use App\Models\ProductVariant;
use App\Services\ActivityLogger;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductDiscountController extends Controller
{
    public function index(Request $request): View
    {
        $now = now();
        $filter = $request->query('status', 'all');
        $filters = ['all', 'active', 'upcoming', 'ended', 'inactive'];

        if (! in_array($filter, $filters, true)) {
            $filter = 'all';
        }

        $discounts = ProductDiscount::with([
            'products.skus.options.variantType',
            'products.skus.options.variant',
            'sizeVariants.variantType',
        ])
            ->when($filter === 'active', function ($query) use ($now): void {
                $query->where('is_active', true)->where('starts_at', '<=', $now)
                    ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
            })
            ->when($filter === 'upcoming', fn ($query) => $query->where('is_active', true)->where('starts_at', '>', $now))
            ->when($filter === 'ended', fn ($query) => $query->where('is_active', true)->whereNotNull('ends_at')->where('ends_at', '<', $now))
            ->when($filter === 'inactive', fn ($query) => $query->where('is_active', false))
            ->latest('starts_at')->paginate(10)->withQueryString();

        $totalCampaigns = ProductDiscount::count();
        $activeCampaigns = ProductDiscount::where('is_active', true)->where('starts_at', '<=', $now)
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', $now))->count();
        $upcomingCampaigns = ProductDiscount::where('is_active', true)->where('starts_at', '>', $now)->count();

        return view('admin.discounts.index', compact(
            'activeCampaigns', 'discounts', 'filter', 'totalCampaigns', 'upcomingCampaigns'
        ));
    }

    private function productOptions()
    {
        return Product::with([
            'variantTypes' => fn ($query) => $query->where('is_active', true),
            'variantTypes.variants' => fn ($query) => $query->where('is_active', true),
            'skus.options.variantType',
        ])->orderBy('name')->get();
    }

    public function create(): View
    {
        $discount = null;
        $products = $this->productOptions();

        return view('admin.discounts.create', compact('discount', 'products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedDiscount($request);
        $this->assertNoScheduleOverlap($validated, $request->boolean('is_active'));

        $productIds = $validated['product_ids'];
        $productSizes = $validated['product_sizes'];
        unset($validated['product_ids'], $validated['product_sizes']);

        DB::transaction(function () use ($validated, $productIds, $productSizes, $request): void {
            $discount = ProductDiscount::create($validated + ['is_active' => $request->boolean('is_active')]);
            $discount->products()->sync($productIds);
            $this->syncProductSizes($discount, $productSizes);

            ActivityLogger::log(
                'created',
                'Promo Diskon',
                "Menambahkan promo {$discount->promotion_name}",
                $discount,
                [
                    'promotion_name' => $discount->promotion_name,
                    'discount_type' => $discount->discount_type,
                    'discount_value' => $discount->discount_value,
                    'is_active' => $discount->is_active,
                    'product_ids' => $productIds,
                    'product_sizes' => $productSizes,
                ]
            );
        });

        return redirect()->route('admin.discounts.index')->with('success', 'Promo diskon berhasil ditambahkan.');
    }

    public function edit(ProductDiscount $discount): View
    {
        $discount->load(['products', 'sizeVariants']);
        $products = $this->productOptions();

        return view('admin.discounts.edit', compact('discount', 'products'));
    }

    public function update(Request $request, ProductDiscount $discount): RedirectResponse
    {
        $validated = $this->validatedDiscount($request);
        $this->assertNoScheduleOverlap($validated, $request->boolean('is_active'), $discount);

        $productIds = $validated['product_ids'];
        $productSizes = $validated['product_sizes'];
        unset($validated['product_ids'], $validated['product_sizes']);

        DB::transaction(function () use ($discount, $validated, $productIds, $productSizes, $request): void {
            $oldData = [
                'promotion_name' => $discount->promotion_name,
                'discount_type' => $discount->discount_type,
                'discount_value' => $discount->discount_value,
                'is_active' => $discount->is_active,
                'product_ids' => $discount->products()->pluck('products.id')->toArray(),
                'product_sizes' => $discount->sizeVariants()->get()->groupBy('pivot.product_id')
                    ->map(fn ($variants) => $variants->modelKeys())->all(),
            ];

            $discount->update($validated + ['is_active' => $request->boolean('is_active')]);
            $discount->products()->sync($productIds);
            $this->syncProductSizes($discount, $productSizes);

            ActivityLogger::log(
                'updated',
                'Promo Diskon',
                "Memperbarui promo {$discount->promotion_name}",
                $discount,
                [
                    'old' => $oldData,
                    'new' => [
                        'promotion_name' => $discount->promotion_name,
                        'discount_type' => $discount->discount_type,
                        'discount_value' => $discount->discount_value,
                        'is_active' => $discount->is_active,
                        'product_ids' => $productIds,
                        'product_sizes' => $productSizes,
                    ],
                ]
            );
        });

        return redirect()->route('admin.discounts.index')->with('success', 'Promo diskon berhasil diperbarui.');
    }

    private function syncProductSizes(ProductDiscount $discount, array $productSizes): void
    {
        $sync = [];

        foreach ($productSizes as $productId => $variantIds) {
            foreach ($variantIds as $variantId) {
                $sync[(int) $variantId] = ['product_id' => (int) $productId];
            }
        }

        $discount->sizeVariants()->sync($sync);
    }

    public function destroy(ProductDiscount $discount): RedirectResponse
    {
        ActivityLogger::log(
            'deleted',
            'Promo Diskon',
            "Menghapus promo {$discount->promotion_name}",
            $discount,
            [
                'promotion_name' => $discount->promotion_name,
                'discount_type' => $discount->discount_type,
                'discount_value' => $discount->discount_value,
            ]
        );

        $discount->delete();

        return redirect()->route('admin.discounts.index')->with('success', 'Promo diskon berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedDiscount(Request $request): array
    {
        $valueRules = $request->input('discount_type') === 'percentage'
            ? ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:100']
            : ['required', 'integer', 'min:1'];

        $validated = $request->validate([
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'product_sizes' => ['sometimes', 'array'],
            'product_sizes.*' => ['array'],
            'product_sizes.*.*' => ['required', 'integer', 'distinct', 'exists:product_variants,id'],
            'promotion_name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'discount_type' => ['required', 'in:percentage,fixed'],
            'discount_value' => $valueRules,
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $productIds = array_map('intval', $validated['product_ids']);
        $productSizes = [];

        foreach (($validated['product_sizes'] ?? []) as $productId => $variantIds) {
            $productId = (int) $productId;

            if (! in_array($productId, $productIds, true)) {
                throw ValidationException::withMessages([
                    'product_sizes' => 'Pilihan ukuran hanya boleh diisi untuk produk yang dipilih.',
                ]);
            }

            $variants = ProductVariant::with('variantType')
                ->whereIn('id', $variantIds)
                ->get();

            if ($variants->count() !== count(array_unique(array_map('intval', $variantIds)))) {
                throw ValidationException::withMessages(['product_sizes' => 'Terdapat pilihan ukuran yang tidak valid.']);
            }

            foreach ($variants as $variant) {
                $isSize = $variant->is_active
                    && $variant->variantType?->is_active
                    && mb_strtolower(trim((string) $variant->variantType?->name)) === 'ukuran';
                $belongsToProduct = (int) $variant->variantType?->product_id === $productId;

                if (! $isSize || ! $belongsToProduct) {
                    throw ValidationException::withMessages([
                        'product_sizes' => 'Pilihan ukuran tidak sesuai dengan produk yang dipilih.',
                    ]);
                }
            }

            if ($variants->isNotEmpty()) {
                $productSizes[$productId] = $variants->modelKeys();
            }
        }

        $products = Product::with(['skus.options.variantType'])
            ->whereKey($productIds)
            ->get();

        $eligiblePrices = [];

        foreach ($products as $product) {
            $selectedSizeIds = array_map('intval', $productSizes[$product->id] ?? []);

            $productEligiblePrices = $product->skus
                ->where('is_active', true)
                ->filter(function ($sku) use ($selectedSizeIds): bool {
                    if ($selectedSizeIds === []) {
                        return true;
                    }

                    return $sku->options->contains(function ($option) use ($selectedSizeIds): bool {
                        return mb_strtolower(trim((string) $option->variantType?->name)) === 'ukuran'
                            && in_array((int) $option->product_variant_id, $selectedSizeIds, true);
                    });
                })
                ->map(fn ($sku): int => (int) $sku->price)
                ->values()
                ->all();

            if ($productEligiblePrices === []) {
                throw ValidationException::withMessages([
                    'product_sizes' => "Produk {$product->name} tidak memiliki SKU aktif yang sesuai dengan pilihan ukuran promo.",
                ]);
            }

            array_push($eligiblePrices, ...$productEligiblePrices);
        }

        if ($validated['discount_type'] === 'fixed') {
            $minimumPrice = min($eligiblePrices);

            if ((int) $validated['discount_value'] > $minimumPrice) {
                throw ValidationException::withMessages([
                    'discount_value' => 'Potongan harga tidak boleh melebihi harga SKU termurah yang terkena promo (Rp '.number_format($minimumPrice, 0, ',', '.').').',
                ]);
            }
        }

        return [
            'product_ids' => $productIds,
            'product_sizes' => $productSizes,
            'promotion_name' => $validated['promotion_name'],
            'description' => $validated['description'] ?? null,
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'starts_at' => CarbonImmutable::parse($validated['starts_at']),
            'ends_at' => isset($validated['ends_at']) ? CarbonImmutable::parse($validated['ends_at']) : null,
        ];
    }

    /**
     * Promo aktif pada produk yang sama tetap tidak boleh memiliki jadwal bertumpuk,
     * sekalipun pilihan ukuran kedua promo berbeda.
     *
     * @param  array<string, mixed>  $validated
     */
    private function assertNoScheduleOverlap(array $validated, bool $isActive, ?ProductDiscount $ignore = null): void
    {
        if (! $isActive) {
            return;
        }

        $startsAt = CarbonImmutable::parse($validated['starts_at']);
        $endsAt = $validated['ends_at'];

        $overlapping = ProductDiscount::whereHas('products', function ($query) use ($validated): void {
            $query->whereIn('products.id', $validated['product_ids']);
        })
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', $startsAt))
            ->when($endsAt !== null, fn ($query) => $query->where('starts_at', '<=', $endsAt))
            ->when($ignore, fn ($query) => $query->where('id', '<>', $ignore->getKey()))
            ->exists();

        if ($overlapping) {
            throw ValidationException::withMessages([
                'schedule' => 'Jadwal promo bertumpuk dengan promo aktif lain pada salah satu produk yang dipilih. Pilih tanggal berbeda atau ubah produk yang dipilih.',
            ]);
        }
    }
}

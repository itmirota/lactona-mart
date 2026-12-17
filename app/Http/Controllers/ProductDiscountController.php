<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductDiscount;
use App\Models\ProductVariant;
use App\Models\Voucher;
use App\Models\CategoryProduct;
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
        $vouchers = Voucher::whereDoesntHave('discount')->orderByDesc('created_at')->get();
        $categories = CategoryProduct::orderBy('name')->get();

        return view('admin.discounts.create', compact('discount', 'products', 'vouchers', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedDiscount($request);
        $this->assertNoScheduleOverlap($validated, $request->boolean('is_active'));

        $productIds = $validated['product_ids'];
        $productSizes = $validated['product_sizes'];
        $categoryIds = $validated['category_ids'];
        unset($validated['product_ids'], $validated['product_sizes'], $validated['category_ids']);

        DB::transaction(function () use ($validated, $productIds, $productSizes, $categoryIds, $request): void {
            $discount = ProductDiscount::create($validated + ['is_active' => $request->boolean('is_active')]);
            $discount->products()->sync($productIds);
            $discount->categories()->sync($categoryIds);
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
        $discount->load(['products', 'sizeVariants', 'categories', 'voucher']);
        $products = $this->productOptions();
        $vouchers = Voucher::whereDoesntHave('discount')->orWhereHas('discount', fn ($q) => $q->whereKey($discount->id))->get();
        $categories = CategoryProduct::orderBy('name')->get();

        return view('admin.discounts.edit', compact('discount', 'products', 'vouchers', 'categories'));
    }

    public function update(Request $request, ProductDiscount $discount): RedirectResponse
    {
        $validated = $this->validatedDiscount($request, $discount);
        $this->assertNoScheduleOverlap($validated, $request->boolean('is_active'), $discount);

        $productIds = $validated['product_ids'];
        $productSizes = $validated['product_sizes'];
        $categoryIds = $validated['category_ids'];
        unset($validated['product_ids'], $validated['product_sizes'], $validated['category_ids']);

        DB::transaction(function () use ($discount, $validated, $productIds, $productSizes, $categoryIds, $request): void {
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
            $discount->categories()->sync($categoryIds);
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
        DB::transaction(function () use ($discount): void {
            // Kunci data promo agar pelepasan voucher dan penghapusan konsisten.
            $discount = ProductDiscount::query()
                ->lockForUpdate()
                ->findOrFail($discount->id);

            ActivityLogger::log(
                'deleted',
                'Promo Diskon',
                "Menghapus promo {$discount->promotion_name}",
                $discount,
                [
                    'promotion_name' => $discount->promotion_name,
                    'discount_type' => $discount->discount_type,
                    'discount_value' => $discount->discount_value,
                    'voucher_id' => $discount->voucher_id,
                ]
            );

            // Lepaskan voucher secara eksplisit agar dapat dihubungkan kembali
            // atau dihapus setelah promo dihapus (termasuk jika model memakai SoftDeletes).
            if ($discount->voucher_id !== null) {
                $discount->voucher_id = null;
                $discount->save();
            }

            $discount->delete();
        });

        return redirect()->route('admin.discounts.index')->with('success', 'Promo diskon berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedDiscount(Request $request, ?ProductDiscount $ignore = null): array
    {
        $valueRules = $request->input('discount_type') === 'percentage'
            ? ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:100']
            : ['required', 'integer', 'min:1'];

        $validated = $request->validate([
            'promotion_type' => ['required', 'in:product,voucher'],
            'voucher_id' => ['nullable', 'required_if:promotion_type,voucher', 'integer', 'exists:vouchers,id'],
            'max_discount' => ['nullable', 'integer', 'min:1'],
            'min_purchase' => ['nullable', 'integer', 'min:0'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['required', 'integer', 'distinct', 'exists:category_products,id'],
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

        $productIds = array_map('intval', $validated['product_ids'] ?? []);
        $categoryIds = array_map('intval', $validated['category_ids'] ?? []);

        if ($validated['promotion_type'] === 'product' && $productIds === []) {
            throw ValidationException::withMessages(['product_ids' => 'Pilih minimal satu produk untuk promo produk.']);
        }
        if ($validated['promotion_type'] === 'voucher' && $productIds === [] && $categoryIds === []) {
            throw ValidationException::withMessages(['product_ids' => 'Pilih minimal satu produk atau kategori untuk voucher.']);
        }

        if (! empty($validated['voucher_id'])) {
            $voucherQuery = Voucher::whereKey($validated['voucher_id'])
                ->where(function ($query) use ($ignore): void {
                    $query->whereDoesntHave('discount');
                    if ($ignore) {
                        $query->orWhereHas('discount', fn ($discountQuery) => $discountQuery->whereKey($ignore->id));
                    }
                });
            if (! $voucherQuery->exists()) {
                throw ValidationException::withMessages(['voucher_id' => 'Batch voucher sudah terhubung ke promo lain.']);
            }
        }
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

        if ($validated['discount_type'] === 'fixed' && $validated['promotion_type'] === 'product') {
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
            'category_ids' => $categoryIds,
            'promotion_name' => $validated['promotion_name'],
            'promotion_type' => $validated['promotion_type'],
            'voucher_id' => $validated['promotion_type'] === 'voucher' ? (int) $validated['voucher_id'] : null,
            'max_discount' => $validated['max_discount'] ?? null,
            'min_purchase' => (int) ($validated['min_purchase'] ?? 0),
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
        if (! $isActive || ($validated['promotion_type'] ?? 'product') === 'voucher') {
            return;
        }

        $startsAt = CarbonImmutable::parse($validated['starts_at']);
        $endsAt = $validated['ends_at'];

        $overlapping = ProductDiscount::where('promotion_type', 'product')
            ->whereHas('products', function ($query) use ($validated): void {
                $query->whereIn('products.id', $validated['product_ids']);
            })
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', $startsAt))
            ->when($endsAt !== null, fn ($query) => $query->where('starts_at', '<=', $endsAt))
            ->when($ignore, fn ($query) => $query->where('id', '<>', $ignore->getKey()))
            ->exists();

        if ($overlapping) {
            throw ValidationException::withMessages([
                'schedule' => 'Jadwal diskon produk bertumpuk dengan diskon produk otomatis lain pada salah satu produk yang dipilih. Promo voucher tidak membatasi pemilihan produk ini.',
            ]);
        }
    }
}

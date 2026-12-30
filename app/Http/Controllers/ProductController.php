<?php

namespace App\Http\Controllers;

use App\Models\CategoryProduct;
use App\Models\Product;
use App\Models\ProductSku;
use App\Models\ProductVariant;
// use App\Models\ProductSkuOption;
use App\Services\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    private function nutritionValidationRules(bool $enabled): array
    {
        if (! $enabled) {
            return [];
        }

        return [
            'nutrition_facts' => 'required|array',
            'nutrition_facts.serving_size' => 'required|string|max:100',
            'nutrition_facts.servings_per_package' => 'required|string|max:100',

            'nutrition_facts.columns' => 'sometimes|array',
            'nutrition_facts.columns.*.label' => 'required|string|max:100',

            'nutrition_facts.groups' => 'required|array|min:1',
            'nutrition_facts.groups.*.title' => 'required|string|max:100',
            'nutrition_facts.groups.*.use_serving' => 'sometimes|boolean',

            'nutrition_facts.groups.*.columns' => 'sometimes|array',
            'nutrition_facts.groups.*.columns.*.label' => 'required|string|max:100',

            'nutrition_facts.groups.*.items' => 'required|array|min:1',
            'nutrition_facts.groups.*.items.*.name' => 'required|string|max:100',
            'nutrition_facts.groups.*.items.*.unit' => 'nullable|string|max:30',
            'nutrition_facts.groups.*.items.*.value' => 'nullable|string|max:50',

            'nutrition_facts.groups.*.items.*.percentages' => 'sometimes|array',
            'nutrition_facts.groups.*.items.*.percentages.*' => 'nullable|string|max:50',
        ];
    }

    /**
     * Normalize per-group options while keeping legacy groups enabled by default.
     *
     * @param  array<string, mixed>  $nutritionFacts
     * @return array<string, mixed>
     */
    private function normalizeNutritionFacts(array $nutritionFacts): array
    {
        foreach ($nutritionFacts['groups'] as &$group) {
            $group['use_serving'] = in_array(
                $group['use_serving'] ?? true,
                [true, 1, '1'],
                true
            );
        }
        unset($group);

        $nutritionFacts['columns'] = $nutritionFacts['columns'] ?? [];

        return $nutritionFacts;
    }

    private function variantValidationRules(): array
    {
        return [
            'variant_types' => 'required|array|min:1',

            'variant_types.*.id' => 'nullable|integer',
            'variant_types.*.name' => 'required|string|max:100',
            'variant_types.*.is_active' => 'required|boolean',
            'variant_types.*.affects_price' => 'sometimes|boolean',

            'variant_types.*.variants' => 'sometimes|array',
            'variant_types.*.variants.*.id' => 'nullable|integer',

            'variant_types.*.variants.*.name' => 'required|string|max:100',
            'variant_types.*.variants.*.price' => 'nullable|numeric|min:0',
            'variant_types.*.variants.*.stock' => 'nullable|integer|min:0',
            'variant_types.*.variants.*.image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'variant_types.*.variants.*.is_active' => 'sometimes|boolean',
        ];
    }

    private function skuValidationRules(): array
    {
        return [
            'skus' => 'required|array|min:1',

            'skus.*.id' => 'nullable|integer',
            'skus.*.sku' => 'required|string|max:100|distinct',
            'skus.*.price' => 'required|integer|min:0',
            'skus.*.stock' => 'required|integer|min:0',
            'skus.*.weight_grams' => 'nullable|integer|min:1|max:10000000',
            'skus.*.is_active' => 'required|boolean',

            'skus.*.options' => 'sometimes|array',
            'skus.*.options.*.variant_type_index' => 'required|integer|min:0',
            'skus.*.options.*.variant_index' => 'required|integer|min:0',
        ];
    }

    /**
     * Pastikan hanya satu jenis varian yang menjadi penentu harga.
     *
     * @param  array<string, mixed>  $validated
     */
    private function validatePriceAffectingVariantType(array $validated): void
    {
        $priceTypes = collect($validated['variant_types'] ?? [])
            ->filter(fn (array $type): bool => (bool) ($type['is_active'] ?? false)
                && (bool) ($type['affects_price'] ?? false));

        if ($priceTypes->count() > 1) {
            throw ValidationException::withMessages([
                'variant_types' => 'Pilih hanya satu jenis varian sebagai penentu harga.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function validateEnabledVariantTypes(array $validated): void
    {
        foreach ($validated['variant_types'] ?? [] as $typeIndex => $type) {
            if (! (bool) ($type['is_active'] ?? false)) {
                continue;
            }

            $activeVariants = collect($type['variants'] ?? [])
                ->filter(fn (array $variant): bool => (bool) ($variant['is_active'] ?? false));

            if ($activeVariants->isEmpty()) {
                throw ValidationException::withMessages([
                    "variant_types.{$typeIndex}.variants" => "Tambahkan minimal satu pilihan aktif untuk varian {$type['name']} atau nonaktifkan jenis variannya.",
                ]);
            }
        }
    }

    private function discardEmptyVariantTypes(Request $request): void
    {
        $variantTypes = $request->input('variant_types');

        if (! is_array($variantTypes)) {
            return;
        }

        $request->merge([
            'variant_types' => array_filter(
                $variantTypes,
                static fn (mixed $type): bool => ! is_array($type)
                    || filled($type['name'] ?? null)
                    || ! empty($type['id'] ?? null)
                    || ! empty($type['variants'] ?? [])
            ),
        ]);
    }

    private function syncVariantTypes(
        Product $product,
        Request $request,
        array $variantTypes
    ): void {
        $savedTypeIds = [];

        foreach ($variantTypes as $typeIndex => $typeData) {
            $typeSortOrder = count($savedTypeIds);

            if (! empty($typeData['id'])) {
                $type = $product->variantTypes()
                    ->whereKey($typeData['id'])
                    ->firstOrFail();

                $type->update([
                    'name' => $typeData['name'],
                    'affects_price' => (bool) ($typeData['affects_price'] ?? false),
                    'is_active' => (bool) ($typeData['is_active'] ?? false),
                    'sort_order' => $typeSortOrder,
                ]);
            } else {
                $type = $product->variantTypes()->create([
                    'name' => $typeData['name'],
                    'affects_price' => (bool) ($typeData['affects_price'] ?? false),
                    'is_active' => (bool) ($typeData['is_active'] ?? false),
                    'sort_order' => $typeSortOrder,
                ]);
            }

            $savedTypeIds[] = $type->id;

            $savedVariantIds = [];

            foreach ($typeData['variants'] ?? [] as $variantIndex => $variantData) {
                // Cari pilihan varian lama atau buat yang baru.
                if (! empty($variantData['id'])) {
                    $variant = $type->variants()
                        ->whereKey($variantData['id'])
                        ->firstOrFail();
                } else {
                    $variant = new ProductVariant;
                }

                $imagePath = $variant->image;

                $imageFile = $request->file(
                    "variant_types.{$typeIndex}.variants.{$variantIndex}.image"
                );

                if ($imageFile) {
                    if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                        Storage::disk('public')->delete($imagePath);
                    }

                    $imagePath = $imageFile->store('product-variants', 'public');
                }

                $variant->fill([
                    'name' => $variantData['name'],
                    'price' => array_key_exists('price', $variantData)
                        ? $variantData['price']
                        : $variant->price,
                    'stock' => array_key_exists('stock', $variantData)
                        ? $variantData['stock']
                        : $variant->stock,
                    'image' => $imagePath,
                    'is_active' => (bool) ($variantData['is_active'] ?? $variant->is_active ?? false),
                    'sort_order' => $variantIndex,
                ]);

                $type->variants()->save($variant);

                $savedVariantIds[] = $variant->id;
            }

            $removedVariants = $type->variants()
                ->whereNotIn('id', $savedVariantIds)
                ->get();

            foreach ($removedVariants as $removedVariant) {
                if ($removedVariant->image && Storage::disk('public')->exists($removedVariant->image)) {
                    Storage::disk('public')->delete($removedVariant->image);
                }

                $removedVariant->delete();
            }
        }

        $removedTypes = $product->variantTypes()
            ->whereNotIn('id', $savedTypeIds)
            ->with('variants')
            ->get();

        foreach ($removedTypes as $removedType) {
            foreach ($removedType->variants as $variant) {
                if ($variant->image && Storage::disk('public')->exists($variant->image)) {
                    Storage::disk('public')->delete($variant->image);
                }
            }

            $removedType->delete();
        }
    }

    private function syncProductVariantsAndSkus(
        Product $product,
        Request $request,
        array $variantTypes,
        array $skuRows
    ): void {
        DB::transaction(function () use (
            $product,
            $request,
            $variantTypes,
            $skuRows
        ) {
            // Simpan kondisi SKU lama sebelum relasinya dihapus.
            $oldSkuSnapshots = $product->skus()
                ->with('options')
                ->get()
                ->mapWithKeys(function ($sku) {
                    return [
                        $sku->id => [
                            'sku' => $sku->sku,
                            'price' => $sku->price,
                            'stock' => $sku->stock,
                            'weight_grams' => $sku->weight_grams,
                            'is_active' => $sku->is_active,
                            'options' => $sku->options
                                ->map(fn ($option) => [
                                    'variant_type_id' => (int) $option->variant_type_id,
                                    'product_variant_id' => (int) $option->product_variant_id,
                                ])
                                ->sortBy('variant_type_id')
                                ->values()
                                ->all(),
                        ],
                    ];
                })
                ->all();

            // Hapus relasi pilihan SKU lama.
            $product->skus()
                ->get()
                ->each(function ($sku) {
                    $sku->options()->delete();
                });

            // Sinkronisasi jenis dan pilihan varian.
            $this->syncVariantTypes(
                $product,
                $request,
                $variantTypes
            );

            // Sinkronisasi SKU sekaligus mencatat perubahannya.
            $this->syncSkus(
                $product,
                $skuRows,
                $oldSkuSnapshots
            );
        });
    }

    private function syncSkus(
        Product $product,
        array $skuRows,
        array $oldSkuSnapshots = []
    ): void {
        $types = $product->variantTypes()
            ->with('variants')
            ->orderBy('sort_order')
            ->get()
            ->values();

        $activeTypeIndexes = $types
            ->filter(fn ($type): bool => (bool) $type->is_active)
            ->keys()
            ->map(fn ($index): int => (int) $index)
            ->all();

        $savedSkuIds = [];
        $combinationKeys = [];

        foreach ($skuRows as $skuIndex => $skuData) {
            $skuCode = strtoupper(trim($skuData['sku']));

            $duplicateSku = ProductSku::query()
                ->whereRaw('UPPER(TRIM(sku)) = ?', [$skuCode])
                ->when(
                    ! empty($skuData['id']),
                    fn ($query) => $query->where('id', '!=', $skuData['id'])
                )
                ->exists();

            if ($duplicateSku) {
                throw ValidationException::withMessages([
                    "skus.{$skuIndex}.sku" => "SKU {$skuCode} sudah digunakan.",
                ]);
            }

            $options = $skuData['options'] ?? [];
            $selectedTypeIndexes = [];
            $selectedVariantIds = [];
            $newOptions = [];
            $inferredWeights = [];

            foreach ($options as $option) {
                $typeIndex = (int) ($option['variant_type_index'] ?? -1);
                $variantIndex = (int) ($option['variant_index'] ?? -1);

                if (
                    ! isset($types[$typeIndex])
                    || ! isset($types[$typeIndex]->variants[$variantIndex])
                    || ! $types[$typeIndex]->is_active
                    || ! $types[$typeIndex]->variants[$variantIndex]->is_active
                    || in_array($typeIndex, $selectedTypeIndexes, true)
                ) {
                    throw ValidationException::withMessages([
                        "skus.{$skuIndex}.options" => 'Pilihan varian SKU tidak valid.',
                    ]);
                }

                $selectedTypeIndexes[] = $typeIndex;

                $type = $types[$typeIndex];
                $variant = $type->variants[$variantIndex];

                $inferredWeight = $this->parseVariantWeightGrams(
                    (string) $type->name,
                    (string) $variant->name
                );

                if ($inferredWeight !== null) {
                    $inferredWeights[] = $inferredWeight;
                }

                $selectedVariantIds[] = (int) $variant->id;

                $newOptions[] = [
                    'variant_type_id' => (int) $type->id,
                    'product_variant_id' => (int) $variant->id,
                ];
            }

            if (count($selectedTypeIndexes) !== count($activeTypeIndexes)
                || array_diff($activeTypeIndexes, $selectedTypeIndexes) !== []) {
                throw ValidationException::withMessages([
                    "skus.{$skuIndex}.options" => 'Setiap SKU harus memiliki satu pilihan dari setiap jenis varian yang aktif.',
                ]);
            }

            // Validasi kombinasi varian tidak boleh sama.
            sort($selectedVariantIds);

            $combinationKey = implode('-', $selectedVariantIds);

            if (isset($combinationKeys[$combinationKey])) {
                throw ValidationException::withMessages([
                    "skus.{$skuIndex}.options" => 'Kombinasi varian ini sudah digunakan oleh SKU lain.',
                ]);
            }

            $combinationKeys[$combinationKey] = true;

            usort(
                $newOptions,
                fn ($a, $b) => $a['variant_type_id'] <=> $b['variant_type_id']
            );

            // Ambil SKU lama atau buat SKU baru.
            $isNew = empty($skuData['id']);

            if (! $isNew) {
                $sku = $product->skus()
                    ->whereKey($skuData['id'])
                    ->firstOrFail();
            } else {
                $sku = new ProductSku;
                $sku->product_id = $product->id;
            }

            $oldData = $isNew
                ? null
                : ($oldSkuSnapshots[$sku->id] ?? null);

            $inferredWeights = array_values(array_unique($inferredWeights));
            $submittedWeight = $skuData['weight_grams'] ?? null;
            $weightGrams = filled($submittedWeight)
                ? (int) $submittedWeight
                : (count($inferredWeights) === 1
                    ? $inferredWeights[0]
                    : ($isNew ? $product->weight_grams : null));

            $newData = [
                'sku' => $skuCode,
                'price' => (int) $skuData['price'],
                'stock' => (int) $skuData['stock'],
                'weight_grams' => $weightGrams,
                'is_active' => (bool) $skuData['is_active'],
                'options' => $newOptions,
            ];

            $sku->fill([
                'sku' => $newData['sku'],
                'price' => $newData['price'],
                'stock' => $newData['stock'],
                'weight_grams' => $newData['weight_grams'],
                'is_active' => $newData['is_active'],
                'sort_order' => $skuIndex,
            ]);

            $sku->save();

            // Simpan pilihan varian terbaru.
            $sku->options()->delete();

            foreach ($newOptions as $option) {
                $sku->options()->create($option);
            }

            $savedSkuIds[] = $sku->id;

            // Bandingkan hanya SKU yang memang sudah ada sebelumnya.
            if ($oldData !== null) {
                $oldComparable = [
                    'sku' => $oldData['sku'],
                    'price' => (int) $oldData['price'],
                    'stock' => (int) $oldData['stock'],
                    'weight_grams' => $oldData['weight_grams'] === null
                        ? null
                        : (int) $oldData['weight_grams'],
                    'is_active' => (bool) $oldData['is_active'],
                ];

                $newComparable = [
                    'sku' => $newData['sku'],
                    'price' => $newData['price'],
                    'stock' => $newData['stock'],
                    'weight_grams' => $newData['weight_grams'],
                    'is_active' => $newData['is_active'],
                ];

                $changes = [];

                foreach ($newComparable as $field => $value) {
                    if ($oldComparable[$field] !== $value) {
                        $changes[$field] = [
                            'before' => $oldComparable[$field],
                            'after' => $value,
                        ];
                    }
                }

                if ($oldData['options'] !== $newOptions) {
                    $changes['options'] = [
                        'before' => $oldData['options'],
                        'after' => $newOptions,
                    ];
                }
            }
        }

        // Temukan SKU yang sudah tidak dikirim dari form.
        $obsoleteSkus = $product->skus()
            ->whereNotIn('id', $savedSkuIds)
            ->get();

        foreach ($obsoleteSkus as $obsoleteSku) {
            $oldData = $oldSkuSnapshots[$obsoleteSku->id] ?? [
                'sku' => $obsoleteSku->sku,
                'price' => $obsoleteSku->price,
                'stock' => $obsoleteSku->stock,
                'weight_grams' => $obsoleteSku->weight_grams,
                'is_active' => $obsoleteSku->is_active,
                'options' => [],
            ];

            $obsoleteSku->delete();
        }

        // Perbarui kolom harga dan stok legacy pada produk.
        $minimumPrice = $product->skus()->min('price') ?? 0;

        $totalStock = $product->skus()
            ->where('is_active', true)
            ->sum('stock');

        $product->update([
            'price' => $minimumPrice,
            'stock' => $totalStock,
        ]);
    }

    private function parseVariantWeightGrams(string $typeName, string $variantName): ?int
    {
        $normalizedName = mb_strtolower(trim(str_replace(',', '.', $variantName)));

        if (preg_match('/^(\d+(?:\.\d+)?)\s*(kg|kilograms?|g|gr|grams?)$/u', $normalizedName, $matches)) {
            $amount = (float) $matches[1];
            $grams = str_starts_with($matches[2], 'k') ? $amount * 1000 : $amount;

            return $grams >= 1 ? (int) round($grams) : null;
        }

        if (preg_match('/\b(berat|weight)\b/u', mb_strtolower($typeName))
            && preg_match('/^\d+$/u', $normalizedName)) {
            return (int) $normalizedName > 0 ? (int) $normalizedName : null;
        }

        return null;
    }

    private function normalizeSkuInputs(Request $request): void
    {
        $skus = $request->input('skus', []);

        foreach ($skus as $index => $sku) {
            if (isset($sku['sku'])) {
                $skus[$index]['sku'] = strtoupper(trim($sku['sku']));
            }
        }

        $request->merge([
            'skus' => $skus,
        ]);
    }

    public function search(Request $request)
    {
        $request->validate([
            'q' => 'nullable|string|max:100',
        ]);

        $keyword = trim($request->query('q', ''));

        if ($keyword === '') {
            return response()->json([]);
        }

        $products = Product::with('category:id,name')
            ->where(function ($query) use ($keyword) {
                $query->where('name', 'like', "%{$keyword}%")
                    ->orWhereHas('category', function ($categoryQuery) use ($keyword) {
                        $categoryQuery->where('name', 'like', "%{$keyword}%");
                    });
            })
            ->orderBy('name')
            ->limit(8)
            ->get();

        return response()->json(
            $products->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'category' => $product->category?->name ?? 'Tanpa Kategori',
                    'price' => number_format($product->price, 0, ',', '.'),
                    'url' => route('admin.products.edit', $product->id),
                ];
            })
        );
    }

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'category_id' => ['nullable', 'integer', 'exists:category_product,id'],
            'status' => ['nullable', 'in:all,active,inactive'],
            'stock' => ['nullable', 'in:all,safe,low,empty'],
            'variant' => ['nullable', 'in:all,with,without'],
            'sort' => ['nullable', 'in:newest,oldest,name_asc,name_desc,price_asc,price_desc,stock_asc,stock_desc'],
            'per_page' => ['nullable', 'integer', 'in:10,15,25,50'],
            'view' => ['nullable', 'in:table,grid'],
        ]);

        $filters = [
            'search' => trim($validated['search'] ?? ''),
            'category_id' => $validated['category_id'] ?? '',
            'status' => $validated['status'] ?? 'all',
            'stock' => $validated['stock'] ?? 'all',
            'variant' => $validated['variant'] ?? 'all',
            'sort' => $validated['sort'] ?? 'newest',
            'per_page' => (int) ($validated['per_page'] ?? 15),
            'view' => $validated['view'] ?? 'table',
        ];

        $lowStockThreshold = max(0, (int) config('admin.low_stock_threshold', 10));

        // Agregasikan reservasi per SKU terlebih dahulu agar stok fisik
        // tidak terhitung berulang ketika SKU mempunyai beberapa reservasi.
        $reservedBySku = DB::table('order_sku_reservations')
            ->where('status', 'reserved')
            ->select('product_sku_id')
            ->selectRaw('SUM(quantity) AS reserved_quantity')
            ->groupBy('product_sku_id');

        // Satu baris statistik per produk, termasuk produk tanpa SKU aktif.
        $inventory = DB::table('product_skus')
            ->leftJoinSub($reservedBySku, 'reservations', function ($join) {
                $join->on('reservations.product_sku_id', '=', 'product_skus.id');
            })
            ->select('product_skus.product_id')
            ->selectRaw('COUNT(*) AS total_skus')
            ->selectRaw('SUM(CASE WHEN product_skus.is_active THEN 1 ELSE 0 END) AS active_skus')
            ->selectRaw('SUM(CASE WHEN product_skus.is_active THEN COALESCE(product_skus.stock, 0) ELSE 0 END) AS physical_stock')
            ->selectRaw('SUM(CASE WHEN product_skus.is_active THEN COALESCE(reservations.reserved_quantity, 0) ELSE 0 END) AS reserved_stock')
            ->selectRaw('MIN(CASE WHEN product_skus.is_active THEN product_skus.price END) AS min_active_price')
            ->selectRaw('MAX(CASE WHEN product_skus.is_active THEN product_skus.price END) AS max_active_price')
            ->groupBy('product_skus.product_id');

        $baseQuery = Product::query()
            ->leftJoinSub($inventory, 'inventory', function ($join) {
                $join->on('inventory.product_id', '=', 'products.id');
            });

        // Pertahankan definisi stok tersedia dari halaman sebelumnya:
        // max(0, total stok fisik SKU aktif - total reservasi SKU aktif).
        $stockDifference = 'COALESCE(inventory.physical_stock, 0) - COALESCE(inventory.reserved_stock, 0)';
        $availableSql = "(CASE WHEN ($stockDifference) > 0 THEN ($stockDifference) ELSE 0 END)";

        // Statistik global, tidak terpengaruh filter maupun pagination.
        $summary = (clone $baseQuery)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COALESCE(SUM(CASE WHEN products.is_active THEN 1 ELSE 0 END), 0) AS active')
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN $availableSql > 0 AND $availableSql <= ? THEN 1 ELSE 0 END), 0) AS low",
                [$lowStockThreshold]
            )
            ->selectRaw("COALESCE(SUM(CASE WHEN $availableSql = 0 THEN 1 ELSE 0 END), 0) AS empty_stock")
            ->toBase()
            ->first();

        $totalProducts = (int) $summary->total;
        $activeProducts = (int) $summary->active;
        $inactiveProducts = $totalProducts - $activeProducts;
        $lowStockProducts = (int) $summary->low;
        $outOfStockProducts = (int) $summary->empty_stock;

        $categories = CategoryProduct::orderBy('name')->get(['id', 'name']);

        // Daftar produk: ambil relasi sekaligus agar tidak terjadi N+1.
        $query = (clone $baseQuery)
            ->select('products.*')
            ->selectRaw('COALESCE(inventory.physical_stock, 0) AS physical_stock')
            ->selectRaw('COALESCE(inventory.reserved_stock, 0) AS reserved_stock')
            ->selectRaw("$availableSql AS available_stock")
            ->selectRaw('COALESCE(inventory.total_skus, 0) AS total_skus')
            ->selectRaw('COALESCE(inventory.active_skus, 0) AS active_skus')
            ->selectRaw('inventory.min_active_price AS min_active_price, inventory.max_active_price AS max_active_price')
            ->with(['category', 'currentDiscounts', 'variantTypes.variants'])
            ->withCount('images');

        $search = $filters['search'];

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('products.name', 'like', "%{$search}%")
                    ->orWhere('products.description', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($categoryQuery) use ($search) {
                        $categoryQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('skus', function ($skuQuery) use ($search) {
                        $skuQuery->where('sku', 'like', "%{$search}%");
                    });
            });
        }

        if ($filters['category_id'] !== '') {
            $query->where('products.category_id', $filters['category_id']);
        }

        if ($filters['status'] === 'active') {
            $query->where('products.is_active', true);
        } elseif ($filters['status'] === 'inactive') {
            $query->where('products.is_active', false);
        }

        if ($filters['stock'] === 'safe') {
            $query->whereRaw("$availableSql > ?", [$lowStockThreshold]);
        } elseif ($filters['stock'] === 'low') {
            $query->whereRaw("$availableSql > 0 AND $availableSql <= ?", [$lowStockThreshold]);
        } elseif ($filters['stock'] === 'empty') {
            $query->whereRaw("$availableSql = 0");
        }

        // Definisi varian aktif sama dengan Blade yang lama.
        $activeVariantTypes = function ($typeQuery) {
            $typeQuery->where('is_active', true)
                ->whereHas('variants', fn ($variantQuery) => $variantQuery->where('is_active', true));
        };

        if ($filters['variant'] === 'with') {
            $query->whereHas('variantTypes', $activeVariantTypes);
        } elseif ($filters['variant'] === 'without') {
            $query->whereDoesntHave('variantTypes', $activeVariantTypes);
        }

        // Nilai sort telah dibatasi lewat validasi; tidak ada nama kolom
        // mentah yang diambil dari input pengguna.
        switch ($filters['sort']) {
            case 'oldest':
                $query->orderBy('products.created_at');
                break;
            case 'name_asc':
                $query->orderBy('products.name');
                break;
            case 'name_desc':
                $query->orderByDesc('products.name');
                break;
            case 'price_asc':
            case 'price_desc':
                // Produk tanpa SKU aktif selalu berada di bagian akhir.
                $query->orderByRaw('CASE WHEN inventory.min_active_price IS NULL THEN 1 ELSE 0 END')
                    ->orderBy('inventory.min_active_price', $filters['sort'] === 'price_asc' ? 'asc' : 'desc');
                break;
            case 'stock_asc':
                $query->orderByRaw("$availableSql ASC");
                break;
            case 'stock_desc':
                $query->orderByRaw("$availableSql DESC");
                break;
            default:
                $query->orderByDesc('products.created_at');
                break;
        }

        $products = $query
            ->orderByDesc('products.id')
            ->paginate($filters['per_page'])
            ->appends($filters);

        return view('admin.products.index', compact(
            'products',
            'categories',
            'filters',
            'lowStockThreshold',
            'totalProducts',
            'activeProducts',
            'inactiveProducts',
            'lowStockProducts',
            'outOfStockProducts'
        ));
    }

    public function create(): View
    {
        $categories = CategoryProduct::orderBy('name')->get();
        $variantOptionSuggestions = $this->variantOptionSuggestions();

        return view('admin.products.create', compact('categories', 'variantOptionSuggestions'));
    }

    public function storeVariantOptionSuggestion(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:taste,size'],
            'name' => ['required', 'string', 'max:100'],
        ]);

        $name = trim($validated['name']);
        $normalizedName = mb_strtolower($name);

        if ($normalizedName === '') {
            throw ValidationException::withMessages([
                'name' => 'Nama opsi tidak boleh kosong.',
            ]);
        }

        DB::table('product_variant_option_suggestions')->insertOrIgnore([
            'type' => $validated['type'],
            'name' => $name,
            'normalized_name' => $normalizedName,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $savedName = DB::table('product_variant_option_suggestions')
            ->where('type', $validated['type'])
            ->where('normalized_name', $normalizedName)
            ->value('name');

        return response()->json([
            'type' => $validated['type'],
            'name' => $savedName ?? $name,
        ]);
    }

    /**
     * @return array{taste: list<string>, size: list<string>}
     */
    private function variantOptionSuggestions(): array
    {
        $suggestions = [
            'taste' => [],
            'size' => [],
        ];

        foreach (DB::table('product_variant_option_suggestions')->get(['type', 'name']) as $option) {
            if (isset($suggestions[$option->type])) {
                $suggestions[$option->type][] = trim((string) $option->name);
            }
        }

        $options = ProductVariant::query()
            ->join('product_variant_types as variant_types', 'product_variants.variant_type_id', '=', 'variant_types.id')
            ->whereRaw('LOWER(TRIM(variant_types.name)) IN (?, ?, ?, ?, ?, ?)', [
                'rasa',
                'ukuran',
                'gramasi',
                'berat',
                'size',
                'weight',
            ])
            ->whereNotNull('product_variants.name')
            ->selectRaw('LOWER(TRIM(variant_types.name)) as type_name, TRIM(product_variants.name) as option_name')
            ->distinct()
            ->orderBy('option_name')
            ->get();

        foreach ($options as $option) {
            $preset = $option->type_name === 'rasa' ? 'taste' : 'size';
            $name = trim((string) $option->option_name);

            if ($name !== '') {
                $suggestions[$preset][] = $name;
            }
        }

        foreach ($suggestions as $preset => $names) {
            $suggestions[$preset] = collect($names)
                ->unique(fn (string $name): string => mb_strtolower($name))
                ->sortBy(fn (string $name): string => mb_strtolower($name))
                ->values()
                ->all();
        }

        return $suggestions;
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $nutritionEnabled = $request->boolean('nutrition_facts_enabled');

        $this->discardEmptyVariantTypes($request);
        $this->normalizeSkuInputs($request);

        $validated = $request->validate(array_merge(
            [
                'category_id' => 'required|exists:category_product,id',
                'name' => 'required|string|max:255',
                'is_active' => 'required|boolean',
                'stock' => 'nullable|integer|min:0',
                'description' => 'nullable|string',
                'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
                'gallery_images' => 'nullable|array',
                'gallery_images.*' => 'image|mimes:jpeg,png,jpg,webp|max:2048',
                'primary_image' => 'nullable|string|regex:/^new:\d+$/',
            ],
            $this->nutritionValidationRules($nutritionEnabled),
            $this->variantValidationRules(),
            $this->skuValidationRules()
        ));

        $this->validateEnabledVariantTypes($validated);
        $this->validatePriceAffectingVariantType($validated);

        if ($nutritionEnabled) {
            $validated['nutrition_facts'] = $this->normalizeNutritionFacts(
                $validated['nutrition_facts']
            );
        }

        $imagePath = null;
        $storedGalleryImages = [];

        if ($request->hasFile('gallery_images')) {
            $uploadedImages = $request->file('gallery_images');

            // Tentukan gambar utama berdasarkan pilihan di form.
            $primaryIndex = 0;

            if (preg_match('/^new:(\d+)$/', $request->input('primary_image', ''), $matches)) {
                $primaryIndex = (int) $matches[1];
            }

            // Jika indeks pilihan tidak tersedia, gunakan gambar pertama.
            if (! isset($uploadedImages[$primaryIndex])) {
                $primaryIndex = array_key_first($uploadedImages);
            }

            foreach ($uploadedImages as $index => $imageFile) {
                $path = $imageFile->store('products/gallery', 'public');

                if ($index === $primaryIndex) {
                    $imagePath = $path;
                } else {
                    $storedGalleryImages[] = [
                        'image' => $path,
                        'sort_order' => count($storedGalleryImages),
                    ];
                }
            }
        } elseif ($request->hasFile('image')) {
            // Kompatibilitas sementara dengan input gambar utama lama.
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $product = Product::create([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'price' => 0,
            'is_active' => (bool) $validated['is_active'],
            'description' => $validated['description'] ?? null,
            'image' => $imagePath,
            'stock' => 0,

            'nutrition_facts' => $nutritionEnabled
                ? $validated['nutrition_facts']
                : null,
        ]);

        foreach ($storedGalleryImages as $galleryImage) {
            $product->images()->create($galleryImage);
        }

        $this->syncProductVariantsAndSkus(
            $product,
            $request,
            $validated['variant_types'],
            $validated['skus']
        );

        ActivityLogger::log(
            'created',
            'Produk',
            "Menambahkan produk {$product->name}",
            $product,
            [
                'name' => $product->name,
                'price' => $product->price,
                'stock' => $product->stock,
                'is_active' => $product->is_active,
            ]
        );

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Produk berhasil ditambahkan!');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Product $product): View
    {
        $categories = CategoryProduct::orderBy('name')->get();
        $variantOptionSuggestions = $this->variantOptionSuggestions();

        $product->load([
            'variantTypes.variants',
            'skus.options.variantType',
            'skus.options.variant',
            'images',
        ]);

        return view('admin.products.edit', compact('product', 'categories', 'variantOptionSuggestions'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $nutritionEnabled = $request->boolean('nutrition_facts_enabled');
        $this->discardEmptyVariantTypes($request);

        $validated = $request->validate(array_merge(
            [
                'category_id' => 'required|exists:category_product,id',
                'name' => 'required|string|max:255',
                'is_active' => 'required|boolean',
                'stock' => 'nullable|integer|min:0',
                'description' => 'nullable|string',
                'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
                'gallery_images' => 'nullable|array',
                'gallery_images.*' => 'image|mimes:jpeg,png,jpg,webp|max:2048',
                'remove_gallery_images' => 'sometimes|array',
                'remove_gallery_images.*' => 'integer',
                'primary_image' => ['nullable', 'string', 'regex:/^(current|gallery:\d+|new:\d+)$/'],
            ],
            $this->nutritionValidationRules($nutritionEnabled),
            $this->variantValidationRules(),
            $this->skuValidationRules()
        ));

        $this->validateEnabledVariantTypes($validated);
        $this->validatePriceAffectingVariantType($validated);

        if ($nutritionEnabled) {
            $validated['nutrition_facts'] = $this->normalizeNutritionFacts(
                $validated['nutrition_facts']
            );
        }

        $oldData = $product->only([
            'name',
            'category_id',
            'price',
            'stock',
            'is_active',
        ]);
        $oldMainImage = $product->image;
        $imagePath = $oldMainImage;

        $primaryChoice = $request->input('primary_image', 'current');
        $uploadedImages = $request->file('gallery_images', []);

        $removeCurrentImage = $request->boolean('remove_current_image');
        $removeGalleryIds = $request->input('remove_gallery_images', []);

        $removedGalleryImages = $product->images()
            ->whereIn('id', $removeGalleryIds)
            ->get();

        $selectedGalleryImage = null;

        if (preg_match('/^gallery:(\d+)$/', $primaryChoice, $matches)) {
            $selectedGalleryImage = $product->images()
                ->whereKey((int) $matches[1])
                ->firstOrFail();

            $imagePath = $selectedGalleryImage->image;
        } elseif (preg_match('/^new:(\d+)$/', $primaryChoice, $matches)) {
            $primaryIndex = (int) $matches[1];

            if (! isset($uploadedImages[$primaryIndex])) {
                throw ValidationException::withMessages([
                    'primary_image' => 'Gambar utama yang dipilih tidak ditemukan.',
                ]);
            }

            $imagePath = $uploadedImages[$primaryIndex]
                ->store('products/gallery', 'public');
        } elseif ($request->hasFile('image')) {
            $imagePath = $request->file('image')
                ->store('products', 'public');
        } elseif ($removeCurrentImage && $primaryChoice === 'current') {
            $imagePath = null;
        }

        $oldData = $product->only([
            'name',
            'category_id',
            'price',
            'stock',
            'is_active',
        ]);

        // Simpan perubahan data produk.
        $product->update([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'is_active' => (bool) $validated['is_active'],
            'description' => $validated['description'] ?? null,
            'image' => $imagePath,

            'nutrition_facts' => $nutritionEnabled
                ? $validated['nutrition_facts']
                : null,
        ]);

        if ($selectedGalleryImage) {
            $selectedGalleryImage->delete();

            if ($oldMainImage && ! $removeCurrentImage) {
                $product->images()->create([
                    'image' => $oldMainImage,
                    'sort_order' => (int) $product->images()->max('sort_order') + 1,
                ]);
            }
        } elseif (
            str_starts_with($primaryChoice, 'new:')
            || $request->hasFile('image')
        ) {
            if ($oldMainImage && ! $removeCurrentImage) {
                $product->images()->create([
                    'image' => $oldMainImage,
                    'sort_order' => (int) $product->images()->max('sort_order') + 1,
                ]);
            }
        }

        if ($request->hasFile('gallery_images')) {
            foreach ($uploadedImages as $index => $imageFile) {
                $isPrimaryImage = (
                    preg_match('/^new:(\d+)$/', $primaryChoice, $matches)
                    && $index === (int) $matches[1]
                );

                if ($isPrimaryImage) {
                    continue;
                }

                $path = $imageFile->store('products/gallery', 'public');

                $product->images()->create([
                    'image' => $path,
                    'sort_order' => (int) $product->images()->max('sort_order') + 1,
                ]);
            }
        }

        foreach ($removedGalleryImages as $galleryImage) {
            if (
                $selectedGalleryImage
                && $galleryImage->id === $selectedGalleryImage->id
            ) {
                continue;
            }

            if (
                $galleryImage->image
                && Storage::disk('public')->exists($galleryImage->image)
            ) {
                Storage::disk('public')->delete($galleryImage->image);
            }

            $galleryImage->delete();
        }

        if (
            $removeCurrentImage
            && $oldMainImage
            && $oldMainImage !== $imagePath
            && ! $product->images()->where('image', $oldMainImage)->exists()
            && Storage::disk('public')->exists($oldMainImage)
        ) {
            Storage::disk('public')->delete($oldMainImage);
        }

        if ($request->boolean('variant_types_present')) {
            $this->syncVariantTypes(
                $product,
                $request,
                $validated['variant_types'] ?? []
            );
        }

        $this->syncProductVariantsAndSkus(
            $product,
            $request,
            $validated['variant_types'],
            $validated['skus']
        );

        $oldPrice = (float) ($oldData['price'] ?? 0);
        $newPrice = (float) $product->price;

        $priceChanged = $oldPrice !== $newPrice;

        $formattedOldPrice = 'Rp'.number_format($oldPrice, 0, ',', '.');
        $formattedNewPrice = 'Rp'.number_format($newPrice, 0, ',', '.');

        if ($priceChanged) {
            $difference = $newPrice - $oldPrice;

            $formattedDifference = 'Rp'.number_format(
                abs($difference),
                0,
                ',',
                '.'
            );

            $description = $difference > 0
                ? "Menaikkan harga produk {$product->name} dari {$formattedOldPrice} menjadi {$formattedNewPrice} (naik {$formattedDifference})"
                : "Menurunkan harga produk {$product->name} dari {$formattedOldPrice} menjadi {$formattedNewPrice} (turun {$formattedDifference})";
        } else {
            $description = "Memperbarui produk {$product->name}";
        }

        $activityData = [
            'old' => $oldData,
            'new' => $product->only([
                'name',
                'category_id',
                'price',
                'stock',
                'is_active',
            ]),
            'price_change' => $priceChanged ? [
                'before' => $oldPrice,
                'after' => $newPrice,
                'difference' => $newPrice - $oldPrice,
            ] : null,
        ];

        // Resolve dynamically so a missing optional service does not cause a
        // class-resolution error, while retaining activity logging when present.
        if (class_exists('App\\Services\\ActivityLogger')) {
            app('App\\Services\\ActivityLogger')->log(
                'updated',
                'Produk',
                $description,
                $product,
                $activityData
            );
        } else {
            logger()->info($description, $activityData);
        }

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Produk berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product): RedirectResponse
    {
        if ($product->image && Storage::disk('public')->exists($product->image)) {
            Storage::disk('public')->delete($product->image);
        }

        $product->load([
            'variantTypes.variants',
            'images',
        ]);

        foreach ($product->variantTypes as $type) {
            foreach ($type->variants as $variant) {
                if ($variant->image && Storage::disk('public')->exists($variant->image)) {
                    Storage::disk('public')->delete($variant->image);
                }
            }
        }

        foreach ($product->images as $galleryImage) {
            if (
                $galleryImage->image &&
                Storage::disk('public')->exists($galleryImage->image)
            ) {
                Storage::disk('public')->delete($galleryImage->image);
            }
        }

        ActivityLogger::log(
            'deleted',
            'Produk',
            "Menghapus produk {$product->name}",
            $product,
            [
                'name' => $product->name,
                'category_id' => $product->category_id,
                'price' => $product->price,
                'stock' => $product->stock,
                'is_active' => $product->is_active,
            ]
        );

        $product->delete();

        return redirect()
            ->route('admin.products.index')
            ->with('success', 'Produk berhasil dihapus!');
    }
}

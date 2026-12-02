@php
    $existingVariantTypes = isset($product)
        ? $product->variantTypes->map(function ($type) {
            $normalizedName = mb_strtolower(trim($type->name));
            $preset = match ($normalizedName) {
                'rasa' => 'taste',
                'ukuran', 'gramasi', 'berat', 'size', 'weight' => 'size',
                default => null,
            };

            return [
                'id' => $type->id,
                'name' => $preset === 'taste' ? 'Rasa' : ($preset === 'size' ? 'Ukuran' : $type->name),
                'preset' => $preset,
                'affects_price' => (bool) $type->affects_price,
                'is_active' => (bool) $type->is_active,
                'variants' => $type->variants->map(function ($variant) {
                    return [
                        'id' => $variant->id,
                        'name' => $variant->name,
                        'image' => $variant->image,
                        'is_active' => (bool) $variant->is_active,
                    ];
                })->all(),
            ];
        })->all()
        : [];

    $matchedPresets = [];
    $existingVariantTypes = collect($existingVariantTypes)->map(function ($type) use (&$matchedPresets) {
        if ($type['preset'] && ! isset($matchedPresets[$type['preset']])) {
            $matchedPresets[$type['preset']] = true;

            return $type;
        }

        if ($type['preset']) {
            $type['preset'] = null;
        }

        return $type;
    });

    $presetVariantTypes = collect([
        [
            'preset' => 'taste',
            'name' => 'Rasa',
        ],
        [
            'preset' => 'size',
            'name' => 'Ukuran',
        ],
    ])->map(function ($preset) use ($existingVariantTypes) {
        return $existingVariantTypes->firstWhere('preset', $preset['preset']) ?? [
            'id' => null,
            'preset' => $preset['preset'],
            'name' => $preset['name'],
            'affects_price' => false,
            'is_active' => false,
            'variants' => [],
        ];
    });

    $initialVariantTypes = $presetVariantTypes
        ->concat($existingVariantTypes->whereNull('preset')->values())
        ->values()
        ->all();

    $initialVariantTypes = old('variant_types', $initialVariantTypes);

    $existingSkus = isset($product)
        ? $product->skus->map(function ($sku) use ($initialVariantTypes) {
            $options = $sku->options->map(function ($option) use ($initialVariantTypes) {
                $typeIndex = collect($initialVariantTypes)->search(
                    fn ($type) => (int) ($type['id'] ?? 0) === (int) $option->variant_type_id
                );

                $variantIndex = $typeIndex === false
                    ? false
                    : collect($initialVariantTypes[$typeIndex]['variants'] ?? [])->search(
                        fn ($variant) => (int) ($variant['id'] ?? 0) === (int) $option->product_variant_id
                    );

                if ($typeIndex === false || $variantIndex === false) {
                    return null;
                }

                return [
                    'variant_type_index' => $typeIndex,
                    'variant_index' => $variantIndex,
                ];
            })->filter()->values()->all();

            return [
                'id' => $sku->id,
                'sku' => $sku->sku,
                'price' => $sku->price,
                'stock' => $sku->stock,
                'weight_grams' => $sku->weight_grams,
                'is_active' => (bool) $sku->is_active,
                'options' => $options,
            ];
        })->filter()->values()->all()
        : [];

    $initialSkus = old('skus', $existingSkus);
    $variantOptionSuggestions = $variantOptionSuggestions ?? [
        'taste' => [],
        'size' => [],
    ];
@endphp

{{-- Stok Produk Utama: hanya untuk produk tanpa varian --}}
<div
    id="product-stock-wrapper"
    class="mb-6 rounded-xl border border-gray-200 p-5"
>
    <div class="mb-3">
        <h3 class="font-semibold text-gray-800">Stok Produk</h3>
        <p class="mt-1 text-sm text-gray-500">
            Atur jumlah stok produk jika produk ini tidak memiliki varian.
        </p>
    </div>

    <div class="max-w-sm">
        <label for="product-stock" class="mb-1 block text-sm font-medium text-gray-700">
            Jumlah Stok
        </label>

        <div class="flex items-center gap-2">
            <input
                type="number"
                name="stock"
                id="product-stock"
                value="{{ old('stock', isset($product) ? $product->stock : 0) }}"
                min="0"
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-dark focus:ring-brand-dark"
                placeholder="Contoh: 100"
            >

            <span class="text-sm text-gray-500">pcs</span>
        </div>

        @error('stock')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>

<div
    id="variant-builder"
    data-initial-variants="{{ json_encode($initialVariantTypes, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
    data-initial-skus="{{ json_encode($initialSkus, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
    data-variant-suggestions="{{ json_encode($variantOptionSuggestions, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}"
    data-save-variant-option-url="{{ route('admin.products.variant-options.store') }}"
    data-legacy-weight="{{ isset($product) ? ($product->weight_grams ?? '') : '' }}"
    class="mt-8 rounded-xl border border-gray-200 p-5"
>
    <div class="mb-4">
        <h3 class="font-semibold text-gray-800">Varian Produk</h3>
        <p class="mt-1 text-sm text-gray-500">
            Varian rasa dan ukuran/gramasi sudah tersedia. Aktifkan yang digunakan, lalu pilih atau tambahkan opsinya.
        </p>
    </div>

    <div id="variant-types-container" class="space-y-3"></div>

    <button
        type="button"
        id="add-variant-type"
        class="mt-3 rounded-lg border border-brand-dark px-3 py-2 text-sm font-medium text-brand-dark hover:bg-gray-50"
    >
        + Tambah Jenis Lain
    </button>

    <div class="mt-7 border-t border-gray-200 pt-6">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-semibold text-gray-800">Daftar SKU</h3>
                <p class="mt-1 text-sm text-gray-500">
                    Kombinasi varian dibuat otomatis. Isi kode SKU, harga, stok, dan berat kirim per kombinasi.
                </p>
                <p class="mt-1 text-xs text-gray-500">
                    Berat harus mencakup kemasan. Nilai dari varian berat hanya perkiraan awal dan bisa dikoreksi.
                </p>
                <p class="mt-1 text-xs text-amber-700">
                    Mengubah pilihan aktif akan menyusun ulang kombinasi SKU. Periksa kembali harga, stok, dan beratnya.
                </p>
            </div>
            <button
                type="button"
                id="fill-weight-from-variant"
                class="rounded-lg border border-brand-dark px-3 py-2 text-sm font-medium text-brand-dark transition hover:bg-gray-50"
            >
                Isi berat kosong dari varian
            </button>
        </div>

        <div id="sku-empty-message" class="hidden rounded-lg bg-amber-50 p-4 text-sm text-amber-800">
            Lengkapi nama jenis dan pilihan varian terlebih dahulu.
        </div>

        <div id="sku-table-wrapper" class="w-full overflow-x-auto rounded-lg border border-gray-200">
            <table class="w-full min-w-max table-auto divide-y divide-gray-200 text-sm">
                <thead id="sku-table-head" class="bg-gray-50"></thead>
                <tbody id="sku-rows-container" class="divide-y divide-gray-100 bg-white gap-4"></tbody>
            </table>
        </div>

        @error('skus')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
        @error('variant_types')
            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const builder = document.getElementById('variant-builder');
    if (!builder) return;

    const variantContainer = document.getElementById('variant-types-container');
    const addTypeButton = document.getElementById('add-variant-type');
    const productStockWrapper = document.getElementById('product-stock-wrapper');
    const skuHead = document.getElementById('sku-table-head');
    const skuRowsContainer = document.getElementById('sku-rows-container');
    const skuTableWrapper = document.getElementById('sku-table-wrapper');
    const skuEmptyMessage = document.getElementById('sku-empty-message');
    const fillWeightButton = document.getElementById('fill-weight-from-variant');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const legacyWeight = Number(builder.dataset.legacyWeight) || '';

    let variantTypes = JSON.parse(builder.dataset.initialVariants || '[]');
    let skuRows = JSON.parse(builder.dataset.initialSkus || '[]');
    let variantSuggestions = JSON.parse(builder.dataset.variantSuggestions || '{"taste":[],"size":[]}');

    function presetForName(name) {
        const normalizedName = String(name || '').trim().toLowerCase();

        if (normalizedName === 'rasa') return 'taste';
        if (['ukuran', 'gramasi', 'berat', 'size', 'weight'].includes(normalizedName)) return 'size';

        return null;
    }

    variantTypes = variantTypes.map(type => ({
        ...type,
        preset: type.preset || presetForName(type.name),
        is_active: type.is_active === undefined
            ? !type.preset && !presetForName(type.name)
            : type.is_active === true || type.is_active === 1 || type.is_active === '1',
        variants: Array.isArray(type.variants) ? type.variants : [],
    }));

    ['taste', 'size'].forEach(preset => {
        if (!variantTypes.some(type => type.preset === preset)) {
            variantTypes.push({
                id: null,
                name: preset === 'taste' ? 'Rasa' : 'Ukuran',
                preset,
                affects_price: false,
                is_active: false,
                variants: [],
            });
        }
    });

    variantTypes.sort((left, right) => {
        const presetOrder = { taste: 0, size: 1 };
        const leftOrder = presetOrder[left.preset] ?? 2;
        const rightOrder = presetOrder[right.preset] ?? 2;

        return leftOrder - rightOrder;
    });

    function enabledTypeIndexes() {
        return variantTypes
            .map((type, index) => type.is_active ? index : null)
            .filter(index => index !== null);
    }

    function typeIsReady(type) {
        return !type.is_active || (
            String(type.name || '').trim() !== ''
            && (type.variants || []).some(variant => (
                variant.is_active !== false
                && variant.is_active !== 0
                && variant.is_active !== '0'
                && String(variant.name || '').trim() !== ''
            ))
        );
    }

    // Pastikan produk selalu memiliki minimal satu baris SKU.
    if (!skuRows.length) {
        skuRows = [{
            id: null,
            sku: '',
            price: '',
            stock: 0,
            weight_grams: legacyWeight,
            is_active: true,
            options: enabledTypeIndexes().map(variant_type_index => ({
                variant_type_index,
                variant_index: 0
            }))
        }];
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, character => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
        })[character]);
    }

    function optionKey(typeIndex, variantIndex) {
        return `${typeIndex}:${variantIndex}`;
    }

    function rowKey(options) {
        return (options || []).map(option =>
            optionKey(Number(option.variant_type_index), Number(option.variant_index))
        ).join('|');
    }

    function parseVariantWeightGrams(typeName, variantName) {
        const normalizedName = String(variantName || '').trim().toLowerCase().replace(',', '.');
        const explicitWeight = normalizedName.match(/^(\d+(?:\.\d+)?)\s*(kg|kilograms?|g|gr|grams?)$/i);

        if (explicitWeight) {
            const amount = Number(explicitWeight[1]);
            const grams = explicitWeight[2].toLowerCase().startsWith('k')
                ? amount * 1000
                : amount;

            return grams >= 1 ? Math.round(grams) : null;
        }

        if (/\b(berat|weight)\b/i.test(String(typeName || '')) && /^\d+$/.test(normalizedName)) {
            return Number(normalizedName) > 0 ? Number(normalizedName) : null;
        }

        return null;
    }

    function inferWeightFromOptions(options) {
        const weights = (options || [])
            .map(option => {
                const type = variantTypes[Number(option.variant_type_index)];
                const variant = type?.variants?.[Number(option.variant_index)];

                return type && variant
                    ? parseVariantWeightGrams(type.name, variant.name)
                    : null;
            })
            .filter(weight => weight !== null);
        const uniqueWeights = [...new Set(weights)];

        return uniqueWeights.length === 1 ? uniqueWeights[0] : null;
    }

    skuRows = skuRows.map(row => ({
        ...row,
        weight_grams: String(row.weight_grams ?? '').trim()
            ? row.weight_grams
            : (inferWeightFromOptions(row.options) || ''),
    }));

    productStockWrapper?.classList.toggle(
        'hidden',
        variantTypes.length > 0
    );

    function generateSkuCombinations() {
        const activeTypes = enabledTypeIndexes().map(index => ({
            type: variantTypes[index],
            index,
        }));

        // Jenis nonaktif tidak menjadi bagian dari kombinasi SKU.
        if (!variantTypes.every(typeIsReady)) {
            return;
        }

        captureSkuRows();

        const previousRows = [...skuRows];
        const usedRows = new Set();

        const choices = activeTypes.map(({ type, index }) => ({
            typeIndex: index,
            variants: (type.variants || [])
                .map((variant, variantIndex) => ({
                    variant,
                    variantIndex,
                }))
                .filter(item => item.variant.is_active !== false
                    && item.variant.is_active !== 0
                    && item.variant.is_active !== '0'
                    && String(item.variant.name || '').trim() !== ''),
        }));

        let combinations = [[]];

        choices.forEach(({ typeIndex, variants }) => {
            combinations = combinations.flatMap(combination =>
                variants.map(({ variantIndex }) => [
                    ...combination,
                    {
                        variant_type_index: typeIndex,
                        variant_index: variantIndex,
                    },
                ])
            );
        });

        if (combinations.length === 0) {
            return;
        }

        skuRows = combinations.map(options => {
            const existingIndex = previousRows.findIndex((row, index) => {
                if (usedRows.has(index)) return false;

                const overlappingOptions = options.filter(option => (
                    (row.options || []).some(oldOption => (
                        Number(oldOption.variant_type_index) === Number(option.variant_type_index)
                    ))
                ));

                return overlappingOptions.every(option => (
                    (row.options || []).some(oldOption => (
                        Number(oldOption.variant_type_index) === Number(option.variant_type_index)
                        && Number(oldOption.variant_index) === Number(option.variant_index)
                    ))
                ));
            });

            if (existingIndex !== -1) {
                usedRows.add(existingIndex);

                return {
                    ...previousRows[existingIndex],
                    options,
                };
            }

            return {
                id: null,
                sku: '',
                price: '',
                stock: 0,
                weight_grams: inferWeightFromOptions(options) || legacyWeight,
                is_active: true,
                options,
            };
        });
    }

    function collectVariantData() {
        const updatedTypes = [];

        variantContainer.querySelectorAll('.variant-type-item').forEach((typeElement, typeIndex) => {
            const currentType = variantTypes[typeIndex] || {};
            const nameInput = typeElement.querySelector(`[name="variant_types[${typeIndex}][name]"]`);
            const type = {
                id: typeElement.querySelector(`[name="variant_types[${typeIndex}][id]"]`)?.value || null,
                name: nameInput?.value || '',
                preset: currentType.preset || presetForName(nameInput?.value),
                affects_price: false,
                is_active: typeElement.querySelector('[data-type-active]')?.checked ?? false,
                variants: []
            };

            typeElement.querySelectorAll('.variant-item').forEach((variantElement, variantIndex) => {
                type.variants.push({
                    id: variantElement.querySelector(`[name="variant_types[${typeIndex}][variants][${variantIndex}][id]"]`)?.value || null,
                    name: variantElement.querySelector(`[name="variant_types[${typeIndex}][variants][${variantIndex}][name]"]`)?.value || '',
                    image: variantElement.dataset.image || '',
                    is_active: variantElement.querySelector('[data-variant-active]')?.checked ?? true,
                });
            });

            updatedTypes.push(type);
        });

        return updatedTypes;
    }

    function captureSkuRows() {
        const captured = [];

        skuRowsContainer.querySelectorAll('[data-sku-row]').forEach((row, index) => {
            const currentSku = skuRows[index] || {};

            captured.push({
                id: row.querySelector('[data-sku-id]')?.value || null,
                sku: row.querySelector('[data-sku-code]')?.value || '',
                price: row.querySelector('[data-sku-price]')?.value ?? '',
                stock: row.querySelector('[data-sku-stock]')?.value ?? '0',
                weight_grams: row.querySelector('[data-sku-weight]')?.value ?? '',
                is_active: row.querySelector('[data-sku-active]')?.checked ?? false,
                options: currentSku.options || []
            });
        });

        skuRows = captured;
    }

    function renderVariantTypes() {
        variantContainer.innerHTML = '';

        variantTypes.forEach((type, typeIndex) => {
            const typeElement = document.createElement('div');
            typeElement.className = 'variant-type-item rounded-lg border border-gray-200 bg-white p-3';

            const chipsHtml = (type.variants || []).map((variant, variantIndex) => `
                <span class="variant-item inline-flex items-center gap-1.5 rounded-full border ${variant.is_active === false || variant.is_active === 0 || variant.is_active === '0' ? 'border-gray-200 bg-gray-50 text-gray-500' : 'border-blue-200 bg-blue-50 text-blue-700'} py-1 pl-3 pr-1.5 text-sm"
                      data-image="${escapeHtml(variant.image || '')}">
                    ${variant.id ? `<input type="hidden" name="variant_types[${typeIndex}][variants][${variantIndex}][id]" value="${escapeHtml(variant.id)}">` : ''}
                    <input type="hidden"
                        name="variant_types[${typeIndex}][variants][${variantIndex}][name]"
                        value="${escapeHtml(variant.name)}">
                    <input type="hidden"
                        name="variant_types[${typeIndex}][variants][${variantIndex}][is_active]"
                        value="0">
                    <label class="inline-flex cursor-pointer items-center gap-1.5">
                        <input type="checkbox" data-variant-active
                            name="variant_types[${typeIndex}][variants][${variantIndex}][is_active]" value="1"
                            ${variant.is_active === false || variant.is_active === 0 || variant.is_active === '0' ? '' : 'checked'}
                            class="h-3.5 w-3.5 rounded border-gray-300 text-brand-dark focus:ring-brand-dark">
                        <span class="font-medium">${escapeHtml(variant.name)}</span>
                    </label>
                    <label class="ml-1 cursor-pointer text-xs text-blue-500 hover:text-blue-700" title="${variant.image ? 'Ganti foto pilihan' : 'Tambah foto pilihan'}">
                        ${variant.image ? 'Foto ✓' : 'Foto'}
                        <input type="file"
                            name="variant_types[${typeIndex}][variants][${variantIndex}][image]"
                            accept="image/png,image/jpeg,image/webp"
                            class="sr-only"
                            data-variant-image-input>
                    </label>
                    <button type="button" data-remove-variant="${variantIndex}"
                        aria-label="Hapus ${escapeHtml(variant.name)}"
                        ${type.variants.length <= 1 ? 'disabled title="Minimal satu pilihan"' : ''}
                        class="ml-0.5 inline-flex h-5 w-5 items-center justify-center rounded-full text-gray-400 hover:bg-red-100 hover:text-red-600 disabled:cursor-not-allowed disabled:opacity-30">
                        &times;
                    </button>
                </span>
            `).join('');
            const defaultSuggestions = type.preset === 'taste'
                ? ['Original', 'Vanila', 'Coklat', 'Stroberi']
                : (type.preset === 'size' ? ['200 g', '375 g', '400 g'] : []);
            const savedSuggestions = variantSuggestions[type.preset] || [];
            const suggestionMap = new Map();
            [...defaultSuggestions, ...savedSuggestions].forEach(name => {
                const trimmedName = String(name).trim();
                const normalizedName = trimmedName.toLowerCase();

                if (normalizedName && !suggestionMap.has(normalizedName)) {
                    suggestionMap.set(normalizedName, trimmedName);
                }
            });
            const suggestedVariantNames = [...suggestionMap.values()];
            const suggestedVariantsHtml = suggestedVariantNames.map(name => {
                const existingVariant = (type.variants || []).find(variant => (
                    String(variant.name || '').trim().toLowerCase() === name.toLowerCase()
                ));
                const isActive = existingVariant
                    && existingVariant.is_active !== false
                    && existingVariant.is_active !== 0
                    && existingVariant.is_active !== '0';

                return `
                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-full border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-brand-dark/40">
                        <input type="checkbox" data-suggested-variant data-variant-name="${escapeHtml(name)}"
                            ${isActive ? 'checked' : ''}
                            class="h-3.5 w-3.5 rounded border-gray-300 text-brand-dark focus:ring-brand-dark">
                        ${escapeHtml(name)}
                    </label>
                `;
            }).join('');

            typeElement.innerHTML = `
                ${type.id ? `<input type="hidden" name="variant_types[${typeIndex}][id]" value="${escapeHtml(type.id)}">` : ''}
                <input type="hidden" name="variant_types[${typeIndex}][affects_price]" value="0">
                <input type="hidden" name="variant_types[${typeIndex}][is_active]" value="0">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <label class="inline-flex cursor-pointer items-center gap-3">
                        <input type="checkbox" data-type-active
                            name="variant_types[${typeIndex}][is_active]" value="1"
                            ${type.is_active ? 'checked' : ''}
                            class="h-4 w-4 rounded border-gray-300 text-brand-dark focus:ring-brand-dark">
                        <span>
                            <span class="block text-sm font-semibold text-gray-800">${type.preset === 'taste' ? 'Varian rasa' : (type.preset === 'size' ? 'Ukuran / gramasi' : 'Jenis varian lainnya')}</span>
                            <span class="block text-xs font-normal text-gray-500">Aktifkan jika produk memiliki pilihan ini.</span>
                        </span>
                    </label>
                </div>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-[minmax(180px,0.8fr)_minmax(0,2fr)_auto] md:items-start">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Nama jenis varian</label>
                        <input type="text"
                            name="variant_types[${typeIndex}][name]"
                            value="${escapeHtml(type.name)}"
                            ${type.preset ? 'readonly' : ''}
                            placeholder="Contoh: Aroma"
                            ${type.is_active ? 'required' : ''}
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm ${type.preset ? 'bg-gray-50 text-gray-600' : ''}">
                    </div>
                    <div>
                        ${suggestedVariantsHtml ? `
                            <div class="mb-3 rounded-lg bg-gray-50 p-3">
                                <p class="mb-2 text-xs font-semibold text-gray-600">Opsi umum dan yang pernah ditambahkan</p>
                                <div class="flex flex-wrap gap-2">${suggestedVariantsHtml}</div>
                            </div>
                        ` : ''}
                        <label class="mb-1 block text-xs font-medium text-gray-600">Tambah atau pilih ${type.preset === 'taste' ? 'rasa' : (type.preset === 'size' ? 'ukuran/gramasi' : 'opsi')}</label>
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="text" data-new-variant-name
                                list="variant-option-suggestions-${typeIndex}"
                                placeholder="${type.preset === 'taste' ? 'Ketik atau pilih rasa' : (type.preset === 'size' ? 'Ketik atau pilih gramasi' : 'Ketik nama opsi') }"
                                class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                            <datalist id="variant-option-suggestions-${typeIndex}">
                                ${suggestedVariantNames.map(name => `<option value="${escapeHtml(name)}"></option>`).join('')}
                            </datalist>
                            <button type="button" data-add-variant
                                class="whitespace-nowrap rounded-lg border border-brand-dark px-3 py-2 text-sm font-medium text-brand-dark hover:bg-gray-50">
                                + Tambah
                            </button>
                        </div>
                        <div class="mt-2 flex min-h-8 flex-wrap gap-2" data-variant-chips>
                            ${chipsHtml}
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Centang pilihan yang tersedia untuk produk ini.</p>
                    </div>
                    <button type="button" data-remove-type="${typeIndex}"
                        class="mt-5 rounded-lg px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40"
                        ${type.preset || variantTypes.length <= 1 ? 'disabled title="Varian bawaan selalu tersedia"' : ''}>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </button>
                </div>
            `;

            variantContainer.appendChild(typeElement);
        });
    }

    function renderSkuTable() {
        const activeTypes = variantTypes
            .map((type, index) => ({ type, index }))
            .filter(item => item.type.is_active);
        const ready = variantTypes.every(typeIsReady);

        skuHead.innerHTML = `
            <tr>
                ${activeTypes.map(({ type }) => `<th class="px-3 py-3 text-left font-semibold text-gray-600">${escapeHtml(type.name)}</th>`).join('')}
                <th class="px-3 py-3 text-left font-semibold text-gray-600">SKU <span class="text-red-500">*</span></th>
                <th class="px-3 py-3 text-left font-semibold text-gray-600">Harga (Rp) <span class="text-red-500">*</span></th>
                <th class="px-3 py-3 text-left font-semibold text-gray-600">Stok <span class="text-red-500">*</span></th>
                <th class="px-3 py-3 text-left font-semibold text-gray-600">Berat Kirim (g)</th>
                <th class="px-3 py-3 text-center font-semibold text-gray-600">Aktif</th>
                <th class="px-3 py-3 text-center font-semibold text-gray-600">Aksi</th>
            </tr>
        `;

        skuEmptyMessage.classList.toggle('hidden', ready);
        skuTableWrapper.classList.toggle('hidden', !ready);

        if (!ready) {
            skuEmptyMessage.textContent = 'Tambahkan minimal satu pilihan aktif untuk setiap jenis varian yang diaktifkan.';
            skuRowsContainer.innerHTML = '';
            return;
        }

        skuRowsContainer.innerHTML = '';

        skuRows.forEach((sku, skuIndex) => {
            const row = document.createElement('tr');
            row.setAttribute('data-sku-row', '');

            const optionCells = activeTypes.map(({ type, index }) => {
                const selected = sku.options?.find(
                    option => Number(option.variant_type_index) === index
                );

                const selectedVariant = type.variants?.[Number(selected?.variant_index)];
                const variantName = selectedVariant?.name || '-';

                return `
                    <td class="whitespace-nowrap w-35 px-3 py-3 align-middle">
                        <input type="hidden"
                            name="skus[${skuIndex}][options][${index}][variant_type_index]"
                            value="${index}">

                        <input type="hidden"
                            name="skus[${skuIndex}][options][${index}][variant_index]"
                            value="${Number(selected?.variant_index ?? 0)}">

                        <span class=" text-sm font-medium text-gray-700">
                            ${escapeHtml(variantName)}
                        </span>
                    </td>
                `;
            }).join('');

            row.innerHTML = `
                ${optionCells}
                <td class="px-3 py-3 align-top">
                    ${sku.id ? `<input type="hidden" data-sku-id name="skus[${skuIndex}][id]" value="${escapeHtml(sku.id)}">` : ''}
                    <input type="text" data-sku-code
                        name="skus[${skuIndex}][sku]"
                        value="${escapeHtml(sku.sku || '')}"
                        placeholder="Isi kode SKU"
                        required
                        class="w-60 min-w-60 rounded-lg border border-gray-300 px-2.5 py-2 text-sm">
                </td>
                <td class="px-3 py-3 align-top">
                    <input type="number" data-sku-price
                        name="skus[${skuIndex}][price]"
                        value="${escapeHtml(sku.price ?? '')}"
                        min="0" step="1" placeholder="Harga" required
                        class="w-40 min-w-40 rounded-lg border border-gray-300 px-2.5 py-2 text-sm">
                </td>
                <td class="px-3 py-3 align-top">
                    <input type="number" data-sku-stock
                        name="skus[${skuIndex}][stock]"
                        value="${escapeHtml(sku.stock ?? 0)}"
                        min="0" step="1" required
                        class="w-28 min-w-28 rounded-lg border border-gray-300 px-2.5 py-2 text-sm">
                </td>
                <td class="px-3 py-3 align-top">
                    <input type="number" data-sku-weight
                        name="skus[${skuIndex}][weight_grams]"
                        value="${escapeHtml(sku.weight_grams ?? '')}"
                        min="1" max="10000000" step="1" placeholder="Contoh: 550"
                        class="w-36 min-w-36 rounded-lg border border-gray-300 px-2.5 py-2 text-sm">
                </td>
                <td class="px-3 py-3 text-center align-top">
                    <input type="hidden" name="skus[${skuIndex}][is_active]" value="0">
                    <input type="checkbox" data-sku-active
                        name="skus[${skuIndex}][is_active]" value="1"
                        ${sku.is_active === false || sku.is_active === 0 || sku.is_active === '0' ? '' : 'checked'}
                        class="mt-2 rounded border-gray-300 text-brand-dark">
                </td>
                <td class="px-3 py-3 text-center align-top">
                    <button type="button" data-remove-sku="${skuIndex}"
                        ${skuRows.length <= 1 ? 'disabled title="Minimal satu SKU"' : ''}
                        class="rounded px-2 py-1 text-xs font-medium text-red-600 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </button>
                </td>
            `;

            skuRowsContainer.appendChild(row);
        });
    }

    function renderAll() {
        renderVariantTypes();
        renderSkuTable();
    }

    addTypeButton.addEventListener('click', function () {
        captureSkuRows();
        variantTypes = collectVariantData();

        variantTypes.push({
            id: null,
            name: '',
            preset: null,
            affects_price: false,
            is_active: false,
            variants: [],
        });
        renderAll();
    });

    variantContainer.addEventListener('click', async function (event) {
        const typeElement = event.target.closest('.variant-type-item');
        if (!typeElement) return;

        const typeIndex = Array.from(variantContainer.children).indexOf(typeElement);
        captureSkuRows();
        variantTypes = collectVariantData();

        const addVariantButton = event.target.closest('[data-add-variant]');
        if (addVariantButton) {
            const input = typeElement.querySelector('[data-new-variant-name]');
            let name = input?.value.trim() || '';
            if (!name) {
                input?.focus();
                return;
            }

            const duplicate = variantTypes[typeIndex].variants.some(variant =>
                String(variant.name || '').trim().toLowerCase() === name.toLowerCase()
            );
            if (duplicate) {
                input.setCustomValidity('Pilihan tersebut sudah ditambahkan.');
                input.reportValidity();
                input.setCustomValidity('');
                return;
            }

            const preset = variantTypes[typeIndex].preset;

            if (preset) {
                addVariantButton.disabled = true;

                try {
                    const response = await fetch(builder.dataset.saveVariantOptionUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            type: preset,
                            name,
                        }),
                    });
                    const result = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        const validationMessage = Object.values(result.errors || {})
                            .flat()
                            .find(message => typeof message === 'string');

                        throw new Error(validationMessage || result.message || 'Opsi umum gagal disimpan. Coba lagi.');
                    }

                    name = String(result.name || name).trim();
                } catch (error) {
                    input.setCustomValidity(error.message || 'Opsi umum gagal disimpan. Coba lagi.');
                    input.reportValidity();
                    return;
                } finally {
                    addVariantButton.disabled = false;
                }
            }

            variantTypes[typeIndex].variants.push({
                name,
                image: '',
                is_active: true
            });

            if (preset && !variantSuggestions[preset].some(option => (
                String(option).trim().toLowerCase() === name.toLowerCase()
            ))) {
                variantSuggestions[preset].push(name);
            }

            variantTypes[typeIndex].is_active = true;

            generateSkuCombinations();
            renderAll();
            return;
        }

        const removeVariant = event.target.closest('[data-remove-variant]');
        if (removeVariant && variantTypes[typeIndex].variants.length > 1) {
            variantTypes[typeIndex].variants.splice(Number(removeVariant.dataset.removeVariant), 1);
            // Pastikan pilihan dropdown SKU tetap valid setelah pilihan dihapus.
            skuRows = skuRows.map(row => ({
                ...row,
                id: row.id,
                options: (row.options || []).map(option => {
                    if (Number(option.variant_type_index) !== typeIndex) return option;
                    const removedIndex = Number(removeVariant.dataset.removeVariant);
                    let nextIndex = Number(option.variant_index);
                    if (nextIndex === removedIndex) nextIndex = 0;
                    else if (nextIndex > removedIndex) nextIndex -= 1;
                    return { ...option, variant_index: nextIndex };
                })
            }));
            generateSkuCombinations();
            renderAll();
            return;
        }

        const removeType = event.target.closest('[data-remove-type]');
        if (removeType && !variantTypes[typeIndex].preset && variantTypes.length > 1) {
            variantTypes.splice(typeIndex, 1);
            // Buang pilihan kolom yang sudah tidak ada; baris SKU dirender ulang.
            skuRows = skuRows.map(row => ({
                ...row,
                id: row.id,
                options: (row.options || [])
                    .filter(option => Number(option.variant_type_index) !== typeIndex)
                    .map(option => ({
                        ...option,
                        variant_type_index: Number(option.variant_type_index) > typeIndex
                            ? Number(option.variant_type_index) - 1
                            : Number(option.variant_type_index)
                    }))
            }));
            generateSkuCombinations();
            renderAll();
        }
    });

    variantContainer.addEventListener('input', function (event) {
        if (event.target.matches('input[type="text"]')) {
            event.target.setCustomValidity('');
            captureSkuRows();
            variantTypes = collectVariantData();

            generateSkuCombinations();
            renderSkuTable();
        }
    });

    variantContainer.addEventListener('keydown', function (event) {
        if (event.target.matches('[data-new-variant-name]') && event.key === 'Enter') {
            event.preventDefault();
            event.target.closest('.variant-type-item')?.querySelector('[data-add-variant]')?.click();
        }
    });

    variantContainer.addEventListener('change', function (event) {
        if (event.target.matches('[data-variant-image-input]')) {
            const label = event.target.closest('label');
            if (label && event.target.files[0]) {
                label.title = event.target.files[0].name;
                label.querySelector('span')?.remove();
            }
            return;
        }

        if (event.target.matches('[data-suggested-variant]')) {
            const typeElement = event.target.closest('.variant-type-item');
            const typeIndex = Array.from(variantContainer.children).indexOf(typeElement);
            const variantName = event.target.dataset.variantName;

            captureSkuRows();
            variantTypes = collectVariantData();

            const type = variantTypes[typeIndex];
            const existingVariant = type.variants.find(variant => (
                String(variant.name || '').trim().toLowerCase() === variantName.toLowerCase()
            ));

            if (event.target.checked) {
                if (existingVariant) {
                    existingVariant.is_active = true;
                } else {
                    type.variants.push({
                        name: variantName,
                        image: '',
                        is_active: true,
                    });
                }

                type.is_active = true;
            } else if (existingVariant) {
                existingVariant.is_active = false;
            }

            generateSkuCombinations();
            renderAll();
            return;
        }

        captureSkuRows();
        variantTypes = collectVariantData();
        generateSkuCombinations();
        renderAll();
    });

    skuRowsContainer.addEventListener('input', function () {
        captureSkuRows();
    });

    skuRowsContainer.addEventListener('change', function (event) {
        const removeButton = event.target.closest('[data-remove-sku]');
        if (removeButton) return;
        captureSkuRows();
    });

    skuRowsContainer.addEventListener('click', function (event) {
        const removeButton = event.target.closest('[data-remove-sku]');
        if (!removeButton) return;

        captureSkuRows();
        if (skuRows.length <= 1) return;
        const rowIndex = Number(removeButton.dataset.removeSku);
        skuRows.splice(rowIndex, 1);
        renderSkuTable();
    });

    fillWeightButton?.addEventListener('click', function () {
        captureSkuRows();
        skuRows = skuRows.map(row => ({
            ...row,
            weight_grams: String(row.weight_grams || '').trim()
                ? row.weight_grams
                : (inferWeightFromOptions(row.options) || legacyWeight),
        }));
        renderSkuTable();
    });

    const form = builder.closest('form');
    if (form) {
        form.addEventListener('submit', function () {
            captureSkuRows();
        });
    }
      
    renderAll();
});
</script>

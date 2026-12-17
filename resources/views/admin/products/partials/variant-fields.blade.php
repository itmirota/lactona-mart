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
        ->values()
        ->all();

    $initialVariantTypes = old('variant_types', $initialVariantTypes);
    $initialVariantTypes = collect(is_array($initialVariantTypes) ? $initialVariantTypes : [])
        ->map(function ($type) {
            $type = is_array($type) ? $type : [];
            $type['variants'] = array_values(
                is_array($type['variants'] ?? null) ? $type['variants'] : []
            );

            return $type;
        })
        ->values()
        ->all();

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
    $initialSkus = collect(is_array($initialSkus) ? $initialSkus : [])
        ->map(function ($sku) {
            $sku = is_array($sku) ? $sku : [];
            $sku['options'] = array_values(
                is_array($sku['options'] ?? null) ? $sku['options'] : []
            );

            return $sku;
        })
        ->values()
        ->all();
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
function initializeVariantBuilder() {
    const builder = document.getElementById('variant-builder');
    if (!builder || builder.dataset.initialized === '1') return;
    builder.dataset.initialized = '1';

    const variantContainer = document.getElementById('variant-types-container');
    const productStockWrapper = document.getElementById('product-stock-wrapper');
    const skuHead = document.getElementById('sku-table-head');
    const skuRowsContainer = document.getElementById('sku-rows-container');
    const skuTableWrapper = document.getElementById('sku-table-wrapper');
    const skuEmptyMessage = document.getElementById('sku-empty-message');
    const fillWeightButton = document.getElementById('fill-weight-from-variant');
    const legacyWeight = Number(builder.dataset.legacyWeight) || '';

    function toArray(value) {
        if (Array.isArray(value)) return value;
        if (value && typeof value === 'object') return Object.values(value);
        return [];
    }

    let variantTypes = toArray(JSON.parse(builder.dataset.initialVariants || '[]'));
    let skuRows = toArray(JSON.parse(builder.dataset.initialSkus || '[]')).map(row => ({
        ...row,
        options: toArray(row?.options),
    }));

    function presetForName(name) {
        const normalizedName = String(name || '').trim().toLowerCase();

        if (normalizedName === 'rasa') return 'taste';
        if (['ukuran', 'gramasi', 'berat', 'size', 'weight'].includes(normalizedName)) return 'size';

        return null;
    }

    variantTypes = variantTypes
        .filter(type => ['taste', 'size'].includes(type.preset || presetForName(type.name)))
        .map(type => ({
            ...type,
            preset: type.preset || presetForName(type.name),
            name: (type.preset || presetForName(type.name)) === 'size' ? 'Ukuran' : 'Rasa',
            is_active: type.is_active === undefined
                ? !type.preset && !presetForName(type.name)
                : type.is_active === true || type.is_active === 1 || type.is_active === '1',
            variants: toArray(type.variants).map(variant => ({
                ...variant,
                is_active: variant.is_active === undefined
                    ? true
                    : variant.is_active !== false && variant.is_active !== 0 && variant.is_active !== '0',
            })),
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
                const matchedRow = previousRows[existingIndex];

                return {
                    ...matchedRow,
                    weight_grams: String(matchedRow.weight_grams ?? '').trim()
                        ? matchedRow.weight_grams
                        : (inferWeightFromOptions(options) || legacyWeight),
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
            const fixedPreset = currentType.preset || 'taste';
            const fixedName = fixedPreset === 'size' ? 'Ukuran' : 'Rasa';
            const type = {
                id: typeElement.querySelector(`[name="variant_types[${typeIndex}][id]"]`)?.value || null,
                name: fixedName,
                preset: fixedPreset,
                affects_price: false,
                is_active: typeElement.querySelector('[data-type-active]')?.checked ?? false,
                variants: []
            };

            typeElement.querySelectorAll('.variant-item').forEach((variantElement, variantIndex) => {
                const fileInput = variantElement.querySelector('[data-variant-image-input]');
                const existingPendingFile = currentType.variants?.[variantIndex]?.pendingFile || null;

                type.variants.push({
                    id: variantElement.querySelector(`[name="variant_types[${typeIndex}][variants][${variantIndex}][id]"]`)?.value || null,
                    name: variantElement.querySelector(`[name="variant_types[${typeIndex}][variants][${variantIndex}][name]"]`)?.value || '',
                    image: variantElement.dataset.image || '',
                    pendingFile: fileInput?.files?.[0] || existingPendingFile,
                    is_active: variantElement.querySelector('[data-variant-active]')?.checked ?? true,
                });
            });

            updatedTypes.push(type);
        });

        return updatedTypes;
    }

    function captureSkuRows() {
        if (skuTableWrapper.classList.contains('hidden')) {
            return;
        }

        const rowElements = skuRowsContainer.querySelectorAll('[data-sku-row]');
        if (rowElements.length === 0) {
            return;
        }

        const captured = [];

        rowElements.forEach((row, index) => {
            const currentSku = skuRows[index] || {};

            captured.push({
                id: row.querySelector('[data-sku-id]')?.value || null,
                sku: row.querySelector('[data-sku-code]')?.value || '',
                price: row.querySelector('[data-sku-price]')?.value ?? '',
                stock: row.querySelector('[data-sku-stock]')?.value ?? '0',
                weight_grams: row.querySelector('[data-sku-weight]')?.value ?? '',
                is_active: row.querySelector('[data-sku-active]')?.checked ?? false,
                options: toArray(currentSku.options)
            });
        });

        skuRows = captured;
    }

    function renderVariantTypes() {
        variantContainer.innerHTML = '';

        variantTypes.forEach((type, typeIndex) => {
            const typeElement = document.createElement('div');
            typeElement.className = 'variant-type-item rounded-lg border border-gray-200 bg-white p-3';
            typeElement.dataset.typeIndex = String(typeIndex);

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
                    <label for="variant-active-${typeIndex}-${variantIndex}" class="inline-flex cursor-pointer items-center gap-1.5">
                        <input type="checkbox"
                            id="variant-active-${typeIndex}-${variantIndex}"
                            data-variant-active
                            name="variant_types[${typeIndex}][variants][${variantIndex}][is_active]" value="1"
                            ${variant.is_active === false || variant.is_active === 0 || variant.is_active === '0' ? '' : 'checked'}
                            class="h-3.5 w-3.5 rounded border-gray-300 text-brand-dark focus:ring-brand-dark">
                        <span class="font-medium">${escapeHtml(variant.name)}</span>
                    </label>
                    <label for="variant-image-${typeIndex}-${variantIndex}" class="ml-1 cursor-pointer text-xs text-blue-500 hover:text-blue-700" title="${variant.pendingFile ? escapeHtml(variant.pendingFile.name) : (variant.image ? 'Ganti foto pilihan' : 'Tambah foto pilihan')}">
                        <span data-variant-image-label>${variant.image || variant.pendingFile ? 'Foto ✓' : 'Foto'}</span>
                        <input type="file"
                            id="variant-image-${typeIndex}-${variantIndex}"
                            name="variant_types[${typeIndex}][variants][${variantIndex}][image]"
                            accept="image/png,image/jpeg,image/webp"
                            class="sr-only"
                            data-variant-image-input>
                    </label>
                    <button type="button" data-remove-variant="${variantIndex}"
                        aria-label="Hapus ${escapeHtml(variant.name)}"
                        class="ml-0.5 inline-flex h-5 w-5 items-center justify-center rounded-full text-gray-400 hover:bg-red-100 hover:text-red-600">
                        &times;
                    </button>
                </span>
            `).join('');
            typeElement.innerHTML = `
                ${type.id ? `<input type="hidden" name="variant_types[${typeIndex}][id]" value="${escapeHtml(type.id)}">` : ''}
                <input type="hidden" name="variant_types[${typeIndex}][affects_price]" value="0">
                <input type="hidden" name="variant_types[${typeIndex}][is_active]" value="0">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <label for="variant-type-active-${typeIndex}" class="inline-flex cursor-pointer items-center gap-3">
                        <input type="checkbox"
                            id="variant-type-active-${typeIndex}"
                            data-type-active
                            name="variant_types[${typeIndex}][is_active]" value="1"
                            ${type.is_active ? 'checked' : ''}
                            class="h-4 w-4 rounded border-gray-300 text-brand-dark focus:ring-brand-dark">
                        <span>
                            <span class="block text-sm font-semibold text-gray-800">${type.preset === 'taste' ? 'Varian rasa' : 'Ukuran / gramasi'}</span>
                            <span class="block text-xs font-normal text-gray-500">Aktifkan jika produk memiliki pilihan ini.</span>
                        </span>
                    </label>
                </div>
                <input type="hidden" name="variant_types[${typeIndex}][name]" value="${type.preset === 'size' ? 'Ukuran' : 'Rasa'}">
                <div class="grid grid-cols-1 gap-3">
                    <div>
                        <label for="variant-new-name-${typeIndex}" class="mb-1 block text-xs font-medium text-gray-600">Tambah ${type.preset === 'taste' ? 'rasa' : 'ukuran/gramasi'}</label>
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="text" data-new-variant-name
                                id="variant-new-name-${typeIndex}"
                                name="variant_new_name[${typeIndex}]"
                                autocomplete="off"
                                placeholder="${type.preset === 'taste' ? 'Ketik nama rasa' : 'Ketik gramasi, contoh 600 gr'}"
                                class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm">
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
                </div>
            `;

            (type.variants || []).forEach((variant, variantIndex) => {
                if (variant.pendingFile && typeof DataTransfer !== 'undefined') {
                    const fileInput = typeElement.querySelector(`#variant-image-${typeIndex}-${variantIndex}`);
                    if (fileInput) {
                        const dt = new DataTransfer();
                        dt.items.add(variant.pendingFile);
                        fileInput.files = dt.files;
                    }
                }
            });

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

            const skuOptions = toArray(sku.options);
            const optionCells = activeTypes.map(({ type, index }, optionIndex) => {
                const selected = skuOptions.find(
                    option => Number(option.variant_type_index) === index
                );

                const selectedVariant = type.variants?.[Number(selected?.variant_index)];
                const variantName = selectedVariant?.name || '-';

                return `
                    <td class="whitespace-nowrap w-35 px-3 py-3 align-middle">
                        <input type="hidden"
                            name="skus[${skuIndex}][options][${optionIndex}][variant_type_index]"
                            value="${index}">

                        <input type="hidden"
                            name="skus[${skuIndex}][options][${optionIndex}][variant_index]"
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
                        id="sku-code-${skuIndex}"
                        autocomplete="off"
                        name="skus[${skuIndex}][sku]"
                        value="${escapeHtml(sku.sku || '')}"
                        placeholder="Isi kode SKU"
                        required
                        class="w-60 min-w-60 rounded-lg border border-gray-300 px-2.5 py-2 text-sm">
                </td>
                <td class="px-3 py-3 align-top">
                    <input type="number" data-sku-price
                        id="sku-price-${skuIndex}"
                        name="skus[${skuIndex}][price]"
                        value="${escapeHtml(sku.price ?? '')}"
                        min="0" step="1" placeholder="Harga" required
                        class="w-40 min-w-40 rounded-lg border border-gray-300 px-2.5 py-2 text-sm">
                </td>
                <td class="px-3 py-3 align-top">
                    <input type="number" data-sku-stock
                        id="sku-stock-${skuIndex}"
                        name="skus[${skuIndex}][stock]"
                        value="${escapeHtml(sku.stock ?? 0)}"
                        min="0" step="1" required
                        class="w-28 min-w-28 rounded-lg border border-gray-300 px-2.5 py-2 text-sm">
                </td>
                <td class="px-3 py-3 align-top">
                    <input type="number" data-sku-weight
                        id="sku-weight-${skuIndex}"
                        name="skus[${skuIndex}][weight_grams]"
                        value="${escapeHtml(sku.weight_grams ?? '')}"
                        min="1" max="10000000" step="1" placeholder="Contoh: 550"
                        class="w-36 min-w-36 rounded-lg border border-gray-300 px-2.5 py-2 text-sm">
                </td>
                <td class="px-3 py-3 text-center align-top">
                    <input type="hidden" name="skus[${skuIndex}][is_active]" value="0">
                    <input type="checkbox" data-sku-active
                        id="sku-active-${skuIndex}"
                        name="skus[${skuIndex}][is_active]" value="1"
                        ${sku.is_active === false || sku.is_active === 0 || sku.is_active === '0' ? '' : 'checked'}
                        class="mt-2 rounded border-gray-300 text-brand-dark">
                </td>
                <td class="px-3 py-3 text-center align-top">
                    <button type="button" data-remove-sku="${skuIndex}"
                        aria-label="Hapus baris SKU"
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

    function normalizeGramasi(value) {
        const raw = String(value || '').trim().toLowerCase().replace(/\s+/g, '').replace(',', '.');
        if (!raw) return null;

        // Angka tanpa satuan dianggap gram; satuan gram dan kilogram dinormalisasi ke "N gr".
        const match = raw.match(/^(\d+(?:\.\d+)?)(kg|kilogram|kilograms|g|gr|gram|grams)?$/i);
        if (!match) return null;

        const amount = Number(match[1]);
        if (!Number.isFinite(amount) || amount <= 0) return null;

        const unit = (match[2] || 'gr').toLowerCase();
        const grams = unit.startsWith('k') ? amount * 1000 : amount;
        const roundedGrams = Math.round(grams);
        if (roundedGrams <= 0) return null;

        return `${roundedGrams} gr`;
    }

    function addVariantFromInput(typeElement) {
        if (!typeElement) return;

        const typeIndex = Number(typeElement.dataset.typeIndex);
        if (Number.isNaN(typeIndex)) return;

        const input = typeElement.querySelector('[data-new-variant-name]');
        let name = String(input?.value || '').trim();

        if (!variantTypes[typeIndex] || !input) return;

        if (!name) {
            input.focus();
            return;
        }

        const isSizeVariant = variantTypes[typeIndex].preset === 'size';
        if (isSizeVariant) {
            const normalizedWeight = normalizeGramasi(name);
            if (!normalizedWeight) {
                input.setCustomValidity('Masukkan gramasi yang valid, contoh: 600, 600 gr, atau 1 kg.');
                input.reportValidity();
                input.focus();
                return;
            }
            name = normalizedWeight;
        }

        captureSkuRows();
        variantTypes = collectVariantData();
        const targetType = variantTypes[typeIndex];
        if (!targetType) return;

        const duplicate = targetType.variants.some(variant => {
            const existingName = String(variant.name || '').trim();
            const comparableName = isSizeVariant ? normalizeGramasi(existingName) : existingName.toLowerCase();
            return comparableName === (isSizeVariant ? name : name.toLowerCase());
        });

        if (duplicate) {
            input.setCustomValidity('Pilihan tersebut sudah ditambahkan.');
            input.reportValidity();
            input.setCustomValidity('');
            input.focus();
            return;
        }

        targetType.variants.push({
            id: null,
            name: name,
            image: '',
            pendingFile: null,
            is_active: true,
        });
        targetType.is_active = true;
        input.value = '';
        input.setCustomValidity('');

        generateSkuCombinations();
        renderAll();

        document.getElementById(`variant-new-name-${typeIndex}`)?.focus();
    }

    variantContainer.addEventListener('click', function (event) {
        const clickedElement = event.target instanceof Element ? event.target : event.target.parentElement;
        const addButton = clickedElement?.closest('[data-add-variant]');
        if (addButton) {
            event.preventDefault();
            event.stopPropagation();
            addVariantFromInput(addButton.closest('.variant-type-item'));
            return;
        }

        const removeVariant = clickedElement?.closest('[data-remove-variant]');
        if (!removeVariant) return;

        event.preventDefault();
        const typeElement = removeVariant.closest('.variant-type-item');
        const typeIndex = Number(typeElement?.dataset.typeIndex);
        if (Number.isNaN(typeIndex) || !variantTypes[typeIndex]) return;

        captureSkuRows();
        variantTypes = collectVariantData();

        const targetType = variantTypes[typeIndex];
        const removedIndex = Number(removeVariant.dataset.removeVariant);
        if (Number.isNaN(removedIndex) || removedIndex < 0 || removedIndex >= targetType.variants.length) return;

        targetType.variants.splice(removedIndex, 1);

        if (targetType.variants.length === 0) {
            targetType.is_active = false;
            skuRows = skuRows.map(row => ({
                ...row,
                options: toArray(row.options).filter(
                    option => Number(option.variant_type_index) !== typeIndex
                ),
            }));
        } else {
            skuRows = skuRows.map(row => ({
                ...row,
                options: toArray(row.options).map(option => {
                    if (Number(option.variant_type_index) !== typeIndex) return option;
                    let nextIndex = Number(option.variant_index);
                    if (nextIndex === removedIndex) nextIndex = 0;
                    else if (nextIndex > removedIndex) nextIndex -= 1;
                    return { ...option, variant_index: nextIndex };
                }),
            }));
        }

        generateSkuCombinations();
        renderAll();
    });

    variantContainer.addEventListener('input', function (event) {
        if (event.target.matches('[data-new-variant-name]')) {
            event.target.setCustomValidity('');
        }
    });

    variantContainer.addEventListener('keydown', function (event) {
        if (
            event.target.matches('[data-new-variant-name]')
            && event.key === 'Enter'
            && !event.isComposing
        ) {
            event.preventDefault();
            event.stopPropagation();
            addVariantFromInput(event.target.closest('.variant-type-item'));
        }
    });

    variantContainer.addEventListener('change', function (event) {
        if (event.target.matches('[data-variant-image-input]')) {
            const label = event.target.closest('label');
            const labelText = label?.querySelector('[data-variant-image-label]');
            const typeElement = event.target.closest('.variant-type-item');
            const variantElement = event.target.closest('.variant-item');
            const typeIndex = Number(typeElement?.dataset.typeIndex);
            const variantIndex = variantElement
                ? Array.from(typeElement.querySelectorAll('.variant-item')).indexOf(variantElement)
                : -1;
            const file = event.target.files?.[0] || null;

            if (file && !Number.isNaN(typeIndex) && variantIndex >= 0 && variantTypes[typeIndex]?.variants?.[variantIndex]) {
                variantTypes[typeIndex].variants[variantIndex].pendingFile = file;
            }
            if (label && file) {
                label.title = file.name;
            }
            if (labelText && file) {
                labelText.textContent = 'Foto ✓';
            }
            return;
        }

        if (event.target.matches('[data-type-active], [data-variant-active]')) {
            captureSkuRows();
            variantTypes = collectVariantData();
            generateSkuCombinations();
            renderAll();
        }
    });

    skuRowsContainer.addEventListener('input', function () {
        captureSkuRows();
    });

    skuRowsContainer.addEventListener('change', function (event) {
        const targetElement = event.target instanceof Element ? event.target : event.target.parentElement;
        if (targetElement?.closest('[data-remove-sku]')) return;
        captureSkuRows();
    });

    skuRowsContainer.addEventListener('click', function (event) {
        const targetElement = event.target instanceof Element ? event.target : event.target.parentElement;
        const removeButton = targetElement?.closest('[data-remove-sku]');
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
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeVariantBuilder, { once: true });
} else {
    initializeVariantBuilder();
}
</script>

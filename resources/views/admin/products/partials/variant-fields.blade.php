@php
    $existingVariantTypes = isset($product)
        ? $product->variantTypes->map(function ($type) {
            return [
                'id' => $type->id,
                'name' => $type->name,
                'affects_price' => (bool) $type->affects_price,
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

    $defaultVariantTypes = [[
        'name' => 'Pilihan',
        'affects_price' => false,
        'variants' => [[
            'name' => 'Standar',
            'image' => '',
            'is_active' => true,
        ]],
    ]];

    $initialVariantTypes = old('variant_types', $existingVariantTypes ?: $defaultVariantTypes);

    $existingSkus = isset($product)
        ? $product->skus->map(function ($sku) use ($existingVariantTypes) {
            $options = $sku->options->map(function ($option) use ($existingVariantTypes) {
                $typeIndex = collect($existingVariantTypes)->search(
                    fn ($type) => (int) ($type['id'] ?? 0) === (int) $option->variant_type_id
                );

                $variantIndex = $typeIndex === false
                    ? false
                    : collect($existingVariantTypes[$typeIndex]['variants'])->search(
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
                'is_active' => (bool) $sku->is_active,
                'options' => $options,
            ];
        })->filter(fn ($sku) => count($sku['options']) === count($existingVariantTypes))->values()->all()
        : [];

    $initialSkus = old('skus', $existingSkus);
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
    class="mt-8 rounded-xl border border-gray-200 p-5"
>
    <div class="mb-4">
        <h3 class="font-semibold text-gray-800">Jenis Varian</h3>
        <p class="mt-1 text-sm text-gray-500">
            Isi nama jenis varian dan pilihan yang tersedia. Contoh: Rasa — Original, Cokelat.
            Produk tanpa varian dapat menggunakan Pilihan — Standar.
        </p>
    </div>

    <div id="variant-types-container" class="space-y-3"></div>

    <button
        type="button"
        id="add-variant-type"
        class="mt-3 rounded-lg border border-brand-dark px-3 py-2 text-sm font-medium text-brand-dark hover:bg-gray-50"
    >
        + Tambah Jenis Varian
    </button>

    <div class="mt-7 border-t border-gray-200 pt-6">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-semibold text-gray-800">Daftar SKU</h3>
                <p class="mt-1 text-sm text-gray-500">
                    Kombinasi varian dibuat otomatis. Isi kode SKU, harga, dan stok untuk setiap kombinasi.
                </p>
            </div>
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

    let variantTypes = JSON.parse(builder.dataset.initialVariants || '[]');
    let skuRows = JSON.parse(builder.dataset.initialSkus || '[]');

    if (!variantTypes.length) {
        variantTypes = [{
            name: 'Pilihan',
            affects_price: false,
            variants: [{ name: 'Standar', image: '', is_active: true }]
        }];
    }

    // Pastikan produk selalu memiliki minimal satu baris SKU.
    if (!skuRows.length) {
        skuRows = [{
            id: null,
            sku: '',
            price: '',
            stock: 0,
            is_active: true,
            options: variantTypes.map((type, variant_type_index) => ({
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

    function typeIsReady(type) {
        return String(type.name || '').trim() !== '' &&
            (type.variants || []).some(variant => String(variant.name || '').trim() !== '');
    }

    function readyTypes() {
        return variantTypes.filter(typeIsReady);
    }

    function optionKey(typeIndex, variantIndex) {
        return `${typeIndex}:${variantIndex}`;
    }

    function rowKey(options) {
        return (options || []).map(option =>
            optionKey(Number(option.variant_type_index), Number(option.variant_index))
        ).join('|');
    }

    productStockWrapper?.classList.toggle(
        'hidden',
        variantTypes.length > 0
    );

    function generateSkuCombinations() {
        const activeTypes = variantTypes.map((type, index) => ({
            type,
            index
        }));

        // Semua jenis varian harus sudah memiliki nama dan minimal satu pilihan.
        if (!activeTypes.length || !activeTypes.every(item => typeIsReady(item.type))) {
            return;
        }

        captureSkuRows();

        const previousRows = [...skuRows];
        const usedRows = new Set();

        // Ambil pilihan yang namanya tidak kosong.
        const choices = activeTypes.map(({ type, index }) => ({
            typeIndex: index,
            variants: (type.variants || [])
                .map((variant, variantIndex) => ({
                    variant,
                    variantIndex
                }))
                .filter(item => String(item.variant.name || '').trim() !== '')
        }));

        // Bentuk seluruh kombinasi menggunakan Cartesian Product.
        let combinations = [[]];

        choices.forEach(({ typeIndex, variants }) => {
            combinations = combinations.flatMap(combination =>
                variants.map(({ variantIndex }) => [
                    ...combination,
                    {
                        variant_type_index: typeIndex,
                        variant_index: variantIndex
                    }
                ])
            );
        });

        // Pertahankan data SKU lama jika kombinasi sebelumnya masih cocok.
        skuRows = combinations.map(options => {
            const existingIndex = previousRows.findIndex((row, index) => {
                if (usedRows.has(index)) return false;

                return (row.options || []).every(oldOption =>
                    options.some(option =>
                        Number(option.variant_type_index) === Number(oldOption.variant_type_index) &&
                        Number(option.variant_index) === Number(oldOption.variant_index)
                    )
                );
            });

            if (existingIndex !== -1) {
                usedRows.add(existingIndex);

                return {
                    ...previousRows[existingIndex],
                    options
                };
            }

            return {
                id: null,
                sku: '',
                price: '',
                stock: 0,
                is_active: true,
                options
            };
        });
    }

    function collectVariantData() {
        const updatedTypes = [];

        variantContainer.querySelectorAll('.variant-type-item').forEach((typeElement, typeIndex) => {
            const type = {
                id: typeElement.querySelector(`[name="variant_types[${typeIndex}][id]"]`)?.value || null,
                name: typeElement.querySelector(`[name="variant_types[${typeIndex}][name]"]`)?.value || '',
                affects_price: false,
                variants: []
            };

            typeElement.querySelectorAll('.variant-item').forEach((variantElement, variantIndex) => {
                type.variants.push({
                    id: variantElement.querySelector(`[name="variant_types[${typeIndex}][variants][${variantIndex}][id]"]`)?.value || null,
                    name: variantElement.querySelector(`[name="variant_types[${typeIndex}][variants][${variantIndex}][name]"]`)?.value || '',
                    image: variantElement.dataset.image || '',
                    is_active: true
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
                <span class="variant-item inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 py-1 pl-3 pr-1.5 text-sm text-blue-700"
                      data-image="${escapeHtml(variant.image || '')}">
                    ${variant.id ? `<input type="hidden" name="variant_types[${typeIndex}][variants][${variantIndex}][id]" value="${escapeHtml(variant.id)}">` : ''}
                    <input type="hidden"
                        name="variant_types[${typeIndex}][variants][${variantIndex}][name]"
                        value="${escapeHtml(variant.name)}">
                    <input type="hidden"
                        name="variant_types[${typeIndex}][variants][${variantIndex}][is_active]"
                        value="1">
                    <span class="font-medium text-blue-700">${escapeHtml(variant.name)}</span>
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

            typeElement.innerHTML = `
                ${type.id ? `<input type="hidden" name="variant_types[${typeIndex}][id]" value="${escapeHtml(type.id)}">` : ''}
                <input type="hidden" name="variant_types[${typeIndex}][affects_price]" value="0">
                <div class="mb-3 flex items-center gap-2">
                    <h4 class="text-sm font-semibold text-gray-800">Variasi ${typeIndex + 1}</h4>
                </div>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-[minmax(180px,0.8fr)_minmax(0,2fr)_auto] md:items-start">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Nama jenis varian</label>
                        <input type="text"
                            name="variant_types[${typeIndex}][name]"
                            value="${escapeHtml(type.name)}"
                            placeholder="Contoh: Rasa"
                            required
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-gray-600">Tambah pilihan</label>
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="text" data-new-variant-name
                                placeholder="Ketik nama pilihan, misalnya Original"
                                class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                            <button type="button" data-add-variant
                                class="whitespace-nowrap rounded-lg border border-brand-dark px-3 py-2 text-sm font-medium text-brand-dark hover:bg-gray-50">
                                + Tambah Pilihan
                            </button>
                        </div>
                        <div class="mt-2 flex min-h-8 flex-wrap gap-2" data-variant-chips>
                            ${chipsHtml}
                        </div>
                    </div>
                    <button type="button" data-remove-type="${typeIndex}"
                        class="mt-5 rounded-lg px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40"
                        ${variantTypes.length <= 1 ? 'disabled title="Minimal satu jenis varian"' : ''}>
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </button>
                </div>
            `;

            variantContainer.appendChild(typeElement);
        });
    }

    function renderSkuTable() {
        const activeTypes = variantTypes.map((type, index) => ({ type, index })).filter(item => typeIsReady(item.type));
        const ready = activeTypes.length > 0 && activeTypes.length === variantTypes.length;

        skuHead.innerHTML = `
            <tr>
                ${activeTypes.map(({ type }) => `<th class="px-3 py-3 text-left font-semibold text-gray-600">${escapeHtml(type.name)}</th>`).join('')}
                <th class="px-3 py-3 text-left font-semibold text-gray-600">SKU <span class="text-red-500">*</span></th>
                <th class="px-3 py-3 text-left font-semibold text-gray-600">Harga (Rp) <span class="text-red-500">*</span></th>
                <th class="px-3 py-3 text-left font-semibold text-gray-600">Stok <span class="text-red-500">*</span></th>
                <th class="px-3 py-3 text-center font-semibold text-gray-600">Aktif</th>
                <th class="px-3 py-3 text-center font-semibold text-gray-600">Aksi</th>
            </tr>
        `;

        skuEmptyMessage.classList.toggle('hidden', ready);
        skuTableWrapper.classList.toggle('hidden', !ready);

        if (!ready) {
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
            name: '',
            affects_price: false,
            variants: []
        });
        renderAll();
    });

    variantContainer.addEventListener('click', function (event) {
        const typeElement = event.target.closest('.variant-type-item');
        if (!typeElement) return;

        const typeIndex = Array.from(variantContainer.children).indexOf(typeElement);
        captureSkuRows();
        variantTypes = collectVariantData();

        const addVariantButton = event.target.closest('[data-add-variant]');
        if (addVariantButton) {
            const input = typeElement.querySelector('[data-new-variant-name]');
            const name = input?.value.trim() || '';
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

            variantTypes[typeIndex].variants.push({
                name,
                image: '',
                is_active: true
            });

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
        if (removeType && variantTypes.length > 1) {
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
            captureSkuRows();
            variantTypes = collectVariantData();

            generateSkuCombinations();
            renderSkuTable();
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

        captureSkuRows();
        variantTypes = collectVariantData();
        renderSkuTable();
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

    const form = builder.closest('form');
    if (form) {
        form.addEventListener('submit', function () {
            captureSkuRows();
        });
    }
      
    renderAll();
});
</script>
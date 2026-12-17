@php
    $selectedProductIds = collect(old('product_ids', $discount?->products?->modelKeys() ?? []))
        ->map(fn ($id) => (string) $id);

    $savedProductSizes = $discount
        ? $discount->sizeVariants->groupBy(fn ($variant) => $variant->pivot->product_id)
            ->map(fn ($variants) => $variants->modelKeys())->all()
        : [];

    $selectedProductSizes = old('product_sizes', $savedProductSizes);
    $selectedCategoryIds = collect(old('category_ids', $discount?->categories?->modelKeys() ?? []))->map(fn ($id) => (string) $id);

    $discountValue = old('discount_value', $discount?->discount_value);
    $discountValue = $discountValue !== null
        ? rtrim(rtrim(number_format((float) $discountValue, 2, '.', ''), '0'), '.')
        : '';
@endphp

<form action="{{ $discount ? route('admin.discounts.update', $discount) : route('admin.discounts.store') }}" method="POST" class="space-y-5">
    @csrf
    @if ($discount)
        @method('PUT')
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-5">
            <h2 class="font-semibold text-slate-900">Informasi promo</h2>
            <p class="mt-1 text-sm text-slate-500">Gunakan nama yang mudah dikenali, misalnya Promo Ramadan atau Diskon Hari Kemerdekaan.</p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="promotion_name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama promo <span class="text-rose-600">*</span></label>
                <input id="promotion_name" name="promotion_name" type="text" required maxlength="160" value="{{ old('promotion_name', $discount?->promotion_name) }}" placeholder="Contoh: Promo Hari Kemerdekaan" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-brand-dark focus:ring-2 focus:ring-brand-dark/10">
                @error('promotion_name') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">Keterangan promo <span class="font-normal text-slate-400">(opsional)</span></label>
                <textarea id="description" name="description" rows="3" maxlength="2000" placeholder="Jelaskan tema atau alasan promo ini diadakan." class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-brand-dark focus:ring-2 focus:ring-brand-dark/10">{{ old('description', $discount?->description) }}</textarea>
                @error('description') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="promotion_type" class="mb-1.5 block text-sm font-medium text-slate-700">Jenis promo <span class="text-rose-600">*</span></label>
                <select id="promotion_type" name="promotion_type" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                    <option value="product" @selected(old('promotion_type', $discount?->promotion_type ?? 'product') === 'product')>Diskon produk otomatis</option>
                    <option value="voucher" @selected(old('promotion_type', $discount?->promotion_type ?? 'product') === 'voucher')>Promo menggunakan kode voucher</option>
                </select>
                @error('promotion_type')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div id="voucher-batch-field" class="{{ old('promotion_type', $discount?->promotion_type ?? 'product') === 'voucher' ? '' : 'hidden' }}">
                <label for="voucher_id" class="mb-1.5 block text-sm font-medium text-slate-700">Batch voucher <span class="text-rose-600">*</span></label>
                <select id="voucher_id" name="voucher_id" class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm">
                    <option value="">Pilih batch voucher</option>
                    @foreach($vouchers as $voucher)
                        <option value="{{ $voucher->id }}" @selected((string) old('voucher_id', $discount?->voucher_id) === (string) $voucher->id)>{{ $voucher->event_name }} — {{ number_format($voucher->total_vouchers) }} kode</option>
                    @endforeach
                </select>
                @error('voucher_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                <p class="mt-1 text-xs text-slate-500">Satu batch hanya dapat digunakan oleh satu promo.</p>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-5">
            <h2 class="font-semibold text-slate-900">Produk, kategori, dan potongan</h2>
            <p class="mt-1 text-sm text-slate-500">Pilih produk dan ukuran yang akan didiskon. Sesama diskon produk otomatis pada produk yang sama tidak boleh memiliki jadwal bertumpuk. Produk yang sama tetap boleh dipilih pada promo voucher.</p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <label class="block text-sm font-medium text-slate-700">Produk yang ikut promo <span class="text-rose-600">*</span></label>
                    <span id="selected-product-count" class="text-xs font-semibold text-brand-dark">{{ $selectedProductIds->count() }} produk dipilih</span>
                </div>
                <p class="mb-3 text-xs text-slate-500">
                    Pilih produk, lalu tentukan ukuran yang mendapat diskon. Jika ukuran tidak dicentang, promo berlaku untuk semua ukuran produk tersebut.
                </p>

                <div class="max-h-[34rem] space-y-3 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50 p-3">
                    @forelse ($products as $product)
                        @php
                            $sizeType = $product->variantTypes->first(
                                fn ($type) => $type->is_active
                                    && mb_strtolower(trim($type->name)) === 'ukuran'
                            );
                            $sizeVariants = ($sizeType?->variants ?? collect())
                                ->where('is_active', true);
                            $isProductSelected = $selectedProductIds->contains((string) $product->id);
                            $checkedSizeIds = collect($selectedProductSizes[$product->id] ?? [])
                                ->map(fn ($id) => (string) $id);
                        @endphp

                        <div class="discount-product-card rounded-xl border border-slate-200 bg-white p-3 transition"
                            data-product-card="{{ $product->id }}">
                            <label class="flex cursor-pointer items-start gap-3">
                                <input
                                    class="discount-product-checkbox mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-dark focus:ring-brand-dark"
                                    type="checkbox"
                                    name="product_ids[]"
                                    value="{{ $product->id }}"
                                    @checked($isProductSelected)
                                >
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-slate-800">{{ $product->name }}</span>
                                    <span class="mt-1 block text-xs text-slate-500">Harga mulai Rp {{ number_format((int) ($product->skus->min('price') ?? $product->price), 0, ',', '.') }}</span>
                                </span>
                            </label>

                            <div class="discount-size-panel {{ $isProductSelected ? '' : 'hidden' }} mt-3 border-t border-slate-100 pt-3 pl-7">
                                @if ($sizeVariants->isNotEmpty())
                                    <p class="mb-2 text-xs font-semibold text-slate-600">Pilih ukuran yang mendapat diskon:</p>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($sizeVariants as $variant)
                                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs text-slate-700 hover:border-brand-dark/40">
                                                <input
                                                    type="checkbox"
                                                    name="product_sizes[{{ $product->id }}][]"
                                                    value="{{ $variant->id }}"
                                                    class="discount-size-checkbox h-3.5 w-3.5 rounded border-slate-300 text-brand-dark focus:ring-brand-dark"
                                                    @disabled(! $isProductSelected)
                                                    @checked($checkedSizeIds->contains((string) $variant->id))
                                                >
                                                {{ $variant->name }}
                                            </label>
                                        @endforeach
                                    </div>
                                    <p class="mt-2 text-xs text-slate-400">Jika semua ukuran dibiarkan tidak dicentang, seluruh ukuran akan mengikuti promo.</p>
                                    @error("product_sizes.{$product->id}") <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                                @else
                                    <p class="text-xs text-slate-500">Produk ini tidak memiliki variasi Ukuran. Promo berlaku untuk seluruh SKU produk.</p>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Belum ada produk. Tambahkan produk terlebih dahulu sebelum membuat promo.</p>
                    @endforelse
                </div>
                @error('product_ids') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                @error('product_sizes') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="discount_type" class="mb-1.5 block text-sm font-medium text-slate-700">Jenis diskon <span class="text-rose-600">*</span></label>
                <select id="discount_type" name="discount_type" required class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-brand-dark focus:ring-2 focus:ring-brand-dark/10">
                    <option value="percentage" @selected(old('discount_type', $discount?->discount_type ?? 'percentage') === 'percentage')>Persentase (%)</option>
                    <option value="fixed" @selected(old('discount_type', $discount?->discount_type) === 'fixed')>Potongan harga (Rp)</option>
                </select>
                @error('discount_type') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="discount_value" class="mb-1.5 block text-sm font-medium text-slate-700">Nilai potongan <span class="text-rose-600">*</span></label>
                <div class="flex overflow-hidden rounded-lg border border-slate-300 focus-within:border-brand-dark focus-within:ring-2 focus-within:ring-brand-dark/10">
                    <input id="discount_value" name="discount_value" type="number" required min="0.01" step="0.01" value="{{ $discountValue }}" class="min-w-0 flex-1 border-0 px-3.5 py-2.5 text-sm text-slate-900 outline-none focus:ring-0">
                    <span id="discount-unit" class="flex min-w-12 items-center justify-center border-l border-slate-200 bg-slate-50 px-3 text-sm font-medium text-slate-500">%</span>
                </div>
                <p id="discount-help" class="mt-1.5 text-xs text-slate-500">Masukkan persentase antara 0 sampai 100.</p>
                @error('discount_value') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div id="voucher-limit-fields" class="sm:col-span-2 {{ old('promotion_type', $discount?->promotion_type ?? 'product') === 'voucher' ? '' : 'hidden' }}">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="max_discount" class="mb-1.5 block text-sm font-medium text-slate-700">Maksimal potongan (Rp, opsional)</label>
                        <input id="max_discount" name="max_discount" type="number" min="1" step="1" value="{{ old('max_discount', $discount?->max_discount) }}" placeholder="Contoh: 10000" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Khusus persentase. Kosongkan jika tidak dibatasi.</p>
                        @error('max_discount')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="min_purchase" class="mb-1.5 block text-sm font-medium text-slate-700">Minimum belanja (Rp)</label>
                        <input id="min_purchase" name="min_purchase" type="number" min="0" step="1" value="{{ old('min_purchase', $discount?->min_purchase ?? 0) }}" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm">
                        @error('min_purchase')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-5">
            <h2 class="font-semibold text-slate-900">Masa berlaku</h2>
            <p class="mt-1 text-sm text-slate-500">Jadwalkan promo untuk tanggal tertentu, seperti awal bulan, hari besar, atau hari nasional. Semua waktu menggunakan WIB (Asia/Jakarta).</p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="starts_at" class="mb-1.5 block text-sm font-medium text-slate-700">Mulai pada <span class="text-rose-600">*</span><span class="font-normal text-slate-400"> (WIB)</span></label>
                <input id="starts_at" name="starts_at" type="datetime-local" required value="{{ old('starts_at', $discount?->starts_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-brand-dark focus:ring-2 focus:ring-brand-dark/10">
                @error('starts_at') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="ends_at" class="mb-1.5 block text-sm font-medium text-slate-700">Berakhir pada <span class="font-normal text-slate-400">(WIB, opsional)</span></label>
                <input id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', $discount?->ends_at?->format('Y-m-d\TH:i')) }}" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-brand-dark focus:ring-2 focus:ring-brand-dark/10">
                <p class="mt-1.5 text-xs text-slate-500">Kosongkan jika promo tidak memiliki tanggal akhir.</p>
                @error('ends_at') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
            @error('schedule')
                <p class="sm:col-span-2 rounded-lg bg-rose-50 px-3.5 py-3 text-sm text-rose-700">{{ $message }}</p>
            @enderror
        </div>
    </section>

    <section class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
        <label for="is_active" class="flex cursor-pointer items-start gap-3">
            <input type="hidden" name="is_active" value="0">
            <input id="is_active" name="is_active" type="checkbox" value="1" @checked((bool) old('is_active', $discount?->is_active ?? true)) class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-dark focus:ring-brand-dark">
            <span>
                <span class="block text-sm font-semibold text-slate-800">Aktifkan promo</span>
                <span class="mt-1 block text-xs text-slate-500">Promo aktif akan diterapkan otomatis sesuai jadwal.</span>
            </span>
        </label>

        <div class="flex flex-col-reverse gap-3 sm:flex-row">
            <a href="{{ route('admin.discounts.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-center text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-brand-dark px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-accent">{{ $discount ? 'Simpan Perubahan' : 'Simpan Promo' }}</button>
        </div>
    </section>
</form>

<script>
    (() => {
        const typeInput = document.getElementById('discount_type');
        const valueInput = document.getElementById('discount_value');
        const productCheckboxes = [...document.querySelectorAll('.discount-product-checkbox')];
        const selectedCount = document.getElementById('selected-product-count');
        const unit = document.getElementById('discount-unit');
        const help = document.getElementById('discount-help');
        const promotionType = document.getElementById('promotion_type');
        const voucherBatchField = document.getElementById('voucher-batch-field');
        const voucherLimitFields = document.getElementById('voucher-limit-fields');
        const voucherInput = document.getElementById('voucher_id');

        if (!typeInput || !valueInput) return;

        const updateProducts = () => {
            const selectedProducts = productCheckboxes.filter((checkbox) => checkbox.checked);

            selectedCount.textContent = `${selectedProducts.length} produk dipilih`;

            document.querySelectorAll('.discount-product-card').forEach((card) => {
                const checkbox = card.querySelector('.discount-product-checkbox');
                const panel = card.querySelector('.discount-size-panel');
                if (panel) {
                    panel.classList.toggle('hidden', !checkbox.checked);
                    panel.querySelectorAll('.discount-size-checkbox').forEach((sizeCheckbox) => {
                        sizeCheckbox.disabled = !checkbox.checked;
                    });
                }
            });
        };

        const updatePromotionType = () => {
            const isVoucher = promotionType?.value === 'voucher';
            voucherBatchField?.classList.toggle('hidden', !isVoucher);
            voucherLimitFields?.classList.toggle('hidden', !isVoucher);
            if (voucherInput) voucherInput.required = isVoucher;
        };

        const updateDiscountInput = () => {
            const isPercentage = typeInput.value === 'percentage';

            unit.textContent = isPercentage ? '%' : 'Rp';
            valueInput.step = isPercentage ? '0.01' : '1';
            valueInput.min = isPercentage ? '0.01' : '1';
            valueInput.removeAttribute('max');
            help.textContent = isPercentage
                ? 'Masukkan persentase lebih dari 0 sampai dengan 100.'
                : 'Potongan nominal akan divalidasi berdasarkan harga SKU termurah yang terkena promo.';
        };

        productCheckboxes.forEach((checkbox) => checkbox.addEventListener('change', updateProducts));
        typeInput.addEventListener('change', updateDiscountInput);
        promotionType?.addEventListener('change', updatePromotionType);

        updateProducts();
        updateDiscountInput();
        updatePromotionType();
    })();
</script>

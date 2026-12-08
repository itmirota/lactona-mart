@php
    $editing = isset($origin) && $origin->exists;
@endphp

<form
    id="shipping-origin-form"
    action="{{ $editing ? route('admin.shipping-origins.update', $origin) : route('admin.shipping-origins.store') }}"
    method="POST"
    class="space-y-5"
    data-destination-search-url="{{ route('cart.shipping.destinations') }}"
>
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <section class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div>
            <label for="shipping-origin-name" class="mb-1.5 block text-sm font-semibold text-slate-700">Nama lokasi</label>
            <input
                id="shipping-origin-name"
                name="name"
                type="text"
                value="{{ old('name', $origin->name ?? '') }}"
                required
                maxlength="150"
                class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-dark focus:ring-brand-dark"
                placeholder="Contoh: Gudang Lactona Maguwoharjo"
            >
            @error('name')
                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="shipping-origin-address" class="mb-1.5 block text-sm font-semibold text-slate-700">Alamat lengkap titik kirim</label>
            <textarea
                id="shipping-origin-address"
                name="address"
                rows="3"
                required
                maxlength="2000"
                class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-dark focus:ring-brand-dark"
                placeholder="Nama jalan, nomor, kelurahan/desa, kecamatan, kabupaten/kota, dan kode pos"
            >{{ old('address', $origin->address ?? '') }}</textarea>
            @error('address')
                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="shipping-origin-destination-query" class="mb-1.5 block text-sm font-semibold text-slate-700">Wilayah asal RajaOngkir</label>
            <p class="mb-2 text-xs leading-relaxed text-slate-500">
                Cari kelurahan, kecamatan, kota, atau kode pos. Pilih salah satu hasil agar sistem menyimpan ID wilayah RajaOngkir yang benar.
            </p>
            <div class="relative">
                <input
                    id="shipping-origin-destination-query"
                    type="search"
                    autocomplete="off"
                    value="{{ old('destination_label', $origin->rajaongkir_destination ?? '') }}"
                    class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-dark focus:ring-brand-dark"
                    placeholder="Contoh: Maguwoharjo, Sleman"
                >
                <div
                    id="shipping-origin-destination-results"
                    hidden
                    class="absolute inset-x-0 top-full z-20 mt-1 max-h-60 overflow-y-auto rounded-lg border border-slate-200 bg-white py-1 shadow-lg"
                ></div>
            </div>
            <input
                id="shipping-origin-destination-id"
                name="destination_id"
                type="hidden"
                value="{{ old('destination_id', $origin->rajaongkir_destination_id ?? '') }}"
            >
            <input
                id="shipping-origin-destination-label"
                name="destination_label"
                type="hidden"
                value="{{ old('destination_label', $origin->rajaongkir_destination ?? '') }}"
            >
            <p id="shipping-origin-destination-status" class="mt-2 text-xs font-medium text-brand-dark" role="status">
                @if (old('destination_id', $origin->rajaongkir_destination_id ?? null))
                    Wilayah asal tersimpan: {{ old('destination_label', $origin->rajaongkir_destination ?? '') }}
                @endif
            </p>
            <p id="shipping-origin-destination-error" class="mt-2 text-sm text-red-600" role="alert">
                @error('destination_id'){{ $message }}@enderror
                @error('destination_label'){{ $message }}@enderror
            </p>
        </div>

        <div>
            <label for="shipping-origin-sort-order" class="mb-1.5 block text-sm font-semibold text-slate-700">Urutan tampilan</label>
            <input
                id="shipping-origin-sort-order"
                name="sort_order"
                type="number"
                min="0"
                max="65535"
                value="{{ old('sort_order', $origin->sort_order ?? 0) }}"
                class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-dark focus:ring-brand-dark sm:max-w-xs"
            >
            @error('sort_order')
                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="space-y-3 border-t border-slate-100 pt-4">
            <label class="flex cursor-pointer items-start gap-3">
                <input type="hidden" name="is_active" value="0">
                <input
                    name="is_active"
                    type="checkbox"
                    value="1"
                    @checked((bool) old('is_active', $origin->is_active ?? true))
                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-dark focus:ring-brand-dark"
                >
                <span>
                    <span class="block text-sm font-semibold text-slate-700">Tampilkan ke customer</span>
                    <span class="mt-0.5 block text-xs text-slate-500">Lokasi nonaktif tidak muncul di keranjang.</span>
                </span>
            </label>
            @error('is_active')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror

            <label class="flex cursor-pointer items-start gap-3">
                <input type="hidden" name="is_default" value="0">
                <input
                    name="is_default"
                    type="checkbox"
                    value="1"
                    @checked((bool) old('is_default', $origin->is_default ?? false))
                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-dark focus:ring-brand-dark"
                >
                <span>
                    <span class="block text-sm font-semibold text-slate-700">Jadikan lokasi utama</span>
                    <span class="mt-0.5 block text-xs text-slate-500">Lokasi utama akan terpilih otomatis saat customer membuka keranjang.</span>
                </span>
            </label>
            @error('is_default')
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </section>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <a href="{{ route('admin.shipping-origins.index') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            Batal
        </a>
        <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-brand-dark px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-accent focus:outline-none focus:ring-2 focus:ring-brand-dark focus:ring-offset-2">
            {{ $editing ? 'Simpan Perubahan' : 'Tambah Lokasi' }}
        </button>
    </div>
</form>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('shipping-origin-form');
        const queryInput = document.getElementById('shipping-origin-destination-query');
        const destinationIdInput = document.getElementById('shipping-origin-destination-id');
        const destinationLabelInput = document.getElementById('shipping-origin-destination-label');
        const resultsContainer = document.getElementById('shipping-origin-destination-results');
        const statusMessage = document.getElementById('shipping-origin-destination-status');
        const errorMessage = document.getElementById('shipping-origin-destination-error');

        if (!form || !queryInput || !destinationIdInput || !destinationLabelInput || !resultsContainer) {
            return;
        }

        let searchTimer = null;
        let searchSequence = 0;

        queryInput.addEventListener('input', () => {
            const query = queryInput.value.trim();
            const sequence = ++searchSequence;

            destinationIdInput.value = '';
            destinationLabelInput.value = '';
            statusMessage.textContent = '';
            errorMessage.textContent = '';
            resultsContainer.replaceChildren();
            resultsContainer.hidden = true;
            window.clearTimeout(searchTimer);

            if (query.length < 3) {
                return;
            }

            searchTimer = window.setTimeout(() => searchDestinations(query, sequence), 350);
        });

        form.addEventListener('submit', event => {
            if (destinationIdInput.value && destinationLabelInput.value) {
                return;
            }

            event.preventDefault();
            errorMessage.textContent = 'Pilih wilayah asal dari hasil pencarian RajaOngkir terlebih dahulu.';
            queryInput.focus();
        });

        async function searchDestinations(query, sequence) {
            const url = new URL(form.dataset.destinationSearchUrl, window.location.origin);
            url.searchParams.set('query', query);

            try {
                const response = await fetch(url.toString(), {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                const result = await response.json();

                if (sequence !== searchSequence) {
                    return;
                }

                if (!response.ok) {
                    throw new Error(result.message || 'Pencarian wilayah belum dapat dilakukan.');
                }

                const destinations = Array.isArray(result.destinations) ? result.destinations : [];

                if (destinations.length === 0) {
                    errorMessage.textContent = 'Wilayah tidak ditemukan. Coba nama kecamatan, kota, atau kode pos.';
                    return;
                }

                destinations.forEach(destination => {
                    const option = document.createElement('button');
                    option.type = 'button';
                    option.className = 'block w-full px-3 py-2.5 text-left text-sm text-slate-700 transition hover:bg-brand-light/40';
                    option.textContent = destination.label;
                    option.addEventListener('click', () => {
                        destinationIdInput.value = String(destination.id);
                        destinationLabelInput.value = String(destination.label);
                        queryInput.value = String(destination.label);
                        statusMessage.textContent = 'Wilayah asal tersimpan: ' + destination.label;
                        errorMessage.textContent = '';
                        resultsContainer.replaceChildren();
                        resultsContainer.hidden = true;
                    });
                    resultsContainer.append(option);
                });

                resultsContainer.hidden = false;
            } catch (error) {
                if (sequence === searchSequence) {
                    errorMessage.textContent = error.message || 'Pencarian wilayah gagal. Coba lagi.';
                }
            }
        }
    });
</script>

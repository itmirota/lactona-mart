@extends('layouts.admin')

@section('title', 'Edit Produk')
@section('page-heading', 'Edit Produk')

@section('content')
@php
    $nutritionEnabled = old('nutrition_facts_enabled', !empty($product->nutrition_facts));
    $hasNutritionErrors = $errors->has('nutrition_facts')
        || collect($errors->keys())->contains(fn ($key) => str_starts_with($key, 'nutrition_facts.'));
    $oldRemoveCurrent = (string) old('remove_current_image', '0') === '1';
    $oldRemoveGallery = array_map('strval', (array) old('remove_gallery_images', []));
    $oldPrimary = old('primary_image', $product->image ? 'current' : ($product->images->first() ? 'gallery:' . $product->images->first()->id : ''));
@endphp

<div class="mx-auto max-w-7xl space-y-6">
    {{-- Header --}}
    <div class="flex flex-col gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
        <div class="min-w-0">
            <div class="inline-flex items-center gap-1.5 rounded-full bg-brand-light px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-brand-dark">
                <span class="h-1.5 w-1.5 rounded-full bg-brand-dark"></span>
                Katalog Lactona Mart
            </div>
            <h1 class="mt-2.5 text-2xl font-bold tracking-tight text-slate-900">Edit Produk</h1>
            <p class="mt-1 truncate text-sm text-slate-500">
                Memperbarui informasi <span class="font-semibold text-slate-700">{{ $product->name }}</span>
                <span class="ml-1 rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-medium text-slate-500 tabular-nums">#{{ $product->id }}</span>
            </p>
        </div>
        <a href="{{ route('admin.products.index') }}"
            class="inline-flex w-fit shrink-0 items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0 7-7m-7 7h18"/>
            </svg>
            Kembali
        </a>
    </div>

    {{-- Form card --}}
    <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
        <form action="{{ route('admin.products.update', $product) }}" method="POST" enctype="multipart/form-data"
            class="space-y-8 p-5 sm:p-6 lg:p-8"
            data-product-wizard
            data-start-step="{{ $hasNutritionErrors ? 2 : 1 }}">
            @csrf
            @method('PUT')

            {{-- Stepper 2 langkah --}}
            <div class="rounded-2xl border border-slate-100 bg-slate-50/80 px-4 py-5 sm:px-8">
                <ol class="relative grid grid-cols-2" aria-label="Langkah formulir produk">
                    {{-- Track garis penghubung Step 1 dan Step 2 --}}
                    <li aria-hidden="true"
                        class="pointer-events-none absolute left-1/4 right-1/4 top-4 z-0 h-1 -translate-y-1/2 overflow-hidden rounded-full bg-gray-200">

                        <span data-step-progress
                            class="block h-full w-0 rounded-full bg-brand-dark transition-[width] duration-500 ease-in-out motion-reduce:transition-none">
                        </span>

                    </li>
                    <li data-step-indicator="1" class="relative z-10 flex min-w-0 flex-col items-center gap-2 text-center text-xs font-semibold text-gray-500 sm:text-sm">
                        <span data-step-marker class="relative flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-bold text-gray-600 transition-colors duration-300">1</span>
                        <span class="px-1">Informasi Produk</span>
                    </li>
                    <li data-step-indicator="2" class="relative z-10 flex min-w-0 flex-col items-center gap-2 text-center text-xs font-semibold text-gray-500 sm:text-sm">
                        <span data-step-marker class="relative flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-bold text-gray-600 transition-colors duration-300">2</span>
                        <span class="px-1">Nutrition Facts</span>
                    </li>
                </ol>
            </div>

            {{-- Step 1: Informasi Produk --}}
            <section data-product-step="1" class="space-y-8">
                {{-- Sub-section: Informasi Dasar --}}
                <div class="space-y-5">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="text-base font-bold text-slate-900">Informasi Dasar</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Perbarui nama, kategori, status tayang, dan deskripsi produk.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label for="name" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Nama Produk <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="name" id="name" value="{{ old('name', $product->name) }}" required maxlength="255"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/40 px-4 py-2.5 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-brand-dark focus:bg-white focus:ring-2 focus:ring-brand-dark/15">
                            @error('name') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 gap-4 md:col-span-2 md:grid-cols-[minmax(0,1fr)_auto] md:items-start">
                            {{-- Kategori Produk --}}
                            <div>
                                <label for="category_id" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                    Kategori Produk <span class="text-rose-500">*</span>
                                </label>
                                <select name="category_id" id="category_id" required
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50/40 px-4 py-2.5 text-sm text-slate-800 outline-none transition focus:border-brand-dark focus:bg-white focus:ring-2 focus:ring-brand-dark/15">
                                    <option value="">-- Pilih Kategori --</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('category_id')
                                    <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Status Produk --}}
                            <div>
                                <label for="is_active" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                    Status Produk
                                </label>
                                <div class="flex h-[42px] items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/40 px-3.5">
                                    <span class="text-sm font-medium text-slate-700">Aktif</span>
                                    <label class="relative inline-flex cursor-pointer items-center">
                                        <input type="hidden" name="is_active" value="0">
                                        <input
                                            type="checkbox"
                                            name="is_active"
                                            id="is_active"
                                            value="1"
                                            @checked(old('is_active', $product->is_active))
                                            class="peer sr-only"
                                        >
                                        <span class="h-5 w-9 rounded-full bg-slate-300 transition-colors peer-checked:bg-brand-dark peer-focus-visible:ring-2 peer-focus-visible:ring-brand-dark peer-focus-visible:ring-offset-2"></span>
                                        <span class="pointer-events-none absolute left-0.5 top-0.5 h-4 w-4 rounded-full bg-white shadow transition-transform peer-checked:translate-x-4"></span>
                                    </label>
                                </div>
                                @error('is_active')
                                    <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="md:col-span-2">
                            <label for="description" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                Keterangan / Deskripsi
                            </label>
                            <textarea name="description" id="description" rows="4"
                                placeholder="Tuliskan penjelasan singkat mengenai produk, keunggulan, atau saran penyajian..."
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/40 px-4 py-2.5 text-sm leading-relaxed text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-brand-dark focus:bg-white focus:ring-2 focus:ring-brand-dark/15">{{ old('description', $product->description) }}</textarea>
                            @error('description') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                {{-- Sub-section: Galeri Gambar --}}
                <div class="space-y-4 border-t border-slate-100 pt-7">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Galeri Gambar</h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Pilih gambar utama, hapus gambar yang tidak diperlukan, atau tambahkan gambar baru (PNG, JPG, WEBP maks. 2 MB per gambar).
                        </p>
                    </div>

                    <input type="hidden" name="primary_image" id="primary-image" value="{{ $oldPrimary }}">
                    <input type="hidden" name="remove_current_image" id="remove-current-image-input" value="{{ $oldRemoveCurrent ? '1' : '0' }}">

                    <div id="gallery-dropzone"
                        class="group cursor-pointer rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/60 p-6 text-center transition-all duration-200 hover:border-brand-dark hover:bg-brand-light/20">
                        <input type="file" id="gallery-images" name="gallery_images[]" accept="image/png,image/jpeg,image/webp" multiple class="hidden">

                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-slate-400 shadow-sm ring-1 ring-slate-200/80 transition-colors group-hover:text-brand-dark">
                            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M12 16V4m0 0-4 4m4-4 4 4M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>

                        <p class="mt-3 text-sm font-semibold text-brand-dark">
                            Klik untuk menambahkan gambar atau tarik &amp; lepas ke sini
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            Anda dapat memilih beberapa gambar sekaligus.
                        </p>
                    </div>

                    @error('primary_image') <p class="text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    @error('gallery_images') <p class="text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    @foreach ($errors->get('gallery_images.*') as $messages)
                        @foreach ($messages as $message)
                            <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                        @endforeach
                    @endforeach
                    @foreach ($errors->get('remove_gallery_images.*') as $messages)
                        @foreach ($messages as $message)
                            <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
                        @endforeach
                    @endforeach

                    <div id="product-image-list" class="grid grid-cols-2 gap-3.5 sm:grid-cols-3 md:grid-cols-4">
                        @if ($product->image)
                            <div
                                class="product-image-card relative rounded-2xl border border-slate-200 bg-white p-2 shadow-sm transition-all {{ $oldRemoveCurrent ? 'hidden' : '' }}"
                                data-image-type="current"
                                data-image-value="current"
                            >
                                <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-slate-100 via-slate-50 to-white p-2">
                                    <span data-primary-badge class="hidden absolute left-2 top-2 z-10 rounded-full bg-brand-dark px-2 py-0.5 text-[10px] font-bold text-white shadow-sm">
                                        Utama
                                    </span>
                                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="h-32 w-full object-contain">
                                </div>

                                <button type="button" data-select-primary="current"
                                    class="primary-button mt-2 w-full rounded-xl border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                    Jadikan Utama
                                </button>

                                <button type="button" data-remove-current
                                    class="absolute -right-2 -top-2 flex h-7 w-7 items-center justify-center rounded-full bg-rose-600 text-base font-bold text-white shadow-md transition hover:scale-105 hover:bg-rose-700"
                                    title="Hapus gambar">
                                    ×
                                </button>

                                <p class="mt-1.5 text-center text-[11px] text-slate-500">
                                    Gambar utama saat ini
                                </p>
                            </div>
                        @endif

                        @foreach ($product->images as $galleryImage)
                            @php($isMarkedRemoved = in_array((string) $galleryImage->id, $oldRemoveGallery, true))
                            <div
                                class="product-image-card relative rounded-2xl border border-slate-200 bg-white p-2 shadow-sm transition-all {{ $isMarkedRemoved ? 'hidden' : '' }}"
                                data-image-type="gallery"
                                data-image-value="gallery:{{ $galleryImage->id }}"
                                data-gallery-id="{{ $galleryImage->id }}"
                            >
                                <div class="relative overflow-hidden rounded-xl bg-gradient-to-br from-slate-100 via-slate-50 to-white p-2">
                                    <span data-primary-badge class="hidden absolute left-2 top-2 z-10 rounded-full bg-brand-dark px-2 py-0.5 text-[10px] font-bold text-white shadow-sm">
                                        Utama
                                    </span>
                                    <img src="{{ $galleryImage->image_url }}" alt="Galeri {{ $product->name }}" class="h-32 w-full object-contain">
                                </div>

                                <button type="button" data-select-primary="gallery:{{ $galleryImage->id }}"
                                    class="primary-button mt-2 w-full rounded-xl border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                    Jadikan Utama
                                </button>

                                <input type="checkbox" name="remove_gallery_images[]" value="{{ $galleryImage->id }}"
                                    @checked($isMarkedRemoved) class="hidden" data-remove-gallery-input>

                                <button type="button" data-remove-gallery
                                    class="absolute -right-2 -top-2 flex h-7 w-7 items-center justify-center rounded-full bg-rose-600 text-base font-bold text-white shadow-md transition hover:scale-105 hover:bg-rose-700"
                                    title="Hapus gambar">
                                    ×
                                </button>

                                <p class="mt-1.5 text-center text-[11px] text-slate-500">
                                    Gambar tersimpan
                                </p>
                            </div>
                        @endforeach
                    </div>

                    <p id="image-empty-message" class="hidden rounded-xl border border-dashed border-slate-200 bg-slate-50/50 py-6 text-center text-xs font-medium text-slate-500">
                        Belum ada gambar produk.
                    </p>
                </div>

                {{-- Sub-section: Varian & SKU --}}
                <div class="border-t border-slate-100 pt-7">
                    @include('admin.products.partials.variant-fields')
                </div>

                {{-- Tombol Navigasi Step 1 --}}
                <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:items-center sm:justify-between">
                    <a href="{{ route('admin.products.index') }}"
                        class="rounded-xl border border-slate-200 bg-white px-6 py-2.5 text-center text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-slate-900">
                        Batal
                    </a>
                    <button type="button" data-step-next
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-dark px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-accent hover:shadow-md focus:outline-none focus:ring-2 focus:ring-brand-dark focus:ring-offset-2">
                        Selanjutnya: Nutrition Facts
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0-7 7m7-7H3"/>
                        </svg>
                    </button>
                </div>
            </section>

            {{-- Step 2: Nutrition Facts --}}
            <section data-product-step="2" class="hidden space-y-6">
                <div class="space-y-5 rounded-2xl border border-slate-200/80 bg-slate-50/40 p-5 sm:p-6">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Nutrition Facts</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Pengisian informasi nilai gizi bersifat opsional.</p>
                        </div>
                        <label class="inline-flex w-fit cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm">
                            <span>Isi Nutrition Facts</span>
                            <span class="relative inline-flex">
                                <input
                                    type="checkbox"
                                    name="nutrition_facts_enabled"
                                    id="nutrition-facts-enabled"
                                    value="1"
                                    role="switch"
                                    @checked($nutritionEnabled)
                                    class="peer sr-only"
                                >
                                <span aria-hidden="true" class="h-5 w-9 rounded-full bg-slate-300 transition-colors peer-checked:bg-brand-dark peer-focus-visible:outline-none peer-focus-visible:ring-2 peer-focus-visible:ring-brand-dark peer-focus-visible:ring-offset-2"></span>
                                <span aria-hidden="true" class="pointer-events-none absolute left-0.5 top-0.5 h-4 w-4 rounded-full bg-white shadow transition-transform peer-checked:translate-x-4"></span>
                            </span>
                        </label>
                    </div>

                    <fieldset id="nutrition-fields-wrapper" class="min-w-0 space-y-6 transition-opacity {{ $nutritionEnabled ? '' : 'opacity-50' }}" {{ $nutritionEnabled ? '' : 'disabled' }}>
                        @include('admin.products.nutrition-fields')
                    </fieldset>
                </div>

                {{-- Tombol Navigasi Step 2 --}}
                <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:items-center sm:justify-between">
                    <button type="button" data-step-previous
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-6 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-slate-900">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0 7-7m-7 7h18"/>
                        </svg>
                        Kembali
                    </button>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-dark px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-accent hover:shadow-md focus:outline-none focus:ring-2 focus:ring-brand-dark focus:ring-offset-2">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 13 4 4L19 7"/>
                        </svg>
                        Simpan Perubahan
                    </button>
                </div>
            </section>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('gallery-images');
    const dropzone = document.getElementById('gallery-dropzone');
    const imageList = document.getElementById('product-image-list');
    const primaryInput = document.getElementById('primary-image');
    const removeCurrentInput = document.getElementById('remove-current-image-input');
    const emptyMessage = document.getElementById('image-empty-message');

    if (!input || !dropzone || !imageList || !primaryInput) return;

    let selectedFiles = [];
    let primaryChoice = primaryInput.value || '';

    function getVisibleCards() {
        return Array.from(imageList.querySelectorAll('.product-image-card'))
            .filter(card => !card.classList.contains('hidden'));
    }

    function hasChoice(value) {
        return value !== '' && getVisibleCards().some(card => card.dataset.imageValue === value);
    }

    function updatePrimary(value) {
        if (!hasChoice(value)) {
            const firstCard = getVisibleCards()[0];
            value = firstCard ? firstCard.dataset.imageValue : '';
        }

        primaryChoice = value;
        primaryInput.value = value;

        imageList.querySelectorAll('.product-image-card').forEach(card => {
            const isPrimary = value !== '' && card.dataset.imageValue === value;

            card.classList.toggle('border-2', isPrimary);
            card.classList.toggle('border-brand-dark', isPrimary);
            card.classList.toggle('ring-2', isPrimary);
            card.classList.toggle('ring-brand-dark/15', isPrimary);
            card.classList.toggle('border-slate-200', !isPrimary);

            const badge = card.querySelector('[data-primary-badge]');
            if (badge) {
                badge.classList.toggle('hidden', !isPrimary);
            }

            const button = card.querySelector('.primary-button');
            if (button) {
                button.textContent = isPrimary ? 'Gambar Utama' : 'Jadikan Utama';
                button.className = isPrimary
                    ? 'primary-button mt-2 w-full rounded-xl bg-brand-dark px-2 py-1.5 text-xs font-semibold text-white transition'
                    : 'primary-button mt-2 w-full rounded-xl border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50';
            }
        });

        updateEmptyMessage();
    }

    function updateEmptyMessage() {
        const hasImages = getVisibleCards().length > 0 || selectedFiles.length > 0;
        emptyMessage.classList.toggle('hidden', hasImages);
    }

    function syncInput() {
        const dataTransfer = new DataTransfer();
        selectedFiles.forEach(file => dataTransfer.items.add(file));
        input.files = dataTransfer.files;
    }

    function renderNewImages() {
        imageList.querySelectorAll('[data-new-image]').forEach(card => card.remove());

        selectedFiles.forEach((file, index) => {
            const wrapper = document.createElement('div');
            const value = `new:${index}`;

            wrapper.dataset.newImage = '1';
            wrapper.dataset.imageValue = value;
            wrapper.className = 'product-image-card relative rounded-2xl border border-slate-200 bg-white p-2 shadow-sm transition-all';

            const imgWrap = document.createElement('div');
            imgWrap.className = 'relative overflow-hidden rounded-xl bg-gradient-to-br from-slate-100 via-slate-50 to-white p-2';

            const badge = document.createElement('span');
            badge.dataset.primaryBadge = '';
            badge.textContent = 'Utama';
            badge.className = 'hidden absolute left-2 top-2 z-10 rounded-full bg-brand-dark px-2 py-0.5 text-[10px] font-bold text-white shadow-sm';

            const image = document.createElement('img');
            image.alt = file.name;
            image.className = 'h-32 w-full object-contain';

            const reader = new FileReader();
            reader.onload = event => {
                image.src = event.target.result;
            };
            reader.readAsDataURL(file);

            imgWrap.append(badge, image);

            const primaryButton = document.createElement('button');
            primaryButton.type = 'button';
            primaryButton.dataset.selectPrimary = value;
            primaryButton.className = 'primary-button mt-2 w-full rounded-xl border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50';
            primaryButton.textContent = 'Jadikan Utama';

            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.textContent = '×';
            removeButton.title = 'Hapus gambar';
            removeButton.className = 'absolute -right-2 -top-2 flex h-7 w-7 items-center justify-center rounded-full bg-rose-600 text-base font-bold text-white shadow-md transition hover:scale-105 hover:bg-rose-700';

            removeButton.addEventListener('click', () => {
                selectedFiles.splice(index, 1);

                if (primaryChoice === value) {
                    primaryChoice = '';
                } else if (primaryChoice.startsWith('new:')) {
                    const oldIndex = Number(primaryChoice.split(':')[1]);
                    if (oldIndex > index) {
                        primaryChoice = `new:${oldIndex - 1}`;
                    }
                }

                syncInput();
                renderNewImages();
                updatePrimary(primaryChoice);
            });

            const fileName = document.createElement('p');
            fileName.textContent = file.name;
            fileName.className = 'mt-1.5 truncate text-center text-[11px] text-slate-500';

            wrapper.append(imgWrap, primaryButton, removeButton, fileName);
            imageList.appendChild(wrapper);
        });

        updatePrimary(primaryChoice);
    }

    function addFiles(files) {
        const validTypes = ['image/png', 'image/jpeg', 'image/webp'];

        Array.from(files).forEach(file => {
            if (!validTypes.includes(file.type)) {
                window.LactonaModal.notify(
                    `${file.name}: format harus PNG, JPG, atau WEBP.`,
                    'error'
                );
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                window.LactonaModal.notify(
                    `${file.name}: ukuran maksimal 2 MB.`,
                    'error'
                );
                return;
            }

            const alreadyAdded = selectedFiles.some(existing =>
                existing.name === file.name &&
                existing.size === file.size &&
                existing.lastModified === file.lastModified
            );

            if (!alreadyAdded) {
                selectedFiles.push(file);
            }
        });

        syncInput();
        renderNewImages();
    }

    imageList.addEventListener('click', async event => {
        const primaryButton = event.target.closest('[data-select-primary]');
        if (primaryButton) {
            updatePrimary(primaryButton.dataset.selectPrimary);
            return;
        }

        const removeCurrentButton = event.target.closest('[data-remove-current]');
        if (removeCurrentButton) {
            if (!await window.LactonaModal.confirm('Hapus gambar utama saat ini?', {
                confirmText: 'Hapus',
            })) return;

            const card = removeCurrentButton.closest('.product-image-card');
            card.classList.add('hidden');
            removeCurrentInput.value = '1';

            if (primaryChoice === 'current') {
                updatePrimary('');
            } else {
                updateEmptyMessage();
            }
            return;
        }

        const removeGalleryButton = event.target.closest('[data-remove-gallery]');
        if (removeGalleryButton) {
            if (!await window.LactonaModal.confirm('Hapus gambar ini?', {
                confirmText: 'Hapus',
            })) return;

            const card = removeGalleryButton.closest('.product-image-card');
            const checkbox = card.querySelector('[data-remove-gallery-input]');
            const value = card.dataset.imageValue;

            checkbox.checked = true;
            card.classList.add('hidden');

            if (primaryChoice === value) {
                updatePrimary('');
            } else {
                updateEmptyMessage();
            }
        }
    });

    dropzone.addEventListener('click', event => {
        if (event.target.closest('button')) return;
        input.click();
    });

    input.addEventListener('change', function () {
        addFiles(this.files);
    });

    dropzone.addEventListener('dragover', event => {
        event.preventDefault();
        dropzone.classList.add('border-brand-dark', 'bg-brand-light/20');
    });

    dropzone.addEventListener('dragleave', () => {
        dropzone.classList.remove('border-brand-dark', 'bg-brand-light/20');
    });

    dropzone.addEventListener('drop', event => {
        event.preventDefault();
        dropzone.classList.remove('border-brand-dark', 'bg-brand-light/20');
        addFiles(event.dataTransfer.files);
    });

    updatePrimary(primaryChoice);
    updateEmptyMessage();
});
// Sinkronisasi animasi garis Stepper
document.addEventListener('DOMContentLoaded', function () {

    const wizard = document.querySelector('[data-product-wizard]');

    if (!wizard) return;

    const step2 = wizard.querySelector('[data-product-step="2"]');
    const progressLine = wizard.querySelector('[data-step-progress]');

    if (!step2 || !progressLine) return;

    function syncStepLine() {
        const onStep2 = !step2.classList.contains('hidden');

        progressLine.style.width = onStep2 ? '100%' : '0%';
    }

    // Pantau perubahan langkah formulir
    const observer = new MutationObserver(syncStepLine);

    observer.observe(step2, {
        attributes: true,
        attributeFilter: ['class'],
    });

    // Sinkronisasi kondisi awal
    syncStepLine();

});
</script>
@endsection
@extends('layouts.admin')

@section('title', 'Produk')
@section('page-heading', 'Manajemen Produk')

@section('content')
    @php
        $isGrid = $filters['view'] === 'grid';
        $hasFilters = $filters['search'] !== ''
            || $filters['category_id'] !== ''
            || $filters['status'] !== 'all'
            || $filters['stock'] !== 'all'
            || $filters['variant'] !== 'all'
            || $filters['sort'] !== 'newest';

        $percentOfTotal = fn ($count) => $totalProducts > 0
            ? min(100, round(($count / $totalProducts) * 100))
            : 0;

        $activePercent = $percentOfTotal($activeProducts);
        $lowStockPercent = $percentOfTotal($lowStockProducts);
        $outOfStockPercent = $percentOfTotal($outOfStockProducts);

        $summaryCards = [
            [
                'label' => 'Total Produk',
                'value' => $totalProducts,
                'note' => 'Seluruh katalog terdaftar',
                'icon' => 'package',
                'color' => 'text-blue-700',
                'cardBg' => 'from-blue-50/70 via-white to-white border-blue-100/80 hover:border-blue-300',
                'glow' => 'bg-blue-200/40',
                'iconBox' => 'bg-gradient-to-br from-blue-600 to-sky-500 text-white shadow-blue-200',
            ],
            [
                'label' => 'Produk Aktif',
                'value' => $activeProducts,
                'note' => number_format($inactiveProducts, 0, ',', '.') . ' produk nonaktif',
                'icon' => 'check',
                'color' => 'text-emerald-700',
                'cardBg' => 'from-emerald-50/70 via-white to-white border-emerald-100/80 hover:border-emerald-300',
                'glow' => 'bg-emerald-200/40',
                'iconBox' => 'bg-gradient-to-br from-emerald-600 to-teal-500 text-white shadow-emerald-200',
            ],
            [
                'label' => 'Stok Menipis',
                'value' => $lowStockProducts,
                'note' => $lowStockThreshold === 0 ? 'Batas stok menipis nonaktif' : 'Stok tersedia 1–' . $lowStockThreshold . ' pcs',
                'icon' => 'warning',
                'color' => 'text-amber-700',
                'cardBg' => 'from-amber-50/80 via-white to-white border-amber-100/90 hover:border-amber-300',
                'glow' => 'bg-amber-200/40',
                'iconBox' => 'bg-gradient-to-br from-amber-500 to-orange-400 text-white shadow-amber-200',
            ],
            [
                'label' => 'Stok Habis',
                'value' => $outOfStockProducts,
                'note' => 'Stok tersedia 0 pcs',
                'icon' => 'empty',
                'color' => 'text-rose-700',
                'cardBg' => 'from-rose-50/75 via-white to-white border-rose-100/90 hover:border-rose-300',
                'glow' => 'bg-rose-200/40',
                'iconBox' => 'bg-gradient-to-br from-rose-600 to-pink-500 text-white shadow-rose-200',
            ],
        ];

        $money = fn ($price) => 'Rp ' . number_format((int) $price, 0, ',', '.');
        $qty = fn ($number) => number_format((int) $number, 0, ',', '.');

        $statusLabels = ['all' => 'Semua Status', 'active' => 'Aktif', 'inactive' => 'Nonaktif'];
        $stockFilterLabels = ['all' => 'Semua Kondisi', 'safe' => 'Stok Aman', 'low' => 'Stok Menipis', 'empty' => 'Stok Habis'];
        $variantLabels = ['all' => 'Semua Produk', 'with' => 'Dengan Varian Aktif', 'without' => 'Tanpa Varian Aktif'];
        $sortLabels = [
            'newest' => 'Produk Terbaru',
            'oldest' => 'Produk Terlama',
            'name_asc' => 'Nama A–Z',
            'name_desc' => 'Nama Z–A',
            'price_asc' => 'Harga Awal Terendah',
            'price_desc' => 'Harga Awal Tertinggi',
            'stock_asc' => 'Stok Terendah',
            'stock_desc' => 'Stok Tertinggi',
        ];

        $activeChips = [];
        if ($filters['search'] !== '') {
            $activeChips[] = ['label' => 'Cari: "' . \Illuminate\Support\Str::limit($filters['search'], 24) . '"', 'remove' => ['search' => '']];
        }
        if ($filters['category_id'] !== '') {
            $catName = $categories->firstWhere('id', (int) $filters['category_id'])?->name ?? 'Kategori';
            $activeChips[] = ['label' => 'Kategori: ' . $catName, 'remove' => ['category_id' => '']];
        }
        if ($filters['status'] !== 'all') {
            $activeChips[] = ['label' => 'Status: ' . ($statusLabels[$filters['status']] ?? $filters['status']), 'remove' => ['status' => 'all']];
        }
        if ($filters['stock'] !== 'all') {
            $activeChips[] = ['label' => 'Stok: ' . ($stockFilterLabels[$filters['stock']] ?? $filters['stock']), 'remove' => ['stock' => 'all']];
        }
        if ($filters['variant'] !== 'all') {
            $activeChips[] = ['label' => 'Varian: ' . ($variantLabels[$filters['variant']] ?? $filters['variant']), 'remove' => ['variant' => 'all']];
        }
        if ($filters['sort'] !== 'newest') {
            $activeChips[] = ['label' => 'Urut: ' . ($sortLabels[$filters['sort']] ?? $filters['sort']), 'remove' => ['sort' => 'newest']];
        }

        $rows = $products->getCollection()->map(function ($product) use ($lowStockThreshold, $money) {
            $physical = (int) $product->physical_stock;
            $reserved = (int) $product->reserved_stock;
            $available = (int) $product->available_stock;
            $stockState = $available === 0 ? 'empty' : ($available <= $lowStockThreshold ? 'low' : 'safe');
            $stockLabels = ['empty' => 'Stok habis', 'low' => 'Stok menipis', 'safe' => 'Stok aman'];
            $stockColors = [
                'empty' => ['text' => 'text-rose-700', 'badge' => 'bg-rose-50 text-rose-700 ring-rose-200/80', 'bar' => 'bg-rose-500'],
                'low' => ['text' => 'text-amber-700', 'badge' => 'bg-amber-50 text-amber-800 ring-amber-200/80', 'bar' => 'bg-amber-500'],
                'safe' => ['text' => 'text-emerald-700', 'badge' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80', 'bar' => 'bg-emerald-500'],
            ];
            $availablePercent = $physical > 0 ? min(100, max(0, ($available / $physical) * 100)) : 0;
            $reservedPercent = $physical > 0 ? min(100 - $availablePercent, max(0, ($reserved / $physical) * 100)) : 0;
            $activeTypes = $product->variantTypes->filter(
                fn ($type) => $type->is_active && $type->variants->contains('is_active', true)
            );
            $min = $product->min_active_price;
            $max = $product->max_active_price;
            $priceLabel = $min === null ? '—' : ($min == $max ? $money($min) : $money($min) . ' – ' . $money($max));

            return [
                'product' => $product,
                'physical' => $physical,
                'reserved' => $reserved,
                'available' => $available,
                'stockLabel' => $stockLabels[$stockState],
                'colors' => $stockColors[$stockState],
                'availablePercent' => $availablePercent,
                'reservedPercent' => $reservedPercent,
                'activeTypes' => $activeTypes,
                'priceLabel' => $priceLabel,
                'photoCount' => (int) $product->images_count + ($product->image ? 1 : 0),
                'hasPromo' => $product->currentDiscounts->isNotEmpty(),
                'hasNutrition' => ! empty($product->nutrition_facts),
            ];
        });
    @endphp

    <div class="space-y-6">
        {{-- Header --}}
        <div class="-mt-2 lg:-mt-5 flex flex-col gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <div class="inline-flex items-center gap-1.5 rounded-full bg-brand-light px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-brand-dark">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-dark"></span>
                    Katalog Lactona Mart
                </div>
                <h1 class="mt-2.5 text-2xl font-bold tracking-tight text-slate-900">Manajemen Produk</h1>
                <p class="mt-1 text-sm text-slate-500">Kelola katalog, harga dasar, varian SKU, dan persediaan produk secara real-time.</p>
            </div>
            <a href="{{ route('admin.products.create') }}"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-brand-dark px-5 py-3 text-sm font-semibold text-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-accent hover:shadow-md focus:outline-none focus:ring-2 focus:ring-brand-dark focus:ring-offset-2">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 5v14M5 12h14" stroke-width="2.2" stroke-linecap="round"/>
                </svg>
                Tambah Produk
            </a>
        </div>

        {{-- Statistik global --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($summaryCards as $card)
                <div
                    class="group relative overflow-hidden rounded-3xl border bg-gradient-to-br p-5 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg {{ $card['cardBg'] }}">
                    {{-- Efek glow dekoratif --}}
                    <span aria-hidden="true" class="pointer-events-none absolute -right-8 -top-8 h-28 w-28 rounded-full blur-2xl transition-transform duration-500 group-hover:scale-125 {{ $card['glow'] }}"></span>

                    <div class="relative flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ $card['label'] }}</p>
                            <p class="mt-2 text-3xl font-extrabold tracking-tight tabular-nums {{ $card['color'] }}">{{ $qty($card['value']) }}</p>
                            <p class="mt-2 text-xs text-slate-500">{{ $card['note'] }}</p>
                        </div>
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl shadow-md transition-transform duration-300 group-hover:rotate-3 group-hover:scale-105 {{ $card['iconBox'] }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                @switch($card['icon'])
                                    @case('package')
                                        <path d="M12 3 3 7.5 12 12l9-4.5L12 3ZM3 7.5V17l9 4 9-4V7.5M12 12v9"/>
                                        @break
                                    @case('check')
                                        <circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>
                                        @break
                                    @case('warning')
                                        <path d="m10.3 4-8 14a1.9 1.9 0 0 0 1.7 3h16a1.9 1.9 0 0 0 1.7-3l-8-14a1.9 1.9 0 0 0-3.4 0ZM12 9v4m0 4h.01"/>
                                        @break
                                    @default
                                        <path d="M3 7h18v13H3zM3 7l3-4h12l3 4M9 11l6 6m0-6-6 6"/>
                                @endswitch
                            </svg>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Peringatan persediaan global --}}
        @if ($lowStockProducts + $outOfStockProducts > 0)
            @php
                $totalAlert = $lowStockProducts + $outOfStockProducts;
                $hasEmpty = $outOfStockProducts > 0;
            @endphp
            <section role="status"
                class="group relative overflow-hidden rounded-3xl border bg-gradient-to-r p-5 shadow-sm transition-shadow duration-300 hover:shadow-md {{ $hasEmpty ? 'border-rose-200/80 from-rose-50/70 via-amber-50/50 to-white' : 'border-amber-200/80 from-amber-50/80 via-amber-50/30 to-white' }}">
                {{-- Efek glow dekoratif --}}
                <span aria-hidden="true"
                    class="pointer-events-none absolute -left-10 -top-10 h-32 w-32 rounded-full blur-2xl {{ $hasEmpty ? 'bg-rose-200/40' : 'bg-amber-200/45' }}"></span>
                <span aria-hidden="true"
                    class="pointer-events-none absolute inset-y-4 left-0 w-1 rounded-r-full bg-gradient-to-b {{ $hasEmpty ? 'from-rose-500 to-amber-400' : 'from-amber-500 to-orange-400' }}"></span>

                <div class="relative flex flex-col gap-4 pl-2 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex min-w-0 items-start gap-3.5">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br text-white shadow-md {{ $hasEmpty ? 'from-rose-500 to-amber-500 shadow-rose-200' : 'from-amber-500 to-orange-400 shadow-amber-200' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="m10.3 4-8 14a1.9 1.9 0 0 0 1.7 3h16a1.9 1.9 0 0 0 1.7-3l-8-14a1.9 1.9 0 0 0-3.4 0ZM12 9v4m0 4h.01"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-sm font-bold text-slate-900">Perhatian Persediaan</h2>
                                <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $hasEmpty ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800' }}">
                                    <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-current"></span>
                                    Perlu dicek
                                </span>
                            </div>
                            <p class="mt-1 text-sm leading-relaxed text-slate-600">
                                <strong class="font-bold text-slate-900 tabular-nums">{{ $qty($totalAlert) }} produk</strong>
                                memiliki stok tersedia rendah atau habis
                                <span class="text-slate-500">(mencakup produk aktif &amp; nonaktif).</span>
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 sm:pl-14 lg:shrink-0 lg:pl-0">
                        @if ($lowStockProducts > 0)
                            <a href="{{ route('admin.products.index', ['stock' => 'low', 'view' => $filters['view'], 'per_page' => $filters['per_page']]) }}#katalog-produk"
                                data-stock-shortcut
                                class="inline-flex items-center gap-2 rounded-2xl border border-amber-200 bg-white px-3.5 py-2 text-xs font-semibold text-amber-800 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-amber-300 hover:bg-amber-50 hover:shadow">
                                <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                                <span class="tabular-nums">{{ $qty($lowStockProducts) }} Stok Menipis</span>
                                <svg class="h-3.5 w-3.5 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="m9 18 6-6-6-6" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </a>
                        @endif
                        @if ($outOfStockProducts > 0)
                            <a href="{{ route('admin.products.index', ['stock' => 'empty', 'view' => $filters['view'], 'per_page' => $filters['per_page']]) }}#katalog-produk"
                                data-stock-shortcut
                                class="inline-flex items-center gap-2 rounded-2xl border border-rose-200 bg-white px-3.5 py-2 text-xs font-semibold text-rose-700 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-rose-300 hover:bg-rose-50 hover:shadow">
                                <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                                <span class="tabular-nums">{{ $qty($outOfStockProducts) }} Stok Habis</span>
                                <svg class="h-3.5 w-3.5 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="m9 18 6-6-6-6" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </a>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 shadow-sm">
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke-width="1.8"/><path d="M12 8v4m0 4h.01" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                    <div>
                        <p class="font-semibold">Tindakan belum berhasil dilakukan.</p>
                        <ul class="mt-1.5 list-disc space-y-1 pl-4 text-xs sm:text-sm">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            {{-- Judul daftar produk --}}
            <div class="flex flex-col gap-4 border-b border-slate-100 px-5 pt-3 pb-3 sm:flex-row sm:items-center sm:justify-between sm:px-6 sm:pt-4 sm:pb-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Daftar Produk</h2>
                    <p class="mt-0.5 text-sm text-slate-500">
                        Menampilkan <span class="font-semibold text-slate-800 tabular-nums">{{ $qty($products->firstItem() ?? 0) }}–{{ $qty($products->lastItem() ?? 0) }}</span>
                        dari <span class="font-semibold text-slate-800 tabular-nums">{{ $qty($products->total()) }}</span> produk
                        @if ($hasFilters)
                            <span class="font-medium text-brand-dark">(hasil filter)</span>
                        @endif
                    </p>
                </div>
            </div>

            {{-- Filter server-side --}}
            <form action="{{ route('admin.products.index') }}" method="GET" class="flex flex-col gap-4 border-b border-slate-200/80 bg-slate-50/70 px-5 pt-1 pb-5 sm:px-6 sm:pt-1 sm:pb-6">
                <input type="hidden" name="view" value="{{ $filters['view'] }}" data-view-input>

                <div class="flex flex-col gap-3 lg:flex-row lg:items-end">
                    <div class="flex-1">
                        <label for="product-search" class="mb-1.5 block text-xs font-semibold text-slate-600">Cari Produk</label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3.5 top-3 h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" stroke-width="1.9"/><path d="m16 16 4 4" stroke-width="1.9" stroke-linecap="round"/>
                            </svg>
                            <input id="product-search" type="search" name="search" value="{{ $filters['search'] }}" maxlength="150"
                                placeholder="Cari nama produk, kategori, SKU, atau deskripsi..."
                                class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-700 shadow-sm placeholder:text-slate-400 transition focus:border-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <button type="submit"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-brand-dark px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-accent focus:outline-none focus:ring-2 focus:ring-brand-dark focus:ring-offset-2 sm:flex-none">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M3 5h18l-7 8v5l-4 2v-7L3 5Z" stroke-width="1.8" stroke-linejoin="round"/>
                            </svg>
                            Terapkan
                        </button>
                        <a href="{{ route('admin.products.index', ['view' => $filters['view'], 'per_page' => $filters['per_page']]) }}"
                            class="inline-flex flex-1 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 shadow-sm transition hover:bg-slate-100 hover:text-slate-900 sm:flex-none">
                            Reset
                        </a>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                    <div>
                        <label for="category-filter" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Kategori</label>
                        <select id="category-filter" name="category_id" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) $filters['category_id'] === (string) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="status-filter" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Status</label>
                        <select id="status-filter" name="status" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                            @foreach ($statusLabels as $key => $label)
                                <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="stock-filter" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Stok</label>
                        <select id="stock-filter" name="stock" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                            @foreach ($stockFilterLabels as $key => $label)
                                <option value="{{ $key }}" @selected($filters['stock'] === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="variant-filter" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Varian</label>
                        <select id="variant-filter" name="variant" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                            @foreach ($variantLabels as $key => $label)
                                <option value="{{ $key }}" @selected($filters['variant'] === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="sort-filter" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Urutkan</label>
                        <select id="sort-filter" name="sort" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                            @foreach ($sortLabels as $key => $label)
                                <option value="{{ $key }}" @selected($filters['sort'] === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="per-page" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Per Halaman</label>
                        <select id="per-page" name="per_page" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm transition focus:border-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                            @foreach ([10, 15, 25, 50] as $size)
                                <option value="{{ $size }}" @selected($filters['per_page'] === $size)>{{ $size }} produk</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if (count($activeChips) > 0)
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <span class="text-xs font-medium text-slate-500">Filter aktif:</span>
                        @foreach ($activeChips as $chip)
                            <a href="{{ route('admin.products.index', array_merge($filters, $chip['remove'])) }}"
                                class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-xs font-medium text-slate-700 ring-1 ring-inset ring-slate-200 transition hover:bg-rose-50 hover:text-rose-700 hover:ring-rose-200"
                                title="Hapus filter ini">
                                {{ $chip['label'] }}
                                <svg class="h-3.5 w-3.5 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M6 6l12 12M18 6 6 18" stroke-width="2" stroke-linecap="round"/>
                                </svg>
                            </a>
                        @endforeach
                    </div>
                @endif
            </form>

            {{-- Pilihan tampilan Tabel dan Grid --}}
            <div id="katalog-produk" class="scroll-mt-20 flex flex-wrap items-center justify-end gap-2 bg-white px-5 pt-3 pb-1 sm:px-6">
                <div id="view-toggle" class="relative inline-flex w-fit items-center gap-1 rounded-xl border border-slate-200/70 bg-slate-100/80 p-1" aria-label="Pilihan tampilan">
                    @foreach (['table' => 'Tabel', 'grid' => 'Grid'] as $mode => $label)
                        <a href="{{ route('admin.products.index', array_merge($filters, ['view' => $mode, 'page' => $products->currentPage()])) }}#katalog-produk"
                            data-view-link="{{ $mode }}"
                            @if ($filters['view'] === $mode) aria-current="true" @endif
                            class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold transition-all duration-200 {{ $filters['view'] === $mode ? 'bg-white text-brand-dark shadow-sm ring-1 ring-slate-200/60' : 'text-slate-500 hover:text-slate-800' }}">

                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                @if ($mode === 'table')
                                    <path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>
                                @else
                                    <rect x="3" y="3" width="7" height="7" rx="1.5"/>
                                    <rect x="14" y="3" width="7" height="7" rx="1.5"/>
                                    <rect x="3" y="14" width="7" height="7" rx="1.5"/>
                                    <rect x="14" y="14" width="7" height="7" rx="1.5"/>
                                @endif
                            </svg>

                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Area yang berubah halus saat ganti Tabel/Grid --}}
            <div id="catalog-content" class="transition-all duration-300 ease-out will-change-transform">
                @if ($rows->isEmpty())
                    <div id="product-results" class="flex flex-col items-center px-5 py-16 text-center sm:px-6">
                        <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-light text-brand-dark ring-1 ring-inset ring-brand-dark/10">
                            <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M3 7h18v13H3zM3 7l3-4h12l3 4M9 12h6" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <h3 class="mt-4 text-base font-bold text-slate-900">{{ $totalProducts === 0 ? 'Belum Ada Produk' : 'Produk Tidak Ditemukan' }}</h3>
                        <p class="mt-1.5 max-w-sm text-sm text-slate-500">{{ $totalProducts === 0 ? 'Tambahkan produk pertama untuk memulai pengelolaan katalog Lactona Mart.' : 'Coba ubah kata kunci atau lepas beberapa filter yang sedang aktif.' }}</p>
                        <a href="{{ $totalProducts === 0 ? route('admin.products.create') : route('admin.products.index', ['view' => $filters['view']]) }}"
                            class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand-dark px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-accent">
                            {{ $totalProducts === 0 ? 'Tambah Produk Pertama' : 'Tampilkan Semua Produk' }}
                        </a>
                    </div>
                @elseif ($isGrid)
                    {{-- Grid view: soft padded product cards --}}
                    <div id="product-results" class="grid gap-5 px-5 pt-2 pb-5 sm:grid-cols-2 sm:px-6 sm:pt-2 sm:pb-6 xl:grid-cols-3">
                        @foreach ($rows as $row)
                            @php($product = $row['product'])
                            @php($stockSurface = $row['available'] === 0
                                ? 'bg-rose-50/60 border-rose-200/70'
                                : ($row['available'] <= $lowStockThreshold
                                    ? 'bg-amber-50/60 border-amber-200/70'
                                    : 'bg-emerald-50/50 border-emerald-200/70'))
                            <article class="group flex min-w-0 flex-col rounded-3xl border border-slate-200/80 bg-white p-3 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-slate-300 hover:shadow-xl">
                                {{-- Kanvas gambar --}}
                                <div class="relative aspect-[16/10] w-full overflow-hidden rounded-2xl bg-gradient-to-br from-slate-100 via-slate-50 to-white ring-1 ring-inset ring-slate-200/60">
                                    {{-- Baris atas: ID, promo & status --}}
                                    <div class="absolute inset-x-3 top-3 z-10 flex items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="rounded-full bg-slate-900/75 px-2.5 py-0.5 text-[11px] font-semibold text-white backdrop-blur-sm tabular-nums">#{{ $product->id }}</span>
                                            @if ($row['hasPromo'])
                                                <span class="inline-flex items-center gap-1 rounded-full bg-violet-600 px-2.5 py-0.5 text-[11px] font-semibold text-white shadow-sm">
                                                    <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82ZM7 7h.01" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                    Promo
                                                </span>
                                            @endif
                                        </div>
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/95 px-2.5 py-0.5 text-[11px] font-semibold shadow-sm ring-1 ring-inset backdrop-blur-sm {{ $product->is_active ? 'text-emerald-700 ring-emerald-200' : 'text-slate-600 ring-slate-200' }}">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $product->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                            {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </div>

                                    {{-- Gambar produk --}}
                                    <div class="flex h-full w-full items-center justify-center p-5">
                                        @if ($product->image)
                                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" decoding="async"
                                                class="h-full w-full object-contain drop-shadow-sm transition-transform duration-300 group-hover:scale-105 motion-reduce:transition-none">
                                        @else
                                            <div class="flex flex-col items-center gap-1.5 text-slate-400">
                                                <svg class="h-10 w-10 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path d="M3 7h18v13H3zM3 7l3-4h12l3 4M9 12h6" stroke-width="1.5" stroke-linejoin="round"/>
                                                </svg>
                                                <span class="text-xs font-medium">Belum ada gambar</span>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Baris bawah: info foto & gizi --}}
                                    <div class="absolute inset-x-3 bottom-2.5 z-10 flex items-center justify-between gap-2">
                                        @if ($row['hasNutrition'])
                                            <span class="inline-flex items-center gap-1 rounded-full bg-emerald-600/90 px-2 py-0.5 text-[10px] font-semibold text-white backdrop-blur-sm">
                                                <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path d="m5 12 5 5L20 7" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                                </svg>
                                                Info gizi
                                            </span>
                                        @else
                                            <span></span>
                                        @endif
                                        <span class="inline-flex items-center gap-1 rounded-full bg-white/90 px-2 py-0.5 text-[10px] font-semibold text-slate-600 ring-1 ring-slate-200/70 backdrop-blur-sm">
                                            <svg class="h-3 w-3 opacity-70" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <rect x="3" y="5" width="18" height="14" rx="2" stroke-width="1.8"/><circle cx="9" cy="10" r="1.5" stroke-width="1.6"/><path d="m21 15-4.5-4.5L6 19" stroke-width="1.6" stroke-linejoin="round"/>
                                            </svg>
                                            {{ $row['photoCount'] }} foto
                                        </span>
                                    </div>
                                </div>

                                {{-- Isi keterangan produk --}}
                                <div class="flex flex-1 flex-col gap-3.5 px-2 pb-1 pt-4">
                                    <div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="inline-flex items-center rounded-md bg-brand-light px-2 py-0.5 text-[11px] font-semibold text-brand-dark">
                                                {{ $product->category?->name ?? 'Tanpa Kategori' }}
                                            </span>
                                            <span class="text-[11px] font-medium text-slate-400 tabular-nums">
                                                {{ $product->active_skus }}/{{ $product->total_skus }} SKU aktif
                                            </span>
                                        </div>
                                        <h3 class="mt-2 line-clamp-1 break-words text-[17px] font-bold leading-snug text-slate-900" title="{{ $product->name }}">
                                            {{ $product->name }}
                                        </h3>
                                        @if (filled($product->description))
                                            <p class="mt-1 line-clamp-2 break-words text-xs leading-relaxed text-slate-500">
                                                {{ \Illuminate\Support\Str::limit(strip_tags($product->description), 95) }}
                                            </p>
                                        @else
                                            <p class="mt-1 text-xs italic text-slate-400">Belum ada deskripsi produk.</p>
                                        @endif
                                    </div>

                                    {{-- Harga --}}
                                    <div class="flex items-baseline justify-between gap-2 border-y border-dashed border-slate-200 py-2.5">
                                        <span class="text-xs font-medium text-slate-900">Harga SKU</span>
                                        <p class="text-right text-md font-medium tracking-tight text-slate-900">
                                            {{ $row['priceLabel'] }}
                                        </p>
                                    </div>

                                    {{-- Varian --}}
                                    @if ($row['activeTypes']->isNotEmpty())
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($row['activeTypes'] as $type)
                                                <span class="inline-flex items-center gap-1 rounded-full border border-slate-200/80 bg-slate-50 px-2.5 py-1 text-[11px] font-medium text-slate-700">
                                                    <span>{{ $type->name }}</span>
                                                    <span class="rounded-full bg-white px-1.5 text-[10px] font-bold text-slate-500 tabular-nums ring-1 ring-slate-200/70">
                                                        {{ $type->variants->where('is_active', true)->count() }}
                                                    </span>
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="text-xs text-slate-400">Tanpa varian aktif</p>
                                    @endif

                                    {{-- Panel stok 3 kolom --}}
                                    <div class="mt-auto rounded-2xl border p-3 {{ $stockSurface }}">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-600">Persediaan</span>
                                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 ring-inset {{ $row['colors']['badge'] }}">
                                                {{ $row['stockLabel'] }}
                                            </span>
                                        </div>
                                        <div aria-hidden="true" class="mt-2.5 flex h-1.5 overflow-hidden rounded-full bg-white/80 ring-1 ring-inset ring-slate-200/50">
                                            <div class="{{ $row['colors']['bar'] }} transition-all duration-300" style="width: {{ $row['availablePercent'] }}%"></div>
                                            <div class="bg-amber-400 transition-all duration-300" style="width: {{ $row['reservedPercent'] }}%"></div>
                                        </div>
                                        <div class="mt-3 grid grid-cols-3 divide-x divide-slate-200/80 text-center tabular-nums">
                                            <div class="pr-2">
                                                <p class="text-[10px] font-medium text-slate-500">Fisik</p>
                                                <p class="mt-0.5 text-sm font-bold text-slate-800">{{ $qty($row['physical']) }}</p>
                                            </div>
                                            <div class="px-2">
                                                <p class="text-[10px] font-medium text-amber-700">Reservasi</p>
                                                <p class="mt-0.5 text-sm font-bold text-amber-700">{{ $qty($row['reserved']) }}</p>
                                            </div>
                                            <div class="pl-2">
                                                <p class="text-[10px] font-medium text-slate-500">Tersedia</p>
                                                <p class="mt-0.5 text-sm font-extrabold {{ $row['colors']['text'] }}">{{ $qty($row['available']) }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Aksi --}}
                                <div class="mt-3 flex items-center gap-2 px-1 pb-1">
                                    <a href="{{ route('admin.products.edit', $product->id) }}"
                                        class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-2xl bg-slate-400 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-dark focus:ring-offset-1">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="m15 5 4 4M4 20l4-1L20 7a2.8 2.8 0 0 0-4-4L4 15l-1 5Z" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        Edit Produk
                                    </a>
                                    <form action="{{ route('admin.products.destroy', $product->id) }}" method="POST"
                                        data-confirm="Hapus produk {{ $product->name }}? Data tidak dapat dikembalikan."
                                        data-confirm-title="Konfirmasi Penghapusan"
                                        data-confirm-label="Hapus">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Hapus {{ $product->name }}" title="Hapus produk"
                                            class="flex h-10 w-10 items-center justify-center rounded-2xl border border-rose-200 bg-rose-50/70 text-rose-600 transition hover:border-rose-300 hover:bg-rose-100 focus:outline-none focus:ring-2 focus:ring-rose-300">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path d="M3 6h18M9 6V3h6v3M5 6l1 14h12l1-14M10 10v6m4-6v6" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    {{-- Table view --}}
                    <div id="product-results" class="px-5 pb-5 pt-2 sm:px-6 sm:pb-6">
                        {{-- Legend kecil --}}
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                            <div class="flex flex-wrap items-center gap-4">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                    Stok tersedia
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                                    Direservasi
                                </span>
                            </div>
                            <span>Harga dasar SKU aktif, sebelum promo</span>
                        </div>

                        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-[1040px] border-collapse text-left text-sm">
                                    <thead>
                                        <tr class="border-b border-slate-200/80 bg-gradient-to-b from-slate-50 to-slate-100/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                            <th scope="col" class="w-14 px-4 py-3.5 text-center">No.</th>
                                            <th scope="col" class="min-w-[290px] px-4 py-3.5">Produk</th>
                                            <th scope="col" class="min-w-[170px] px-4 py-3.5">Harga SKU</th>
                                            <th scope="col" class="min-w-[175px] px-4 py-3.5">Varian &amp; SKU</th>
                                            <th scope="col" class="min-w-[220px] px-4 py-3.5">Persediaan</th>
                                            <th scope="col" class="w-28 px-4 py-3.5 text-center">Status</th>
                                            <th scope="col" class="w-32 px-4 py-3.5 text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($rows as $row)
                                            @php($product = $row['product'])
                                            @php($stockSurface = $row['available'] === 0
                                                ? 'bg-rose-50/50 border-rose-200/60'
                                                : ($row['available'] <= $lowStockThreshold
                                                    ? 'bg-amber-50/50 border-amber-200/60'
                                                    : 'bg-emerald-50/40 border-emerald-200/60'))
                                            <tr class="group border-l-2 border-l-transparent transition-colors duration-200 hover:border-l-brand-dark hover:bg-slate-50/90">
                                                {{-- Nomor urut --}}
                                                <td class="px-4 py-4 text-center align-middle">
                                                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-xs font-semibold text-slate-500 tabular-nums transition-colors group-hover:bg-white group-hover:text-brand-dark group-hover:ring-1 group-hover:ring-slate-200">
                                                        {{ $products->firstItem() + $loop->index }}
                                                    </span>
                                                </td>

                                                {{-- Produk --}}
                                                <td class="px-4 py-4 align-middle">
                                                    <div class="flex items-center gap-3.5">
                                                        <div class="relative flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-slate-200/70 bg-gradient-to-br from-slate-100 via-slate-50 to-white p-1.5 shadow-sm">
                                                            @if ($product->image)
                                                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" decoding="async"
                                                                    class="h-full w-full object-contain transition-transform duration-300 group-hover:scale-105 motion-reduce:transition-none">
                                                            @else
                                                                <svg class="h-6 w-6 text-slate-400 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                                    <path d="M3 7h18v13H3zM3 7l3-4h12l3 4M9 12h6" stroke-width="1.6" stroke-linejoin="round"/>
                                                                </svg>
                                                            @endif
                                                        </div>

                                                        <div class="min-w-0 max-w-[260px]">
                                                            <span class="inline-flex items-center rounded-md bg-brand-light px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-brand-dark">
                                                                {{ $product->category?->name ?? 'Tanpa Kategori' }}
                                                            </span>
                                                            <p class="mt-1 line-clamp-1 break-words text-sm font-bold text-slate-900" title="{{ $product->name }}">
                                                                {{ $product->name }}
                                                            </p>
                                                            @if (filled($product->description))
                                                                <p class="mt-0.5 line-clamp-1 break-words text-xs text-slate-500">
                                                                    {{ \Illuminate\Support\Str::limit(strip_tags($product->description), 70) }}
                                                                </p>
                                                            @endif
                                                            <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
                                                                <span class="rounded-md bg-slate-100 px-1.5 py-0.5 font-semibold text-slate-600 tabular-nums">#{{ $product->id }}</span>
                                                                <span class="inline-flex items-center gap-1 rounded-md bg-white px-1.5 py-0.5 font-medium ring-1 ring-inset ring-slate-200/70">
                                                                    <svg class="h-3 w-3 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                                        <rect x="3" y="5" width="18" height="14" rx="2" stroke-width="1.8"/><circle cx="9" cy="10" r="1.5" stroke-width="1.6"/><path d="m21 15-4.5-4.5L6 19" stroke-width="1.6" stroke-linejoin="round"/>
                                                                    </svg>
                                                                    {{ $row['photoCount'] }} foto
                                                                </span>
                                                                @if ($row['hasNutrition'])
                                                                    <span class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-1.5 py-0.5 font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200/70">
                                                                        Info gizi
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>

                                                {{-- Harga SKU --}}
                                                <td class="px-4 py-4 align-middle">
                                                    <p class="whitespace-nowrap text-sm font-bold tracking-tight text-slate-800 tabular-nums">
                                                        {{ $row['priceLabel'] }}
                                                    </p>
                                                    @if ($product->min_active_price === null)
                                                        <p class="mt-1 text-xs italic text-slate-400">Tidak ada SKU aktif</p>
                                                    @endif
                                                    @if ($row['hasPromo'])
                                                        <span class="mt-1.5 inline-flex items-center gap-1 rounded-full bg-violet-600 px-2.5 py-0.5 text-[10px] font-semibold text-white shadow-sm">
                                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                                <path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82ZM7 7h.01" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                                            </svg>
                                                            Promo berlaku
                                                        </span>
                                                    @endif
                                                </td>

                                                {{-- Varian & SKU --}}
                                                <td class="px-4 py-4 align-middle">
                                                    @if ($row['activeTypes']->isNotEmpty())
                                                        <div class="flex flex-wrap gap-1.5">
                                                            @foreach ($row['activeTypes'] as $type)
                                                                <span class="inline-flex items-center gap-1 rounded-full border border-slate-200/80 bg-white px-2.5 py-0.5 text-[11px] font-medium text-slate-700">
                                                                    <span>{{ $type->name }}</span>
                                                                    <span class="rounded-full bg-slate-100 px-1.5 text-[10px] font-bold text-slate-500 tabular-nums">
                                                                        {{ $type->variants->where('is_active', true)->count() }}
                                                                    </span>
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <p class="text-xs italic text-slate-400">Tanpa varian aktif</p>
                                                    @endif
                                                    <p class="mt-2 inline-flex items-center gap-1 rounded-md bg-slate-100/80 px-2 py-0.5 text-[11px] font-semibold text-slate-600 tabular-nums">
                                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                                        {{ $product->active_skus }}/{{ $product->total_skus }} SKU aktif
                                                    </p>
                                                </td>

                                                {{-- Persediaan --}}
                                                <td class="px-4 py-4 align-middle">
                                                    <div class="rounded-xl border p-2.5 {{ $stockSurface }}">
                                                        <div class="flex items-center justify-between gap-2">
                                                            <p class="text-sm font-extrabold tabular-nums {{ $row['colors']['text'] }}">
                                                                {{ $qty($row['available']) }} <span class="text-[11px] font-medium text-slate-500">pcs</span>
                                                            </p>
                                                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 ring-inset {{ $row['colors']['badge'] }}">
                                                                {{ $row['stockLabel'] }}
                                                            </span>
                                                        </div>
                                                        <div aria-hidden="true" class="mt-2 flex h-1.5 overflow-hidden rounded-full bg-white/80 ring-1 ring-inset ring-slate-200/50">
                                                            <div class="{{ $row['colors']['bar'] }} transition-all duration-300" style="width: {{ $row['availablePercent'] }}%"></div>
                                                            <div class="bg-amber-400 transition-all duration-300" style="width: {{ $row['reservedPercent'] }}%"></div>
                                                        </div>
                                                        <div class="mt-2 flex items-center justify-between gap-2 text-[10px] tabular-nums">
                                                            <span class="text-slate-500">Fisik: <strong class="text-slate-700">{{ $qty($row['physical']) }}</strong></span>
                                                            <span class="text-amber-700">Reservasi: <strong>{{ $qty($row['reserved']) }}</strong></span>
                                                        </div>
                                                    </div>
                                                </td>

                                                {{-- Status --}}
                                                <td class="px-4 py-4 text-center align-middle">
                                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $product->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200/80' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                                                        <span class="h-1.5 w-1.5 rounded-full {{ $product->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                                        {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                                                    </span>
                                                </td>

                                                {{-- Aksi --}}
                                                <td class="px-4 py-4 text-center align-middle">
                                                    <div class="flex items-center justify-center gap-1.5">
                                                        <a href="{{ route('admin.products.edit', $product->id) }}"
                                                            aria-label="Ubah {{ $product->name }}" title="Ubah produk"
                                                            class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-brand-dark hover:bg-brand-dark hover:text-white focus:outline-none focus:ring-2 focus:ring-brand-dark">
                                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                                <path d="m15 5 4 4M4 20l4-1L20 7a2.8 2.8 0 0 0-4-4L4 15l-1 5Z" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"/>
                                                            </svg>
                                                        </a>
                                                        <form action="{{ route('admin.products.destroy', $product->id) }}" method="POST"
                                                            data-confirm="Hapus produk {{ $product->name }}? Data tidak dapat dikembalikan."
                                                            data-confirm-title="Konfirmasi Penghapusan"
                                                            data-confirm-label="Hapus">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" aria-label="Hapus {{ $product->name }}" title="Hapus produk"
                                                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-rose-200 bg-rose-50/70 text-rose-600 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-rose-600 hover:bg-rose-600 hover:text-white focus:outline-none focus:ring-2 focus:ring-rose-300">
                                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                                    <path d="M3 6h18M9 6V3h6v3M5 6l1 14h12l1-14M10 10v6m4-6v6" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                                                </svg>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif

                @if ($products->hasPages())
                    <div class="border-t border-slate-100 bg-slate-50/40 px-5 py-4 sm:px-6">
                        {{ $products->links() }}
                    </div>
                @endif
            </div>
        </section>

        {{-- Keterangan persediaan --}}
        <aside class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <div class="flex items-start gap-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600 ring-1 ring-inset ring-blue-100">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke-width="1.9"/><path d="M12 11v5m0-8h.01" stroke-width="1.9" stroke-linecap="round"/>
                    </svg>
                </div>
                <div class="flex-1">
                    <h2 class="text-sm font-bold text-slate-800">Informasi Persediaan &amp; Harga</h2>
                    <div class="mt-2 grid gap-3 text-xs leading-relaxed text-slate-500 md:grid-cols-2">
                        <p>
                            <strong class="text-slate-700">Stok fisik</strong> dihitung dari SKU aktif, sedangkan <strong class="text-slate-700">stok direservasi</strong> berasal dari reservasi berstatus <em>reserved</em>. Stok tersedia adalah selisih keduanya (minimum nol). Status produk aktif tidak menjamin seluruh SKU memiliki stok.
                        </p>
                        <p>
                            <strong class="text-slate-700">Rentang harga</strong> yang tampil adalah harga dasar SKU aktif. Badge <em>Promo berlaku</em> menandakan adanya promo aktif pada produk, namun potongan tidak selalu berlaku untuk setiap SKU.
                        </p>
                    </div>
                </div>
            </div>
        </aside>
    </div>

    <style>
        #catalog-content.is-leaving,
        #catalog-content.is-entering {
            opacity: 0;
            transform: translateY(8px);
        }
        #catalog-content.is-leaving {
            pointer-events: none;
        }
        @media (prefers-reduced-motion: reduce) {
            #catalog-content {
                transition: none !important;
                transform: none !important;
            }
        }
    </style>

    <script>
        (function () {
            const swapCatalog = async (rawUrl, { push = true, scrollToList = false } = {}) => {
                const container = document.getElementById('catalog-content');
                const toggle = document.getElementById('view-toggle');
                if (!container || !toggle) {
                    window.location.href = rawUrl;
                    return;
                }

                const fetchUrl = rawUrl.split('#')[0];
                container.classList.add('is-leaving');

                try {
                    const [res] = await Promise.all([
                        fetch(fetchUrl, {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin',
                        }),
                        new Promise((r) => setTimeout(r, 150)),
                    ]);

                    if (!res.ok) throw new Error('Network error');

                    const html = await res.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const nextContent = doc.getElementById('catalog-content');
                    const nextToggle = doc.getElementById('view-toggle');

                    if (!nextContent || !nextToggle) {
                        window.location.href = rawUrl;
                        return;
                    }

                    container.classList.remove('is-leaving');
                    container.classList.add('is-entering');
                    container.innerHTML = nextContent.innerHTML;
                    toggle.innerHTML = nextToggle.innerHTML;

                    // Sinkronkan jumlah hasil & isi form filter jika tersedia
                    const nextHeader = doc.getElementById('catalog-header');
                    const currHeader = document.getElementById('catalog-header');
                    if (currHeader && nextHeader) {
                        currHeader.innerHTML = nextHeader.innerHTML;
                    }

                    const nextForm = doc.getElementById('catalog-filter-form');
                    const currForm = document.getElementById('catalog-filter-form');
                    if (currForm && nextForm) {
                        currForm.innerHTML = nextForm.innerHTML;
                    } else {
                        const nextViewInput = doc.querySelector('[data-view-input]');
                        const currViewInput = document.querySelector('[data-view-input]');
                        if (currViewInput && nextViewInput) {
                            currViewInput.value = nextViewInput.value;
                        }
                    }

                    requestAnimationFrame(() => {
                        requestAnimationFrame(() => {
                            container.classList.remove('is-entering');
                        });
                    });

                    if (push) {
                        window.history.pushState({ catalogSwap: true }, '', rawUrl);
                    }

                    if (scrollToList) {
                        const target = document.getElementById('katalog-produk');
                        if (target) {
                            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    }
                } catch (err) {
                    window.location.href = rawUrl;
                }
            };

            document.addEventListener('click', (e) => {
                // 1. Klik toggle Tabel / Grid
                const viewLink = e.target.closest('#view-toggle a[data-view-link]');
                if (viewLink) {
                    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                    if (viewLink.getAttribute('aria-current') === 'true') {
                        e.preventDefault();
                        return;
                    }
                    e.preventDefault();
                    swapCatalog(viewLink.href, { push: true, scrollToList: false });
                    return;
                }

                // 2. Klik notifikasi Stok Menipis / Stok Habis
                const stockLink = e.target.closest('a[data-stock-shortcut]');
                if (stockLink) {
                    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                    e.preventDefault();
                    swapCatalog(stockLink.href, { push: true, scrollToList: true });
                }
            });

            window.addEventListener('popstate', () => {
                swapCatalog(window.location.href, { push: false, scrollToList: false });
            });
        })();
    </script>
@endsection
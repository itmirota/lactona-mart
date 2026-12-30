@extends('layouts.admin')

@section('title', 'Kategori Produk')
@section('page-heading', 'Manajemen Kategori Produk')

@section('content')
    @php
        $isPaginator = method_exists($categoryProducts, 'total') && method_exists($categoryProducts, 'getCollection');
        $items = $isPaginator ? $categoryProducts->getCollection() : collect($categoryProducts);
        $totalCategories = $isPaginator ? $categoryProducts->total() : $items->count();

        $hasProductCount = $items->isNotEmpty() && isset($items->first()->products_count);
        $usedCategories = $hasProductCount ? $items->filter(fn ($cat) => (int) $cat->products_count > 0)->count() : null;
        $emptyCategories = $hasProductCount ? $items->filter(fn ($cat) => (int) $cat->products_count === 0)->count() : null;

        $latestCategory = $items->sortByDesc(fn ($cat) => $cat->created_at?->timestamp ?? $cat->id)->first();
        $latestUpdated = $items->filter(fn ($cat) => !empty($cat->updated_at))->sortByDesc('updated_at')->first();

        $summaryCards = [
            [
                'label' => 'Total Kategori',
                'value' => number_format((int) $totalCategories, 0, ',', '.'),
                'note' => 'Total kategori tersimpan di katalog',
                'icon' => 'folder',
                'color' => 'text-blue-700',
                'cardBg' => 'from-blue-50/70 via-white to-white border-blue-100/80 hover:border-blue-300',
                'glow' => 'bg-blue-200/40',
                'iconBox' => 'bg-gradient-to-br from-blue-600 to-sky-500 text-white shadow-blue-200',
                'isText' => false,
            ],
            $hasProductCount
                ? [
                    'label' => 'Kategori Berproduk',
                    'value' => number_format((int) $usedCategories, 0, ',', '.'),
                    'note' => 'Memiliki minimal 1 produk terkait',
                    'icon' => 'check',
                    'color' => 'text-emerald-700',
                    'cardBg' => 'from-emerald-50/70 via-white to-white border-emerald-100/80 hover:border-emerald-300',
                    'glow' => 'bg-emerald-200/40',
                    'iconBox' => 'bg-gradient-to-br from-emerald-600 to-teal-500 text-white shadow-emerald-200',
                    'isText' => false,
                ]
                : [
                    'label' => 'Kategori Terbaru',
                    'value' => $latestCategory?->name ?? '—',
                    'note' => $latestCategory ? 'ID #' . $latestCategory->id . ($latestCategory->created_at ? ' • ' . $latestCategory->created_at->format('d M Y') : '') : 'Belum ada kategori ditambahkan',
                    'icon' => 'sparkles',
                    'color' => 'text-emerald-700',
                    'cardBg' => 'from-emerald-50/70 via-white to-white border-emerald-100/80 hover:border-emerald-300',
                    'glow' => 'bg-emerald-200/40',
                    'iconBox' => 'bg-gradient-to-br from-emerald-600 to-teal-500 text-white shadow-emerald-200',
                    'isText' => true,
                ],
            $hasProductCount
                ? [
                    'label' => 'Kategori Kosong',
                    'value' => number_format((int) $emptyCategories, 0, ',', '.'),
                    'note' => 'Belum terhubung dengan produk mana pun',
                    'icon' => 'inbox',
                    'color' => 'text-amber-700',
                    'cardBg' => 'from-amber-50/80 via-white to-white border-amber-100/90 hover:border-amber-300',
                    'glow' => 'bg-amber-200/40',
                    'iconBox' => 'bg-gradient-to-br from-amber-500 to-orange-400 text-white shadow-amber-200',
                    'isText' => false,
                ]
                : [
                    'label' => 'Pembaruan Terakhir',
                    'value' => $latestUpdated?->updated_at ? $latestUpdated->updated_at->format('d M Y') : '—',
                    'note' => $latestUpdated?->updated_at ? 'Pukul ' . $latestUpdated->updated_at->format('H:i') . ' WIB' : 'Riwayat waktu belum tersedia',
                    'icon' => 'clock',
                    'color' => 'text-amber-700',
                    'cardBg' => 'from-amber-50/80 via-white to-white border-amber-100/90 hover:border-amber-300',
                    'glow' => 'bg-amber-200/40',
                    'iconBox' => 'bg-gradient-to-br from-amber-500 to-orange-400 text-white shadow-amber-200',
                    'isText' => true,
                ],
        ];
    @endphp

    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <div class="inline-flex items-center gap-1.5 rounded-full bg-brand-light px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-brand-dark">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-dark"></span>
                    Katalog Lactona Mart
                </div>
                <h1 class="mt-2.5 text-2xl font-bold tracking-tight text-slate-900">Manajemen Kategori Produk</h1>
                <p class="mt-1 text-sm text-slate-500">Kelola pengelompokan kategori agar produk Lactona Mart lebih terstruktur dan mudah dicari.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('admin.products.index') }}"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-slate-300 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">
                    <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                    Lihat Produk
                </a>
                <a href="{{ route('admin.categoryProducts.create') }}"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-brand-dark px-5 py-3 text-sm font-semibold text-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-accent hover:shadow-md focus:outline-none focus:ring-2 focus:ring-brand-dark focus:ring-offset-2">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 5v14M5 12h14"/>
                    </svg>
                    Tambah Kategori
                </a>
            </div>
        </div>

        {{-- Statistik kategori --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            @foreach ($summaryCards as $card)
                <div class="group relative overflow-hidden rounded-3xl border bg-gradient-to-br p-5 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg {{ $card['cardBg'] }}">
                    <span aria-hidden="true" class="pointer-events-none absolute -right-8 -top-8 h-28 w-28 rounded-full blur-2xl transition-transform duration-500 group-hover:scale-125 {{ $card['glow'] }}"></span>

                    <div class="relative flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ $card['label'] }}</p>
                            <p @class([
                                'mt-2 font-extrabold tracking-tight',
                                'truncate text-xl leading-9' => $card['isText'],
                                'text-3xl tabular-nums' => !$card['isText'],
                                $card['color'],
                            ]) title="{{ $card['value'] }}">
                                {{ $card['value'] }}
                            </p>
                            <p class="mt-2 truncate text-xs text-slate-500">{{ $card['note'] }}</p>
                        </div>
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl shadow-md transition-transform duration-300 group-hover:rotate-3 group-hover:scale-105 {{ $card['iconBox'] }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                @switch($card['icon'])
                                    @case('folder')
                                        <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/>
                                        @break
                                    @case('check')
                                        <circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>
                                        @break
                                    @case('inbox')
                                        <path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11Z"/>
                                        @break
                                    @case('sparkles')
                                        <path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3L12 3Z"/>
                                        @break
                                    @default
                                        <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                                @endswitch
                            </svg>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Daftar Kategori --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-lg font-bold text-slate-900">Daftar Kategori</h2>
                        <span id="category-visible-count" class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 tabular-nums">
                            {{ number_format($items->count(), 0, ',', '.') }} item
                        </span>
                    </div>
                    <p class="mt-0.5 text-sm text-slate-500">Gunakan pencarian cepat untuk menemukan kategori berdasarkan nama atau ID.</p>
                </div>

                @if ($items->isNotEmpty())
                <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                    <div class="relative w-full sm:w-64">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0Z"/>
                            </svg>
                        </span>
                        <input id="category-search-input" type="search" placeholder="Cari nama atau ID kategori..."
                            autocomplete="off"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pl-10 pr-4 text-sm text-slate-700 placeholder-slate-400 transition focus:border-brand-dark focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                    </div>

                    <div id="category-sort-group" role="group" aria-label="Urutkan kategori"
                        class="inline-flex shrink-0 items-center gap-1 rounded-xl border border-slate-200/70 bg-slate-100/80 p-1">
                        <button type="button" data-sort-value="newest" aria-pressed="true"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-white px-3 py-1.5 text-xs font-semibold text-brand-dark shadow-sm ring-1 ring-slate-200/60 transition-all">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 5v14m0 0-5-5m5 5 5-5"/>
                            </svg>
                            Terbaru
                        </button>
                        <button type="button" data-sort-value="oldest" aria-pressed="false"
                            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-500 transition-all hover:text-slate-800">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 19V5m0 0-5 5m5-5 5 5"/>
                            </svg>
                            Terlama
                        </button>
                    </div>
                </div>
            @endif
            </div>

            <div class="p-5 sm:p-6">
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[640px] border-collapse text-left text-sm">
                            <thead>
                                <tr class="border-b-[3px] border-slate-200 bg-gradient-to-b from-slate-50 to-slate-100/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                    <th scope="col" class="w-20 px-5 py-3.5 text-center">No</th>
                                    <th scope="col" class="px-4 py-3.5">Kategori</th>
                                    @if ($hasProductCount)
                                        <th scope="col" class="w-40 px-4 py-3.5 text-center">Produk</th>
                                    @endif
                                    <th scope="col" class="w-48 px-4 py-3.5">Diperbarui</th>
                                    <th scope="col" class="w-28 px-4 py-3.5 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="category-table-body" class="divide-y-2 divide-slate-100">
                                @forelse ($categoryProducts as $category)
                                    @php
                                        $rowNumber = ($isPaginator ? ($categoryProducts->firstItem() ?? 1) : 1) + $loop->index;
                                        $searchText = mb_strtolower($category->id . ' ' . $category->name);
                                        $productCount = $hasProductCount ? (int) $category->products_count : null;
                                    @endphp
                                    <tr data-category-row
                                        data-search="{{ $searchText }}"
                                        data-sort-ts="{{ $category->created_at?->timestamp ?? 0 }}"
                                        data-sort-id="{{ (int) $category->id }}"
                                        class="group border-l-2 border-l-transparent transition-colors duration-200 hover:border-l-brand-dark hover:bg-slate-50/90">
                                        {{-- No --}}
                                        <td class="px-5 py-4 text-center align-middle">
                                            <span data-row-number
                                                class="inline-flex h-7 min-w-[1.75rem] items-center justify-center rounded-lg bg-slate-100 px-2 text-xs font-bold text-slate-600 tabular-nums ring-1 ring-inset ring-slate-200/70">
                                                {{ $rowNumber }}
                                            </span>
                                        </td>

                                        {{-- Kategori --}}
                                        <td class="w-[180px] py-4 align-middle">
                                            <div class="min-w-0">
                                                <p class="truncate font-semibold text-slate-900">{{ $category->name }}</p>
                                                <p class="mt-0.5 text-xs text-slate-400">
                                                    ID #{{ $category->id }}
                                                    @if ($category->created_at)
                                                        <span class="mx-1">•</span> Dibuat {{ $category->created_at->format('d M Y') }}
                                                    @endif
                                                </p>
                                            </div>
                                        </td>

                                        @if ($hasProductCount)
                                            <td class="w-[120px] py-4 text-center align-middle">
                                                <span @class([
                                                    'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset tabular-nums',
                                                    'bg-emerald-50 text-emerald-700 ring-emerald-200/80' => $productCount > 0,
                                                    'bg-amber-50 text-amber-800 ring-amber-200/80' => $productCount === 0,
                                                ])>
                                                    <span @class([
                                                        'h-1.5 w-1.5 rounded-full',
                                                        'bg-emerald-500' => $productCount > 0,
                                                        'bg-amber-500' => $productCount === 0,
                                                    ])></span>
                                                    {{ number_format($productCount, 0, ',', '.') }} Produk
                                                </span>
                                            </td>
                                        @endif

                                        {{-- Diperbarui --}}
                                        <td class="px-4 py-4 align-middle text-xs">
                                            @if ($category->updated_at)
                                                <p class="font-semibold text-slate-700 tabular-nums">{{ $category->updated_at->format('d M Y') }}</p>
                                                <p class="mt-0.5 text-[11px] text-slate-400 tabular-nums">{{ $category->updated_at->format('H:i') }} WIB</p>
                                            @else
                                                <span class="text-slate-400">—</span>
                                            @endif
                                        </td>

                                        {{-- Aksi --}}
                                        <td class="px-4 py-4 text-center align-middle">
                                            <div class="flex items-center justify-center gap-1.5">
                                                <a href="{{ route('admin.categoryProducts.edit', $category->id) }}"
                                                    aria-label="Edit {{ $category->name }}" title="Edit kategori"
                                                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-brand-dark hover:bg-brand-dark hover:text-white focus:outline-none focus:ring-2 focus:ring-brand-dark">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m16.862 4.487 2.651 2.651M6.75 17.25l3.75-.75L19.5 7.5a1.875 1.875 0 0 0-2.65-2.65L7.85 13.85l-1.1 3.4Z"/>
                                                    </svg>
                                                </a>
                                                <form action="{{ route('admin.categoryProducts.destroy', $category->id) }}" method="POST"
                                                    data-confirm="Apakah Anda yakin ingin menghapus kategori {{ $category->name }}? Data tidak dapat dikembalikan."
                                                    data-confirm-title="Konfirmasi Penghapusan"
                                                    data-confirm-label="Hapus">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" aria-label="Hapus {{ $category->name }}" title="Hapus kategori"
                                                        class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-rose-200 bg-rose-50/70 text-rose-600 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-rose-600 hover:bg-rose-600 hover:text-white focus:outline-none focus:ring-2 focus:ring-rose-300">
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 7h12m-10 0 .667 12h6.666L16 7M9 7V4h6v3m-5 4v5m4-5v5"/>
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $hasProductCount ? 5 : 4 }}" class="px-6 py-16 text-center">
                                            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-light text-brand-dark ring-1 ring-inset ring-brand-dark/10">
                                                <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/>
                                                </svg>
                                            </div>
                                            <p class="mt-4 text-base font-bold text-slate-900">Belum ada data kategori</p>
                                            <p class="mt-1 text-sm text-slate-500">Tambahkan kategori pertama untuk mengelompokkan produk di katalog Lactona Mart.</p>
                                            <a href="{{ route('admin.categoryProducts.create') }}"
                                                class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand-dark px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-accent">
                                                Tambah Kategori
                                            </a>
                                        </td>
                                    </tr>
                                @endforelse

                                {{-- State kosong saat pencarian cepat tidak menemukan hasil --}}
                                @if ($items->isNotEmpty())
                                    <tr id="category-search-empty" class="hidden">
                                        <td colspan="{{ $hasProductCount ? 5 : 4 }}" class="px-6 py-12 text-center">
                                            <p class="text-sm font-bold text-slate-800">Kategori tidak ditemukan</p>
                                            <p class="mt-1 text-xs text-slate-500">Coba kata kunci atau nomor ID yang berbeda.</p>
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            @if ($isPaginator && $categoryProducts->hasPages())
                <div class="border-t border-slate-100 bg-slate-50/40 px-5 py-4 sm:px-6">
                    {{ $categoryProducts->links() }}
                </div>
            @endif
        </section>

        {{-- Informasi kategori --}}
        <aside class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <div class="flex items-start gap-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600 ring-1 ring-inset ring-blue-100">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke-width="1.9"/>
                        <path d="M12 11v5m0-8h.01" stroke-width="1.9" stroke-linecap="round"/>
                    </svg>
                </div>
                <div class="flex-1">
                    <h2 class="text-sm font-bold text-slate-800">Panduan Pengelolaan Kategori</h2>
                    <div class="mt-2 grid gap-3 text-xs leading-relaxed text-slate-500 md:grid-cols-2">
                        <p>
                            <strong class="text-slate-700">Struktur katalog</strong> akan lebih mudah dipelihara jika nama kategori singkat, jelas, dan tidak tumpang tindih agar memudahkan proses filter produk maupun laporan.
                        </p>
                        <p>
                            <strong class="text-slate-700">Sebelum menghapus kategori,</strong> pastikan tidak ada produk aktif yang masih bergantung pada kategori tersebut untuk menghindari kekosongan klasifikasi di katalog.
                        </p>
                    </div>
                </div>
            </div>
        </aside>
    </div>

    <script>
    (function () {
        const searchInput = document.getElementById('category-search-input');
        const sortGroup = document.getElementById('category-sort-group');
        const sortButtons = sortGroup ? Array.from(sortGroup.querySelectorAll('[data-sort-value]')) : [];
        const tbody = document.getElementById('category-table-body');
        const emptyRow = document.getElementById('category-search-empty');
        const countBadge = document.getElementById('category-visible-count');

        if (!tbody) return;

        const rows = Array.from(tbody.querySelectorAll('[data-category-row]'));
        if (!rows.length) return;

        const activeClasses = ['bg-white', 'text-brand-dark', 'shadow-sm', 'ring-1', 'ring-slate-200/60'];
        const inactiveClasses = ['text-slate-500', 'hover:text-slate-800'];
        let currentOrder = 'newest';

        const updateSortButtons = () => {
            sortButtons.forEach((btn) => {
                const isActive = btn.dataset.sortValue === currentOrder;
                btn.setAttribute('aria-pressed', String(isActive));
                activeClasses.forEach((cls) => btn.classList.toggle(cls, isActive));
                inactiveClasses.forEach((cls) => btn.classList.toggle(cls, !isActive));
            });
        };

        const applyFilterAndSort = () => {
            const keyword = (searchInput?.value || '').trim().toLowerCase();

            const sorted = [...rows].sort((a, b) => {
                const tsA = Number(a.dataset.sortTs || 0);
                const tsB = Number(b.dataset.sortTs || 0);
                const idA = Number(a.dataset.sortId || 0);
                const idB = Number(b.dataset.sortId || 0);

                const primaryDiff = tsA !== tsB ? tsA - tsB : idA - idB;
                return currentOrder === 'oldest' ? primaryDiff : -primaryDiff;
            });

            let visible = 0;
            sorted.forEach((row) => {
                const text = row.dataset.search || '';
                const match = !keyword || text.includes(keyword);
                row.classList.toggle('hidden', !match);

                if (match) {
                    visible += 1;
                    const numberEl = row.querySelector('[data-row-number]');
                    if (numberEl) numberEl.textContent = String(visible);
                }

                tbody.appendChild(row);
            });

            if (emptyRow) {
                tbody.appendChild(emptyRow);
                emptyRow.classList.toggle('hidden', visible > 0);
            }

            if (countBadge) {
                countBadge.textContent = visible.toLocaleString('id-ID') + ' item';
            }
        };

        searchInput?.addEventListener('input', applyFilterAndSort);

        sortButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const nextOrder = btn.dataset.sortValue;
                if (!nextOrder || nextOrder === currentOrder) return;
                currentOrder = nextOrder;
                updateSortButtons();
                applyFilterAndSort();
            });
        });

        updateSortButtons();
        applyFilterAndSort();
    })();
</script>
@endsection
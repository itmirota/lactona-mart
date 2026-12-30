@extends('layouts.admin')

@section('title', 'Pesanan')
@section('page-heading', 'Manajemen Pesanan')

@section('content')
    @php
        $isPaginator = method_exists($orders, 'total') && method_exists($orders, 'getCollection');
        $pageOrders = $isPaginator ? $orders->getCollection() : collect($orders);
        $totalOrders = $isPaginator ? $orders->total() : $pageOrders->count();

        $pendingCount = $pageOrders->where('status', 'Menunggu Konfirmasi')->count();
        $processingCount = $pageOrders->where('status', 'Diproses')->count();
        $completedCount = $pageOrders->where('status', 'Selesai')->count();

        $currentSearch = request('search');
        $currentStatus = request('status');
        $currentStartDate = request('start_date');
        $currentEndDate = request('end_date');
        $hasActiveFilter = filled($currentSearch) || filled($currentStatus) || filled($currentStartDate) || filled($currentEndDate);

        $summaryCards = [
            [
                'label' => 'Total Pesanan',
                'value' => $totalOrders,
                'note' => $hasActiveFilter ? 'Sesuai filter aktif saat ini' : 'Total pesanan tercatat',
                'icon' => 'bag',
                'color' => 'text-blue-700',
                'cardBg' => 'from-blue-50/70 via-white to-white border-blue-100/80 hover:border-blue-300',
                'glow' => 'bg-blue-200/40',
                'iconBox' => 'bg-gradient-to-br from-blue-600 to-sky-500 text-white shadow-blue-200',
            ],
            [
                'label' => 'Perlu Konfirmasi',
                'value' => $pendingCount,
                'note' => 'Menunggu Konfirmasi',
                'icon' => 'clock',
                'color' => 'text-amber-700',
                'cardBg' => 'from-amber-50/80 via-white to-white border-amber-100/90 hover:border-amber-300',
                'glow' => 'bg-amber-200/40',
                'iconBox' => 'bg-gradient-to-br from-amber-500 to-orange-400 text-white shadow-amber-200',
            ],
            [
                'label' => 'Diproses',
                'value' => $processingCount,
                'note' => 'Sedang disiapkan',
                'icon' => 'box',
                'color' => 'text-indigo-700',
                'cardBg' => 'from-indigo-50/70 via-white to-white border-indigo-100/80 hover:border-indigo-300',
                'glow' => 'bg-indigo-200/40',
                'iconBox' => 'bg-gradient-to-br from-indigo-600 to-blue-500 text-white shadow-indigo-200',
            ],
            [
                'label' => 'Selesai',
                'value' => $completedCount,
                'note' => 'Pesanan Selesai',
                'icon' => 'check',
                'color' => 'text-emerald-700',
                'cardBg' => 'from-emerald-50/70 via-white to-white border-emerald-100/80 hover:border-emerald-300',
                'glow' => 'bg-emerald-200/40',
                'iconBox' => 'bg-gradient-to-br from-emerald-600 to-teal-500 text-white shadow-emerald-200',
            ],
        ];

        $statusOptions = [
            '' => 'Semua',
            'Menunggu Konfirmasi' => 'Menunggu',
            'Diproses' => 'Diproses',
            'Dikirim' => 'Dikirim',
            'Selesai' => 'Selesai',
            'Dibatalkan' => 'Dibatalkan',
        ];

        $statusStyles = [
            'Menunggu Konfirmasi' => ['pill' => 'bg-amber-50 text-amber-800 ring-amber-200/80', 'dot' => 'bg-amber-500 animate-pulse'],
            'Diproses' => ['pill' => 'bg-blue-50 text-blue-700 ring-blue-200/80', 'dot' => 'bg-blue-500'],
            'Dikirim' => ['pill' => 'bg-indigo-50 text-indigo-700 ring-indigo-200/80', 'dot' => 'bg-indigo-500'],
            'Selesai' => ['pill' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80', 'dot' => 'bg-emerald-500'],
            'Dibatalkan' => ['pill' => 'bg-rose-50 text-rose-700 ring-rose-200/80', 'dot' => 'bg-rose-500'],
        ];

        $money = fn ($amount) => 'Rp ' . number_format((float) $amount, 0, ',', '.');
    @endphp

    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <div class="inline-flex items-center gap-1.5 rounded-full bg-brand-light px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-brand-dark">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-dark"></span>
                    Transaksi Lactona Mart
                </div>
                <h1 class="mt-2.5 text-2xl font-bold tracking-tight text-slate-900">Manajemen Pesanan</h1>
                <p class="mt-1 text-sm text-slate-500">Pantau pesanan masuk, periksa detail pelanggan, dan kelola status pemrosesan.</p>
            </div>

            <div id="orders-header-summary" class="flex flex-wrap items-center gap-2">
                @if ($pendingCount > 0)
                    <span class="inline-flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs font-semibold text-amber-800">
                        <span class="h-2 w-2 rounded-full bg-amber-500 animate-pulse"></span>
                        {{ number_format($pendingCount, 0, ',', '.') }} menunggu konfirmasi
                    </span>
                @endif
                <span class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs font-semibold text-slate-600 tabular-nums">
                    Menampilkan {{ number_format($pageOrders->count(), 0, ',', '.') }} dari {{ number_format($totalOrders, 0, ',', '.') }}
                </span>
            </div>
        </div>

        {{-- Statistik pesanan --}}
        <div id="orders-stats" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($summaryCards as $card)
                <div class="group relative overflow-hidden rounded-3xl border bg-gradient-to-br p-5 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg {{ $card['cardBg'] }}">
                    <span aria-hidden="true" class="pointer-events-none absolute -right-8 -top-8 h-28 w-28 rounded-full blur-2xl transition-transform duration-500 group-hover:scale-125 {{ $card['glow'] }}"></span>

                    <div class="relative flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ $card['label'] }}</p>
                            <p class="mt-2 text-3xl font-extrabold tracking-tight tabular-nums {{ $card['color'] }}">{{ number_format((int) $card['value'], 0, ',', '.') }}</p>
                            <p class="mt-2 text-xs text-slate-500">{{ $card['note'] }}</p>
                        </div>
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl shadow-md transition-transform duration-300 group-hover:rotate-3 group-hover:scale-105 {{ $card['iconBox'] }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                @switch($card['icon'])
                                    @case('bag')
                                        <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>
                                        @break
                                    @case('clock')
                                        <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                                        @break
                                    @case('box')
                                        <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>
                                        @break
                                    @default
                                        <circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>
                                @endswitch
                            </svg>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Daftar Pesanan --}}
        <section id="daftar-pesanan" class="rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            {{-- Header --}}
            <div class="px-4 pb-3 pt-4 sm:px-6 sm:pt-5">
                <h2 class="text-lg font-bold tracking-tight text-slate-900">Daftar Pesanan</h2>
                <p class="mt-1 text-sm text-slate-500">Cari dan filter pesanan berdasarkan periode atau status.</p>
            </div>

            @php
                $today = now();
                $todayStr = $today->toDateString();

                $datePresets = [
                    ['label' => 'Semua waktu', 'start' => '', 'end' => ''],
                    ['label' => 'Hari ini', 'start' => $todayStr, 'end' => $todayStr],
                    ['label' => '7 hari terakhir', 'start' => $today->copy()->subDays(6)->toDateString(), 'end' => $todayStr],
                    ['label' => '30 hari terakhir', 'start' => $today->copy()->subDays(29)->toDateString(), 'end' => $todayStr],
                    ['label' => 'Bulan ini', 'start' => $today->copy()->startOfMonth()->toDateString(), 'end' => $todayStr],
                    ['label' => 'Tahun ini', 'start' => $today->copy()->startOfYear()->toDateString(), 'end' => $todayStr],
                ];
            @endphp

            {{-- Toolbar pencarian dan periode --}}
            <div class="border-y border-slate-100 bg-slate-50/70 px-4 py-3 sm:px-6">
                <form id="orders-search-form" method="GET" action="{{ route('admin.orders.index') }}" class="relative flex flex-col gap-3">
                    @if (filled($currentStatus))
                        <input type="hidden" name="status" value="{{ $currentStatus }}">
                    @endif

                    <div class="flex flex-col gap-2.5 lg:flex-row lg:flex-wrap lg:items-end">
                        {{-- Pencarian --}}
                        <div class="min-w-0 flex-1 lg:min-w-[200px]">
                            <label for="order-search" class="mb-1.5 block text-xs font-semibold text-slate-600">Cari Pesanan</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0Z"/>
                                    </svg>
                                </span>
                                <input id="order-search" type="search" name="search" value="{{ $currentSearch }}"
                                    placeholder="Nomor pesanan, nama, atau telepon..."
                                    class="h-11 w-full rounded-xl border border-slate-200 bg-white pl-10 pr-3 text-sm text-slate-700 placeholder:text-slate-400 transition-colors focus:border-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                            </div>
                        </div>

                        {{-- Nilai yang benar-benar diterapkan ke query server --}}
                        <input type="hidden" name="start_date" data-range-committed-start value="{{ $currentStartDate }}" disabled>
                        <input type="hidden" name="end_date" data-range-committed-end value="{{ $currentEndDate }}" disabled>

                        {{-- Fallback bila JavaScript tidak berjalan --}}
                        <noscript>
                            <div class="flex flex-wrap gap-2">
                                <div>
                                    <label for="order-start-fallback" class="mb-1 block text-xs font-semibold text-slate-600">Tanggal awal</label>
                                    <input id="order-start-fallback" type="date" name="start_date" value="{{ $currentStartDate }}" class="h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm">
                                </div>
                                <div>
                                    <label for="order-end-fallback" class="mb-1 block text-xs font-semibold text-slate-600">Tanggal akhir</label>
                                    <input id="order-end-fallback" type="date" name="end_date" value="{{ $currentEndDate }}" class="h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm">
                                </div>
                            </div>
                        </noscript>

                        {{-- Tombol pembuka kalender --}}
                        <div data-range-control class="hidden min-w-0 lg:w-[275px] lg:shrink-0">
                            <label id="orders-period-label" class="mb-1.5 block text-xs font-semibold text-slate-600">Periode Pesanan</label>
                            <button type="button" data-range-toggle aria-expanded="false" aria-controls="orders-date-range-panel" aria-labelledby="orders-period-label orders-range-label"
                                class="flex h-11 w-full min-w-0 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 text-left text-sm font-semibold text-slate-700 transition-colors hover:border-brand-dark/40 focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                                <svg class="h-4 w-4 shrink-0 text-brand-dark" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="18" rx="3" stroke-width="1.8"/>
                                    <path stroke-width="1.8" stroke-linecap="round" d="M8 2v4M16 2v4M3 10h18M8 15h2m4 0h2m-8 3h2"/>
                                </svg>
                                <span id="orders-range-label" data-range-label class="min-w-0 flex-1 truncate">Semua waktu</span>
                                <svg data-range-chevron class="h-4 w-4 shrink-0 text-slate-400 transition-transform duration-150" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="m6 9 6 6 6-6" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </button>
                        </div>

                        {{-- Aksi pencarian --}}
                        <div class="flex items-center gap-2 lg:shrink-0">
                            <button type="submit" class="inline-flex h-11 flex-1 items-center justify-center gap-2 whitespace-nowrap rounded-xl bg-brand-dark px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-brand-accent focus:outline-none focus:ring-2 focus:ring-brand-dark focus:ring-offset-2 lg:flex-none">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M4 7h16M7 12h10M10 17h4" stroke-width="1.8" stroke-linecap="round"/>
                                </svg>
                                Terapkan
                            </button>
                            @if ($hasActiveFilter)
                                <a href="{{ route('admin.orders.index') }}" data-orders-link
                                    class="inline-flex h-11 shrink-0 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-dark/20">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M3 12a9 9 0 1 1 9 9M3 12V5m0 7h7" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    Reset
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- Date Range Picker: panel inline pada mobile, popover pada desktop --}}
                    <div id="orders-date-range-panel" data-range-panel data-today="{{ $todayStr }}" hidden
                        role="group" aria-labelledby="orders-range-heading"
                        class="z-30 w-full rounded-2xl border border-slate-200 bg-white shadow-xl lg:absolute lg:right-0 lg:top-full lg:mt-2 lg:w-[760px] lg:max-w-full">
                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
                            <h3 id="orders-range-heading" class="text-sm font-bold text-slate-900">Pilih periode</h3>
                            <button type="button" data-range-cancel aria-label="Tutup kalender" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-dark/20">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="m6 6 12 12M18 6 6 18" stroke-width="1.8" stroke-linecap="round"/>
                                </svg>
                            </button>
                        </div>

                        <div class="flex flex-col lg:flex-row">
                            {{-- Pintasan tanggal --}}
                            <div class="flex flex-wrap gap-1.5 border-b border-slate-100 bg-slate-50/70 p-3 lg:w-40 lg:shrink-0 lg:flex-col lg:border-b-0 lg:border-r">
                                @foreach ($datePresets as $preset)
                                    <button type="button" data-range-preset data-start="{{ $preset['start'] }}" data-end="{{ $preset['end'] }}"
                                        aria-pressed="false"
                                        class="range-preset rounded-lg px-3 py-2 text-left text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-dark/20">
                                        {{ $preset['label'] }}
                                    </button>
                                @endforeach
                                <button type="button" data-range-custom aria-pressed="false"
                                    class="range-preset rounded-lg px-3 py-2 text-left text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-dark/20">
                                    Rentang kustom
                                </button>
                            </div>

                            {{-- Kalender --}}
                            <div class="min-w-0 flex-1 p-3 sm:p-4">
                                <div class="mb-2 flex items-center justify-between">
                                    <button type="button" data-range-prev aria-label="Bulan sebelumnya" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-dark/20">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 6-6 6 6 6" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    </button>
                                    <p data-range-month-title class="text-center text-xs font-semibold text-slate-600" aria-live="polite"></p>
                                    <button type="button" data-range-next aria-label="Bulan berikutnya" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-dark/20">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    </button>
                                </div>
                                <div class="grid gap-4 lg:grid-cols-2">
                                    <div data-range-calendar="0" class="min-w-0"></div>
                                    <div data-range-calendar="1" class="hidden min-w-0 lg:block"></div>
                                </div>

                                {{-- Tanggal manual (draft, bukan query server) --}}
                                <div class="mt-3 grid grid-cols-1 gap-2 border-t border-slate-100 pt-3 sm:grid-cols-2">
                                    <div class="min-w-0">
                                        <label for="order-start-date" class="mb-1 block text-xs font-semibold text-slate-600">Tanggal awal</label>
                                        <input id="order-start-date" data-range-draft-start type="date" aria-describedby="orders-range-error"
                                            class="h-10 w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 text-sm text-slate-700 focus:border-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                                    </div>
                                    <div class="min-w-0">
                                        <label for="order-end-date" class="mb-1 block text-xs font-semibold text-slate-600">Tanggal akhir</label>
                                        <input id="order-end-date" data-range-draft-end type="date" aria-describedby="orders-range-error"
                                            class="h-10 w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 text-sm text-slate-700 focus:border-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                                    </div>
                                </div>
                                <p id="orders-range-error" data-range-error hidden class="mt-2 text-xs font-medium text-rose-600" role="alert"></p>
                            </div>
                        </div>

                        {{-- Ringkasan pilihan dan konfirmasi --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-4 py-3">
                            <p data-range-summary class="text-xs font-medium text-slate-500" aria-live="polite">Semua waktu</p>
                            <div class="ml-auto flex items-center gap-2">
                                <button type="button" data-range-cancel class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-dark/20">Batal</button>
                                <button type="button" data-range-apply class="rounded-lg bg-brand-dark px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-brand-accent disabled:cursor-not-allowed disabled:opacity-50 focus:outline-none focus:ring-2 focus:ring-brand-dark/20">Terapkan</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Filter status --}}
            <div class="flex flex-col gap-2 border-b border-slate-100 px-4 py-3 sm:px-6 lg:flex-row lg:items-center">
                <span class="shrink-0 text-xs font-semibold text-slate-500">Status Pesanan</span>
                <div id="orders-filter-group" class="flex min-w-0 max-w-full flex-wrap items-center gap-1 rounded-xl border border-slate-200/70 bg-slate-100/80 p-1" aria-label="Filter status pesanan">
                    @foreach ($statusOptions as $value => $label)
                        @php
                            $isActive = (string) $currentStatus === (string) $value;
                            $params = array_filter([
                                'search' => $currentSearch,
                                'status' => $value !== '' ? $value : null,
                                'start_date' => $currentStartDate,
                                'end_date' => $currentEndDate,
                            ], fn ($v) => filled($v));
                        @endphp
                        <a href="{{ route('admin.orders.index', $params) }}" data-orders-link
                            @if ($isActive) aria-current="true" @endif
                            @class([
                                'inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-brand-dark/20',
                                'bg-white text-brand-dark shadow-sm ring-1 ring-slate-200/60' => $isActive,
                                'text-slate-500 hover:bg-white/70 hover:text-slate-800' => !$isActive,
                            ])>
                            @if ($isActive)
                                <span class="h-1.5 w-1.5 rounded-full bg-brand-dark"></span>
                            @endif
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Konten Tabel + Pagination --}}
            <div id="orders-content" class="transition-opacity duration-150 ease-out">
                <div class="p-5 sm:p-6">
                    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                                <thead>
                                    <tr class="border-b-[3px] border-slate-200 bg-gradient-to-b from-slate-50 to-slate-100/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                        <th scope="col" class="min-w-[180px] px-5 py-3.5">Nomor Pesanan</th>
                                        <th scope="col" class="min-w-[220px] px-4 py-3.5">Pelanggan</th>
                                        <th scope="col" class="w-44 px-4 py-3.5">Tanggal</th>
                                        <th scope="col" class="w-44 px-4 py-3.5">Total</th>
                                        <th scope="col" class="w-44 px-4 py-3.5 text-center">Status</th>
                                        <th scope="col" class="w-28 px-4 py-3.5 text-center">Aksi</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y-2 divide-slate-100">
                                    @forelse ($orders as $order)
                                        @php
                                            $style = $statusStyles[$order->status] ?? ['pill' => 'bg-slate-100 text-slate-700 ring-slate-200', 'dot' => 'bg-slate-400'];
                                        @endphp
                                        <tr class="group border-l-2 border-l-transparent transition-colors duration-200 hover:border-l-brand-dark hover:bg-slate-50/90">
                                            {{-- Nomor Pesanan --}}
                                            <td class="px-5 py-4 align-middle">
                                                <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-800 tabular-nums ring-1 ring-inset ring-slate-200/70">
                                                    {{ $order->order_number }}
                                                </span>
                                            </td>

                                            {{-- Pelanggan --}}
                                            <td class="px-4 py-4 align-middle">
                                                <p class="font-bold text-slate-900">{{ $order->customer_name }}</p>
                                                <p class="mt-0.5 inline-flex items-center gap-1.5 text-xs text-slate-500 tabular-nums">
                                                    <svg class="h-3.5 w-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z"/>
                                                    </svg>
                                                    {{ $order->customer_phone ?: '—' }}
                                                </p>
                                            </td>

                                            {{-- Tanggal --}}
                                            <td class="px-4 py-4 align-middle text-xs">
                                                @if ($order->created_at)
                                                    <p class="font-semibold text-slate-700 tabular-nums">{{ $order->created_at->format('d M Y') }}</p>
                                                    <p class="mt-0.5 text-[11px] text-slate-400 tabular-nums">{{ $order->created_at->format('H:i') }} WIB</p>
                                                @else
                                                    <span class="text-slate-400">—</span>
                                                @endif
                                            </td>

                                            {{-- Total --}}
                                            <td class="px-4 py-4 align-middle">
                                                <span class="font-bold text-slate-900 tabular-nums">{{ $money($order->total_amount) }}</span>
                                            </td>

                                            {{-- Status --}}
                                            <td class="px-4 py-4 text-center align-middle">
                                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $style['pill'] }}">
                                                    <span class="h-1.5 w-1.5 rounded-full {{ $style['dot'] }}"></span>
                                                    {{ $order->status }}
                                                </span>
                                            </td>

                                            {{-- Aksi --}}
                                            <td class="px-4 py-4 text-center align-middle">
                                                <div class="flex items-center justify-center gap-1.5">
                                                    {{-- Tombol Detail: Admin dan Superadmin --}}
                                                    <a
                                                        href="{{ route('admin.orders.show', $order) }}"
                                                        aria-label="Detail pesanan {{ $order->order_number }}"
                                                        title="Lihat detail pesanan"
                                                        class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-brand-dark hover:bg-brand-dark hover:text-white focus:outline-none focus:ring-2 focus:ring-brand-dark"
                                                    >
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7Z"/>
                                                        </svg>
                                                    </a>

                                                    {{-- Tombol Hapus: Khusus Superadmin --}}
                                                    @hasrole('superadmin')
                                                        <form
                                                            action="{{ route('admin.orders.destroy', $order) }}"
                                                            method="POST"
                                                            data-confirm="Apakah Anda yakin ingin menghapus pesanan {{ $order->order_number }}? Data pesanan dan seluruh rincian produknya akan dihapus permanen."
                                                            data-confirm-title="Konfirmasi Penghapusan"
                                                            data-confirm-label="Hapus"
                                                        >
                                                            @csrf
                                                            @method('DELETE')
                                                            <button
                                                                type="submit"
                                                                aria-label="Hapus pesanan {{ $order->order_number }}"
                                                                title="Hapus pesanan"
                                                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-rose-200 bg-rose-50/70 text-rose-600 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-rose-600 hover:bg-rose-600 hover:text-white focus:outline-none focus:ring-2 focus:ring-rose-300"
                                                            >
                                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 7h12m-10 0 .667 12h6.666L16 7M9 7V4h6v3m-5 4v5m4-5v5"/>
                                                                </svg>
                                                            </button>
                                                        </form>
                                                    @endhasrole
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-6 py-16 text-center">
                                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-light text-brand-dark ring-1 ring-inset ring-brand-dark/10">
                                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 6h18"/>
                                                    </svg>
                                                </div>
                                                <p class="mt-4 text-base font-bold text-slate-900">
                                                    {{ $hasActiveFilter ? 'Pesanan tidak ditemukan' : 'Belum ada pesanan' }}
                                                </p>
                                                <p class="mt-1 text-sm text-slate-500">
                                                    {{ $hasActiveFilter ? 'Coba ubah kata kunci, periode tanggal, atau status pesanan.' : 'Pesanan pelanggan akan muncul di halaman ini.' }}
                                                </p>
                                                @if ($hasActiveFilter)
                                                    <a href="{{ route('admin.orders.index') }}" data-orders-link
                                                        class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand-dark px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-accent">
                                                        Reset Filter
                                                    </a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                @if ($isPaginator && $orders->hasPages())
                    <div class="border-t border-slate-100 bg-slate-50/40 px-5 py-4 sm:px-6">
                        {{ $orders->withQueryString()->links() }}
                    </div>
                @endif
            </div>
        </section>

        {{-- Informasi pesanan --}}
        <aside class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <div class="flex items-start gap-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600 ring-1 ring-inset ring-blue-100">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke-width="1.9"/>
                        <path d="M12 11v5m0-8h.01" stroke-width="1.9" stroke-linecap="round"/>
                    </svg>
                </div>
                <div class="flex-1">
                    <h2 class="text-sm font-bold text-slate-800">Panduan Status &amp; Pengelolaan Pesanan</h2>
                    <div class="mt-2 grid gap-3 text-xs leading-relaxed text-slate-500 md:grid-cols-2">
                        <p>
                            <strong class="text-slate-700">Alur status pesanan</strong> dimulai dari <em>Menunggu Konfirmasi</em>, lalu berlanjut ke <em>Diproses</em>, <em>Dikirim</em>, hingga <em>Selesai</em> (atau <em>Dibatalkan</em> bila batal). Buka tombol <strong>Detail</strong> untuk memeriksa rincian produk dan memperbarui status.
                        </p>
                        <p>
                            <strong class="text-slate-700">Hak akses &amp; ringkasan:</strong> angka pada kartu Menunggu, Diproses, dan Selesai menghitung data pada halaman aktif saat ini. Fitur hapus pesanan hanya tersedia bagi <strong>Superadmin</strong> dan bersifat permanen.
                        </p>
                    </div>
                </div>
            </div>
        </aside>
    </div>

    <style>
        /* Tetap tampilkan data lama saat request berlangsung. */
        #orders-content.is-leaving { opacity: .6; pointer-events: none; }
        #orders-content.is-entering { opacity: .6; }
        .range-day { min-width: 0; height: 2.15rem; }
        .range-day:focus-visible { outline: 2px solid currentColor; outline-offset: -2px; z-index: 1; }
        @media (prefers-reduced-motion: reduce) {
            #orders-content { transition: none !important; }
        }
    </style>

    <script>
        (function () {
            // Tanggal kalender menggunakan UTC untuk menghindari pergeseran hari karena timezone browser.
            const pad = (number) => String(number).padStart(2, '0');
            const toISO = (date) => String(date.getUTCFullYear()).padStart(4, '0') + '-' + pad(date.getUTCMonth() + 1) + '-' + pad(date.getUTCDate());
            const dateFrom = (year, month, day = 1) => {
                const date = new Date(0);
                date.setUTCFullYear(year, month, day);
                return date;
            };
            const fromISO = (value) => {
                if (!/^\d{4}-\d{2}-\d{2}$/.test(value || '')) return null;
                const [year, month, day] = value.split('-').map(Number);
                const date = dateFrom(year, month - 1, day);
                return toISO(date) === value ? date : null;
            };
            const monthOf = (iso) => {
                const date = fromISO(iso);
                return date && dateFrom(date.getUTCFullYear(), date.getUTCMonth());
            };
            const addMonths = (month, amount) => dateFrom(month.getUTCFullYear(), month.getUTCMonth() + amount);
            const dateFormatter = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });
            const monthFormatter = new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric', timeZone: 'UTC' });
            const dayFormatter = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' });
            const formatDate = (iso) => fromISO(iso) ? dateFormatter.format(fromISO(iso)) : '';

            const initRangePicker = (form) => {
                if (!form) return null;

                const control = form.querySelector('[data-range-control]');
                const toggle = form.querySelector('[data-range-toggle]');
                const panel = form.querySelector('[data-range-panel]');
                const label = form.querySelector('[data-range-label]');
                const chevron = form.querySelector('[data-range-chevron]');
                const committedStart = form.querySelector('[data-range-committed-start]');
                const committedEnd = form.querySelector('[data-range-committed-end]');
                const startInput = form.querySelector('[data-range-draft-start]');
                const endInput = form.querySelector('[data-range-draft-end]');
                const calendars = [...form.querySelectorAll('[data-range-calendar]')];
                const presets = [...form.querySelectorAll('[data-range-preset]')];
                const custom = form.querySelector('[data-range-custom]');
                const summary = form.querySelector('[data-range-summary]');
                const error = form.querySelector('[data-range-error]');
                const apply = form.querySelector('[data-range-apply]');
                const monthTitle = form.querySelector('[data-range-month-title]');
                const prev = form.querySelector('[data-range-prev]');
                const next = form.querySelector('[data-range-next]');
                if (!control || !toggle || !panel || !label || !chevron || !committedStart || !committedEnd ||
                    !startInput || !endInput || calendars.length !== 2 || !apply || !summary || !error || !monthTitle || !prev || !next) return null;

                const today = panel.dataset.today;
                let start = fromISO(committedStart.value) ? committedStart.value : '';
                let end = fromISO(committedEnd.value) ? committedEnd.value : '';
                let selectingEnd = false;
                let selectedPreset = null;
                let month = monthOf(start || end || today) || monthOf(toISO(new Date()));
                const desktop = window.matchMedia('(min-width: 1024px)');

                const matchingPreset = (a, b) => presets.find(button => button.dataset.start === a && button.dataset.end === b) || null;
                const formatRange = (a, b) => {
                    if (a && b) return a === b ? formatDate(a) : formatDate(a) + ' – ' + formatDate(b);
                    if (a) return 'Sejak ' + formatDate(a);
                    if (b) return 'Hingga ' + formatDate(b);
                    return 'Semua waktu';
                };
                const updateLabel = () => {
                    const a = committedStart.value;
                    const b = committedEnd.value;
                    const preset = matchingPreset(a, b);
                    label.textContent = preset ? preset.textContent.trim() : formatRange(a, b);
                    toggle.title = formatRange(a, b);
                };

                const renderCalendar = (container, viewMonth) => {
                    const year = viewMonth.getUTCFullYear();
                    const mon = viewMonth.getUTCMonth();
                    const days = dateFrom(year, mon + 1, 0).getUTCDate();
                    const offset = (viewMonth.getUTCDay() + 6) % 7;
                    container.replaceChildren();

                    const heading = document.createElement('p');
                    heading.className = 'mb-2 text-center text-xs font-bold text-slate-800';
                    heading.textContent = monthFormatter.format(viewMonth);
                    container.append(heading);

                    const grid = document.createElement('div');
                    grid.className = 'grid grid-cols-7 gap-y-1 text-center';

                    ['Sn', 'Sl', 'Rb', 'Km', 'Jm', 'Sb', 'Mg'].forEach(day => {
                        const weekday = document.createElement('span');
                        weekday.className = 'py-1 text-[10px] font-semibold text-slate-400';
                        weekday.textContent = day;
                        grid.append(weekday);
                    });

                    for (let i = 0; i < offset; i++) grid.append(document.createElement('span'));

                    for (let day = 1; day <= days; day++) {
                        const date = dateFrom(year, mon, day);
                        const iso = toISO(date);
                        const endpoint = iso === start || iso === end;
                        const inside = start && end && start < iso && iso < end;
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.dataset.rangeDay = iso;
                        button.textContent = String(day);
                        button.setAttribute('aria-label', dayFormatter.format(date));
                        button.setAttribute('aria-pressed', endpoint || inside ? 'true' : 'false');
                        if (iso === today) button.setAttribute('aria-current', 'date');
                        button.className = 'range-day relative flex items-center justify-center text-xs font-medium tabular-nums transition-colors ';
                        if (endpoint) {
                            button.className += 'rounded-lg bg-brand-dark font-bold text-white';
                        } else if (inside) {
                            button.className += 'bg-brand-light text-brand-dark hover:bg-brand-dark/15';
                        } else {
                            button.className += 'rounded-lg text-slate-700 hover:bg-slate-100';
                            if (iso === today) button.className += ' ring-1 ring-inset ring-brand-dark/40';
                        }
                        grid.append(button);
                    }

                    container.append(grid);
                };

                const render = () => {
                    presets.forEach(button => {
                        const active = selectedPreset === button;
                        button.setAttribute('aria-pressed', String(active));
                        button.classList.toggle('bg-brand-light', active);
                        button.classList.toggle('text-brand-dark', active);
                        button.classList.toggle('text-slate-600', !active);
                    });
                    if (custom) {
                        const active = !selectedPreset;
                        custom.setAttribute('aria-pressed', String(active));
                        custom.classList.toggle('bg-brand-light', active);
                        custom.classList.toggle('text-brand-dark', active);
                        custom.classList.toggle('text-slate-600', !active);
                    }

                    if (month.getUTCFullYear() === 9999 && month.getUTCMonth() === 11) month = addMonths(month, -1);
                    const nextMonth = addMonths(month, 1);
                    monthTitle.textContent = desktop.matches
                        ? monthFormatter.format(month) + ' – ' + monthFormatter.format(nextMonth)
                        : monthFormatter.format(month);
                    renderCalendar(calendars[0], month);
                    renderCalendar(calendars[1], nextMonth);

                    startInput.value = start;
                    endInput.value = end;

                    const invalid = Boolean(start && end && start > end);
                    error.textContent = invalid ? 'Tanggal akhir tidak boleh sebelum tanggal awal.' : '';
                    error.hidden = !invalid;
                    startInput.setAttribute('aria-invalid', String(invalid));
                    endInput.setAttribute('aria-invalid', String(invalid));
                    apply.disabled = invalid || selectingEnd;

                    if (selectingEnd) {
                        summary.textContent = 'Pilih tanggal akhir';
                    } else if (start && end && !invalid) {
                        const dayCount = Math.round((fromISO(end) - fromISO(start)) / 86400000) + 1;
                        summary.textContent = dayCount.toLocaleString('id-ID') + ' hari';
                    } else {
                        summary.textContent = invalid ? 'Periksa rentang tanggal' : formatRange(start, end);
                    }
                };

                const open = () => {
                    start = fromISO(committedStart.value) ? committedStart.value : '';
                    end = fromISO(committedEnd.value) ? committedEnd.value : '';
                    selectingEnd = false;
                    selectedPreset = matchingPreset(start, end);
                    month = monthOf((selectedPreset && end) || start || end || today) || monthOf(toISO(new Date()));
                    if (desktop.matches && selectedPreset && start && end && monthOf(start).getTime() < month.getTime()) month = addMonths(month, -1);
                    panel.hidden = false;
                    toggle.setAttribute('aria-expanded', 'true');
                    chevron.classList.add('rotate-180');
                    render();
                    (selectedPreset || custom)?.focus({ preventScroll: true });
                };

                const close = (restoreFocus = false) => {
                    if (panel.hidden) return;
                    panel.hidden = true;
                    // Buang draft saat batal/klik luar, tanpa mengubah tanggal aktif.
                    startInput.value = committedStart.value;
                    endInput.value = committedEnd.value;
                    toggle.setAttribute('aria-expanded', 'false');
                    chevron.classList.remove('rotate-180');
                    if (restoreFocus) toggle.focus({ preventScroll: true });
                };

                const chooseDay = (iso) => {
                    selectedPreset = null;
                    if (!selectingEnd) {
                        start = iso;
                        end = '';
                        selectingEnd = true;
                    } else {
                        end = iso;
                        if (end < start) [start, end] = [end, start];
                        selectingEnd = false;
                    }
                    render();
                    panel.querySelector('[data-range-day="' + iso + '"]')?.focus({ preventScroll: true });
                };

                const applyRange = () => {
                    if (apply.disabled) return;
                    committedStart.value = start;
                    committedEnd.value = end;
                    updateLabel();
                    close(true);
                    form.requestSubmit();
                };

                toggle.addEventListener('click', () => panel.hidden ? open() : close());
                panel.addEventListener('click', (event) => {
                    const target = event.target.closest('button');
                    if (!target) return;
                    if (target.matches('[data-range-cancel]')) { close(true); return; }
                    if (target.matches('[data-range-apply]')) { applyRange(); return; }
                    if (target.matches('[data-range-prev], [data-range-next]')) {
                        const candidate = addMonths(month, target.matches('[data-range-prev]') ? -1 : 1);
                        if (candidate.getUTCFullYear() >= 1000 && addMonths(candidate, 1).getUTCFullYear() <= 9999) {
                            month = candidate;
                            render();
                        }
                        return;
                    }
                    if (target.matches('[data-range-preset]')) {
                        start = target.dataset.start || '';
                        end = target.dataset.end || '';
                        selectedPreset = target;
                        selectingEnd = false;
                        // Gunakan akhir preset agar rentang panjang tetap menampilkan hari terbaru.
                        month = monthOf(end || start || today) || month;
                        if (desktop.matches && start && end && monthOf(start).getTime() < month.getTime()) month = addMonths(month, -1);
                        render();
                        return;
                    }
                    if (target.matches('[data-range-custom]')) {
                        selectedPreset = null;
                        selectingEnd = false;
                        render();
                        return;
                    }
                    if (target.matches('[data-range-day]')) chooseDay(target.dataset.rangeDay);
                });

                // Manual date dapat berupa rentang lengkap maupun batas satu sisi.
                [startInput, endInput].forEach(input => {
                    input.addEventListener('change', () => {
                        start = fromISO(startInput.value) ? startInput.value : '';
                        end = fromISO(endInput.value) ? endInput.value : '';
                        selectingEnd = false;
                        selectedPreset = matchingPreset(start, end);
                        month = monthOf(input.value) || month;
                        render();
                    });
                    input.addEventListener('keydown', event => {
                        if (event.key === 'Enter') {
                            event.preventDefault();
                            // Commit perubahan manual sebelum memeriksa validitas.
                            input.dispatchEvent(new Event('change'));
                            applyRange();
                        }
                    });
                });

                // Navigasi keyboard antartanggal dengan panah, termasuk lintas bulan.
                panel.addEventListener('keydown', event => {
                    const button = event.target.closest('[data-range-day]');
                    const delta = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[event.key];
                    if (!button || delta === undefined) return;
                    event.preventDefault();
                    const date = fromISO(button.dataset.rangeDay);
                    date.setUTCDate(date.getUTCDate() + delta);
                    if (date.getUTCFullYear() < 1000 || date.getUTCFullYear() > 9999) return;
                    const iso = toISO(date);
                    const existing = panel.querySelector('[data-range-day="' + iso + '"]');
                    if (!existing || !existing.getClientRects().length) {
                        const candidate = monthOf(iso);
                        month = desktop.matches && candidate.getUTCFullYear() === 9999 && candidate.getUTCMonth() === 11
                            ? addMonths(candidate, -1) : candidate;
                        render();
                    }
                    panel.querySelector('[data-range-day="' + iso + '"]')?.focus({ preventScroll: true });
                });

                // Aktifkan hidden input hanya jika komponen JavaScript siap.
                committedStart.disabled = false;
                committedEnd.disabled = false;
                control.classList.remove('hidden');
                updateLabel();

                return {
                    form,
                    panel,
                    control,
                    close,
                    refresh: () => { if (!panel.hidden) render(); }
                };
            };

            let picker = initRangePicker(document.getElementById('orders-search-form'));
            let activeRequest = null;
            let requestId = 0;

            const swapOrders = async (url, push = true) => {
                const contentWrap = document.getElementById('orders-content');
                const filterGroup = document.getElementById('orders-filter-group');
                const statsWrap = document.getElementById('orders-stats');
                const headerSummary = document.getElementById('orders-header-summary');
                const searchForm = document.getElementById('orders-search-form');

                if (!contentWrap || !filterGroup || !searchForm) {
                    window.location.href = url;
                    return;
                }

                // Abaikan respons lama jika admin mengganti filter dengan cepat.
                activeRequest?.abort();
                const controller = new AbortController();
                activeRequest = controller;
                const sequence = ++requestId;
                picker?.close();
                contentWrap.setAttribute('aria-busy', 'true');
                contentWrap.classList.remove('is-entering');
                contentWrap.classList.add('is-leaving');

                try {
                    const res = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                        signal: controller.signal
                    });
                    if (!res.ok || res.redirected) throw new Error('Respons halaman tidak sesuai');

                    const html = await res.text();
                    if (sequence !== requestId) return;

                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const nextContent = doc.getElementById('orders-content');
                    const nextFilters = doc.getElementById('orders-filter-group');
                    const nextStats = doc.getElementById('orders-stats');
                    const nextHeader = doc.getElementById('orders-header-summary');
                    const nextForm = doc.getElementById('orders-search-form');

                    if (!nextContent || !nextFilters || !nextForm) throw new Error('Konten pesanan tidak ditemukan');

                    const focusedId = searchForm.contains(document.activeElement) ? document.activeElement.id : '';
                    const focusedToggle = document.activeElement === searchForm.querySelector('[data-range-toggle]');
                    contentWrap.innerHTML = nextContent.innerHTML;
                    filterGroup.innerHTML = nextFilters.innerHTML;
                    if (statsWrap && nextStats) statsWrap.innerHTML = nextStats.innerHTML;
                    if (headerSummary && nextHeader) headerSummary.innerHTML = nextHeader.innerHTML;
                    searchForm.innerHTML = nextForm.innerHTML;

                    // Elemen kalender diganti oleh AJAX, sehingga harus diinisialisasi kembali.
                    picker = initRangePicker(searchForm);
                    if (focusedId) document.getElementById(focusedId)?.focus({ preventScroll: true });
                    else if (focusedToggle) searchForm.querySelector('[data-range-toggle]')?.focus({ preventScroll: true });

                    contentWrap.classList.remove('is-leaving');
                    contentWrap.classList.add('is-entering');
                    requestAnimationFrame(() => {
                        requestAnimationFrame(() => {
                            if (sequence === requestId) contentWrap.classList.remove('is-entering');
                        });
                    });

                    if (push && new URL(url, window.location.href).href !== window.location.href) {
                        window.history.pushState({ ordersFilter: true }, '', url);
                    }
                } catch (err) {
                    if (err.name === 'AbortError' || sequence !== requestId) return;
                    // Fallback untuk error jaringan, sesi kedaluwarsa atau respons non-HTML.
                    window.location.href = url;
                } finally {
                    if (sequence === requestId) {
                        contentWrap.removeAttribute('aria-busy');
                        contentWrap.classList.remove('is-leaving');
                        activeRequest = null;
                    }
                }
            };

            document.addEventListener('click', (event) => {
                const path = event.composedPath();
                if (picker && !picker.panel.hidden && !path.includes(picker.panel) && !path.includes(picker.control)) {
                    picker.close();
                }

                const link = event.target.closest('a[data-orders-link], #orders-content nav a[href]');
                if (!link || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
                event.preventDefault();
                if (link.getAttribute('aria-current') === 'true') return;
                swapOrders(link.href, true);
            });

            document.addEventListener('submit', (event) => {
                const form = event.target.closest('#orders-search-form');
                if (!form) return;
                event.preventDefault();
                const url = new URL(form.action, window.location.href);
                const params = new URLSearchParams(new FormData(form));
                for (const [key, value] of params) {
                    if (value.trim() !== '') url.searchParams.set(key, value);
                }
                swapOrders(url.href, true);
            });

            document.addEventListener('keydown', event => {
                if (event.key === 'Escape' && picker && !picker.panel.hidden) {
                    event.preventDefault();
                    picker.close(true);
                }
            });

            window.matchMedia('(min-width: 1024px)').addEventListener('change', () => picker?.refresh());
            window.addEventListener('popstate', () => swapOrders(window.location.href, false));
        })();
    </script>
@endsection

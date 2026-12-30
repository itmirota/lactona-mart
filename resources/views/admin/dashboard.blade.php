@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page-heading', 'Dashboard')

@section('content')
    <div class="space-y-6">
        <!-- Header and product search -->
        <div class="flex flex-col gap-5 xl:flex-row xl:items-center xl:justify-between">
            <div>
                <p class="text-sm font-medium text-brand-dark">Panel Administrasi</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Dashboard Administrasi Lactona Mart</h1>
                <p class="mt-2 text-sm text-slate-500">Pusat informasi dan pengelolaan sistem e-commerce Lactona Mart.</p>
            </div>

            @can('products.manage')
                <div
                x-data="{
                    query: '',
                    results: [],
                    loading: false,
                    open: false,
                    searchUrl: @js(route('admin.products.search')),
                    searchProducts() {
                        const keyword = this.query.trim();
                        if (!keyword) { this.results = []; this.open = false; return; }
                        this.open = true;
                        this.loading = true;
                        fetch(`${this.searchUrl}?q=${encodeURIComponent(keyword)}`, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        })
                            .then(response => {
                                if (!response.ok) throw new Error('Gagal mencari produk.');
                                return response.json();
                            })
                            .then(data => { this.results = data; })
                            .catch(error => { console.error(error); this.results = []; })
                            .finally(() => { this.loading = false; });
                    }
                }"
                @click.outside="open = false"
                class="relative w-full xl:max-w-sm"
            >
                <div class="relative">
                    <input
                        type="text"
                        x-model="query"
                        @input.debounce.300ms="searchProducts()"
                        @focus="if (query.trim()) open = true"
                        @keydown.escape="open = false"
                        autocomplete="off"
                        placeholder="Cari nama produk..."
                        class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-11 text-sm text-slate-700 shadow-sm outline-none transition placeholder:text-slate-400 focus:border-brand-dark focus:ring-2 focus:ring-brand-dark/10"
                    >
                    <svg class="absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" stroke-width="1.8"/>
                        <path d="m16 16 4 4" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                    <div x-show="loading" class="absolute right-4 top-1/2 -translate-y-1/2">
                        <svg class="h-5 w-5 animate-spin text-brand-dark" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/>
                        </svg>
                    </div>
                </div>

                <div x-cloak x-show="open" x-transition class="absolute left-0 right-0 top-full z-50 mt-2 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
                    <template x-for="product in results" :key="product.id">
                        <a :href="product.url" class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-3 transition last:border-0 hover:bg-slate-50">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800" x-text="product.name"></p>
                                <p class="mt-1 text-xs text-slate-500" x-text="product.category"></p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-xs font-semibold text-brand-dark">Rp <span x-text="product.price"></span></p>
                                <span class="mt-1 inline-flex text-xs text-slate-400">Edit →</span>
                            </div>
                        </a>
                    </template>
                    <div x-show="loading && results.length === 0" class="px-4 py-5 text-center text-sm text-slate-500">Mencari produk...</div>
                    <div x-show="!loading && results.length === 0 && query.trim() !== ''" class="px-4 py-5 text-center text-sm text-slate-500">Produk tidak ditemukan. Coba kata kunci lainnya.</div>
                </div>
                </div>
            @endcan
        </div>

        <!-- Period filter -->
        <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2 text-sm font-semibold text-slate-700">
                <svg class="h-5 w-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="16" rx="2" stroke-width="1.8"/>
                    <path d="M16 3v4M8 3v4M3 10h18" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
                Periode laporan
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach ($periodOptions as $periodKey => $periodName)
                    <a
                        href="{{ route('admin.dashboard', ['period' => $periodKey]) }}"
                        @class([
                            'rounded-lg px-3 py-2 text-xs font-semibold transition',
                            'bg-brand-dark text-white shadow-sm' => $period === $periodKey,
                            'bg-slate-50 text-slate-600 hover:bg-slate-100' => $period !== $periodKey,
                        ])
                        @if ($period === $periodKey) aria-current="page" @endif
                    >{{ $periodName }}</a>
                @endforeach
            </div>
            </div>
            <form method="GET" action="{{ route('admin.dashboard') }}" class="grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 sm:grid-cols-[1fr_1fr_auto_auto] sm:items-end">
                <input type="hidden" name="period" value="custom">
                <label class="block text-xs font-medium text-slate-600">
                    Tanggal awal
                    <input type="date" name="start_date" value="{{ old('start_date', $startDateValue) }}" max="{{ today()->toDateString() }}" required class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm focus:border-brand-dark focus:ring-brand-dark/20">
                    @error('start_date')
                        <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>
                    @enderror
                </label>
                <label class="block text-xs font-medium text-slate-600">
                    Tanggal akhir
                    <input type="date" name="end_date" value="{{ old('end_date', $endDateValue) }}" max="{{ today()->toDateString() }}" required class="mt-1 block w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm focus:border-brand-dark focus:ring-brand-dark/20">
                    @error('end_date')
                        <span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>
                    @enderror
                </label>
                <button type="submit" class="rounded-lg bg-brand-dark px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-dark/90 focus:outline-none focus:ring-2 focus:ring-brand-dark/30">Terapkan</button>
                @if ($period === 'custom')
                    <a href="{{ route('admin.dashboard', ['period' => '30days']) }}" class="rounded-lg border border-slate-200 px-4 py-2.5 text-center text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Reset</a>
                @endif
            </form>
        </div>

        <!-- KPI cards -->
        @php
            $dashboardStatToneClasses = [
                'emerald' => 'bg-emerald-50 text-emerald-600',
                'blue' => 'bg-blue-50 text-blue-600',
                'violet' => 'bg-violet-50 text-violet-600',
                'amber' => 'bg-amber-50 text-amber-600',
            ];
            $dashboardComparisonClasses = [
                'up' => 'bg-emerald-50 text-emerald-700',
                'down' => 'bg-rose-50 text-rose-700',
                'flat' => 'bg-slate-100 text-slate-600',
            ];
        @endphp
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 2xl:grid-cols-4">
            @foreach ($dashboardStats as $stat)
                @if ($stat['url'])
                    <a href="{{ $stat['url'] }}" class="group block rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-brand-dark/30 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-brand-dark/30">
                @else
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                @endif
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                            <h2
                                class="mt-3 text-2xl font-bold tracking-tight text-slate-900"
                                @if ($stat['label'] === 'Total Pesanan') x-text="snapshot.totalOrdersFormatted" @endif
                            >{{ $stat['value'] }}</h2>
                            <p class="mt-2 text-xs text-slate-400">{{ $stat['note'] }}</p>
                            @if (isset($stat['comparison']))
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $dashboardComparisonClasses[$stat['comparison']['direction']] ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ $stat['comparison']['label'] }}
                                    </span>
                                    <span class="text-xs font-semibold text-slate-600">{{ $stat['comparison']['amount'] }}</span>
                                </div>
                                <p class="mt-1 text-[11px] text-slate-400">{{ $stat['comparison']['period'] }}</p>
                            @endif
                        </div>
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $dashboardStatToneClasses[$stat['tone']] ?? 'bg-slate-100 text-slate-600' }}">
                            @if ($stat['icon'] === 'wallet')
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2" stroke-width="1.8"/><path d="M3 9h18m-5 5h2" stroke-width="1.8" stroke-linecap="round"/></svg>
                            @elseif ($stat['icon'] === 'shopping-bag')
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M5 8h14l1 13H4L5 8Z" stroke-width="1.8" stroke-linejoin="round"/><path d="M9 9V6a3 3 0 0 1 6 0v3" stroke-width="1.8" stroke-linecap="round"/></svg>
                            @elseif ($stat['icon'] === 'package')
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="m12 3 9 5-9 5-9-5 9-5Z" stroke-width="1.8" stroke-linejoin="round"/><path d="M3 8v8l9 5 9-5V8M12 13v8" stroke-width="1.8" stroke-linejoin="round"/></svg>
                            @else
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m8-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm12 10v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            @endif
                        </div>
                    </div>
                    @if ($stat['url'])
                        <span class="mt-3 inline-flex items-center gap-1 text-[11px] font-semibold text-brand-dark/70 transition group-hover:text-brand-dark">Lihat rincian <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    @endif
                @if ($stat['url'])
                    </a>
                @else
                    </div>
                @endif
            @endforeach
        </div>

        <!-- Sales chart and order status -->
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-2">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="font-semibold text-slate-900">Tren Penjualan</h2>
                        <p class="mt-1 text-xs text-slate-500">Penjualan terkonfirmasi pada periode {{ strtolower($periodLabel) }}. Garis menghubungkan nilai di setiap interval.</p>
                    </div>
                    <span class="inline-flex w-fit rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-500">{{ $periodLabel }}</span>
                </div>
                @php
                    $salesBarCount = max(1, $salesBars->count());
                    $currentSalesLinePoints = $salesBars->values()
                        ->map(fn (array $bar, int $index): string => sprintf(
                            '%.3f,%.3f',
                            (($index + 0.5) / $salesBarCount) * 1000,
                            176 - (($bar['current_height'] / 100) * 176)
                        ))
                        ->implode(' ');
                    $previousSalesLinePoints = $salesBars->values()
                        ->map(fn (array $bar, int $index): string => sprintf(
                            '%.3f,%.3f',
                            (($index + 0.5) / $salesBarCount) * 1000,
                            176 - (($bar['previous_height'] / 100) * 176)
                        ))
                        ->implode(' ');
                @endphp
                <div x-data="{ activeBucket: null }" class="mt-5">
                    <div class="mb-3 min-h-[68px] rounded-xl bg-slate-50 px-4 py-3" aria-live="polite">
                        <p x-show="activeBucket === null" class="pt-2 text-xs text-slate-500">Arahkan atau pilih salah satu batang untuk melihat rinciannya.</p>
                        @foreach ($salesBars as $bar)
                            <div x-cloak x-show="activeBucket === {{ $loop->index }}" class="grid gap-1 sm:grid-cols-2 sm:gap-4">
                                <div>
                                    <p class="text-[11px] font-medium text-slate-500">Periode ini · {{ $bar['range'] }}</p>
                                    <p class="text-sm font-bold text-brand-dark">Rp {{ number_format($bar['current'], 0, ',', '.') }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] font-medium text-slate-500">Periode sebelumnya · {{ $bar['previous_range'] }}</p>
                                    <p class="text-sm font-bold text-slate-600">Rp {{ number_format($bar['previous'], 0, ',', '.') }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="overflow-x-auto pb-2">
                        <div class="relative flex h-56 items-end gap-0 border-b border-slate-200 px-2" style="min-width: {{ max(640, $salesBars->count() * 48) }}px">
                            <div class="pointer-events-none absolute inset-x-2 top-0 bottom-8 flex flex-col justify-between">
                                <span class="border-t border-dashed border-slate-100"></span>
                                <span class="border-t border-dashed border-slate-100"></span>
                                <span class="border-t border-dashed border-slate-100"></span>
                            </div>
                            <svg
                                class="pointer-events-none absolute inset-x-2 top-4 z-20 h-44 w-auto overflow-visible"
                                viewBox="0 0 1000 176"
                                preserveAspectRatio="none"
                                aria-hidden="true"
                                focusable="false"
                            >
                                <polyline points="{{ $currentSalesLinePoints }}" fill="none" stroke="white" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
                                <polyline points="{{ $previousSalesLinePoints }}" fill="none" stroke="white" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
                                <polyline points="{{ $currentSalesLinePoints }}" fill="none" stroke="currentColor" class="text-brand-dark" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
                                <polyline points="{{ $previousSalesLinePoints }}" fill="none" stroke="currentColor" class="text-slate-500" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
                                @foreach ($salesBars as $bar)
                                    @php
                                        $linePointX = (($loop->index + 0.5) / $salesBarCount) * 1000;
                                        $currentLinePointY = 176 - (($bar['current_height'] / 100) * 176);
                                        $previousLinePointY = 176 - (($bar['previous_height'] / 100) * 176);
                                    @endphp
                                    <circle cx="{{ $linePointX }}" cy="{{ $currentLinePointY }}" r="3" fill="white" stroke="currentColor" class="text-brand-dark" stroke-width="2" vector-effect="non-scaling-stroke"/>
                                    <circle cx="{{ $linePointX }}" cy="{{ $previousLinePointY }}" r="3" fill="white" stroke="currentColor" class="text-slate-500" stroke-width="2" vector-effect="non-scaling-stroke"/>
                                @endforeach
                            </svg>
                            @foreach ($salesBars as $bar)
                                <button
                                    type="button"
                                    @mouseenter="activeBucket = {{ $loop->index }}"
                                    @mouseleave="activeBucket = null"
                                    @focus="activeBucket = {{ $loop->index }}"
                                    @blur="activeBucket = null"
                                    @click="activeBucket = {{ $loop->index }}"
                                    aria-label="Tanggal {{ $bar['range'] }}. Periode ini Rp {{ number_format($bar['current'], 0, ',', '.') }}. Periode sebelumnya {{ $bar['previous_range'] }} Rp {{ number_format($bar['previous'], 0, ',', '.') }}."
                                    class="group relative z-10 flex h-full min-w-7 flex-1 flex-col items-center justify-end gap-2 rounded-t px-1 focus:outline-none focus:ring-2 focus:ring-brand-dark/30"
                                >
                                    <span class="flex h-44 w-full items-end justify-center gap-1">
                                        <span class="w-1/2 max-w-5 rounded-t bg-brand-dark transition group-hover:bg-sky-600" style="height: {{ $bar['current_height'] }}%" title="Periode ini: Rp {{ number_format($bar['current'], 0, ',', '.') }}"></span>
                                        <span class="w-1/2 max-w-5 rounded-t bg-slate-300 transition group-hover:bg-slate-400" style="height: {{ $bar['previous_height'] }}%" title="Periode sebelumnya: Rp {{ number_format($bar['previous'], 0, ',', '.') }}"></span>
                                    </span>
                                    <span class="whitespace-nowrap pb-2 text-[11px] text-slate-500">{{ $bar['label'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-xs">
                        <span class="inline-flex items-center gap-2 font-medium text-slate-600"><span class="h-2.5 w-2.5 rounded-sm bg-brand-dark"></span>Periode ini: Rp {{ number_format($totalSales, 0, ',', '.') }}</span>
                        <span class="inline-flex items-center gap-2 font-medium text-slate-500"><span class="h-2.5 w-2.5 rounded-sm bg-slate-300"></span>Periode sebelumnya: Rp {{ number_format($previousSales, 0, ',', '.') }}</span>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 class="font-semibold text-slate-900">Status Pesanan</h2>
                        <p class="mt-1 text-xs text-slate-500">Ringkasan pesanan berdasarkan status.</p>
                    </div>
                </div>
                <div class="mt-5 space-y-4">
                    @php
                        $orderStatusBarClasses = [
                            'amber' => 'bg-amber-400',
                            'violet' => 'bg-violet-500',
                            'blue' => 'bg-blue-500',
                            'emerald' => 'bg-emerald-500',
                            'rose' => 'bg-rose-500',
                        ];
                    @endphp
                    @foreach ($orderStatuses as $status)
                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-2">
                                <span class="text-xs font-medium text-slate-600">{{ $status['label'] }}</span>
                                <span class="text-xs font-semibold text-slate-800">{{ $status['count'] }}</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="{{ $orderStatusBarClasses[$status['tone']] ?? 'bg-slate-400' }} h-full rounded-full" style="width: {{ $status['percentage'] }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        <!-- Top products and stock alerts -->
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-slate-900">Produk Terlaris</h2>
                        <p class="mt-1 text-xs text-slate-500">Unit terjual pada periode {{ strtolower($periodLabel) }}.</p>
                    </div>
                </div>
                <div class="mt-5 space-y-4">
                    @foreach ($topProducts as $index => $product)
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs font-bold text-slate-500">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="truncate text-sm font-semibold text-slate-800">{{ $product['name'] }}</p>
                                    <span class="text-xs font-semibold text-slate-600">{{ $product['sold'] }} unit</span>
                                </div>
                                <p class="mt-0.5 text-xs text-slate-400">{{ $product['category'] }}</p>
                                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-brand-dark" style="width: {{ $product['width'] }}%"></div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                    @if ($topProducts->isEmpty())
                        <p class="py-6 text-center text-sm text-slate-500">Belum ada produk terjual pada periode ini.</p>
                    @endif
                </div>
            </section>

            @can('products.manage')
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-slate-900">Perhatian Stok</h2>
                        <p class="mt-1 text-xs text-slate-500">Peringatan pada {{ $lowStockThreshold }} unit atau kurang, setelah dikurangi stok yang sedang direservasi.</p>
                    </div>
                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700"><span x-text="snapshot.stockAlertCount">{{ number_format($stockAlertCount) }}</span> perhatian</span>
                </div>
                <div class="mt-5 divide-y divide-slate-100">
                    <template x-for="item in snapshot.stockAlerts" :key="item.sku_id">
                        <div class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800" x-text="item.name"></p>
                                <span class="mt-1 inline-flex rounded-full px-2 py-1 text-[11px] font-semibold" :class="item.tone === 'rose' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700'" x-text="item.status"></span>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-lg font-bold" :class="item.stock === 0 ? 'text-rose-600' : 'text-amber-600'" x-text="item.stock"></p>
                                <p class="text-[11px] text-slate-400">unit</p>
                            </div>
                        </div>
                    </template>
                    <p x-show="snapshot.stockAlerts.length === 0" class="py-6 text-center text-sm text-slate-500">Tidak ada SKU dengan stok tersedia {{ $lowStockThreshold }} unit atau kurang.</p>
                </div>
            </section>
            @endcan
        </div>

        <!-- Recent orders -->
        @can('orders.manage')
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-semibold text-slate-900">Pesanan Terbaru</h2>
                    <p class="mt-1 text-xs text-slate-500">Lima pesanan terbaru pada periode ini.</p>
                </div>
                <a href="{{ route('admin.orders.index') }}" class="w-fit text-sm font-semibold text-brand-dark hover:underline">Lihat semua</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Nomor Pesanan</th>
                            <th class="px-5 py-3 font-semibold">Pelanggan</th>
                            <th class="px-5 py-3 font-semibold">Tanggal</th>
                            <th class="px-5 py-3 font-semibold">Total</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($recentOrders as $order)
                            <tr class="transition hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-4 font-semibold"><a href="{{ route('admin.orders.show', $order['id']) }}" class="text-brand-dark hover:underline">{{ $order['code'] }}</a></td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-700">{{ $order['customer'] }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-500">{{ $order['date'] }}</td>
                                <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-700">{{ $order['total'] }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    @php
                                        $statusClasses = [
                                            'amber' => 'bg-amber-50 text-amber-700',
                                            'violet' => 'bg-violet-50 text-violet-700',
                                            'blue' => 'bg-blue-50 text-blue-700',
                                            'emerald' => 'bg-emerald-50 text-emerald-700',
                                            'rose' => 'bg-rose-50 text-rose-700',
                                            'slate' => 'bg-slate-100 text-slate-700',
                                        ];
                                    @endphp
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses[$order['tone']] ?? $statusClasses['slate'] }}">{{ $order['status'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                        @if (empty($recentOrders))
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">Belum ada pesanan.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </section>
        @endcan

        <!-- Activity and quick actions -->
        <div class="grid grid-cols-1 gap-6">
            @can('activity-logs.view')
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-3">
                <div>
                    <h2 class="font-semibold text-slate-900">Aktivitas Terbaru</h2>
                    <p class="mt-1 text-xs text-slate-500">Perubahan terbaru yang tercatat di sistem.</p>
                </div>
                <div class="mt-5 space-y-4">
                    @foreach ($recentActivities as $activity)
                        <div class="flex items-start gap-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                                @if ($activity['icon'] === 'package')
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="m12 3 9 5-9 5-9-5 9-5ZM3 8v8l9 5 9-5V8M12 13v8" stroke-width="1.8" stroke-linejoin="round"/></svg>
                                @elseif ($activity['icon'] === 'shopping-bag')
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M5 8h14l1 13H4L5 8Zm4 1V6a3 3 0 0 1 6 0v3" stroke-width="1.8" stroke-linejoin="round"/></svg>
                                @elseif ($activity['icon'] === 'boxes')
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Zm0 9 8-4.5M12 12 4 7.5m8 4.5V21" stroke-width="1.8" stroke-linejoin="round"/></svg>
                                @else
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M4 5.5h16a1 1 0 0 1 1 1v4a2 2 0 0 0 0 4v3a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-3a2 2 0 0 0 0-4v-4a1 1 0 0 1 1-1Z" stroke-width="1.8"/><path d="m9 14 6-5m-5 0h.01M14 15h.01" stroke-width="1.8" stroke-linecap="round"/></svg>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-slate-800">{{ $activity['title'] }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $activity['detail'] }}</p>
                            </div>
                            <span class="shrink-0 text-xs text-slate-400">{{ $activity['time'] }}</span>
                        </div>
                    @endforeach
                    @if (empty($recentActivities))
                        <p class="py-6 text-center text-sm text-slate-500">Belum ada aktivitas yang tercatat.</p>
                    @endif
                </div>
                <a href="{{ route('admin.activity-logs.index') }}" class="mt-4 inline-flex text-sm font-semibold text-brand-dark hover:underline">Lihat semua aktivitas</a>
            </section>
            @endcan

        </div>

        <!-- Existing catalog summary retained -->
        @can('products.manage')
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="font-semibold text-slate-900">Ringkasan Katalog</h2>
                    <p class="mt-1 text-xs text-slate-500">Data katalog yang saat ini sudah terhubung dengan backend.</p>
                </div>
                <a href="{{ route('admin.products.index') }}" class="text-sm font-semibold text-brand-dark hover:underline">Kelola katalog →</a>
            </div>
            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">Total Produk</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($totalProducts) }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">Total Kategori</p>
                    <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($totalCategories) }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">Produk Aktif</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-700">{{ number_format($activeProducts) }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="text-xs font-medium text-slate-500">Produk Nonaktif</p>
                    <p class="mt-2 text-2xl font-bold text-rose-700">{{ number_format($inactiveProducts) }}</p>
                </div>
            </div>
        </section>
        @endcan
    </div>
@endsection


@extends('layouts.admin')

@section('title', 'Pengaturan Ekspedisi')
@section('page-heading', 'Pengaturan Ekspedisi')

@section('content')
    @php
        $availableCodes = $couriers->pluck('code')->all();

        $initialCodes = $couriers
            ->where('is_enabled', true)
            ->pluck('code')
            ->values()
            ->all();

        $selectedCodes = old('couriers', $initialCodes);

        if (! is_array($selectedCodes)) {
            $selectedCodes = [];
        }

        $selectedCodes = array_values(
            array_intersect($availableCodes, $selectedCodes)
        );

        $totalCouriers = $couriers->count();
    @endphp

    <div
        class="mx-auto max-w-6xl space-y-6"
        x-data="{
            selected: @js($selectedCodes),
            initial: @js($initialCodes),
            available: @js($availableCodes),
            total: @js($totalCouriers),

            search: '',
            filter: 'all',
            submitting: false,

            get activeCount() {
                return this.selected.length;
            },

            get inactiveCount() {
                return this.total - this.activeCount;
            },

            get percentage() {
                return this.total > 0
                    ? Math.round((this.activeCount / this.total) * 100)
                    : 0;
            },

            get hasChanges() {
                return JSON.stringify([...this.selected].sort())
                    !== JSON.stringify([...this.initial].sort());
            },

            isSelected(code) {
                return this.selected.includes(code);
            },

            selectAll() {
                this.selected = [...this.available];
            },

            clearAll() {
                this.selected = [];
            },

            resetSelection() {
                this.selected = [...this.initial];
            },

            matchesFilter(code, name) {
                const keyword = this.search.trim().toLowerCase();

                const matchesSearch =
                    name.toLowerCase().includes(keyword)
                    || code.toLowerCase().includes(keyword);

                const matchesStatus =
                    this.filter === 'all'
                    || (this.filter === 'active' && this.isSelected(code))
                    || (this.filter === 'inactive' && !this.isSelected(code));

                return matchesSearch && matchesStatus;
            },

            get visibleCount() {
                return Array.from(
                    this.$root.querySelectorAll('[data-courier-card]')
                ).filter(card => {
                    return this.matchesFilter(
                        card.dataset.code,
                        card.dataset.name
                    );
                }).length;
            }
        }"
    >

        {{-- ============================= --}}
        {{-- PAGE HEADER --}}
        {{-- ============================= --}}

        <div>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">
                Pengaturan Ekspedisi
            </h1>

            <p class="mt-2 max-w-3xl text-sm leading-relaxed text-slate-500">
                Kelola layanan ekspedisi yang tersedia untuk customer
                Lactona Mart saat melakukan pengecekan estimasi ongkos kirim.
            </p>
        </div>

        {{-- ============================= --}}
        {{-- SUMMARY CARDS --}}
        {{-- ============================= --}}

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

            {{-- Total Ekspedisi --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-slate-500">
                            Total Ekspedisi
                        </p>

                        <h2
                            class="mt-3 text-3xl font-bold tracking-tight text-slate-900"
                            x-text="total"
                        >
                            {{ $totalCouriers }}
                        </h2>

                        <p class="mt-2 text-xs text-slate-400">
                            Ekspedisi yang tersedia
                        </p>
                    </div>

                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M1 3h15v13H1zM16 8h4l3 3v5h-7"
                                stroke-width="1.7"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                            <circle cx="5.5" cy="18" r="2.5" stroke-width="1.7"/>
                            <circle cx="18.5" cy="18" r="2.5" stroke-width="1.7"/>
                        </svg>
                    </div>
                </div>
            </div>

            {{-- Ekspedisi Aktif --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-slate-500">
                            Ekspedisi Aktif
                        </p>

                        <h2
                            class="mt-3 text-3xl font-bold tracking-tight text-emerald-600"
                            x-text="activeCount"
                        >
                            {{ count($selectedCodes) }}
                        </h2>

                        <p class="mt-2 text-xs text-slate-400">
                            Dipilih untuk customer
                        </p>
                    </div>

                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" stroke-width="1.8"/>
                            <path
                                d="m8 12 3 3 5-6"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </div>
                </div>
            </div>

            {{-- Ekspedisi Nonaktif --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-slate-500">
                            Ekspedisi Nonaktif
                        </p>

                        <h2
                            class="mt-3 text-3xl font-bold tracking-tight text-slate-700"
                            x-text="inactiveCount"
                        >
                            {{ $totalCouriers - count($selectedCodes) }}
                        </h2>

                        <p class="mt-2 text-xs text-slate-400">
                            Tidak ditampilkan ke customer
                        </p>
                    </div>

                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" stroke-width="1.8"/>
                            <path
                                d="M8 12h8"
                                stroke-width="1.8"
                                stroke-linecap="round"
                            />
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        

        {{-- ============================= --}}
        {{-- VALIDATION ERROR --}}
        {{-- ============================= --}}

        @if ($errors->any())
            <div
                role="alert"
                class="rounded-xl border border-rose-200 bg-rose-50 p-4"
            >
                <h3 class="text-sm font-semibold text-rose-900">
                    Pengaturan belum berhasil disimpan
                </h3>

                <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-rose-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ============================= --}}
        {{-- COURIER FORM --}}
        {{-- ============================= --}}

        <form
            action="{{ route('admin.shipping-couriers.update') }}"
            method="POST"
            class="space-y-6"
            @submit="submitting = true"
        >
            @csrf
            @method('PUT')

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                {{-- ============================= --}}
                {{-- SECTION HEADER --}}
                {{-- ============================= --}}

                <div class="border-b border-slate-100 p-5 sm:p-6">

                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                        <div>
                            <h2 class="text-lg font-bold text-slate-900">
                                Daftar Ekspedisi
                            </h2>

                            <p class="mt-1 text-sm text-slate-500">
                                Aktifkan layanan ekspedisi yang ingin
                                ditampilkan kepada customer.
                            </p>
                        </div>

                        {{-- Bulk Actions --}}
                        <div class="flex flex-wrap items-center gap-2">

                            <button
                                type="button"
                                @click="selectAll()"
                                :disabled="activeCount === total"
                                class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-brand-dark hover:text-brand-dark disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="3" y="3" width="18" height="18" rx="3" stroke-width="1.8"/>
                                    <path
                                        d="m7 12 3 3 7-7"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>

                                Pilih Semua
                            </button>

                            <button
                                type="button"
                                @click="clearAll()"
                                :disabled="activeCount === 0"
                                class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="3" y="3" width="18" height="18" rx="3" stroke-width="1.8"/>
                                    <path
                                        d="M8 12h8"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                    />
                                </svg>

                                Hapus Semua
                            </button>
                        </div>
                    </div>

                    {{-- ============================= --}}
                    {{-- ACCESS PROGRESS --}}
                    {{-- ============================= --}}

                    <div class="mt-5 rounded-xl border border-slate-100 bg-slate-50 p-4">

                        <div class="flex items-center justify-between gap-3">

                            <div>
                                <p class="text-xs font-semibold text-slate-600">
                                    Cakupan Ekspedisi Aktif
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    <span
                                        class="font-semibold text-brand-dark"
                                        x-text="activeCount"
                                    ></span>

                                    dari

                                    <span x-text="total"></span>

                                    ekspedisi dipilih
                                </p>
                            </div>

                            <span
                                class="text-xl font-bold text-brand-dark"
                                x-text="percentage + '%'"
                            ></span>
                        </div>

                        <div
                            class="mt-3 h-2.5 overflow-hidden rounded-full bg-slate-200"
                            role="progressbar"
                            aria-label="Persentase ekspedisi aktif"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            :aria-valuenow="percentage"
                        >
                            <div
                                class="h-full rounded-full bg-brand-dark transition-all duration-300"
                                :style="{ width: percentage + '%' }"
                            ></div>
                        </div>
                    </div>
                </div>

                {{-- ============================= --}}
                {{-- SEARCH AND FILTER --}}
                {{-- ============================= --}}

                <div class="space-y-4 border-b border-slate-100 p-5 sm:p-6">

                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">

                        {{-- Search Input --}}
                        <div class="relative w-full lg:max-w-sm">

                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                <svg class="h-4 w-4 text-slate-400"
                                    fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7" stroke-width="1.8"/>
                                    <path
                                        d="m16 16 4 4"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                    />
                                </svg>
                            </div>

                            <input
                                type="search"
                                x-model.debounce.150ms="search"
                                placeholder="Cari nama atau kode ekspedisi..."
                                aria-label="Cari ekspedisi"
                                class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-700 placeholder:text-slate-400 focus:border-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-dark/10"
                            >
                        </div>

                        {{-- Filter Tabs --}}
                        <div class="inline-flex w-fit max-w-full flex-wrap items-center gap-1 rounded-xl bg-slate-100 p-1">

                            <button
                                type="button"
                                @click="filter = 'all'"
                                :aria-pressed="filter === 'all'"
                                :class="filter === 'all'
                                    ? 'bg-white text-brand-dark shadow-sm'
                                    : 'text-slate-500 hover:text-slate-700'"
                                class="rounded-lg px-3 py-2 text-xs font-semibold transition"
                            >
                                Semua
                                <span class="ml-1" x-text="total"></span>
                            </button>

                            <button
                                type="button"
                                @click="filter = 'active'"
                                :aria-pressed="filter === 'active'"
                                :class="filter === 'active'
                                    ? 'bg-white text-emerald-600 shadow-sm'
                                    : 'text-slate-500 hover:text-slate-700'"
                                class="rounded-lg px-3 py-2 text-xs font-semibold transition"
                            >
                                Aktif
                                <span class="ml-1" x-text="activeCount"></span>
                            </button>

                            <button
                                type="button"
                                @click="filter = 'inactive'"
                                :aria-pressed="filter === 'inactive'"
                                :class="filter === 'inactive'
                                    ? 'bg-white text-slate-800 shadow-sm'
                                    : 'text-slate-500 hover:text-slate-700'"
                                class="rounded-lg px-3 py-2 text-xs font-semibold transition"
                            >
                                Nonaktif
                                <span class="ml-1" x-text="inactiveCount"></span>
                            </button>
                        </div>
                    </div>

                    {{-- Search Result Information --}}
                    <div class="flex flex-wrap items-center justify-between gap-2">

                        <p class="text-xs text-slate-500">
                            Menampilkan

                            <span
                                class="font-semibold text-slate-700"
                                x-text="visibleCount"
                            ></span>

                            dari

                            <span x-text="total"></span>

                            ekspedisi
                        </p>

                        <button
                            type="button"
                            x-show="search !== '' || filter !== 'all'"
                            @click="search = ''; filter = 'all'"
                            class="text-xs font-semibold text-brand-dark hover:underline"
                        >
                            Reset Filter
                        </button>
                    </div>
                </div>

                {{-- ============================= --}}
                {{-- COURIER CARDS --}}
                {{-- ============================= --}}

                <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-3">

                    @forelse ($couriers as $courier)

                        @php
                            $logoPath = 'couriers/' . $courier->code . '.webp';

                            $hasLogo = is_file(public_path($logoPath));
                        @endphp

                        <label
                            for="courier-{{ $courier->code }}"
                            data-courier-card
                            data-code="{{ $courier->code }}"
                            data-name="{{ $courier->name }}"
                            x-show="matchesFilter(
                                @js($courier->code),
                                @js($courier->name)
                            )"
                            :class="isSelected(@js($courier->code))
                                ? 'border-brand-dark/50 bg-brand-light/30 ring-1 ring-brand-dark/10'
                                : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50'"
                            class="group flex h-full cursor-pointer flex-col justify-between rounded-2xl border p-4 shadow-sm transition duration-200 hover:shadow-md"
                        >

                            {{-- Courier Identity --}}
                            <div class="flex flex-1 flex-col">
                                <div class="mb-3 flex items-center justify-between">
                                    <span class="rounded-md bg-slate-100 px-2 py-1 text-[10px] font-bold uppercase tracking-widest text-slate-600">
                                        {{ $courier->code }}
                                    </span>
                                    <span
                                        :class="isSelected(@js($courier->code)) ? 'bg-brand-dark text-white' : 'bg-slate-100 text-slate-400'"
                                        class="flex h-6 w-6 items-center justify-center rounded-full transition"
                                        aria-hidden="true"
                                    >
                                        <svg x-show="isSelected(@js($courier->code))" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path d="m5 12 4 4L19 6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        <svg x-show="!isSelected(@js($courier->code))" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path d="M8 12h8" stroke-width="2" stroke-linecap="round"/>
                                        </svg>
                                    </span>
                                </div>

                                {{-- Courier Logo --}}
                                <div class="flex h-[100px] w-full items-center justify-center overflow-hidden rounded-xl border border-slate-100 bg-white px-5 py-3">
                                    @if ($hasLogo)
                                        <img
                                            src="{{ asset($logoPath) }}"
                                            alt="Logo {{ $courier->name }}"
                                            loading="lazy"
                                            decoding="async"
                                            class="h-full w-full max-w-[180px] object-contain transition-transform duration-300 group-hover:scale-105 motion-reduce:transform-none"
                                        >
                                    @else
                                        <span class="text-2xl font-bold uppercase tracking-wider text-brand-dark">
                                            {{ strtoupper(substr($courier->code, 0, 4)) }}
                                        </span>
                                    @endif
                                </div>

                                <div class="mt-4 flex flex-1 flex-col items-center justify-center text-center">
                                    <span class="break-words text-sm font-bold text-slate-800">
                                        {{ $courier->name }}
                                    </span>
                                    <span class="mt-1 text-xs text-slate-500">Layanan pengiriman</span>
                                </div>
                            </div>

                            {{-- Card Divider --}}
                            <div class="my-4 border-t border-slate-200/70"></div>

                            {{-- Status and Toggle --}}
                            <div class="flex items-center justify-between gap-3">

                                {{-- Status --}}
                                <div class="flex items-center gap-2">

                                    <span
                                        :class="isSelected(@js($courier->code))
                                            ? 'bg-emerald-500'
                                            : 'bg-slate-400'"
                                        class="h-2 w-2 rounded-full"
                                    ></span>

                                    <span
                                        :class="isSelected(@js($courier->code))
                                            ? 'text-emerald-700'
                                            : 'text-slate-500'"
                                        class="text-xs font-semibold"
                                        x-text="isSelected(@js($courier->code))
                                            ? 'Aktif'
                                            : 'Nonaktif'"
                                    ></span>
                                </div>

                                {{-- Toggle Switch --}}
                                <div class="relative inline-flex shrink-0 items-center">

                                    <input
                                        id="courier-{{ $courier->code }}"
                                        name="couriers[]"
                                        type="checkbox"
                                        value="{{ $courier->code }}"
                                        x-model="selected"
                                        @checked(in_array($courier->code, $selectedCodes, true))
                                        class="peer sr-only"
                                        role="switch"
                                        aria-label="Aktifkan {{ $courier->name }}"
                                    >

                                    <div class="relative h-6 w-11 rounded-full bg-slate-300 transition-colors duration-200 peer-checked:bg-brand-dark peer-focus-visible:ring-2 peer-focus-visible:ring-brand-dark peer-focus-visible:ring-offset-2 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow-sm after:transition-transform after:duration-200 after:content-[''] peer-checked:after:translate-x-full">
                                    </div>
                                </div>
                            </div>
                        </label>

                    @empty

                        {{-- Database Empty State --}}
                        <div class="col-span-full flex flex-col items-center rounded-xl border border-dashed border-slate-200 bg-slate-50 px-5 py-12 text-center">

                            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                <svg class="h-7 w-7" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <path
                                        d="M1 3h15v13H1zM16 8h4l3 3v5h-7"
                                        stroke-width="1.6"
                                        stroke-linejoin="round"
                                    />
                                    <circle cx="5.5" cy="18" r="2.5" stroke-width="1.6"/>
                                    <circle cx="18.5" cy="18" r="2.5" stroke-width="1.6"/>
                                </svg>
                            </div>

                            <h3 class="mt-4 text-sm font-semibold text-slate-800">
                                Belum Ada Ekspedisi
                            </h3>

                            <p class="mt-2 max-w-sm text-xs leading-relaxed text-slate-500">
                                Daftar ekspedisi belum tersedia.
                                Jalankan seeder database untuk memuat daftar awal.
                            </p>
                        </div>

                    @endforelse

                    {{-- Search Empty State --}}
                    @if ($totalCouriers > 0)
                        <div
                            x-show="visibleCount === 0"
                            style="display: none;"
                            class="col-span-full flex flex-col items-center rounded-xl border border-dashed border-slate-200 bg-slate-50 px-5 py-12 text-center"
                        >

                            <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                <svg class="h-7 w-7" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7" stroke-width="1.6"/>
                                    <path
                                        d="m16 16 4 4M8 11h6"
                                        stroke-width="1.6"
                                        stroke-linecap="round"
                                    />
                                </svg>
                            </div>

                            <h3 class="mt-4 text-sm font-semibold text-slate-800">
                                Ekspedisi Tidak Ditemukan
                            </h3>

                            <p class="mt-2 text-xs text-slate-500">
                                Coba gunakan kata kunci atau filter yang berbeda.
                            </p>

                            <button
                                type="button"
                                @click="search = ''; filter = 'all'"
                                class="mt-4 rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-brand-dark transition hover:bg-slate-100"
                            >
                                Tampilkan Semua Ekspedisi
                            </button>
                        </div>
                    @endif
                </div>

                {{-- ============================= --}}
                {{-- ZERO SELECTION WARNING --}}
                {{-- ============================= --}}

                <div
                    x-show="activeCount === 0 && total > 0"
                    style="display: none;"
                    class="mx-5 mb-5 rounded-xl border border-amber-200 bg-amber-50 p-4 sm:mx-6"
                >
                    <div class="flex items-start gap-3">

                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-600"
                            fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M12 9v4m0 4h.01
                                   M10.3 3.9 2.6 17.2
                                   A2 2 0 0 0 4.3 20h15.4
                                   a2 2 0 0 0 1.7-2.8L13.7 3.9
                                   a2 2 0 0 0-3.4 0Z"
                                stroke-width="1.7"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>

                        <div>
                            <h3 class="text-sm font-semibold text-amber-900">
                                Tidak Ada Ekspedisi Aktif
                            </h3>

                            <p class="mt-1 text-xs leading-relaxed text-amber-700">
                                Aktifkan minimal satu ekspedisi agar customer
                                tetap dapat memilih layanan pengiriman dan
                                melakukan pengecekan ongkos kirim.
                            </p>
                        </div>
                    </div>
                </div>

                {{-- ============================= --}}
                {{-- FORM ACTIONS --}}
                {{-- ============================= --}}

                <div class="border-t border-slate-200 bg-slate-50/70 p-5 sm:p-6">

                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                        {{-- Save Status --}}
                        <div
                            class="flex items-center gap-3"
                            aria-live="polite"
                        >

                            <div
                                :class="hasChanges
                                    ? 'bg-amber-100 text-amber-600'
                                    : 'bg-emerald-100 text-emerald-600'"
                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"
                            >

                                <svg
                                    x-show="hasChanges"
                                    class="h-5 w-5"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                >
                                    <circle cx="12" cy="12" r="9" stroke-width="1.8"/>
                                    <path
                                        d="M12 7v5l3 2"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>

                                <svg
                                    x-show="!hasChanges"
                                    class="h-5 w-5"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                >
                                    <circle cx="12" cy="12" r="9" stroke-width="1.8"/>
                                    <path
                                        d="m8 12 3 3 5-6"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                            </div>

                            <div>
                                <p
                                    :class="hasChanges
                                        ? 'text-amber-700'
                                        : 'text-slate-700'"
                                    class="text-sm font-semibold"
                                    x-text="hasChanges
                                        ? 'Perubahan belum disimpan'
                                        : 'Tidak ada perubahan'"
                                ></p>

                                <p class="mt-1 text-xs text-slate-500">
                                    <span x-text="activeCount"></span>
                                    ekspedisi dipilih untuk customer.
                                </p>
                            </div>
                        </div>

                        {{-- Action Buttons --}}
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">

                            {{-- Reset Button --}}
                            <button
                                type="button"
                                @click="resetSelection()"
                                :disabled="!hasChanges || submitting"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <path
                                        d="M3 12a9 9 0 1 1 2.6 6.4M3 4v8h8"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>

                                Reset Pilihan
                            </button>

                            {{-- Save Button --}}
                            <button
                                type="submit"
                                :disabled="!hasChanges || activeCount === 0 || submitting"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-dark px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-accent focus:outline-none focus:ring-2 focus:ring-brand-dark/30 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-40"
                            >

                                <svg
                                    x-show="!submitting"
                                    class="h-4 w-4"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="M19 21H5a2 2 0 0 1-2-2V5
                                           a2 2 0 0 1 2-2h12l4 4v12
                                           a2 2 0 0 1-2 2Z
                                           M7 3v6h10V3
                                           M7 21v-8h10v8"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>

                                <svg
                                    x-show="submitting"
                                    style="display: none;"
                                    class="h-4 w-4 animate-spin"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    aria-hidden="true"
                                >
                                    <circle
                                        cx="12"
                                        cy="12"
                                        r="9"
                                        stroke="currentColor"
                                        stroke-width="3"
                                        class="opacity-25"
                                    />

                                    <path
                                        d="M21 12a9 9 0 0 0-9-9"
                                        stroke="currentColor"
                                        stroke-width="3"
                                        stroke-linecap="round"
                                    />
                                </svg>

                                <span
                                    x-text="submitting
                                        ? 'Menyimpan...'
                                        : 'Simpan Pilihan'"
                                >
                                    Simpan Pilihan
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        </form>

        {{-- ============================= --}}
        {{-- INFORMATION PANEL --}}
        {{-- ============================= --}}

        <div class="rounded-2xl border border-blue-100 bg-blue-50/60 p-5">

            <div class="flex items-start gap-3">

                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-100 text-blue-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke-width="1.8"/>
                        <path
                            d="M12 11v5m0-8h.01"
                            stroke-width="1.8"
                            stroke-linecap="round"
                        />
                    </svg>
                </div>

                <div>
                    <h3 class="text-sm font-semibold text-blue-900">
                        Informasi Pengaturan Ekspedisi
                    </h3>

                    <ul class="mt-2 list-disc space-y-2 pl-4 text-xs leading-relaxed text-blue-700">

                        <li>
                            Ekspedisi yang diaktifkan akan tersedia pada
                            pengecekan estimasi ongkos kirim customer,
                            selama didukung oleh RajaOngkir.
                        </li>

                        <li>
                            Perubahan pilihan akan diterapkan setelah
                            tombol Simpan Pilihan ditekan.
                        </li>

                        <li>
                            Tarif dan estimasi pengiriman mengikuti
                            ketersediaan layanan serta alamat tujuan customer.
                        </li>

                        <li>
                            Pastikan minimal satu ekspedisi tetap aktif
                            agar proses pengiriman dapat berjalan.
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

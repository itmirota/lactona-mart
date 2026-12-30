
@extends('layouts.admin')

@section('title', 'Lokasi Pengiriman')
@section('page-heading', 'Lokasi Pengiriman')

@section('content')

    <div class="mx-auto max-w-6xl space-y-6">

        {{-- ============================= --}}
        {{-- PAGE HEADER --}}
        {{-- ============================= --}}

        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">

            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Lokasi Pengiriman
                </h1>

                <p class="mt-2 max-w-5xl text-sm leading-relaxed text-slate-500">
                    Kelola titik asal pengiriman pesanan Lactona Mart
                    yang tersedia untuk customer saat melakukan
                    pengecekan estimasi ongkos kirim.
                </p>
            </div>

            <a
                href="{{ route('admin.shipping-origins.create') }}"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-brand-dark px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-accent focus:outline-none focus:ring-2 focus:ring-brand-dark focus:ring-offset-2"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24" aria-hidden="true">
                    <path
                        d="M12 5v14M5 12h14"
                        stroke-width="1.8"
                        stroke-linecap="round"
                    />
                </svg>

                Tambah Lokasi
            </a>

        </div>

        {{-- ============================= --}}
        {{-- DEFAULT SHIPPING ORIGIN --}}
        {{-- ============================= --}}

        @if ($defaultOrigin)

            <section class="relative isolate overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 p-5 text-white shadow-sm sm:p-6">

                {{-- Decorative Elements --}}
                <div class="pointer-events-none absolute -right-20 -top-20 -z-10 h-64 w-64 rounded-full border border-white/10"></div>

                <div class="pointer-events-none absolute -bottom-32 -right-12 -z-10 h-72 w-72 rounded-full bg-white/5"></div>

                {{-- Header --}}
                <div class="flex flex-wrap items-center justify-between gap-4">

                    <div class="flex items-center gap-3">

                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full border border-white/10 bg-white/10 text-white">

                            <svg class="h-6 w-6" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24" aria-hidden="true">
                                <path
                                    d="m3 10 9-7 9 7v10H3V10Z
                                       M8 20v-7h8v7"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>

                        </div>

                        <div>
                            <h2 class="mt-1 text-lg font-bold text-white">
                                Lokasi Utama Pengiriman
                            </h2>
                        </div>

                    </div>

                    <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-400/20 bg-amber-400/10 px-3 py-1.5 text-xs font-semibold text-amber-300">

                        <svg class="h-3.5 w-3.5" fill="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2-6.2 3.2L7 14.2 2 9.3l6.9-1L12 2Z"/>
                        </svg>

                        Lokasi Utama
                    </span>

                </div>

                <div class="my-2 border-t border-white/10"></div>

                {{-- Main Location --}}
                <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">

                    <div class="min-w-0 flex-1">

                        <div class="flex flex-wrap items-center gap-3">

                            <h3 class="break-words text-xl font-bold tracking-tight text-white sm:text-2xl">
                                {{ $defaultOrigin->name }}
                            </h3>

                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold {{ $defaultOrigin->is_active ? 'bg-emerald-400/10 text-emerald-300' : 'bg-rose-400/10 text-rose-300' }}">

                                <span class="h-1.5 w-1.5 rounded-full {{ $defaultOrigin->is_active ? 'bg-emerald-400' : 'bg-rose-400' }}"></span>

                                {{ $defaultOrigin->is_active ? 'Aktif' : 'Nonaktif' }}

                            </span>

                        </div>

                        {{-- RajaOngkir Destination --}}
                        <div class="mt-4 flex items-start gap-2">

                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-slate-400"
                                fill="none" stroke="currentColor"
                                viewBox="0 0 24 24" aria-hidden="true">
                                <path
                                    d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                                <circle cx="12" cy="10" r="2.5" stroke-width="1.7"/>
                            </svg>

                            <div>
                                <p class="text-xs text-slate-400">
                                    Wilayah
                                </p>

                                <p class="mt-1 break-words text-sm font-medium text-slate-100">
                                    {{ $defaultOrigin->rajaongkir_destination ?: 'Wilayah belum tersedia' }}
                                </p>
                            </div>

                        </div>

                        {{-- Full Address --}}
                        <div class="mt-4 flex items-start gap-2">

                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-slate-400"
                                fill="none" stroke="currentColor"
                                viewBox="0 0 24 24" aria-hidden="true">
                                <path
                                    d="M4 3h16v18H4zM8 8h8M8 12h8M8 16h5"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            </svg>

                            <div class="min-w-0">
                                <p class="text-xs text-slate-400">
                                    Alamat Lengkap
                                </p>

                                <p class="mt-1 whitespace-pre-line break-words text-sm leading-relaxed text-slate-300">{{ $defaultOrigin->address ?: 'Alamat lengkap belum diisi.' }}</p>
                            </div>

                        </div>

                    </div>

                    <a
                        href="{{ route('admin.shipping-origins.edit', $defaultOrigin) }}"
                        class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/10 px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-white/20 focus:outline-none focus:ring-2 focus:ring-white/40"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="m15 5 4 4M4 20l4-.8L20 7a2.8 2.8 0 0 0-4-4L4 15l-1 5Z"
                                stroke-width="1.7"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>

                        Ubah Lokasi Utama
                    </a>

                </div>

                {{-- Default Location Information --}}
                @if ($defaultOrigin->is_active)

                    <div class="mt-5 flex items-start gap-3 rounded-xl border border-white/10 bg-white/5 p-4">

                        <svg class="mt-0.5 h-5 w-5 shrink-0 text-slate-300"
                            fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" stroke-width="1.7"/>
                            <path
                                d="M12 11v5m0-8h.01"
                                stroke-width="1.8"
                                stroke-linecap="round"
                            />
                        </svg>

                        <p class="text-xs leading-relaxed text-slate-300">
                            Lokasi ini menjadi pilihan awal ketika customer
                            membuka keranjang belanja dan digunakan sebagai
                            titik asal perhitungan ongkos kirim apabila
                            customer tidak memilih lokasi aktif lainnya.
                        </p>

                    </div>

                @else

                    <div class="mt-5 rounded-xl border border-rose-400/20 bg-rose-400/10 p-4">

                        <p class="text-sm font-semibold text-rose-300">
                            Lokasi utama tidak aktif
                        </p>

                        <p class="mt-1 text-xs leading-relaxed text-rose-200">
                            Aktifkan lokasi ini atau tetapkan lokasi aktif
                            lainnya sebagai lokasi utama.
                        </p>

                    </div>

                @endif

            </section>

        @else

            {{-- Default Location Empty State --}}
            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 sm:p-6">

                <div class="flex items-start gap-4">

                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-600">

                        <svg class="h-6 w-6" fill="none" stroke="currentColor"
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

                    </div>

                    <div>
                        <h2 class="font-semibold text-amber-900">
                            Lokasi Utama Belum Tersedia
                        </h2>

                        <p class="mt-1 text-sm leading-relaxed text-amber-700">
                            Tambahkan atau aktifkan lokasi pengiriman
                            agar sistem dapat menetapkan lokasi utama
                            untuk customer.
                        </p>
                    </div>

                </div>

            </section>

        @endif

        {{-- ============================= --}}
        {{-- SUMMARY CARDS --}}
        {{-- ============================= --}}

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

            {{-- Total Lokasi --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="flex items-start justify-between gap-3">

                    <div>
                        <p class="text-sm font-medium text-slate-500">
                            Total Lokasi
                        </p>

                        <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-900">
                            {{ number_format($totalOrigins, 0, ',', '.') }}
                        </h2>

                        <p class="mt-2 text-xs text-slate-400">
                            Lokasi pengiriman terdaftar
                        </p>
                    </div>

                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">

                        <svg class="h-6 w-6" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"
                                stroke-width="1.7"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                            <circle cx="12" cy="10" r="2.5" stroke-width="1.7"/>
                        </svg>

                    </div>

                </div>

            </div>

            {{-- Lokasi Aktif --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="flex items-start justify-between gap-3">

                    <div>
                        <p class="text-sm font-medium text-slate-500">
                            Lokasi Aktif
                        </p>

                        <h2 class="mt-3 text-3xl font-bold tracking-tight text-emerald-600">
                            {{ number_format($activeOrigins, 0, ',', '.') }}
                        </h2>

                        <p class="mt-2 text-xs text-slate-400">
                            Tersedia untuk customer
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

            {{-- Lokasi Nonaktif --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <div class="flex items-start justify-between gap-3">

                    <div>
                        <p class="text-sm font-medium text-slate-500">
                            Lokasi Nonaktif
                        </p>

                        <h2 class="mt-3 text-3xl font-bold tracking-tight text-slate-700">
                            {{ number_format($inactiveOrigins, 0, ',', '.') }}
                        </h2>

                        <p class="mt-2 text-xs text-slate-400">
                            Tidak tersedia untuk customer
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
        {{-- VALIDATION ERRORS --}}
        {{-- ============================= --}}

        @if ($errors->any())

            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4">

                <h3 class="text-sm font-semibold text-rose-900">
                    Tindakan belum berhasil dilakukan
                </h3>

                <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-rose-700">

                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach

                </ul>

            </div>

        @endif

        {{-- ============================= --}}
        {{-- LOCATION MANAGEMENT --}}
        {{-- ============================= --}}

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

            {{-- Section Header --}}
            <div class="border-b border-slate-100 p-5 sm:p-6">

                <div class="flex flex-wrap items-center justify-between gap-3">

                    <div>
                        <h2 class="text-lg font-bold text-slate-900">
                            Daftar Lokasi Pengiriman
                        </h2>

                        <p class="mt-1 text-sm text-slate-500">
                            Kelola seluruh titik asal pengiriman Lactona Mart.
                        </p>
                    </div>

                    <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">
                        {{ $totalOrigins }} Lokasi Terdaftar
                    </span>

                </div>

            </div>

            {{-- ============================= --}}
            {{-- SEARCH AND FILTER --}}
            {{-- ============================= --}}

            <div class="border-b border-slate-100 bg-slate-50/50 p-5 sm:p-6">

                <form
                    action="{{ route('admin.shipping-origins.index') }}"
                    method="GET"
                    class="space-y-4"
                >

                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center">

                        {{-- Search --}}
                        <div class="relative min-w-0 flex-1">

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
                                name="search"
                                value="{{ $search }}"
                                maxlength="150"
                                aria-label="Cari lokasi pengiriman"
                                placeholder="Cari nama, wilayah, atau alamat lokasi..."
                                class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-700 placeholder:text-slate-400 focus:border-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-dark/10"
                            >

                        </div>

                        {{-- Status Filter --}}
                        <div class="w-full lg:w-48">

                            <select
                                name="status"
                                aria-label="Filter status lokasi"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-dark/10"
                            >

                                <option value="all" @selected($status === 'all')>
                                    Semua Status
                                </option>

                                <option value="active" @selected($status === 'active')>
                                    Lokasi Aktif
                                </option>

                                <option value="inactive" @selected($status === 'inactive')>
                                    Lokasi Nonaktif
                                </option>

                                <option value="default" @selected($status === 'default')>
                                    Lokasi Utama
                                </option>

                            </select>

                        </div>

                        {{-- Search Button --}}
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-dark px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-accent focus:outline-none focus:ring-2 focus:ring-brand-dark focus:ring-offset-2"
                        >

                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="11" cy="11" r="7" stroke-width="1.8"/>
                                <path
                                    d="m16 16 4 4"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                />
                            </svg>

                            Cari Lokasi

                        </button>

                        {{-- Reset Filter --}}
                        @if ($search !== '' || $status !== 'all')

                            <a
                                href="{{ route('admin.shipping-origins.index') }}"
                                class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100"
                            >
                                Reset
                            </a>

                        @endif

                    </div>

                </form>

                {{-- Quick Filter Tabs --}}
                @php
                    $filters = [
                        'all' => [
                            'label' => 'Semua',
                            'count' => $totalOrigins,
                        ],
                        'active' => [
                            'label' => 'Aktif',
                            'count' => $activeOrigins,
                        ],
                        'inactive' => [
                            'label' => 'Nonaktif',
                            'count' => $inactiveOrigins,
                        ],
                        'default' => [
                            'label' => 'Lokasi Utama',
                            'count' => null,
                        ],
                    ];
                @endphp

                <div class="mt-4 flex flex-wrap items-center gap-2">

                    @foreach ($filters as $filterValue => $filter)

                        <a
                            href="{{ route('admin.shipping-origins.index', ['search' => $search, 'status' => $filterValue]) }}"
                            @if ($status === $filterValue) aria-current="true" @endif
                            class="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold transition {{ $status === $filterValue ? 'border-brand-dark bg-brand-dark text-white' : 'border-slate-200 bg-white text-slate-500 hover:border-brand-dark/40 hover:text-brand-dark' }}"
                        >

                            {{ $filter['label'] }}

                            @if ($filter['count'] !== null)

                                <span class="rounded-md px-1.5 py-0.5 {{ $status === $filterValue ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $filter['count'] }}
                                </span>

                            @endif

                        </a>

                    @endforeach

                </div>

                {{-- Search Result Information --}}
                <div class="mt-4 flex flex-wrap items-center justify-between gap-2">

                    <p class="text-xs text-slate-500">

                        Menampilkan

                        <span class="font-semibold text-slate-700">
                            {{ $origins->firstItem() ?? 0 }}–{{ $origins->lastItem() ?? 0 }}
                        </span>

                        dari

                        <span class="font-semibold text-slate-700">
                            {{ $origins->total() }}
                        </span>

                        lokasi hasil pencarian.

                    </p>

                    @if ($search !== '')

                        <p class="break-all text-xs text-slate-500">
                            Kata kunci:
                            <span class="font-semibold text-brand-dark">
                                "{{ $search }}"
                            </span>
                        </p>

                    @endif

                </div>

            </div>

            {{-- ============================= --}}
            {{-- LOCATION CARDS --}}
            {{-- ============================= --}}

            @if ($origins->isNotEmpty())

                <div class="grid grid-cols-1 gap-4 p-5 sm:p-6 lg:grid-cols-2">

                    @foreach ($origins as $origin)

                        @php
                            $isProtected = $origin->is_active && $activeOrigins <= 1;

                            $hasAddress = filled($origin->address);

                            $hasDestination = filled($origin->rajaongkir_destination);
                        @endphp

                        <article class="group flex h-full min-w-0 flex-col overflow-hidden rounded-2xl border transition duration-200 hover:shadow-md {{ $origin->is_default ? 'border-brand-dark/30 bg-brand-light/20' : 'border-slate-200 bg-white hover:border-slate-300' }}">

                            {{-- Card Content --}}
                            <div class="flex flex-1 flex-col p-5">

                                {{-- Card Header --}}
                                <div class="flex items-start gap-3">

                                    {{-- Location Icon --}}
                                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl {{ $origin->is_default ? 'bg-brand-light text-brand-dark' : 'bg-slate-100 text-slate-500' }}">

                                        @if ($origin->is_default)

                                            <svg class="h-6 w-6" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24" aria-hidden="true">
                                                <path
                                                    d="m3 10 9-7 9 7v10H3V10Z
                                                       M8 20v-7h8v7"
                                                    stroke-width="1.7"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                />
                                            </svg>

                                        @else

                                            <svg class="h-6 w-6" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24" aria-hidden="true">
                                                <path
                                                    d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"
                                                    stroke-width="1.7"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                />
                                                <circle cx="12" cy="10" r="2.5" stroke-width="1.7"/>
                                            </svg>

                                        @endif

                                    </div>

                                    {{-- Location Identity --}}
                                    <div class="min-w-0 flex-1">

                                        <h3 class="break-words text-base font-bold text-slate-900">
                                            {{ $origin->name }}
                                        </h3>

                                        <div class="mt-2 flex flex-wrap items-center gap-2">

                                            {{-- Operational Status --}}
                                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $origin->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">

                                                <span class="h-1.5 w-1.5 rounded-full {{ $origin->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>

                                                {{ $origin->is_active ? 'Aktif' : 'Nonaktif' }}

                                            </span>

                                            {{-- Default Badge --}}
                                            @if ($origin->is_default)

                                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-700">

                                                    <svg class="h-3 w-3" fill="currentColor"
                                                        viewBox="0 0 24 24" aria-hidden="true">
                                                        <path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2-6.2 3.2L7 14.2 2 9.3l6.9-1L12 2Z"/>
                                                    </svg>

                                                    Lokasi Utama

                                                </span>

                                            @endif

                                        </div>

                                    </div>

                                </div>

                                <div class="my-5 border-t border-slate-200/70"></div>

                                {{-- Location Details --}}
                                <div class="flex-1 space-y-4">

                                    {{-- RajaOngkir Destination --}}
                                    <div class="flex items-start gap-3">

                                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500">

                                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24" aria-hidden="true">
                                                <path
                                                    d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"
                                                    stroke-width="1.7"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                />
                                                <circle cx="12" cy="10" r="2.5" stroke-width="1.7"/>
                                            </svg>

                                        </div>

                                        <div class="min-w-0 flex-1">

                                            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                                                Wilayah RajaOngkir
                                            </p>

                                            <p class="mt-1 break-words text-sm font-semibold text-slate-700">
                                                {{ $origin->rajaongkir_destination ?: 'Wilayah belum tersedia' }}
                                            </p>

                                        </div>

                                    </div>

                                    {{-- Full Address --}}
                                    <div class="flex items-start gap-3">

                                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500">

                                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24" aria-hidden="true">
                                                <path
                                                    d="M4 3h16v18H4zM8 8h8M8 12h8M8 16h5"
                                                    stroke-width="1.7"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                />
                                            </svg>

                                        </div>

                                        <div class="min-w-0 flex-1">

                                            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                                                Alamat Lengkap
                                            </p>

                                            <p class="mt-1 whitespace-pre-line break-words text-sm leading-relaxed {{ $hasAddress ? 'text-slate-600' : 'italic text-amber-600' }}">{{ $hasAddress ? $origin->address : 'Alamat lengkap belum diisi.' }}</p>

                                        </div>

                                    </div>

                                    {{-- Additional Information --}}
                                    <div class="grid grid-cols-2 gap-3 rounded-xl border border-slate-100 bg-slate-50/80 p-3">

                                        <div class="min-w-0">

                                            <p class="text-[10px] font-medium uppercase tracking-wide text-slate-400">
                                                Destination ID
                                            </p>

                                            <p class="mt-1 break-all text-xs font-semibold text-slate-700">
                                                {{ $origin->rajaongkir_destination_id ?: '-' }}
                                            </p>

                                        </div>

                                        <div class="min-w-0 border-l border-slate-200 pl-3">

                                            <p class="text-[10px] font-medium uppercase tracking-wide text-slate-400">
                                                Urutan Tampil
                                            </p>

                                            <p class="mt-1 text-xs font-semibold text-slate-700">
                                                {{ $origin->sort_order }}
                                            </p>

                                        </div>

                                    </div>

                                </div>

                                {{-- Incomplete Data Warning --}}
                                @if (! $hasAddress || ! $hasDestination)

                                    <div class="mt-4 flex items-start gap-2 rounded-lg border border-amber-100 bg-amber-50 p-3">

                                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600"
                                            fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24" aria-hidden="true">
                                            <circle cx="12" cy="12" r="9" stroke-width="1.7"/>
                                            <path
                                                d="M12 7v6m0 4h.01"
                                                stroke-width="1.8"
                                                stroke-linecap="round"
                                            />
                                        </svg>

                                        <p class="text-xs leading-relaxed text-amber-700">
                                            Informasi alamat atau wilayah
                                            pengiriman belum lengkap.
                                        </p>

                                    </div>

                                @endif

                                {{-- Protected Location --}}
                                @if ($isProtected)

                                    <div class="mt-4 flex items-start gap-2 rounded-lg border border-amber-100 bg-amber-50 p-3">

                                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600"
                                            fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24" aria-hidden="true">
                                            <path
                                                d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z
                                                   m-3-11 2 2 4-4"
                                                stroke-width="1.7"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                        </svg>

                                        <div>
                                            <p class="text-xs font-semibold text-amber-800">
                                                Lokasi Aktif Terakhir
                                            </p>

                                            <p class="mt-1 text-[11px] leading-relaxed text-amber-700">
                                                Lokasi ini tidak dapat dihapus
                                                atau dinonaktifkan sebelum
                                                lokasi aktif lainnya tersedia.
                                            </p>
                                        </div>

                                    </div>

                                @endif

                            </div>

                            {{-- ============================= --}}
                            {{-- CARD FOOTER --}}
                            {{-- ============================= --}}

                            <div class="mt-auto border-t border-slate-200/70 bg-slate-50/50 px-5 py-4">

                                <div class="flex flex-wrap items-center justify-between gap-3">

                                    {{-- Customer Visibility --}}
                                    <div class="flex items-center gap-1.5">

                                        @if ($origin->is_active)

                                            <svg class="h-4 w-4 shrink-0 text-emerald-600"
                                                fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24" aria-hidden="true">
                                                <path
                                                    d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"
                                                    stroke-width="1.7"
                                                    stroke-linejoin="round"
                                                />
                                                <circle cx="12" cy="12" r="3" stroke-width="1.7"/>
                                            </svg>

                                        @else

                                            <svg class="h-4 w-4 shrink-0 text-slate-400"
                                                fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24" aria-hidden="true">
                                                <path
                                                    d="M3 3l18 18
                                                       M10.5 10.5a2.1 2.1 0 0 0 3 3
                                                       M9 5.5a11 11 0 0 1 3-.5c6.5 0 10 7 10 7a17 17 0 0 1-3 3.8
                                                       M6 6C3.5 8 2 12 2 12s3.5 7 10 7a10 10 0 0 0 5-1.3"
                                                    stroke-width="1.7"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                />
                                            </svg>

                                        @endif

                                        <span class="text-[11px] font-medium {{ $origin->is_active ? 'text-emerald-700' : 'text-slate-500' }}">
                                            {{ $origin->is_active ? 'Tersedia untuk customer' : 'Tidak tersedia' }}
                                        </span>

                                    </div>

                                    {{-- Action Buttons --}}
                                    <div class="flex items-center gap-2">

                                        {{-- Edit --}}
                                        <a
                                            href="{{ route('admin.shipping-origins.edit', $origin) }}"
                                            class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-brand-dark/40 hover:text-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-dark/20"
                                        >

                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24" aria-hidden="true">
                                                <path
                                                    d="m15 5 4 4M4 20l4-.8L20 7a2.8 2.8 0 0 0-4-4L4 15l-1 5Z"
                                                    stroke-width="1.8"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                />
                                            </svg>

                                            Ubah

                                        </a>

                                        {{-- Protected Delete --}}
                                        @if ($isProtected)

                                            <button
                                                type="button"
                                                disabled
                                                title="Lokasi aktif terakhir tidak dapat dihapus."
                                                class="inline-flex cursor-not-allowed items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-400"
                                            >

                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24" aria-hidden="true">
                                                    <rect x="5" y="10" width="14" height="11" rx="2" stroke-width="1.8"/>
                                                    <path
                                                        d="M8 10V7a4 4 0 1 1 8 0v3"
                                                        stroke-width="1.8"
                                                        stroke-linecap="round"
                                                    />
                                                </svg>

                                                Hapus

                                            </button>

                                        @else

                                            {{-- Delete Form --}}
                                            <form
                                                action="{{ route('admin.shipping-origins.destroy', $origin) }}"
                                                method="POST"
                                                data-confirm="{{ $origin->is_default ? 'Hapus lokasi utama ini? Sistem akan menetapkan lokasi aktif lainnya sebagai lokasi utama secara otomatis.' : 'Hapus lokasi pengiriman ' . $origin->name . '?' }}"
                                                data-confirm-title="Konfirmasi Penghapusan"
                                                data-confirm-label="Hapus"
                                            >

                                                @csrf
                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-rose-200 bg-white px-3 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 hover:text-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-200"
                                                >

                                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24" aria-hidden="true">
                                                        <path
                                                            d="M3 6h18M9 6V3h6v3
                                                               M5 6l1 14h12l1-14
                                                               M10 10v6m4-6v6"
                                                            stroke-width="1.8"
                                                            stroke-linecap="round"
                                                            stroke-linejoin="round"
                                                        />
                                                    </svg>

                                                    Hapus

                                                </button>

                                            </form>

                                        @endif

                                    </div>

                                </div>

                            </div>

                        </article>

                    @endforeach

                </div>

                {{-- ============================= --}}
                {{-- PAGINATION --}}
                {{-- ============================= --}}

                @if ($origins->hasPages())

                    <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                        {{ $origins->links() }}
                    </div>

                @endif

            @else

                {{-- ============================= --}}
                {{-- EMPTY STATE --}}
                {{-- ============================= --}}

                <div class="p-5 sm:p-6">

                    <div class="flex flex-col items-center rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-5 py-14 text-center">

                        <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-light text-brand-dark">

                            @if ($totalOrigins === 0)

                                <svg class="h-8 w-8" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <path
                                        d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"
                                        stroke-width="1.6"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <circle cx="12" cy="10" r="2.5" stroke-width="1.6"/>
                                </svg>

                            @else

                                <svg class="h-8 w-8" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7" stroke-width="1.6"/>
                                    <path
                                        d="m16 16 4 4M8 11h6"
                                        stroke-width="1.6"
                                        stroke-linecap="round"
                                    />
                                </svg>

                            @endif

                        </div>

                        @if ($totalOrigins === 0)

                            <h3 class="mt-5 text-base font-bold text-slate-900">
                                Belum Ada Lokasi Pengiriman
                            </h3>

                            <p class="mt-2 max-w-sm text-sm leading-relaxed text-slate-500">
                                Tambahkan lokasi pengiriman pertama agar
                                customer dapat melakukan pengecekan
                                estimasi ongkos kirim.
                            </p>

                            <a
                                href="{{ route('admin.shipping-origins.create') }}"
                                class="mt-5 inline-flex items-center justify-center gap-2 rounded-xl bg-brand-dark px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-accent"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" aria-hidden="true">
                                    <path
                                        d="M12 5v14M5 12h14"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                    />
                                </svg>

                                Tambah Lokasi Pertama
                            </a>

                        @else

                            <h3 class="mt-5 text-base font-bold text-slate-900">
                                Lokasi Tidak Ditemukan
                            </h3>

                            <p class="mt-2 max-w-sm text-sm leading-relaxed text-slate-500">
                                Tidak ada lokasi yang sesuai dengan
                                kata kunci, filter, atau halaman saat ini.
                                Coba tampilkan kembali seluruh lokasi.
                            </p>

                            <a
                                href="{{ route('admin.shipping-origins.index') }}"
                                class="mt-5 inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-brand-dark transition hover:bg-slate-100"
                            >
                                Tampilkan Semua Lokasi
                            </a>

                        @endif

                    </div>

                </div>

            @endif

        </section>

        {{-- ============================= --}}
        {{-- INFORMATION PANEL --}}
        {{-- ============================= --}}

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">

            {{-- Shipping Origin Information --}}
            <section class="rounded-2xl border border-blue-100 bg-blue-50/60 p-5">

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
                            Informasi Lokasi Pengiriman
                        </h3>

                        <ul class="mt-3 list-disc space-y-2 pl-4 text-xs leading-relaxed text-blue-700">

                            <li>
                                Customer hanya dapat memilih lokasi
                                pengiriman yang berstatus aktif.
                            </li>

                            <li>
                                Lokasi utama menjadi pilihan awal
                                ketika customer membuka keranjang.
                            </li>

                            <li>
                                Satu lokasi pengiriman berlaku untuk
                                seluruh isi keranjang customer.
                            </li>

                            <li>
                                Estimasi ongkos kirim mengikuti lokasi
                                asal dan tujuan melalui RajaOngkir.
                            </li>

                        </ul>

                    </div>

                </div>

            </section>

            {{-- Shipping Origin Protection --}}
            <section class="rounded-2xl border border-amber-100 bg-amber-50/60 p-5">

                <div class="flex items-start gap-3">

                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-600">

                        <svg class="h-5 w-5" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z
                                   m-3-11 2 2 4-4"
                                stroke-width="1.7"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>

                    </div>

                    <div>

                        <h3 class="text-sm font-semibold text-amber-900">
                            Perlindungan Lokasi Pengiriman
                        </h3>

                        <ul class="mt-3 list-disc space-y-2 pl-4 text-xs leading-relaxed text-amber-700">

                            <li>
                                Lokasi utama harus berstatus aktif.
                            </li>

                            <li>
                                Lokasi aktif terakhir tidak dapat
                                dihapus atau dinonaktifkan.
                            </li>

                            <li>
                                Sistem menetapkan lokasi utama pengganti
                                secara otomatis apabila diperlukan dan
                                masih terdapat lokasi aktif.
                            </li>

                            <li>
                                Penambahan, perubahan, dan penghapusan
                                lokasi dicatat melalui log aktivitas.
                            </li>

                        </ul>

                    </div>

                </div>

            </section>

        </div>

    </div>

@endsection

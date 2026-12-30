
@extends('layouts.admin')

@section('title', 'Hak Akses')
@section('page-heading', 'Hak Akses')

@section('content')
    @php
        $permissionCatalog = config('admin.permissions', []);

        $totalPermissions = count($permissionCatalog);

        $totalRequiredPermissions = collect($permissionCatalog)
            ->filter(fn ($permission) => $permission['required'] ?? false)
            ->count();

        $groupedPermissions = collect($permissionCatalog)
            ->groupBy(
                fn ($permission) => $permission['group'] ?? 'Lainnya',
                true
            );

        // Pisahkan Superadmin dari kategori yang dapat diatur.
        $manageableRoles = $roles->filter(
            fn ($role) => $role->name !== 'superadmin'
        );

        // Administrator, Staff, dan kategori khusus Superadmin.
        $totalRoles = $manageableRoles->count() + 1;

        $superadminAccountLimit = config(
            'admin.superadmin.max_accounts',
            1
        );
    @endphp

    <div class="space-y-6">

        {{-- ============================= --}}
        {{-- PAGE HEADER --}}
        {{-- ============================= --}}

        <div>
            <p class="text-sm font-medium text-brand-dark">
                Manajemen Sistem
            </p>

            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">
                Hak Akses Kategori
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Kelola izin dan akses menu untuk setiap kategori akun
                sesuai dengan tanggung jawabnya.
            </p>
        </div>

        {{-- ============================= --}}
        {{-- SUMMARY CARDS --}}
        {{-- ============================= --}}

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">

            {{-- Kategori Akun --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-slate-500">
                            Kategori Akun
                        </p>

                        <h2 class="mt-3 text-2xl font-bold text-slate-900">
                            {{ number_format($totalRoles) }}
                        </h2>

                        <p class="mt-2 text-xs text-slate-400">
                            Termasuk kategori Superadmin
                        </p>
                    </div>

                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="9" cy="7" r="4" stroke-width="1.8"/>
                            <path
                                d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2
                                M16 3.13a4 4 0 0 1 0 7.75
                                M22 21v-2a4 4 0 0 0-3-3.87"
                                stroke-width="1.8"
                                stroke-linecap="round"
                            />
                        </svg>
                    </div>
                </div>
            </div>

            {{-- Menu Tersedia --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-slate-500">
                            Menu Tersedia
                        </p>

                        <h2 class="mt-3 text-2xl font-bold text-slate-900">
                            {{ number_format($totalPermissions) }}
                        </h2>

                        <p class="mt-2 text-xs text-slate-400">
                            Menu dalam konfigurasi hak akses
                        </p>
                    </div>

                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1.5" stroke-width="1.8"/>
                            <rect x="14" y="3" width="7" height="7" rx="1.5" stroke-width="1.8"/>
                            <rect x="3" y="14" width="7" height="7" rx="1.5" stroke-width="1.8"/>
                            <rect x="14" y="14" width="7" height="7" rx="1.5" stroke-width="1.8"/>
                        </svg>
                    </div>
                </div>
            </div>

            {{-- Menu Wajib --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-slate-500">
                            Menu Wajib
                        </p>

                        <h2 class="mt-3 text-2xl font-bold text-slate-900">
                            {{ number_format($totalRequiredPermissions) }}
                        </h2>

                        <p class="mt-2 text-xs text-slate-400">
                            Menu yang wajib diberikan
                        </p>
                    </div>

                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"
                                stroke-width="1.8"
                                stroke-linejoin="round"
                            />
                            <path
                                d="m9 12 2 2 4-4"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============================= --}}
        {{-- SUPERADMIN EXCLUSIVE CARD --}}
        {{-- ============================= --}}

        <section class="relative isolate overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 p-5 text-white shadow-lg sm:p-7">

            {{-- Decorative Background --}}
            <div
                class="pointer-events-none absolute -right-16 -top-20 -z-10 h-72 w-72 rounded-full bg-white/5"
                aria-hidden="true"
            ></div>

            <div
                class="pointer-events-none absolute -bottom-24 right-32 -z-10 h-56 w-56 rounded-full bg-amber-400/5"
                aria-hidden="true"
            ></div>

            {{-- Superadmin Header --}}
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                <div class="flex items-center gap-4">

                    {{-- Superadmin Icon --}}
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl border border-amber-400/20 bg-amber-400/10 text-amber-400">
                        <svg class="h-8 w-8" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"
                                stroke-width="1.6"
                                stroke-linejoin="round"
                            />
                            <path
                                d="m8.5 12 2.5 2.5 4.5-5"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>
                    </div>

                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-widest text-amber-400">
                            Otoritas Tertinggi
                        </p>

                        <h2 class="mt-1 text-2xl font-bold tracking-tight text-white">
                            Superadmin
                        </h2>

                        <p class="mt-1 text-xs text-slate-400">
                            System Owner & Access Controller
                        </p>
                    </div>
                </div>
            </div>

            {{-- Superadmin Statistics --}}
            <div class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-3">

                {{-- Account Policy --}}
                <div class="rounded-xl border border-white/10 bg-white/5 p-4">
                    <div class="flex items-center gap-2 text-slate-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="8" r="4" stroke-width="1.8"/>
                            <path
                                d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"
                                stroke-width="1.8"
                                stroke-linecap="round"
                            />
                        </svg>

                        <p class="text-xs font-medium">
                            Jumlah Akun
                        </p>
                    </div>

                    <h3 class="mt-3 text-xl font-bold text-white">
                        {{ $superadminAccountLimit }} Akun
                    </h3>

                </div>

                {{-- Access Coverage --}}
                <div class="rounded-xl border border-white/10 bg-white/5 p-4">
                    <div class="flex items-center gap-2 text-slate-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" stroke-width="1.8"/>
                            <path
                                d="m8 12 3 3 5-6"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>

                        <p class="text-xs font-medium">
                            Cakupan Akses
                        </p>
                    </div>

                    <h3 class="mt-3 text-xl font-bold text-white">
                        100%
                    </h3>

                    <p class="mt-1 text-xs text-slate-400">
                        Seluruh fitur dan pengaturan
                    </p>
                </div>

                {{-- Access Type --}}
                <div class="rounded-xl border border-white/10 bg-white/5 p-4">
                    <div class="flex items-center gap-2 text-slate-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="8" cy="15" r="4" stroke-width="1.8"/>
                            <path
                                d="m11 12 9-9m-4 4 3 3m-6 0 3 3"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                        </svg>

                        <p class="text-xs font-medium">
                            Tipe Akses
                        </p>
                    </div>

                    <h3 class="mt-3 text-xl font-bold text-amber-400">
                        Full Access
                    </h3>

                    <p class="mt-1 text-xs text-slate-400">
                        Otoritas penuh sistem
                    </p>
                </div>
            </div>

            {{-- Protected Permission Notice --}}
            <div class="mt-5 flex items-start gap-3 rounded-xl border border-white/10 bg-black/10 p-4">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-400"
                    fill="none" stroke="currentColor"
                    viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="5" y="10" width="14" height="11" rx="2" stroke-width="1.8"/>
                    <path
                        d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"
                        stroke-width="1.8"
                        stroke-linecap="round"
                    />
                </svg>

                <div>
                    <h3 class="text-sm font-semibold text-slate-200">
                        Hak Akses Permanen
                    </h3>

                    <p class="mt-1 text-xs leading-relaxed text-slate-400">
                        Hak akses Superadmin bersifat khusus dan tidak dapat
                        diubah melalui pengaturan kategori akun operasional.
                    </p>
                </div>
            </div>
        </section>

        {{-- ============================= --}}
        {{-- OPERATIONAL ROLES HEADER --}}
        {{-- ============================= --}}

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-900">
                    Hak Akses Operasional
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Kelola izin menu untuk kategori Administrator dan Staff.
                </p>
            </div>

            {{-- Status Legend --}}
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-slate-500">
                <span class="inline-flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    Diizinkan
                </span>

                <span class="inline-flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full bg-slate-300"></span>
                    Tidak diizinkan
                </span>
            </div>
        </div>

        {{-- ============================= --}}
        {{-- ADMINISTRATOR & STAFF CARDS --}}
        {{-- ============================= --}}

        <div class="grid items-start gap-6 lg:grid-cols-2">

            @forelse ($manageableRoles as $role)

                @php
                    $roleLabel = config(
                        'admin.roles.' . $role->name,
                        $role->name
                    );

                    $grantedPermissions = $role->permissions
                        ->pluck('name')
                        ->all();

                    $grantedCount = collect($permissionCatalog)
                        ->keys()
                        ->filter(
                            fn ($name) => in_array(
                                $name,
                                $grantedPermissions,
                                true
                            )
                        )
                        ->count();

                    $deniedCount = $totalPermissions - $grantedCount;

                    $accessPercentage = $totalPermissions > 0
                        ? round(($grantedCount / $totalPermissions) * 100)
                        : 0;

                    $isAdministrator = $role->name === 'admin';
                @endphp

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                    {{-- Role Header --}}
                    <div class="border-b border-slate-100 p-5 sm:p-6">
                        <div class="flex items-center gap-4">

                            {{-- Role Icon --}}
                            <div @class([
                                'flex h-12 w-12 shrink-0 items-center justify-center rounded-xl',
                                'bg-brand-dark/10 text-brand-dark' => $isAdministrator,
                                'bg-blue-50 text-blue-600' => !$isAdministrator,
                            ])>

                                @if ($isAdministrator)
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24" aria-hidden="true">
                                        <path
                                            d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"
                                            stroke-width="1.8"
                                            stroke-linejoin="round"
                                        />
                                        <path
                                            d="m9 12 2 2 4-4"
                                            stroke-width="1.8"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                    </svg>
                                @else
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24" aria-hidden="true">
                                        <circle cx="12" cy="8" r="4" stroke-width="1.8"/>
                                        <path
                                            d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"
                                            stroke-width="1.8"
                                            stroke-linecap="round"
                                        />
                                    </svg>
                                @endif
                            </div>

                            {{-- Role Identity --}}
                            <div class="min-w-0 flex-1">
                                <h3 class="text-lg font-bold text-slate-900">
                                    {{ $roleLabel }}
                                </h3>

                                <p class="mt-1 text-xs text-slate-500">
                                    @if ($isAdministrator)
                                        Pengelola administrasi dan bisnis
                                    @elseif ($role->name === 'staff')
                                        Pelaksana kegiatan operasional
                                    @else
                                        Kategori akun admin
                                    @endif
                                </p>
                            </div>

                            <span class="shrink-0 rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                                {{ $grantedCount }}/{{ $totalPermissions }}
                            </span>
                        </div>

                        {{-- Access Progress --}}
                        <div class="mt-5 rounded-xl border border-slate-100 bg-slate-50 p-4">

                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-semibold text-slate-600">
                                    Cakupan Hak Akses
                                </p>

                                <span class="text-sm font-bold text-brand-dark">
                                    {{ $accessPercentage }}%
                                </span>
                            </div>

                            <div
                                class="mt-3 h-2 overflow-hidden rounded-full bg-slate-200"
                                role="progressbar"
                                aria-label="Cakupan hak akses {{ $roleLabel }}"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                aria-valuenow="{{ $accessPercentage }}"
                            >
                                <div
                                    class="h-full rounded-full bg-brand-dark transition-all duration-500"
                                    style="width: {{ $accessPercentage }}%"
                                ></div>
                            </div>

                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span class="font-medium text-emerald-600">
                                    {{ $grantedCount }} diizinkan
                                </span>

                                <span class="text-slate-500">
                                    {{ $deniedCount }} tidak diizinkan
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Permission Groups --}}
                    <div class="space-y-5 p-5 sm:p-6">

                        @forelse ($groupedPermissions as $groupName => $permissions)

                            @php
                                $groupGrantedCount = $permissions
                                    ->keys()
                                    ->filter(
                                        fn ($name) => in_array(
                                            $name,
                                            $grantedPermissions,
                                            true
                                        )
                                    )
                                    ->count();
                            @endphp

                            <div>
                                {{-- Group Header --}}
                                <div class="mb-2 flex items-center justify-between gap-2">
                                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                                        {{ $groupName }}
                                    </h4>

                                    <span class="text-xs font-medium text-slate-400">
                                        {{ $groupGrantedCount }}/{{ $permissions->count() }}
                                    </span>
                                </div>

                                {{-- Permission Items --}}
                                <div class="divide-y divide-slate-100 overflow-hidden rounded-xl border border-slate-200">

                                    @foreach ($permissions as $permissionName => $permission)

                                        @php
                                            $hasAccess = in_array(
                                                $permissionName,
                                                $grantedPermissions,
                                                true
                                            );

                                            $isRequired = $permission['required'] ?? false;
                                        @endphp

                                        <div @class([
                                            'flex items-start gap-3 px-3 py-3 transition',
                                            'bg-white hover:bg-slate-50' => $hasAccess,
                                            'bg-slate-50/70' => !$hasAccess,
                                        ])>

                                            {{-- Permission Status Icon --}}
                                            <div @class([
                                                'mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg',
                                                'bg-emerald-50 text-emerald-600' => $hasAccess,
                                                'bg-slate-100 text-slate-400' => !$hasAccess,
                                            ])>

                                                @if ($hasAccess)
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24" aria-hidden="true">
                                                        <circle cx="12" cy="12" r="9" stroke-width="1.8"/>
                                                        <path
                                                            d="m8 12 3 3 5-6"
                                                            stroke-width="1.8"
                                                            stroke-linecap="round"
                                                            stroke-linejoin="round"
                                                        />
                                                    </svg>
                                                @else
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24" aria-hidden="true">
                                                        <circle cx="12" cy="12" r="9" stroke-width="1.8"/>
                                                        <path
                                                            d="M8 12h8"
                                                            stroke-width="1.8"
                                                            stroke-linecap="round"
                                                        />
                                                    </svg>
                                                @endif
                                            </div>

                                            {{-- Permission Information --}}
                                            <div class="min-w-0 flex-1">

                                                <div class="flex flex-wrap items-center gap-2">

                                                    <p @class([
                                                        'text-sm font-semibold',
                                                        'text-slate-800' => $hasAccess,
                                                        'text-slate-500' => !$hasAccess,
                                                    ])>
                                                        {{ $permission['label'] ?? $permissionName }}
                                                    </p>

                                                    @if ($isRequired)
                                                        <span class="rounded-md bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700">
                                                            Wajib
                                                        </span>
                                                    @endif
                                                </div>

                                                @if (!empty($permission['description']))
                                                    <p class="mt-1 text-xs leading-relaxed text-slate-500">
                                                        {{ $permission['description'] }}
                                                    </p>
                                                @endif

                                                @if ($isRequired && !$hasAccess)
                                                    <p class="mt-1 text-xs font-medium text-rose-600">
                                                        Menu wajib belum diberikan.
                                                    </p>
                                                @endif
                                            </div>

                                            {{-- Permission Status --}}
                                            <span @class([
                                                'mt-0.5 shrink-0 rounded-full px-2 py-1 text-[10px] font-semibold',
                                                'bg-emerald-50 text-emerald-700' => $hasAccess,
                                                'bg-slate-100 text-slate-500' => !$hasAccess,
                                            ])>
                                                {{ $hasAccess ? 'Diizinkan' : 'Nonaktif' }}
                                            </span>
                                        </div>

                                    @endforeach
                                </div>
                            </div>

                        @empty
                            <div class="rounded-xl bg-slate-50 p-5 text-center">
                                <p class="text-sm text-slate-500">
                                    Belum ada konfigurasi menu yang tersedia.
                                </p>
                            </div>
                        @endforelse
                    </div>

                    {{-- Role Footer --}}
                    <div class="border-t border-slate-100 bg-slate-50/50 p-5 sm:p-6">

                        <a
                            href="{{ route('admin.roles.edit', $role->name) }}"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand-dark px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-accent focus:outline-none focus:ring-2 focus:ring-brand-dark/30"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24" aria-hidden="true">
                                <path
                                    d="M4 6h16M4 12h16M4 18h16"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                />
                                <circle cx="8" cy="6" r="2" fill="currentColor"/>
                                <circle cx="16" cy="12" r="2" fill="currentColor"/>
                                <circle cx="10" cy="18" r="2" fill="currentColor"/>
                            </svg>

                            Atur Hak Akses
                        </a>

                        <p class="mt-3 text-center text-xs text-slate-400">
                            Kelola izin menu untuk {{ $roleLabel }}.
                        </p>
                    </div>
                </section>

            @empty

                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 lg:col-span-2">
                    <h3 class="text-sm font-semibold text-amber-900">
                        Kategori akun operasional belum tersedia
                    </h3>

                    <p class="mt-1 text-sm text-amber-700">
                        Jalankan migration dan seeder yang sesuai untuk
                        menyiapkan kategori Administrator dan Staff.
                    </p>
                </div>

            @endforelse
        </div>

        {{-- ============================= --}}
        {{-- SECURITY INFORMATION --}}
        {{-- ============================= --}}

        <div class="rounded-2xl border border-blue-100 bg-blue-50/60 p-5">

            <div class="flex items-start gap-3">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-blue-600"
                    fill="none" stroke="currentColor"
                    viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" stroke-width="1.8"/>
                    <path
                        d="M12 11v5m0-8h.01"
                        stroke-width="1.8"
                        stroke-linecap="round"
                    />
                </svg>

                <div>
                    <h3 class="text-sm font-semibold text-blue-900">
                        Informasi Keamanan Hak Akses
                    </h3>

                    <p class="mt-1 text-sm leading-relaxed text-blue-700">
                        Berikan hak akses kepada Administrator dan Staff
                        sesuai dengan kebutuhan serta tanggung jawabnya.
                        Hindari memberikan izin yang tidak diperlukan
                        untuk menjaga keamanan sistem.
                    </p>

                    <p class="mt-2 text-sm leading-relaxed text-blue-700">
                        Superadmin memiliki hak akses khusus, sedangkan
                        menu dengan label Wajib harus tetap diberikan
                        kepada setiap kategori akun operasional.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection

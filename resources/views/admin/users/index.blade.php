@extends('layouts.admin')

@section('title', 'Manajemen Akun')
@section('page-heading', 'Manajemen Akun')

@section('content')
    @php
        $isPaginator = method_exists($users, 'total') && method_exists($users, 'getCollection');
        $pageUsers = $isPaginator ? $users->getCollection() : collect($users);
        $totalUsers = $isPaginator ? $users->total() : $pageUsers->count();

        $activeCount = $pageUsers->filter(fn ($u) => (bool) $u->is_active)->count();
        $inactiveCount = $pageUsers->filter(fn ($u) => ! $u->is_active)->count();
        $hasSearch = filled($search ?? '');

        $summaryCards = [
            [
                'label' => 'Total Akun',
                'value' => $totalUsers,
                'note' => $hasSearch ? 'Sesuai kata kunci pencarian' : 'Total akun terdaftar',
                'icon' => 'users',
                'color' => 'text-blue-700',
                'cardBg' => 'from-blue-50/70 via-white to-white border-blue-100/80 hover:border-blue-300',
                'glow' => 'bg-blue-200/40',
                'iconBox' => 'bg-gradient-to-br from-blue-600 to-sky-500 text-white shadow-blue-200',
            ],
            [
                'label' => 'Akun Aktif',
                'value' => $activeCount,
                'note' => 'Dapat mengakses dashboard (halaman ini)',
                'icon' => 'check',
                'color' => 'text-emerald-700',
                'cardBg' => 'from-emerald-50/70 via-white to-white border-emerald-100/80 hover:border-emerald-300',
                'glow' => 'bg-emerald-200/40',
                'iconBox' => 'bg-gradient-to-br from-emerald-600 to-teal-500 text-white shadow-emerald-200',
            ],
            [
                'label' => 'Akun Nonaktif',
                'value' => $inactiveCount,
                'note' => 'Akses sementara dibekukan (halaman ini)',
                'icon' => 'pause',
                'color' => 'text-amber-700',
                'cardBg' => 'from-amber-50/80 via-white to-white border-amber-100/90 hover:border-amber-300',
                'glow' => 'bg-amber-200/40',
                'iconBox' => 'bg-gradient-to-br from-amber-500 to-orange-400 text-white shadow-amber-200',
            ],
        ];
    @endphp

    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <div class="inline-flex items-center gap-1.5 rounded-full bg-brand-light px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-brand-dark">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-dark"></span>
                    Akses Lactona Mart
                </div>
                <h1 class="mt-2.5 text-2xl font-bold tracking-tight text-slate-900">Akun Dashboard</h1>
                <p class="mt-1 text-sm text-slate-500">Kelola akun Administrator dan Staff beserta peran dan status aktifnya.</p>
            </div>

            <a href="{{ route('admin.users.create') }}"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-brand-dark px-5 py-3 text-sm font-semibold text-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-accent hover:shadow-md focus:outline-none focus:ring-2 focus:ring-brand-dark focus:ring-offset-2">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 5v14M5 12h14"/>
                </svg>
                Tambah Akun
            </a>
        </div>

        {{-- Statistik akun --}}
        <div id="users-stats" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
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
                                    @case('users')
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                        @break
                                    @case('check')
                                        <circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>
                                        @break
                                    @default
                                        <circle cx="12" cy="12" r="9"/><path d="M10 9v6M14 9v6"/>
                                @endswitch
                            </svg>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Daftar Akun --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-lg font-bold text-slate-900">Daftar Akun</h2>
                        <span id="users-count-badge" class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 tabular-nums">
                            {{ number_format($totalUsers, 0, ',', '.') }} akun
                        </span>
                    </div>
                    <p class="mt-0.5 text-sm text-slate-500">Cari akun berdasarkan nama atau alamat email terdaftar.</p>
                </div>

                <form id="users-search-form" action="{{ route('admin.users.index') }}" method="GET"
                    class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
                    <label for="search" class="sr-only">Cari nama atau email</label>
                    <div class="relative w-full sm:w-64">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m21 21-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0Z"/>
                            </svg>
                        </span>
                        <input id="search" name="search" type="search" value="{{ $search }}"
                            placeholder="Cari nama atau email..."
                            class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pl-10 pr-3.5 text-sm text-slate-700 placeholder-slate-400 transition focus:border-brand-dark focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="submit"
                            class="inline-flex flex-1 items-center justify-center rounded-xl bg-brand-dark px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-accent focus:outline-none focus:ring-2 focus:ring-brand-dark sm:flex-none">
                            Cari
                        </button>
                        @if ($hasSearch)
                            <a href="{{ route('admin.users.index') }}" data-users-link
                                class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:border-slate-300 hover:bg-slate-50">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div id="users-content" class="transition-opacity duration-150 ease-out">
                <div class="p-5 sm:p-6">
                    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[820px] border-collapse text-left text-sm">
                                <thead>
                                    <tr class="border-b-[3px] border-slate-200 bg-gradient-to-b from-slate-50 to-slate-100/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                        <th scope="col" class="min-w-[200px] px-5 py-3.5">Nama</th>
                                        <th scope="col" class="min-w-[220px] px-4 py-3.5">Email</th>
                                        <th scope="col" class="min-w-[160px] px-4 py-3.5">Kategori</th>
                                        <th scope="col" class="w-32 px-4 py-3.5 text-center">Status</th>
                                        <th scope="col" class="w-40 px-4 py-3.5">Dibuat</th>
                                        <th scope="col" class="w-28 px-4 py-3.5 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y-2 divide-slate-100">
                                    @forelse ($users as $user)
                                        <tr class="group border-l-2 border-l-transparent transition-colors duration-200 hover:border-l-brand-dark hover:bg-slate-50/90">
                                            {{-- Nama --}}
                                            <td class="px-5 py-4 align-middle">
                                                <p class="font-bold text-slate-900">{{ $user->name }}</p>
                                            </td>

                                            {{-- Email --}}
                                            <td class="px-4 py-4 align-middle">
                                                <span class="inline-flex items-center gap-1.5 text-slate-600">
                                                    <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/>
                                                    </svg>
                                                    {{ $user->email }}
                                                </span>
                                            </td>

                                            {{-- Kategori (Roles) --}}
                                            <td class="px-4 py-4 align-middle">
                                                <div class="flex flex-wrap gap-1.5">
                                                    @forelse ($user->roles as $role)
                                                        @php
                                                            $roleKey = strtolower((string) $role->name);
                                                            $roleLabel = config('admin.roles.' . $role->name, $role->name);
                                                            $rolePill = match (true) {
                                                                str_contains($roleKey, 'super') => 'bg-indigo-50 text-indigo-700 ring-indigo-200/80',
                                                                str_contains($roleKey, 'admin') => 'bg-blue-50 text-blue-700 ring-blue-200/80',
                                                                default => 'bg-slate-100 text-slate-600 ring-slate-200/80',
                                                            };
                                                        @endphp
                                                        <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $rolePill }}">
                                                            {{ $roleLabel }}
                                                        </span>
                                                    @empty
                                                        <span class="text-xs italic text-slate-400">Belum ada peran</span>
                                                    @endforelse
                                                </div>
                                            </td>

                                            {{-- Status --}}
                                            <td class="px-4 py-4 text-center align-middle">
                                                <span @class([
                                                    'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset',
                                                    'bg-emerald-50 text-emerald-700 ring-emerald-200/80' => $user->is_active,
                                                    'bg-slate-100 text-slate-600 ring-slate-200' => ! $user->is_active,
                                                ])>
                                                    <span @class([
                                                        'h-1.5 w-1.5 rounded-full',
                                                        'bg-emerald-500' => $user->is_active,
                                                        'bg-slate-400' => ! $user->is_active,
                                                    ])></span>
                                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                                </span>
                                            </td>

                                            {{-- Dibuat --}}
                                            <td class="px-4 py-4 align-middle text-xs">
                                                @if ($user->created_at)
                                                    <p class="font-semibold text-slate-700 tabular-nums">{{ $user->created_at->format('d M Y') }}</p>
                                                    <p class="mt-0.5 text-[11px] text-slate-400 tabular-nums">{{ $user->created_at->format('H:i') }} WIB</p>
                                                @else
                                                    <span class="text-slate-400">—</span>
                                                @endif
                                            </td>

                                            {{-- Aksi --}}
                                            <td class="px-4 py-4 text-center align-middle">
                                                <div class="flex items-center justify-center gap-1.5">
                                                    <a href="{{ route('admin.users.edit', $user) }}"
                                                        aria-label="Edit {{ $user->name }}" title="Edit akun"
                                                        class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-brand-dark hover:bg-brand-dark hover:text-white focus:outline-none focus:ring-2 focus:ring-brand-dark">
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m16.862 4.487 2.651 2.651M6.75 17.25l3.75-.75L19.5 7.5a1.875 1.875 0 0 0-2.65-2.65L7.85 13.85l-1.1 3.4Z"/>
                                                        </svg>
                                                    </a>
                                                    <form action="{{ route('admin.users.destroy', $user) }}" method="POST"
                                                        data-confirm="Hapus akun {{ $user->name }}? Data akun tidak dapat dikembalikan."
                                                        data-confirm-title="Konfirmasi Penghapusan"
                                                        data-confirm-label="Hapus">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" aria-label="Hapus {{ $user->name }}" title="Hapus akun"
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
                                            <td colspan="6" class="px-6 py-16 text-center">
                                                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-light text-brand-dark ring-1 ring-inset ring-brand-dark/10">
                                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4" stroke-width="1.8"/>
                                                    </svg>
                                                </div>
                                                <p class="mt-4 text-base font-bold text-slate-900">
                                                    {{ $hasSearch ? 'Akun tidak ditemukan' : 'Belum ada akun dashboard' }}
                                                </p>
                                                <p class="mt-1 text-sm text-slate-500">
                                                    {{ $hasSearch ? 'Coba kata kunci nama atau email lain.' : 'Tambahkan akun pertama untuk mulai mengelola dashboard Lactona Mart.' }}
                                                </p>
                                                @if ($hasSearch)
                                                    <a href="{{ route('admin.users.index') }}" data-users-link
                                                        class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand-dark px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-accent">
                                                        Reset Pencarian
                                                    </a>
                                                @else
                                                    <a href="{{ route('admin.users.create') }}"
                                                        class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand-dark px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-accent">
                                                        Tambah Akun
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

                @if ($isPaginator && $users->hasPages())
                    <div class="border-t border-slate-100 bg-slate-50/40 px-5 py-4 sm:px-6">
                        {{ $users->withQueryString()->links() }}
                    </div>
                @endif
            </div>
        </section>

        {{-- Informasi akun --}}
        <aside class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <div class="flex items-start gap-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600 ring-1 ring-inset ring-blue-100">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke-width="1.9"/>
                        <path d="M12 11v5m0-8h.01" stroke-width="1.9" stroke-linecap="round"/>
                    </svg>
                </div>
                <div class="flex-1">
                    <h2 class="text-sm font-bold text-slate-800">Panduan Keamanan &amp; Hak Akses</h2>
                    <div class="mt-2 grid gap-3 text-xs leading-relaxed text-slate-500 md:grid-cols-2">
                        <p>
                            <strong class="text-slate-700">Status akun:</strong> gunakan status <em>Nonaktif</em> untuk mencabut akses sementara tanpa menghapus riwayat aktivitas akun di sistem.
                        </p>
                        <p>
                            <strong class="text-slate-700">Peran &amp; penghapusan:</strong> pastikan setiap pengguna hanya diberi kategori/peran sesuai tugasnya. Penghapusan akun bersifat permanen dan tidak dapat dikembalikan.
                        </p>
                    </div>
                </div>
            </div>
        </aside>
    </div>

    <style>
        #users-content.is-leaving,
        #users-content.is-entering {
            opacity: .6;
        }
        #users-content.is-leaving {
            pointer-events: none;
        }
        @media (prefers-reduced-motion: reduce) {
            #users-content { transition: none !important; }
        }
    </style>

    <script>
        (function () {
            let activeRequest = null;
            let requestId = 0;

            const swapUsers = async (url, push = true) => {
                const contentWrap = document.getElementById('users-content');
                const statsWrap = document.getElementById('users-stats');
                const countBadge = document.getElementById('users-count-badge');
                const searchForm = document.getElementById('users-search-form');

                if (!contentWrap || !searchForm) {
                    window.location.href = url;
                    return;
                }

                activeRequest?.abort();
                const controller = new AbortController();
                activeRequest = controller;
                const sequence = ++requestId;
                contentWrap.setAttribute('aria-busy', 'true');
                contentWrap.classList.remove('is-entering');
                contentWrap.classList.add('is-leaving');

                try {
                    const res = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                        signal: controller.signal,
                    });
                    if (!res.ok || res.redirected) throw new Error('Network error');

                    const html = await res.text();
                    if (sequence !== requestId) return;

                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const nextContent = doc.getElementById('users-content');
                    const nextStats = doc.getElementById('users-stats');
                    const nextBadge = doc.getElementById('users-count-badge');
                    const nextForm = doc.getElementById('users-search-form');

                    if (!nextContent || !nextForm) throw new Error('Content missing');

                    const focusedId = searchForm.contains(document.activeElement) ? document.activeElement.id : '';
                    contentWrap.innerHTML = nextContent.innerHTML;
                    if (statsWrap && nextStats) statsWrap.innerHTML = nextStats.innerHTML;
                    if (countBadge && nextBadge) countBadge.innerHTML = nextBadge.innerHTML;
                    searchForm.innerHTML = nextForm.innerHTML;

                    if (focusedId) document.getElementById(focusedId)?.focus({ preventScroll: true });

                    contentWrap.classList.remove('is-leaving');
                    contentWrap.classList.add('is-entering');
                    requestAnimationFrame(() => {
                        requestAnimationFrame(() => {
                            if (sequence === requestId) contentWrap.classList.remove('is-entering');
                        });
                    });

                    if (push && new URL(url, window.location.href).href !== window.location.href) {
                        window.history.pushState({ usersFilter: true }, '', url);
                    }
                } catch (err) {
                    if (err.name === 'AbortError' || sequence !== requestId) return;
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
                const link = event.target.closest('a[data-users-link], #users-content nav a[href]');
                if (!link || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
                event.preventDefault();
                swapUsers(link.href, true);
            });

            document.addEventListener('submit', (event) => {
                const form = event.target.closest('#users-search-form');
                if (!form) return;
                event.preventDefault();
                const url = new URL(form.action, window.location.href);
                const params = new URLSearchParams(new FormData(form));
                for (const [key, value] of params) {
                    if (value.trim() !== '') url.searchParams.set(key, value);
                }
                swapUsers(url.href, true);
            });

            window.addEventListener('popstate', () => swapUsers(window.location.href, false));
        })();
    </script>
@endsection
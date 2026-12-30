<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Admin Panel') - Lactona Mart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

</head>

<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <script>
        if (
            window.innerWidth >= 768 &&
            localStorage.getItem('lactona-sidebar-collapsed') === 'true'
        ) {
            document.body.classList.add('sidebar-collapsed');
        }
    </script>

    {{-- Komponen Alpine untuk accordion sidebar (state tersimpan per grup) --}}
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('sidebarGroup', (key, hasActive = false) => ({
                open: true,

                init() {
                    const storageKey = 'lactona-menu-' + key;

                    try {
                        const saved = localStorage.getItem(storageKey);

                        if (saved !== null) {
                            this.open = saved === 'true';
                        }
                    } catch (e) {}

                    if (hasActive) {
                        this.open = true;
                    }

                    this.$watch('open', value => {
                        try {
                            localStorage.setItem(storageKey, String(value));
                        } catch (e) {}
                    });
                }
            }));
        });
    </script>

    <div class="min-h-screen">

        <!-- Mobile Overlay -->
        <div
            data-sidebar-overlay
            class="fixed inset-0 z-40 hidden bg-slate-950/40 md:hidden"
        ></div>

        <!-- Sidebar -->
        <aside
            id="admin-sidebar"
            class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-slate-200 bg-white md:translate-x-0"
        >
            <!-- Logo -->
            <div class="sidebar-logo flex h-20 items-center gap-3 border-b border-slate-100 px-6 shrink-0">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-dark text-lg font-bold text-white">
                    L
                </div>

                <div class="sidebar-label min-w-0">
                    <h1 class="text-base font-bold tracking-tight text-slate-900 whitespace-nowrap">
                        Lactona Mart
                    </h1>
                    <p class="text-xs text-slate-500 whitespace-nowrap">Administration Panel</p>
                </div>
            </div>

            {{-- Navigation Sidebar --}}
            <nav class="flex-1 space-y-5 overflow-y-auto px-4 py-6">

                {{-- MENU UTAMA --}}
                @can('dashboard.view')
                    <div>
                        <p class="sidebar-section-label mb-3 px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">
                            Menu Utama
                        </p>

                        <div class="space-y-1">
                            <a
                                href="{{ route('admin.dashboard') }}"
                                title="Dashboard"
                                class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                {{ request()->routeIs('admin.dashboard') ? 'bg-brand-light text-brand-dark' : 'text-slate-600 hover:bg-slate-50 hover:text-brand-dark' }}"
                            >
                                <svg class="h-6 w-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                        d="M3 10.5 12 3l9 7.5M5.25 9v11.25h13.5V9M9 20.25v-6h6v6"/>
                                </svg>

                                <span class="sidebar-label whitespace-nowrap">Dashboard</span>
                            </a>
                        </div>
                    </div>
                @endcan


                {{-- MANAJEMEN KATALOG --}}
                @canany(['products.manage', 'discounts.manage', 'vouchers.manage', 'categories.manage'])
                    <div
                        x-data="sidebarGroup('katalog', {{ request()->routeIs('admin.products.*', 'admin.discounts.*', 'admin.vouchers.*', 'admin.categoryProducts.*') ? 'true' : 'false' }})"
                        class="sidebar-accordion"
                    >
                        <button
                            type="button"
                            @click="open = !open"
                            :aria-expanded="open.toString()"
                            class="sidebar-accordion-toggle mb-3 flex w-full items-center justify-between px-3 text-xs font-semibold uppercase tracking-wider text-slate-400 transition hover:text-slate-600"
                        >
                            <span class="sidebar-section-label">Manajemen Katalog</span>

                            <svg
                                class="sidebar-label h-4 w-4 shrink-0 transition-transform duration-200"
                                :class="{ 'rotate-180': open }"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="m19 9-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="open" x-cloak class="sidebar-accordion-content space-y-1">

                            @can('products.manage')
                                <a
                                    href="{{ route('admin.products.index') }}"
                                    title="Produk"
                                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                    {{ request()->routeIs('admin.products.*') ? 'bg-brand-light text-brand-dark' : 'text-slate-600 hover:bg-slate-50 hover:text-brand-dark' }}"
                                >
                                    <svg class="h-6 w-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M20 7.5 12 3 4 7.5m16 0-8 4.5m8-4.5v9L12 21m0-9L4 7.5m8 4.5v9m-8-13.5v9L12 21"/>
                                    </svg>

                                    <span class="sidebar-label whitespace-nowrap">Produk</span>
                                </a>
                            @endcan

                            @can('discounts.manage')
                                <a
                                    href="{{ route('admin.discounts.index') }}"
                                    title="Diskon"
                                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                    {{ request()->routeIs('admin.discounts.*') ? 'bg-brand-light text-brand-dark' : 'text-slate-600 hover:bg-slate-50 hover:text-brand-dark' }}"
                                >
                                    <svg class="h-6 w-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m12 2.5 2.2 1.7 2.7-.5 1.1 2.5 2.7.8-.3 2.7 1.8 2.1-1.7 2.4.5 2.7-2.5 1.1-.8 2.7-2.7-.3-2.1 1.8-2.4-1.7-2.7.5-1.1-2.5-2.7-.8.3-2.7-1.8-2.1 1.7-2.4-.5-2.7 2.5-1.1.8-2.7 2.7.3L12 2.5Z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m9 15 6-6"/>
                                        <circle cx="9" cy="9" r="1"/>
                                        <circle cx="15" cy="15" r="1"/>
                                    </svg>
                                    <span class="sidebar-label whitespace-nowrap">Diskon</span>
                                </a>
                            @endcan

                            @can('vouchers.manage')
                                <a
                                    href="{{ route('admin.vouchers.index') }}"
                                    title="Voucher"
                                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                    {{ request()->routeIs('admin.vouchers.*') ? 'bg-brand-light text-brand-dark' : 'text-slate-600 hover:bg-slate-50 hover:text-brand-dark' }}"
                                >
                                    <svg class="h-6 w-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 5.5h16a1 1 0 0 1 1 1v4a2 2 0 0 0 0 4v3a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-3a2 2 0 0 0 0-4v-4a1 1 0 0 1 1-1Z"/>
                                        <path stroke-linecap="round" stroke-width="1.8" stroke-dasharray="0.1 2" d="M9 5.5v13"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m13 14 4-4"/>
                                        <circle cx="13.5" cy="10" r=".8"/>
                                        <circle cx="16.5" cy="14" r=".8"/>
                                    </svg>
                                    <span class="sidebar-label whitespace-nowrap">Voucher</span>
                                </a>
                            @endcan

                            @can('categories.manage')
                                <a
                                    href="{{ route('admin.categoryProducts.index') }}"
                                    title="Kategori"
                                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                    {{ request()->routeIs('admin.categoryProducts.*') ? 'bg-brand-light text-brand-dark' : 'text-slate-600 hover:bg-slate-50 hover:text-brand-dark' }}"
                                >
                                    <svg class="h-6 w-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M4 5.5A1.5 1.5 0 0 1 5.5 4h13A1.5 1.5 0 0 1 20 5.5v13a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 18.5v-13ZM8 8h8m-8 4h8m-8 4h5"/>
                                    </svg>

                                    <span class="sidebar-label whitespace-nowrap">Kategori</span>
                                </a>
                            @endcan

                        </div>
                    </div>
                @endcanany

                {{-- MANAJEMEN TRANSAKSI --}}
                @canany(['orders.manage', 'shipping-couriers.manage', 'shipping-origins.manage'])
                    <div
                        x-data="sidebarGroup('transaksi', {{ request()->routeIs('admin.orders.*', 'admin.shipping-couriers.*', 'admin.shipping-origins.*') ? 'true' : 'false' }})"
                        class="sidebar-accordion"
                    >
                        <button
                            type="button"
                            @click="open = !open"
                            :aria-expanded="open.toString()"
                            class="sidebar-accordion-toggle mb-3 flex w-full items-center justify-between px-3 text-xs font-semibold uppercase tracking-wider text-slate-400 transition hover:text-slate-600"
                        >
                            <span class="sidebar-section-label">Manajemen Transaksi</span>

                            <svg
                                class="sidebar-label h-4 w-4 shrink-0 transition-transform duration-200"
                                :class="{ 'rotate-180': open }"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="m19 9-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="open" x-cloak class="sidebar-accordion-content space-y-1">

                            @can('orders.manage')
                                <a
                                    href="{{ route('admin.orders.index') }}"
                                    title="Pesanan"
                                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                    {{ request()->routeIs('admin.orders.*') ? 'bg-brand-light text-brand-dark' : 'text-slate-600 hover:bg-slate-50 hover:text-brand-dark' }}"
                                >
                                    <svg class="h-6 w-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 8h14l1 13H4L5 8Z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 9V6a3 3 0 0 1 6 0v3"/>
                                    </svg>

                                    <span class="sidebar-label whitespace-nowrap">Pesanan</span>
                                </a>
                            @endcan

                            @can('shipping-couriers.manage')
                                <a
                                    href="{{ route('admin.shipping-couriers.index') }}"
                                    title="Ekspedisi"
                                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                    {{ request()->routeIs('admin.shipping-couriers.*') ? 'bg-brand-light text-brand-dark' : 'text-slate-600 hover:bg-slate-50 hover:text-brand-dark' }}"
                                >
                                    <svg class="h-6 w-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 6h11v12H3z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14 10h4l3 3v5h-7z"/>
                                        <circle cx="7.5" cy="18" r="1.8"/>
                                        <circle cx="17.5" cy="18" r="1.8"/>
                                    </svg>

                                    <span class="sidebar-label whitespace-nowrap">Ekspedisi</span>
                                </a>
                            @endcan

                            @can('shipping-origins.manage')
                                <a
                                    href="{{ route('admin.shipping-origins.index') }}"
                                    title="Lokasi Pengiriman"
                                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                    {{ request()->routeIs('admin.shipping-origins.*') ? 'bg-brand-light text-brand-dark' : 'text-slate-600 hover:bg-slate-50 hover:text-brand-dark' }}"
                                >
                                    <svg class="h-6 w-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 21s7-4.35 7-11a7 7 0 1 0-14 0c0 6.65 7 11 7 11Zm0-8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/>
                                    </svg>

                                    <span class="sidebar-label whitespace-nowrap">Lokasi Pengiriman</span>
                                </a>
                            @endcan

                        </div>
                    </div>
                @endcanany


                {{-- MANAJEMEN SISTEM --}}
                @if(
                    auth()->user()->hasRole('superadmin') ||
                    auth()->user()->canAny(['activity-logs.view', 'users.manage'])
                )
                    <div
                        x-data="sidebarGroup('sistem', {{ request()->routeIs('admin.users.*', 'admin.roles.*', 'admin.activity-logs.*') ? 'true' : 'false' }})"
                        class="sidebar-accordion"
                    >
                        <button
                            type="button"
                            @click="open = !open"
                            :aria-expanded="open.toString()"
                            class="sidebar-accordion-toggle mb-3 flex w-full items-center justify-between px-3 text-xs font-semibold uppercase tracking-wider text-slate-400 transition hover:text-slate-600"
                        >
                            <span class="sidebar-section-label">Manajemen Sistem</span>

                            <svg
                                class="sidebar-label h-4 w-4 shrink-0 transition-transform duration-200"
                                :class="{ 'rotate-180': open }"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="m19 9-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="open" x-cloak class="sidebar-accordion-content space-y-1">

                            @can('users.manage')
                                <a
                                    href="{{ route('admin.users.index') }}"
                                    title="Kelola Akun"
                                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                    {{ request()->routeIs('admin.users.*') ? 'bg-brand-light text-brand-dark' : 'text-slate-600 hover:bg-slate-50 hover:text-brand-dark' }}"
                                >
                                    <svg class="h-6 w-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m16-10a4 4 0 0 0 0-8m4 18v-2a4 4 0 0 0-3-3.87M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z"/>
                                    </svg>

                                    <span class="sidebar-label whitespace-nowrap">Kelola Akun</span>
                                </a>
                            @endcan

                            @role('superadmin')
                                <a
                                    href="{{ route('admin.roles.index') }}"
                                    title="Hak Akses"
                                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                    {{ request()->routeIs('admin.roles.*') ? 'bg-brand-light text-brand-dark' : 'text-slate-600 hover:bg-slate-50 hover:text-brand-dark' }}"
                                >
                                    <svg class="h-6 w-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m9 12 2 2 4-4"/>
                                    </svg>

                                    <span class="sidebar-label whitespace-nowrap">Hak Akses</span>
                                </a>
                            @endrole

                            @can('activity-logs.view')
                                <a
                                    href="{{ route('admin.activity-logs.index') }}"
                                    title="Log Aktivitas"
                                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition
                                    {{ request()->routeIs('admin.activity-logs.*') ? 'bg-brand-light text-brand-dark' : 'text-slate-600 hover:bg-slate-50 hover:text-brand-dark' }}"
                                >
                                    <svg class="h-6 w-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                            d="M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                                    </svg>

                                    <span class="sidebar-label whitespace-nowrap">Log Aktivitas</span>
                                </a>
                            @endcan
                        </div>
                    </div>
                @endif
            </nav>

            <!-- Sidebar Footer -->
            <div class="sidebar-footer border-t border-slate-100 p-4">
                <div class="rounded-xl bg-slate-50 p-3">
                    <div class="sidebar-label">
                        <p class="text-xs font-semibold text-slate-700 whitespace-nowrap">
                            Lactona Mart
                        </p>
                        <p class="mt-1 text-xs text-slate-500 whitespace-nowrap">
                            Admin Management
                        </p>
                    </div>

                    <div class="hidden sidebar-collapsed-logo">
                        <span class="text-sm font-bold text-brand-dark">L</span>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <div
            class="admin-main min-h-screen md:pl-64"
            x-data="{
                open: false,
                loadingNotifications: true,
                hasLoadedSnapshot: false,
                snapshot: {
                    totalOrdersFormatted: @js(isset($liveDashboardData) ? $liveDashboardData['totalOrdersFormatted'] : ''),
                    unreadCount: @js(auth()->user()->unreadNotifications()->where('type', \App\Notifications\AdminDashboardNotification::class)->count()),
                    notifications: @js(isset($liveDashboardData) ? $liveDashboardData['notifications'] : []),
                    stockAlertCount: @js(isset($liveDashboardData) ? $liveDashboardData['stockAlertCount'] : 0),
                    stockAlerts: @js(isset($liveDashboardData) ? $liveDashboardData['stockAlerts'] : []),
                },
                updatesUrl: @js(route('admin.dashboard.updates', request()->query())),
                readUrlTemplate: @js(route('admin.dashboard.notifications.read', ['notification' => '__ID__'])),
                csrfToken: @js(csrf_token()),
                startPolling() {
                    this.refreshDashboard();
                    const intervalId = window.setInterval(() => this.refreshDashboard(), 30000);
                    return () => window.clearInterval(intervalId);
                },
                async refreshDashboard() {
                    if (!this.hasLoadedSnapshot) {
                        this.loadingNotifications = true;
                    }

                    try {
                        const response = await fetch(this.updatesUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                        });

                        if (response.ok) {
                            this.snapshot = await response.json();
                            this.hasLoadedSnapshot = true;
                        }
                    } catch {
                        return;
                    } finally {
                        this.loadingNotifications = false;
                    }
                },
                async markNotificationRead(id) {
                    try {
                        const response = await fetch(this.readUrlTemplate.replace('__ID__', encodeURIComponent(id)), {
                            method: 'PATCH',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                        });

                        if (response.ok) {
                            await this.refreshDashboard();
                        }
                    } catch {
                        return;
                    }
                },
            }"
            x-init="startPolling()"
        >

            <!-- Header -->
            <header class="sticky top-0 z-30 flex h-20 items-center justify-between border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">

                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        data-sidebar-toggle
                        aria-controls="admin-sidebar"
                        aria-expanded="false"
                        class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 md:hidden"
                        aria-label="Buka navigasi"
                    >
                        <svg id="sidebar-toggle-icon" class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>

                    <button
                        type="button"
                        id="desktop-sidebar-toggle"
                        class="hidden md:inline-flex items-center -ml-4 pr-1 justify-center rounded-lg text-slate-600 hover:bg-slate-100 transition"
                        aria-label="Tutup sidebar"
                        title="Tutup sidebar"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="9" y1="3" x2="9" y2="21"></line>
                        </svg>
                    </button>

                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">
                            @yield('page-heading', 'Dashboard')
                        </h2>
                        <p class="hidden text-xs text-slate-500 sm:block">
                            Kelola katalog Lactona Mart
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    @canany(['orders.manage', 'products.manage', 'vouchers.manage'])
                        <div class="relative" @click.outside="open = false" @keydown.escape.window="open = false">
                            <button
                                type="button"
                                @click="open = !open"
                                :aria-expanded="open.toString()"
                                aria-controls="admin-notification-dropdown"
                                :aria-label="snapshot.unreadCount > 0 ? 'Notifikasi, ' + snapshot.unreadCount + ' belum dibaca' : 'Notifikasi'
                                "
                                class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl border border-transparent text-slate-500 transition hover:border-slate-200 hover:bg-slate-50 hover:text-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-dark/20"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9Zm-8 12a2 2 0 0 0 4 0"/>
                                </svg>
                                <span
                                    x-cloak
                                    x-show="snapshot.unreadCount > 0"
                                    x-text="snapshot.unreadCount > 99 ? '99+' : snapshot.unreadCount"
                                    class="absolute -right-1 -top-1 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full border-2 border-white bg-rose-600 px-1 text-[10px] font-bold leading-none text-white shadow-sm"
                                >{{ auth()->user()->unreadNotifications()->where('type', \App\Notifications\AdminDashboardNotification::class)->count() }}</span>
                            </button>

                            <div
                                id="admin-notification-dropdown"
                                x-cloak
                                x-show="open"
                                x-transition.origin.top.right
                                class="absolute right-0 top-full z-50 mt-3 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl sm:w-96"
                            >
                                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3.5">
                                    <div>
                                        <h2 class="text-sm font-semibold text-slate-900">Notifikasi</h2>
                                        <p class="mt-0.5 text-xs text-slate-500"><span x-text="snapshot.unreadCount"></span> belum dibaca</p>
                                    </div>
                                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-light text-brand-dark">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9Zm-8 12a2 2 0 0 0 4 0"/>
                                        </svg>
                                    </span>
                                </div>

                                <div class="max-h-[min(70vh,28rem)] divide-y divide-slate-100 overflow-y-auto">
                                    <template x-for="notification in snapshot.notifications" :key="notification.id">
                                        <article class="px-4 py-3.5 transition hover:bg-slate-50/80">
                                            <div class="flex items-start gap-3">
                                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-brand-dark"></span>
                                                <div class="min-w-0 flex-1">
                                                    <p class="text-xs font-semibold text-slate-800" x-text="notification.title"></p>
                                                    <p class="mt-1 text-xs leading-relaxed text-slate-600" x-text="notification.message"></p>
                                                    <div class="mt-2.5 flex items-center justify-between gap-3">
                                                        <span class="text-[11px] text-slate-400" x-text="notification.time"></span>
                                                        <div class="flex items-center gap-3">
                                                            <a
                                                                x-show="notification.url"
                                                                :href="notification.url"
                                                                class="text-[11px] font-semibold text-brand-dark hover:underline"
                                                            >Lihat</a>
                                                            <button
                                                                type="button"
                                                                @click="markNotificationRead(notification.id)"
                                                                class="text-[11px] font-medium text-slate-500 transition hover:text-brand-dark"
                                                            >Tandai dibaca</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </article>
                                    </template>
                                    <div x-show="loadingNotifications" class="px-4 py-8 text-center text-xs text-slate-500">
                                        Memuat notifikasi...
                                    </div>
                                    <div x-show="!loadingNotifications && !hasLoadedSnapshot" class="px-4 py-8 text-center text-xs text-slate-500">
                                        Notifikasi belum dapat dimuat. Coba lagi sebentar lagi.
                                    </div>
                                    <div x-show="hasLoadedSnapshot && snapshot.notifications.length === 0" class="px-4 py-8 text-center">
                                        <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9Zm-8 12a2 2 0 0 0 4 0"/>
                                            </svg>
                                        </span>
                                        <p class="mt-2 text-xs font-medium text-slate-600">Semua notifikasi sudah dibaca</p>
                                        <p class="mt-1 text-[11px] text-slate-400">Notifikasi baru akan muncul di sini.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endcanany

                    <div class="hidden text-right sm:block">
                        <p class="text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-slate-500">{{ auth()->user()->email }}</p>
                    </div>

                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-brand-light font-semibold text-brand-dark">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50 hover:text-brand-dark">
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <!-- Page Content -->
            <main class="p-4 sm:p-6 lg:p-8">
                @yield('content')
            </main>

        </div>
    </div>

    <x-notification-modal toast-notifications />

<script>
    document.addEventListener('DOMContentLoaded', function () {

        const sidebar = document.getElementById('admin-sidebar');
        const mainContent = document.querySelector('.admin-main');
        const desktopToggle = document.getElementById('desktop-sidebar-toggle');
        const toggleIcon = document.getElementById('sidebar-toggle-icon');

        if (!sidebar || !mainContent || !desktopToggle) return;

        const STORAGE_KEY = 'lactona-sidebar-collapsed';

        function updateSidebar() {
            const isCollapsed = document.body.classList.contains('sidebar-collapsed');

            if (desktopToggle) {
                desktopToggle.setAttribute(
                    'aria-label',
                    isCollapsed ? 'Buka sidebar' : 'Tutup sidebar'
                );

                desktopToggle.setAttribute(
                    'title',
                    isCollapsed ? 'Buka sidebar' : 'Tutup sidebar'
                );
            }

            if (toggleIcon) {
                toggleIcon.style.transform = isCollapsed
                    ? 'rotate(180deg)'
                    : 'rotate(0deg)';
            }
        }

        // Tombol buka/tutup sidebar desktop
        desktopToggle.addEventListener('click', function () {

            document.body.classList.toggle('sidebar-collapsed');

            const isCollapsed = document.body.classList.contains('sidebar-collapsed');

            localStorage.setItem(STORAGE_KEY, isCollapsed);

            updateSidebar();
        });

        // Inisialisasi kondisi tombol
        updateSidebar();

    });
</script>

</body>
</html>

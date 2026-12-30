<?php

return [
    'low_stock_threshold' => (int) env('ADMIN_LOW_STOCK_THRESHOLD', 10),
    'roles' => [
        'admin' => 'Administrator',
        'staff' => 'Staff',
    ],
    'permissions' => [
        'dashboard.view' => [
            'label' => 'Dashboard',
            'group' => 'Menu Utama',
            'description' => 'Melihat ringkasan dashboard admin.',
            'required' => true,
        ],
        'products.manage' => [
            'label' => 'Produk',
            'group' => 'Manajemen Katalog',
            'description' => 'Mengelola produk dan variannya.',
        ],
        'discounts.manage' => [
            'label' => 'Diskon',
            'group' => 'Manajemen Katalog',
            'description' => 'Mengelola promo dan diskon.',
        ],
        'vouchers.manage' => [
            'label' => 'Voucher',
            'group' => 'Manajemen Katalog',
            'description' => 'Mengelola voucher dan kode voucher.',
        ],
        'categories.manage' => [
            'label' => 'Kategori',
            'group' => 'Manajemen Katalog',
            'description' => 'Mengelola kategori produk.',
        ],
        'orders.manage' => [
            'label' => 'Pesanan',
            'group' => 'Manajemen Transaksi',
            'description' => 'Melihat dan memperbarui pesanan.',
        ],
        'users.manage' => [
            'label' => 'Kelola Akun',
            'group' => 'Manajemen Sistem',
            'description' => 'Membuat, mengubah, dan menghapus akun admin.',
        ],
        'activity-logs.view' => [
            'label' => 'Log Aktivitas',
            'group' => 'Manajemen Sistem',
            'description' => 'Melihat riwayat aktivitas di dashboard.',
        ],
        'shipping-couriers.manage' => [
            'label' => 'Ekspedisi',
            'group' => 'Pengaturan Toko',
            'description' => 'Mengatur layanan ekspedisi toko.',
        ],
        'shipping-origins.manage' => [
            'label' => 'Lokasi Pengiriman',
            'group' => 'Pengaturan Toko',
            'description' => 'Mengelola titik asal pengiriman yang dapat dipilih customer.',
        ],
    ],
    'admin' => [
        'name' => env('ADMIN_NAME', 'Admin Lactona'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],
    'superadmin' => [
        'name' => env('SUPERADMIN_NAME', 'Superadmin Lactona'),
        'email' => env('SUPERADMIN_EMAIL') ?: env('ADMIN_EMAIL'),
        'password' => env('SUPERADMIN_PASSWORD'),
    ],
];

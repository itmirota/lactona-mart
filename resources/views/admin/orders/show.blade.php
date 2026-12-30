@extends('layouts.admin')

@section('title', 'Detail Pesanan')
@section('page-heading', 'Detail Pesanan')

@section('content')
    @php
        $statusStyles = [
            'Menunggu Konfirmasi' => ['pill' => 'bg-amber-50 text-amber-800 ring-amber-200/80', 'dot' => 'bg-amber-500 animate-pulse'],
            'Diproses' => ['pill' => 'bg-blue-50 text-blue-700 ring-blue-200/80', 'dot' => 'bg-blue-500'],
            'Dikirim' => ['pill' => 'bg-indigo-50 text-indigo-700 ring-indigo-200/80', 'dot' => 'bg-indigo-500'],
            'Selesai' => ['pill' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80', 'dot' => 'bg-emerald-500'],
            'Dibatalkan' => ['pill' => 'bg-rose-50 text-rose-700 ring-rose-200/80', 'dot' => 'bg-rose-500'],
        ];
        $style = $statusStyles[$order->status] ?? ['pill' => 'bg-slate-100 text-slate-700 ring-slate-200', 'dot' => 'bg-slate-400'];

        $money = fn ($amount) => 'Rp ' . number_format((float) $amount, 0, ',', '.');

        $totalProductDiscount = $order->items->sum(function ($item) {
            return (float) ($item->product_discount_amount ?? 0) * (int) $item->quantity;
        });
        $voucherDiscount = (float) ($order->voucher_discount_amount ?? 0);
        $totalSavings = $totalProductDiscount + $voucherDiscount;
        $totalQty = (int) $order->items->sum('quantity');

        $summaryCards = [
            [
                'label' => 'Total Pembayaran',
                'value' => $money($order->total_amount),
                'note' => 'Sudah termasuk ongkir & potongan',
                'icon' => 'wallet',
                'color' => 'text-blue-700',
                'cardBg' => 'from-blue-50/70 via-white to-white border-blue-100/80 hover:border-blue-300',
                'glow' => 'bg-blue-200/40',
                'iconBox' => 'bg-gradient-to-br from-blue-600 to-sky-500 text-white shadow-blue-200',
            ],
            [
                'label' => 'Jumlah Produk',
                'value' => number_format($totalQty, 0, ',', '.') . ' item',
                'note' => $order->items->count() . ' jenis produk dalam pesanan',
                'icon' => 'box',
                'color' => 'text-indigo-700',
                'cardBg' => 'from-indigo-50/70 via-white to-white border-indigo-100/80 hover:border-indigo-300',
                'glow' => 'bg-indigo-200/40',
                'iconBox' => 'bg-gradient-to-br from-indigo-600 to-blue-500 text-white shadow-indigo-200',
            ],
            [
                'label' => 'Total Hemat',
                'value' => $totalSavings > 0 ? $money($totalSavings) : 'Rp 0',
                'note' => $totalSavings > 0 ? 'Gabungan diskon produk & voucher' : 'Tidak ada potongan pada pesanan ini',
                'icon' => 'tag',
                'color' => 'text-emerald-700',
                'cardBg' => 'from-emerald-50/70 via-white to-white border-emerald-100/80 hover:border-emerald-300',
                'glow' => 'bg-emerald-200/40',
                'iconBox' => 'bg-gradient-to-br from-emerald-600 to-teal-500 text-white shadow-emerald-200',
            ],
        ];
    @endphp

    <div class="space-y-6">
        {{-- Tombol Kembali --}}
        <div>
            <a
                href="{{ route('admin.orders.index') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-brand-dark"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 18-6-6 6-6"/>
                </svg>
                Kembali ke Daftar Pesanan
            </a>
        </div>

        {{-- Header Pesanan --}}
        <div class="flex flex-col gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <div class="inline-flex items-center gap-1.5 rounded-full bg-brand-light px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-brand-dark">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-dark"></span>
                    Transaksi Lactona Mart
                </div>
                <h1 class="mt-2.5 text-2xl font-bold tracking-tight text-slate-900 tabular-nums">
                    #{{ $order->order_number }}
                </h1>
                <p class="mt-1 inline-flex items-center gap-1.5 text-sm text-slate-500 tabular-nums">
                    <svg class="h-4 w-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke-width="1.8"/><path d="M12 7v5l3 2" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    Dibuat {{ $order->created_at ? $order->created_at->format('d M Y, H:i') . ' WIB' : '—' }}
                </p>
            </div>

            <div class="flex items-center">
                <span class="inline-flex items-center gap-2 whitespace-nowrap rounded-full px-3.5 py-1.5 text-xs font-bold ring-1 ring-inset {{ $style['pill'] }}">
                    <span class="h-2 w-2 rounded-full {{ $style['dot'] }}"></span>
                    {{ $order->status }}
                </span>
            </div>
        </div>

        {{-- Ringkasan Angka Pesanan --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            @foreach ($summaryCards as $card)
                <div class="group relative overflow-hidden rounded-3xl border bg-gradient-to-br p-5 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-lg {{ $card['cardBg'] }}">
                    <span aria-hidden="true" class="pointer-events-none absolute -right-8 -top-8 h-28 w-28 rounded-full blur-2xl transition-transform duration-500 group-hover:scale-125 {{ $card['glow'] }}"></span>

                    <div class="relative flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ $card['label'] }}</p>
                            <p class="mt-2 truncate text-2xl font-extrabold tracking-tight tabular-nums {{ $card['color'] }}">{{ $card['value'] }}</p>
                            <p class="mt-2 text-xs text-slate-500">{{ $card['note'] }}</p>
                        </div>
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl shadow-md transition-transform duration-300 group-hover:rotate-3 group-hover:scale-105 {{ $card['iconBox'] }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                @switch($card['icon'])
                                    @case('wallet')
                                        <path d="M19 7V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-3"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/>
                                        @break
                                    @case('box')
                                        <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>
                                        @break
                                    @default
                                        <path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82ZM7 7h.01"/>
                                @endswitch
                            </svg>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Layout Utama 2 Kolom --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            {{-- Kolom Kiri (Produk + Pelanggan) --}}
            <div class="space-y-6 lg:col-span-2">
                {{-- Rincian Produk --}}
                <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                        <h2 class="text-lg font-bold text-slate-900">Rincian Produk</h2>
                        <p class="mt-0.5 text-sm text-slate-500">Daftar produk dan perhitungan pembayaran dalam pesanan ini.</p>
                    </div>

                    <div class="p-5 sm:p-6">
                        <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-[600px] border-collapse text-left text-sm">
                                    <thead>
                                        <tr class="border-b-[3px] border-slate-200 bg-gradient-to-b from-slate-50 to-slate-100/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                            <th scope="col" class="px-5 py-3.5">Produk</th>
                                            <th scope="col" class="w-48 px-4 py-3.5">Harga Satuan</th>
                                            <th scope="col" class="w-24 px-4 py-3.5 text-center">Qty</th>
                                            <th scope="col" class="w-36 px-5 py-3.5 text-right">Subtotal</th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y-2 divide-slate-100">
                                        @forelse ($order->items as $item)
                                            <tr class="transition-colors duration-200 hover:bg-slate-50/90">
                                                <td class="px-5 py-4 align-top">
                                                    <p class="font-bold text-slate-900">{{ $item->product_name }}</p>
                                                    @if ($item->variant_label)
                                                        <span class="mt-1 inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                                            {{ $item->variant_label }}
                                                        </span>
                                                    @endif
                                                </td>

                                                <td class="px-4 py-4 align-top tabular-nums">
                                                    @if (
                                                        ($item->product_discount_amount ?? 0) > 0
                                                        && ($item->original_unit_price ?? 0) > ($item->unit_price ?? 0)
                                                    )
                                                        <p class="text-xs text-slate-400 line-through">
                                                            {{ $money($item->original_unit_price) }}
                                                        </p>
                                                        <p class="font-bold text-emerald-700">
                                                            {{ $money($item->unit_price) }}
                                                        </p>
                                                        @if ($item->product_discount_name)
                                                            <p class="mt-1 text-[11px] font-medium text-slate-500">
                                                                {{ $item->product_discount_name }}
                                                            </p>
                                                        @endif
                                                        <p class="mt-0.5 inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200/80">
                                                            Hemat {{ $money($item->product_discount_amount) }}/unit
                                                        </p>
                                                    @else
                                                        <p class="font-semibold text-slate-700">
                                                            {{ $money($item->unit_price) }}
                                                        </p>
                                                    @endif
                                                </td>

                                                <td class="px-4 py-4 text-center align-top">
                                                    <span class="inline-flex h-7 min-w-[2rem] items-center justify-center rounded-lg bg-slate-100 px-2 text-xs font-bold text-slate-700 tabular-nums ring-1 ring-inset ring-slate-200/70">
                                                        {{ $item->quantity }}
                                                    </span>
                                                </td>

                                                <td class="px-5 py-4 text-right align-top font-bold text-slate-900 tabular-nums">
                                                    {{ $money($item->subtotal) }}
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="px-6 py-10 text-center text-sm text-slate-400">
                                                    Tidak ada rincian produk.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- Ringkasan Pembayaran --}}
                    <div class="space-y-3 border-t border-slate-100 bg-slate-50/60 px-5 py-5 text-sm sm:px-6">
                        @if ($order->shipping_origin_name)
                            <div class="flex items-start justify-between gap-4 border-b border-slate-200/70 pb-3">
                                <span class="font-medium text-slate-500">Dikirim dari</span>
                                <div class="text-right">
                                    <p class="font-semibold text-slate-800">{{ $order->shipping_origin_name }}</p>
                                    @if ($order->shipping_origin_destination)
                                        <p class="text-xs text-slate-500">{{ $order->shipping_origin_destination }}</p>
                                    @endif
                                    @if ($order->shipping_origin_address)
                                        <p class="mt-0.5 max-w-xs whitespace-pre-line text-xs text-slate-400">{{ $order->shipping_origin_address }}</p>
                                    @endif
                                </div>
                            </div>
                        @endif

                        <div class="flex items-center justify-between gap-4">
                            <span class="font-medium text-slate-600">Subtotal Produk</span>
                            <span class="font-semibold text-slate-800 tabular-nums">{{ $money($order->subtotal_amount) }}</span>
                        </div>

                        @if ($voucherDiscount > 0)
                            <div class="flex items-center justify-between gap-4">
                                <span class="font-medium text-emerald-700">Potongan Voucher</span>
                                <span class="font-semibold text-emerald-700 tabular-nums">-{{ $money($voucherDiscount) }}</span>
                            </div>
                        @endif

                        <div class="flex items-start justify-between gap-4">
                            <span class="font-medium text-slate-600">Ongkir</span>
                            <div class="text-right tabular-nums">
                                @if ($order->shipping_service)
                                    <p class="font-semibold text-slate-800">{{ $order->shipping_courier }} {{ $order->shipping_service }}</p>
                                    @if ($order->shipping_destination)
                                        <p class="text-xs text-slate-500">Tujuan estimasi: {{ $order->shipping_destination }}</p>
                                    @endif
                                    @if ($order->shipping_etd)
                                        <p class="text-xs text-slate-500">Estimasi {{ $order->shipping_etd }} hari</p>
                                    @endif
                                    <p class="mt-0.5 font-semibold text-slate-800">{{ $money($order->shipping_cost) }}</p>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-200/80">
                                        Akan dikonfirmasi admin
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-4 border-t-2 border-slate-200 pt-3.5">
                            <span class="text-base font-bold text-slate-900">Total Pembayaran</span>
                            <span class="text-xl font-extrabold text-brand-dark tabular-nums">{{ $money($order->total_amount) }}</span>
                        </div>
                    </div>
                </section>

                {{-- Informasi Pelanggan --}}
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-light text-brand-dark ring-1 ring-inset ring-brand-dark/10">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.118a7.5 7.5 0 0 1 15 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.5-1.632Z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Informasi Pelanggan</h2>
                            <p class="text-xs text-slate-500">Kontak dan alamat pengiriman penerima pesanan.</p>
                        </div>
                    </div>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2">
                        <div class="rounded-xl border border-slate-200/70 bg-slate-50/70 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Nama Pelanggan</p>
                            <p class="mt-1 text-sm font-bold text-slate-900">{{ $order->customer_name }}</p>
                        </div>

                        <div class="rounded-xl border border-slate-200/70 bg-slate-50/70 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Nomor Telepon</p>
                            <p class="mt-1 text-sm font-bold text-slate-900 tabular-nums">{{ $order->customer_phone ?: '—' }}</p>
                        </div>

                        <div class="rounded-xl border border-slate-200/70 bg-slate-50/70 p-4 sm:col-span-2">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Alamat Pengiriman</p>
                            <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $order->customer_address ?: '—' }}</p>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Kolom Kanan (Status + Promosi + Riwayat) --}}
            <div class="space-y-6">
                {{-- Pengaturan Status Pesanan --}}
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="text-base font-bold text-slate-900">Pengaturan Status Pesanan</h2>
                    <p class="mt-1 text-xs text-slate-500">Perubahan status hanya dapat dilakukan oleh Superadmin.</p>

                    <form action="{{ route('admin.orders.update-status', $order) }}" method="POST" class="mt-5 space-y-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label for="status" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">
                                Status Pesanan
                            </label>
                            <select
                                name="status"
                                id="status"
                                required
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm font-semibold text-slate-800 outline-none transition focus:border-brand-dark focus:bg-white focus:ring-2 focus:ring-brand-dark/15"
                            >
                                @foreach ($availableStatuses as $status)
                                    <option value="{{ $status }}" @selected(old('status', $order->status) === $status)>
                                        {{ $status }}
                                    </option>
                                @endforeach
                            </select>

                            @if ($voucherUsedByAnotherOrder)
                                <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs leading-relaxed text-rose-700">
                                    Kode voucher sudah digunakan oleh pesanan lain. Pesanan ini hanya dapat dibatalkan.
                                </div>
                            @elseif (filled($order->voucher_code) && ! $voucherUsedByThisOrder)
                                <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-relaxed text-amber-800">
                                    Voucher belum digunakan. Kode baru akan terpakai ketika pesanan diubah menjadi <strong>Diproses</strong>.
                                </div>
                            @endif
                        </div>

                        <button
                            type="submit"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand-dark px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-accent focus:outline-none focus:ring-2 focus:ring-brand-dark focus:ring-offset-2"
                        >
                            Simpan Status
                        </button>
                    </form>
                </section>

                {{-- Informasi Promosi --}}
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-brand-dark ring-1 ring-inset ring-blue-100">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9 14l6-6m-5.5.5h.01m5 5h.01M19 5H5a2 2 0 0 0-2 2v2a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2Z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Informasi Promosi</h2>
                            <p class="text-xs text-slate-500">Voucher dan diskon produk pesanan.</p>
                        </div>
                    </div>

                    <div class="mt-4 space-y-3">
                        @if (filled($order->voucher_code))
                            <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-4">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <p class="text-[10px] font-bold uppercase tracking-wider text-blue-600">Voucher Digunakan</p>
                                        <p class="mt-0.5 text-base font-extrabold tracking-wide text-blue-900">{{ $order->voucher_code }}</p>
                                    </div>
                                    <span class="rounded-full bg-blue-100 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700">
                                        Voucher
                                    </span>
                                </div>
                                <div class="mt-3 flex items-center justify-between gap-3 border-t border-blue-200/80 pt-2.5 text-xs">
                                    <span class="font-medium text-blue-800">Potongan Voucher</span>
                                    <span class="font-bold text-blue-900 tabular-nums">{{ $money($voucherDiscount) }}</span>
                                </div>
                            </div>
                        @else
                            <div class="rounded-xl border border-slate-200/70 bg-slate-50/70 p-3.5">
                                <p class="text-xs font-bold text-slate-700">Tidak menggunakan voucher</p>
                                <p class="mt-0.5 text-[11px] text-slate-500">Pesanan ini tidak memakai kode voucher.</p>
                            </div>
                        @endif

                        <div class="rounded-xl border border-slate-200/70 bg-slate-50/40 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Diskon Produk</p>
                                <span @class([
                                    'rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset',
                                    'bg-emerald-50 text-emerald-700 ring-emerald-200/80' => $totalProductDiscount > 0,
                                    'bg-slate-100 text-slate-500 ring-slate-200' => $totalProductDiscount <= 0,
                                ])>
                                    {{ $totalProductDiscount > 0 ? 'Diterapkan' : 'Tidak Ada' }}
                                </span>
                            </div>

                            @if ($totalProductDiscount > 0)
                                <p class="mt-2 text-lg font-extrabold text-emerald-700 tabular-nums">
                                    {{ $money($totalProductDiscount) }}
                                </p>

                                <div class="mt-3 space-y-2 border-t border-slate-200/70 pt-3">
                                    @foreach ($order->items as $item)
                                        @if (($item->product_discount_amount ?? 0) > 0)
                                            <div class="flex items-start justify-between gap-3 text-xs">
                                                <div class="min-w-0">
                                                    <p class="truncate font-semibold text-slate-700">{{ $item->product_name }}</p>
                                                    @if ($item->product_discount_name)
                                                        <p class="text-[11px] text-slate-400">{{ $item->product_discount_name }}</p>
                                                    @endif
                                                </div>
                                                <p class="shrink-0 font-bold text-emerald-700 tabular-nums">
                                                    -{{ $money((float) $item->product_discount_amount * (int) $item->quantity) }}
                                                </p>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            @else
                                <p class="mt-2 text-xs text-slate-500">Tidak ada diskon produk yang diterapkan pada pesanan ini.</p>
                            @endif
                        </div>
                    </div>
                </section>

                {{-- Riwayat Perubahan Status --}}
                <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="text-base font-bold text-slate-900">Riwayat Status Pesanan</h2>
                    <p class="mt-1 text-xs text-slate-500">Catatan kronologis perubahan status pesanan.</p>

                    <div class="mt-5 space-y-4">
                        @forelse ($order->statusHistories as $history)
                            <div class="relative flex gap-3.5">
                                <div class="flex flex-col items-center">
                                    <div @class([
                                        'flex h-8 w-8 shrink-0 items-center justify-center rounded-full ring-1 ring-inset',
                                        'bg-brand-dark text-white ring-brand-dark' => $loop->first,
                                        'bg-brand-light text-brand-dark ring-brand-dark/15' => !$loop->first,
                                    ])>
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </div>
                                    @if (!$loop->last)
                                        <div class="mt-1.5 h-full min-h-[1.5rem] w-px bg-slate-200"></div>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1 pb-2">
                                    <p class="text-sm font-bold text-slate-900">{{ $history->new_status }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        @if ($history->old_status)
                                            Sebelumnya: <span class="font-medium text-slate-700">{{ $history->old_status }}</span>
                                        @else
                                            Status awal pesanan
                                        @endif
                                    </p>
                                    <p class="mt-1.5 text-xs text-slate-500">
                                        Oleh: <span class="font-semibold text-slate-700">{{ $history->user?->name ?? 'Pelanggan / Sistem' }}</span>
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-slate-400 tabular-nums">
                                        {{ $history->created_at ? $history->created_at->format('d M Y, H:i') . ' WIB' : '—' }}
                                    </p>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs italic text-slate-400">Belum ada riwayat perubahan status.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
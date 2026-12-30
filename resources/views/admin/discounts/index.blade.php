@extends('layouts.admin')

@section('title', 'Diskon')
@section('page-heading', 'Manajemen Diskon')

@section('content')
    @php
        $summaryCards = [
            [
                'label' => 'Semua Promo',
                'value' => $totalCampaigns,
                'note' => 'Total promo tersimpan',
                'icon' => 'tag',
                'color' => 'text-blue-700',
                'cardBg' => 'from-blue-50/70 via-white to-white border-blue-100/80 hover:border-blue-300',
                'glow' => 'bg-blue-200/40',
                'iconBox' => 'bg-gradient-to-br from-blue-600 to-sky-500 text-white shadow-blue-200',
            ],
            [
                'label' => 'Sedang Aktif',
                'value' => $activeCampaigns,
                'note' => 'Promo yang berlaku sekarang',
                'icon' => 'check',
                'color' => 'text-emerald-700',
                'cardBg' => 'from-emerald-50/70 via-white to-white border-emerald-100/80 hover:border-emerald-300',
                'glow' => 'bg-emerald-200/40',
                'iconBox' => 'bg-gradient-to-br from-emerald-600 to-teal-500 text-white shadow-emerald-200',
            ],
            [
                'label' => 'Akan Datang',
                'value' => $upcomingCampaigns,
                'note' => 'Promo sudah terjadwal',
                'icon' => 'clock',
                'color' => 'text-amber-700',
                'cardBg' => 'from-amber-50/80 via-white to-white border-amber-100/90 hover:border-amber-300',
                'glow' => 'bg-amber-200/40',
                'iconBox' => 'bg-gradient-to-br from-amber-500 to-orange-400 text-white shadow-amber-200',
            ],
        ];

        $filterOptions = [
            'all' => 'Semua',
            'active' => 'Aktif',
            'upcoming' => 'Akan datang',
            'ended' => 'Berakhir',
            'inactive' => 'Nonaktif',
        ];

        $statusStyles = [
            'Aktif' => ['pill' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/80', 'dot' => 'bg-emerald-500 animate-pulse'],
            'Akan Datang' => ['pill' => 'bg-amber-50 text-amber-800 ring-amber-200/80', 'dot' => 'bg-amber-500'],
            'Nonaktif' => ['pill' => 'bg-slate-100 text-slate-600 ring-slate-200', 'dot' => 'bg-slate-400'],
            'Berakhir' => ['pill' => 'bg-rose-50 text-rose-700 ring-rose-200/80', 'dot' => 'bg-rose-500'],
        ];

        $money = fn ($amount) => 'Rp ' . number_format((float) $amount, 0, ',', '.');

        $relativeCountdown = function ($target, $prefix) {
            if (!$target) {
                return null;
            }
            $now = now();
            if ($target->isPast()) {
                return null;
            }
            $days = (int) $now->diffInDays($target);
            if ($days >= 1) {
                return $prefix . ' ' . $days . ' hari lagi';
            }
            $hours = (int) $now->diffInHours($target);
            if ($hours >= 1) {
                return $prefix . ' ' . $hours . ' jam lagi';
            }
            $minutes = max(1, (int) $now->diffInMinutes($target));
            return $prefix . ' ' . $minutes . ' menit lagi';
        };
    @endphp

    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div>
                <div class="inline-flex items-center gap-1.5 rounded-full bg-brand-light px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-brand-dark">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-dark"></span>
                    Katalog Lactona Mart
                </div>
                <h1 class="mt-2.5 text-2xl font-bold tracking-tight text-slate-900">Promo dan Diskon</h1>
                <p class="mt-1 text-sm text-slate-500">Atur potongan harga produk beserta keterangan dan masa berlakunya.</p>
            </div>

            <a href="{{ route('admin.discounts.create') }}"
                class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-brand-dark px-5 py-3 text-sm font-semibold text-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-accent hover:shadow-md focus:outline-none focus:ring-2 focus:ring-brand-dark focus:ring-offset-2">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 5v14M5 12h14"/>
                </svg>
                Buat Promo
            </a>
        </div>

        {{-- Statistik promo --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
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
                                    @case('tag')
                                        <path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82ZM7 7h.01"/>
                                        @break
                                    @case('check')
                                        <circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>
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

        {{-- Daftar Promo --}}
        <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <div class="flex flex-col gap-4 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">Daftar Promo</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Satu promo dapat diterapkan ke beberapa produk dan ukuran sekaligus.</p>
                </div>

                <div id="discount-filter-group" class="flex flex-wrap gap-1.5 rounded-xl border border-slate-200/70 bg-slate-100/80 p-1" aria-label="Filter status promo">
                    @foreach ($filterOptions as $value => $label)
                        <a href="{{ route('admin.discounts.index', ['status' => $value]) }}"
                            data-discount-filter
                            @if ($filter === $value) aria-current="true" @endif
                            @class([
                                'rounded-lg px-3 py-1.5 text-xs font-semibold transition-all',
                                'bg-white text-brand-dark shadow-sm ring-1 ring-slate-200/60' => $filter === $value,
                                'text-slate-500 hover:text-slate-800' => $filter !== $value,
                            ])>
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div id="discount-table-content" class="transition-all duration-150 ease-out will-change-transform">
                <div class="p-5 sm:p-6">
                    <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[1040px] border-collapse text-left text-sm">
                                <thead>
                                    <tr class="border-b-[3px] border-slate-200 bg-gradient-to-b from-slate-50 to-slate-100/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                        <th scope="col" class="min-w-[250px] px-5 py-3.5">Promo</th>
                                        <th scope="col" class="min-w-[140px] px-4 py-3.5">Potongan</th>
                                        <th scope="col" class="min-w-[300px] px-4 py-3.5">Produk &amp; Harga Promo</th>
                                        <th scope="col" class="min-w-[250px] px-4 py-3.5">Jadwal</th>
                                        <th scope="col" class="w-36 px-4 py-3.5 text-center">Status</th>
                                        <th scope="col" class="w-28 px-4 py-3.5 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y-2 divide-slate-100">
                                    @forelse ($discounts as $discount)
                                        @php
                                            $style = $statusStyles[$discount->status] ?? ['pill' => 'bg-slate-100 text-slate-600 ring-slate-200', 'dot' => 'bg-slate-400'];
                                            $scheduleNote = null;
                                            if ($discount->status === 'Aktif' && $discount->ends_at) {
                                                $scheduleNote = $relativeCountdown($discount->ends_at, 'Berakhir');
                                            } elseif ($discount->status === 'Akan Datang' && $discount->starts_at) {
                                                $scheduleNote = $relativeCountdown($discount->starts_at, 'Mulai');
                                            }
                                            $productCount = $discount->products->count();
                                        @endphp
                                        <tr class="group border-l-2 border-l-transparent transition-colors duration-200 hover:border-l-brand-dark hover:bg-slate-50/90">
                                            {{-- Promo --}}
                                            <td class="px-5 py-4 align-top">
                                                <p class="font-bold text-slate-900">{{ $discount->promotion_name }}</p>
                                                @if (filled($discount->description))
                                                    <p class="mt-1 line-clamp-2 max-w-[250px] whitespace-normal text-xs leading-relaxed text-slate-500">
                                                        {{ $discount->description }}
                                                    </p>
                                                @else
                                                    <p class="mt-1 text-xs italic text-slate-400">Tanpa keterangan</p>
                                                @endif
                                            </td>

                                            {{-- Potongan --}}
                                            <td class="px-4 py-4 align-top">
                                                @if ($discount->discount_type === 'percentage')
                                                    @php
                                                        $percentVal = (float) $discount->discount_value;
                                                        $formattedPercent = number_format($percentVal, $percentVal == (int) $percentVal ? 0 : 2, ',', '.');
                                                    @endphp
                                                    <span class="inline-flex items-center gap-1 rounded-full bg-violet-50 px-3 py-1 text-xs font-bold text-violet-700 ring-1 ring-inset ring-violet-200/80 tabular-nums">
                                                        {{ $formattedPercent }}%
                                                    </span>
                                                    <p class="mt-1 text-[11px] text-slate-400">Diskon persen</p>
                                                @else
                                                    <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-700 ring-1 ring-inset ring-blue-200/80 tabular-nums">
                                                        {{ $money($discount->discount_value) }}
                                                    </span>
                                                    <p class="mt-1 text-[11px] text-slate-400">Potongan tetap</p>
                                                @endif
                                            </td>

                                            {{-- Produk & Harga Promo --}}
                                            <td class="px-4 py-4 align-top">
                                                <div class="mb-2 flex items-center gap-2">
                                                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 tabular-nums">
                                                        {{ $productCount }} produk
                                                    </span>
                                                </div>

                                                <div class="space-y-2">
                                                    @forelse ($discount->products->take(3) as $product)
                                                        @php
                                                            $selectedSizes = $discount->sizeVariants->filter(
                                                                fn ($variant) => (int) $variant->pivot->product_id === (int) $product->id
                                                                    && $variant->is_active
                                                                    && $variant->variantType?->is_active
                                                            );

                                                            $eligibleSkus = $product->skus
                                                                ->where('is_active', true)
                                                                ->filter(function ($sku) use ($selectedSizes) {
                                                                    if ($selectedSizes->isEmpty()) {
                                                                        return true;
                                                                    }

                                                                    return $sku->options->contains(function ($option) use ($selectedSizes) {
                                                                        return mb_strtolower(trim((string) $option->variantType?->name)) === 'ukuran'
                                                                            && $selectedSizes->contains(
                                                                                fn ($variant) => (int) $variant->id === (int) $option->product_variant_id
                                                                            );
                                                                    });
                                                                });

                                                            $promoPrices = $eligibleSkus->map(
                                                                fn ($sku) => $discount->discountedPriceForSku($sku)
                                                            );

                                                            $basePrices = $eligibleSkus
                                                                ->map(fn ($sku) => $sku->price ?? null)
                                                                ->filter(fn ($price) => $price !== null);

                                                            $minPromo = $promoPrices->isNotEmpty() ? (float) $promoPrices->min() : null;
                                                            $maxPromo = $promoPrices->isNotEmpty() ? (float) $promoPrices->max() : null;

                                                            $minBase = $basePrices->isNotEmpty() ? (float) $basePrices->min() : null;
                                                            $maxBase = $basePrices->isNotEmpty() ? (float) $basePrices->max() : null;
                                                        @endphp

                                                        <div class="rounded-xl border border-slate-200/70 bg-slate-50/70 px-3 py-2 text-xs">
                                                            <p class="font-semibold text-slate-800">{{ $product->name }}</p>
                                                            <p class="mt-0.5 text-[11px] text-slate-500">
                                                                @if ($selectedSizes->isNotEmpty())
                                                                    Ukuran: <span class="font-medium text-slate-700">{{ $selectedSizes->pluck('name')->join(', ') }}</span>
                                                                @else
                                                                    Semua ukuran / varian
                                                                @endif
                                                            </p>

                                                            @if ($minPromo !== null)
                                                                <div class="mt-1 flex flex-wrap items-baseline gap-1.5 tabular-nums">
                                                                    @if ($minBase !== null && ($minBase > $minPromo || $maxBase > $maxPromo))
                                                                        <span class="text-[11px] text-slate-400 line-through">
                                                                            @if ($minBase == $maxBase)
                                                                                {{ $money($minBase) }}
                                                                            @else
                                                                                {{ $money($minBase) }} – {{ $money($maxBase) }}
                                                                            @endif
                                                                        </span>
                                                                    @endif
                                                                    <span class="font-bold text-emerald-700">
                                                                        @if ($minPromo == $maxPromo)
                                                                            {{ $money($minPromo) }}
                                                                        @else
                                                                            {{ $money($minPromo) }} – {{ $money($maxPromo) }}
                                                                        @endif
                                                                    </span>
                                                                </div>
                                                            @else
                                                                <p class="mt-1 inline-flex items-center gap-1 text-[11px] font-medium text-amber-700">
                                                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                                                    SKU yang memenuhi promo belum tersedia
                                                                </p>
                                                            @endif
                                                        </div>
                                                    @empty
                                                        <span class="text-xs italic text-slate-400">Belum ada produk dipilih</span>
                                                    @endforelse
                                                </div>

                                                @if ($productCount > 3)
                                                    <p class="mt-2 inline-flex items-center rounded-full bg-brand-light px-2.5 py-0.5 text-[11px] font-semibold text-brand-dark">
                                                        + {{ $productCount - 3 }} produk lainnya
                                                    </p>
                                                @endif
                                            </td>

                                            {{-- Jadwal --}}
                                            <td class="px-4 py-4 align-top text-xs">
                                                <div class="relative space-y-2 border-l-2 border-slate-200 pl-3 tabular-nums">
                                                    <div class="relative">
                                                        <span aria-hidden="true" class="absolute -left-[17px] top-1 h-2 w-2 rounded-full bg-emerald-500 ring-2 ring-white"></span>
                                                        <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Mulai</p>
                                                        <p class="font-semibold text-slate-700">
                                                            {{ $discount->starts_at ? $discount->starts_at->format('d M Y, H:i') . ' WIB' : '—' }}
                                                        </p>
                                                    </div>
                                                    <div class="relative">
                                                        <span aria-hidden="true" class="absolute -left-[17px] top-1 h-2 w-2 rounded-full bg-slate-300 ring-2 ring-white"></span>
                                                        <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Selesai</p>
                                                        <p class="text-slate-600">
                                                            {{ $discount->ends_at ? $discount->ends_at->format('d M Y, H:i') . ' WIB' : 'Tanpa batas akhir' }}
                                                        </p>
                                                    </div>
                                                </div>
                                                @if ($scheduleNote)
                                                    <p class="mt-2.5 inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-semibold text-slate-600">
                                                        {{ $scheduleNote }}
                                                    </p>
                                                @endif
                                            </td>

                                            {{-- Status --}}
                                            <td class="px-4 py-4 text-center align-top">
                                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $style['pill'] }}">
                                                    <span class="h-1.5 w-1.5 rounded-full {{ $style['dot'] }}"></span>
                                                    {{ $discount->status }}
                                                </span>
                                            </td>

                                            {{-- Aksi --}}
                                            <td class="px-4 py-4 text-center align-top">
                                                <div class="flex items-center justify-center gap-1.5">
                                                    <a href="{{ route('admin.discounts.edit', $discount) }}"
                                                        aria-label="Edit {{ $discount->promotion_name }}" title="Edit promo"
                                                        class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-brand-dark hover:bg-brand-dark hover:text-white focus:outline-none focus:ring-2 focus:ring-brand-dark">
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m16.862 4.487 2.651 2.651M6.75 17.25l3.75-.75L19.5 7.5a1.875 1.875 0 0 0-2.65-2.65L7.85 13.85l-1.1 3.4Z"/>
                                                        </svg>
                                                    </a>
                                                    <form action="{{ route('admin.discounts.destroy', $discount) }}" method="POST"
                                                        data-confirm="Hapus promo {{ $discount->promotion_name }}? Data tidak dapat dikembalikan."
                                                        data-confirm-title="Konfirmasi Penghapusan"
                                                        data-confirm-label="Hapus">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" aria-label="Hapus {{ $discount->promotion_name }}" title="Hapus promo"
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
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82ZM7 7h.01"/>
                                                    </svg>
                                                </div>
                                                <p class="mt-4 text-base font-bold text-slate-900">Belum ada promo diskon</p>
                                                <p class="mt-1 text-sm text-slate-500">Buat promo baru untuk memberi potongan harga pada produk katalog.</p>
                                                <a href="{{ route('admin.discounts.create') }}"
                                                    class="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand-dark px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-accent">
                                                    Buat Promo
                                                </a>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                @if ($discounts->hasPages())
                    <div class="border-t border-slate-100 bg-slate-50/40 px-5 py-4 sm:px-6">
                        {{ $discounts->links() }}
                    </div>
                @endif
            </div>
        </section>

        {{-- Informasi promo & diskon --}}
        <aside class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm">
            <div class="flex items-start gap-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-600 ring-1 ring-inset ring-blue-100">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke-width="1.9"/>
                        <path d="M12 11v5m0-8h.01" stroke-width="1.9" stroke-linecap="round"/>
                    </svg>
                </div>
                <div class="flex-1">
                    <h2 class="text-sm font-bold text-slate-800">Informasi Promo &amp; Perhitungan Diskon</h2>
                    <div class="mt-2 grid gap-3 text-xs leading-relaxed text-slate-500 md:grid-cols-2">
                        <p>
                            <strong class="text-slate-700">Cakupan &amp; harga promo</strong> dihitung dari harga dasar SKU aktif. Jika ukuran tertentu dipilih, potongan hanya berlaku untuk ukuran tersebut; bila tidak ada ukuran dipilih, promo berlaku untuk semua ukuran atau varian aktif.
                        </p>
                        <p>
                            <strong class="text-slate-700">Status &amp; jadwal</strong> mengikuti zona waktu WIB. Promo tanpa tanggal selesai akan terus berjalan selama statusnya aktif. Jika muncul peringatan SKU belum tersedia, pastikan produk memiliki SKU aktif yang sesuai.
                        </p>
                    </div>
                </div>
            </div>
        </aside>
    </div>

    <style>
        #discount-table-content.is-leaving,
        #discount-table-content.is-entering {
            opacity: 0;
            transform: translateY(6px);
        }
        #discount-table-content.is-leaving {
            pointer-events: none;
        }
        @media (prefers-reduced-motion: reduce) {
            #discount-table-content {
                transition: none !important;
                transform: none !important;
            }
        }
    </style>

    <script>
        (function () {
            const swapDiscounts = async (url, push = true) => {
                const tableWrap = document.getElementById('discount-table-content');
                const filterGroup = document.getElementById('discount-filter-group');
                if (!tableWrap || !filterGroup) {
                    window.location.href = url;
                    return;
                }

                tableWrap.classList.add('is-leaving');

                try {
                    const res = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });

                    if (!res.ok) throw new Error('Network error');

                    const html = await res.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const nextTable = doc.getElementById('discount-table-content');
                    const nextFilters = doc.getElementById('discount-filter-group');

                    if (!nextTable || !nextFilters) {
                        window.location.href = url;
                        return;
                    }

                    tableWrap.classList.remove('is-leaving');
                    tableWrap.classList.add('is-entering');
                    tableWrap.innerHTML = nextTable.innerHTML;
                    filterGroup.innerHTML = nextFilters.innerHTML;

                    requestAnimationFrame(() => {
                        requestAnimationFrame(() => {
                            tableWrap.classList.remove('is-entering');
                        });
                    });

                    if (push) {
                        window.history.pushState({ discountFilter: true }, '', url);
                    }
                } catch (err) {
                    window.location.href = url;
                }
            };

            document.addEventListener('click', (e) => {
                const filterLink = e.target.closest('#discount-filter-group a[data-discount-filter]');
                if (filterLink) {
                    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                    if (filterLink.getAttribute('aria-current') === 'true') {
                        e.preventDefault();
                        return;
                    }
                    e.preventDefault();
                    swapDiscounts(filterLink.href, true);
                    return;
                }

                const pageLink = e.target.closest('#discount-table-content nav a[href]');
                if (pageLink) {
                    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
                    e.preventDefault();
                    swapDiscounts(pageLink.href, true);
                }
            });

            window.addEventListener('popstate', () => {
                swapDiscounts(window.location.href, false);
            });
        })();
    </script>
@endsection
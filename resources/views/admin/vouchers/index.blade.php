@extends('layouts.admin')
@section('title', 'Voucher')
@section('page-heading', 'Voucher')
@section('content')
<div class="mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-2xl font-bold text-slate-900">Batch Voucher</h1><p class="mt-1 text-sm text-slate-500">Buat kode voucher untuk event dan hubungkan satu batch ke satu promo.</p></div>
        <a href="{{ route('admin.vouchers.create') }}" class="rounded-lg bg-brand-dark px-4 py-2.5 text-sm font-semibold text-white">Buat Batch Voucher</a>
    </div>
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="overflow-x-auto"><table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Event</th><th class="px-4 py-3">Jumlah kode</th><th class="px-4 py-3">Terpakai</th><th class="px-4 py-3">Promo terhubung</th><th class="px-4 py-3">Dibuat</th><th class="px-4 py-3">Aksi</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse($vouchers as $voucher)
                <tr>
                    <td class="px-4 py-3"><div class="font-semibold text-slate-800">{{ $voucher->event_name }}</div><div class="text-xs text-slate-500">{{ $voucher->code_prefix ?: 'Tanpa prefix' }}</div></td>
                    <td class="px-4 py-3">{{ number_format($voucher->total_vouchers) }}</td>
                    <td class="px-4 py-3">{{ number_format($voucher->usages->count()) }}</td>
                    <td class="px-4 py-3">{{ $voucher->discount?->promotion_name ?? 'Belum dihubungkan' }}</td>
                    <td class="px-4 py-3">{{ $voucher->created_at->format('d/m/Y') }}</td>
                    <td class="px-4 py-3"><div class="flex flex-wrap gap-2"><a class="font-semibold text-brand-dark hover:underline" href="{{ route('admin.vouchers.download', $voucher) }}">Unduh CSV</a>
                        @if(!$voucher->discount && $voucher->usages->isEmpty())
                        <form method="POST" action="{{ route('admin.vouchers.destroy', $voucher) }}" data-confirm="Hapus batch voucher ini?" data-confirm-title="Konfirmasi Penghapusan" data-confirm-label="Hapus">@csrf @method('DELETE')<button class="font-semibold text-rose-600 hover:underline">Hapus</button></form>
                        @elseif($voucher->usages->isNotEmpty())
                        <span class="text-xs font-medium text-slate-400" title="Batch tidak dapat dihapus karena sudah digunakan pada pesanan">Sudah digunakan</span>
                        @else
                        <span class="text-xs font-medium text-slate-400" title="Hapus promo yang terhubung terlebih dahulu">Terhubung ke promo</span>
                        @endif
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">Belum ada batch voucher.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <div class="border-t border-slate-100 p-4">{{ $vouchers->links() }}</div>
    </div>
</div>
@endsection

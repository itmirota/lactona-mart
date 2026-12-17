@extends('layouts.admin')
@section('title', 'Buat Batch Voucher')
@section('page-heading', 'Buat Batch Voucher')
@section('content')
<div class="mx-auto max-w-2xl">
    <a href="{{ route('admin.vouchers.index') }}" class="text-sm font-semibold text-brand-dark hover:underline">&larr; Kembali ke voucher</a>
    <form method="POST" action="{{ route('admin.vouchers.store') }}" class="mt-5 space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        @csrf
        <div><h1 class="text-xl font-bold text-slate-900">Buat batch voucher</h1><p class="mt-1 text-sm text-slate-500">Kode akan dibuat otomatis dan disimpan dalam satu batch.</p></div>
        <div>
            <label for="event_name" class="mb-1.5 block text-sm font-medium">Nama event</label>
            <input
                id="event_name"
                name="event_name"
                type="text"
                maxlength="160"
                required
                value="{{ old('event_name') }}"
                placeholder="Contoh: Event Tani Lactona"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm"
            >
            @error('event_name')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="description" class="mb-1.5 block text-sm font-medium">Deskripsi (opsional)</label>
            <textarea
                id="description"
                name="description"
                rows="2"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm"
                placeholder="Keterangan event atau tujuan voucher"
            >{{ old('description') }}</textarea>
            @error('description')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="usage_type" class="mb-1.5 block text-sm font-medium">
                Jenis penggunaan voucher
            </label>

            <select
                id="usage_type"
                name="usage_type"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm"
                onchange="toggleVoucherType()"
            >
                <option value="single" @selected(old('usage_type', 'single') === 'single')>
                    Sekali Pakai
                </option>
                <option value="reusable" @selected(old('usage_type') === 'reusable')>
                    Berulang
                </option>
            </select>
        </div>

        <div id="single-fields" class="space-y-4">
            <div>
                <label for="code_prefix" class="mb-1.5 block text-sm font-medium">
                    Prefix kode (opsional)
                </label>
                <input
                    id="code_prefix"
                    name="code_prefix"
                    maxlength="20"
                    value="{{ old('code_prefix') }}"
                    placeholder="EXPO26"
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm"
                >
                <p class="mt-1 text-xs text-slate-500">
                    Contoh: EXPO26-XXXXXXXXXX
                </p>
                @error('code_prefix')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="total_vouchers" class="mb-1.5 block text-sm font-medium">
                    Jumlah kode voucher
                </label>
                <input
                    id="total_vouchers"
                    name="total_vouchers"
                    type="number"
                    min="1"
                    max="10000"
                    value="{{ old('total_vouchers', 100) }}"
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm"
                >
                @error('total_vouchers')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div id="reusable-fields" class="hidden space-y-4">
            <div>
                <label for="voucher_code" class="mb-1.5 block text-sm font-medium">
                    Kode voucher
                </label>
                <input
                    id="voucher_code"
                    name="voucher_code"
                    maxlength="80"
                    value="{{ old('voucher_code') }}"
                    placeholder="MERDEKA"
                    oninput="this.value = this.value.toUpperCase().replace(/\s+/g, '')"
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm uppercase"
                >
                <p class="mt-1 text-xs text-slate-500">
                    Kode yang sama dapat digunakan oleh banyak pelanggan.
                </p>
                @error('voucher_code')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="max_uses" class="mb-1.5 block text-sm font-medium">
                    Kuota penggunaan
                </label>
                <input
                    id="max_uses"
                    name="max_uses"
                    type="number"
                    min="1"
                    max="1000000"
                    value="{{ old('max_uses', 100) }}"
                    placeholder="Kosongkan jika tanpa batas"
                    class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm"
                >
                <p class="mt-1 text-xs text-slate-500">
                    Kuota berlaku bersama untuk semua pelanggan.
                    Kosong berarti tanpa batas jumlah penggunaan.
                </p>
                @error('max_uses')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <div class="rounded-lg bg-blue-50 p-3 text-sm text-blue-800">Pilih kode voucher yang sekali pakai atau berulang. Satu batch hanya dapat dihubungkan ke satu promo.</div>
        <div class="flex justify-end gap-3"><a href="{{ route('admin.vouchers.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600">Batal</a><button class="rounded-lg bg-brand-dark px-5 py-2.5 text-sm font-semibold text-white">Generate Kode</button></div>
    </form>
</div>

<script>  
    function toggleVoucherType() {
        const type = document.getElementById('usage_type').value;
        const isSingle = type === 'single';

        const singleFields = document.getElementById('single-fields');
        const reusableFields = document.getElementById('reusable-fields');

        singleFields.classList.toggle('hidden', !isSingle);
        reusableFields.classList.toggle('hidden', isSingle);

        singleFields.querySelectorAll('input').forEach(input => {
            input.disabled = !isSingle;
        });

        reusableFields.querySelectorAll('input').forEach(input => {
            input.disabled = isSingle;
        });
    }

    document.addEventListener('DOMContentLoaded', toggleVoucherType);
</script>
@endsection

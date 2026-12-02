@extends('layouts.admin')

@section('title', 'Pengaturan Ekspedisi')
@section('page-heading', 'Pengaturan Ekspedisi')

@section('content')
    @php
        $selectedCodes = old('couriers', $couriers->where('is_enabled', true)->pluck('code')->all());

        if (! is_array($selectedCodes)) {
            $selectedCodes = [];
        }
    @endphp

    <div class="mx-auto max-w-6xl space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Ekspedisi untuk Customer</h1>
            <p class="mt-2 max-w-3xl text-sm text-slate-500">
                Pilih layanan yang ingin ditampilkan saat customer mengecek estimasi ongkir. Perubahan ini juga
                langsung digunakan pada hasil cek ongkir berikutnya.
            </p>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                {{ session('success') }}
            </div>
        @endif

        @error('couriers')
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert">
                {{ $message }}
            </div>
        @enderror

        <form action="{{ route('admin.shipping-couriers.update') }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <h2 class="font-semibold text-slate-900">Daftar ekspedisi</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ count($selectedCodes) }} ekspedisi dipilih untuk ditampilkan.
                        </p>
                    </div>

                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-dark px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-accent focus:outline-none focus:ring-2 focus:ring-brand-dark focus:ring-offset-2">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m5 12 4 4L19 6"/>
                        </svg>
                        Simpan Pilihan
                    </button>
                </div>

                <div class="grid gap-3 p-4 sm:grid-cols-2 sm:p-6 lg:grid-cols-3">
                    @forelse ($couriers as $courier)
                        <label for="courier-{{ $courier->code }}" class="group flex cursor-pointer items-center justify-between gap-4 rounded-xl border border-slate-200 p-4 transition hover:border-brand-dark/40 hover:bg-slate-50 has-[:checked]:border-brand-dark has-[:checked]:bg-brand-light/40">
                            <span class="flex min-w-0 items-center gap-3">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-xs font-bold uppercase tracking-wide text-slate-600 transition group-has-[:checked]:bg-white group-has-[:checked]:text-brand-dark">
                                    {{ strtoupper(substr($courier->code, 0, 3)) }}
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-semibold text-slate-800">{{ $courier->name }}</span>
                                    <span class="mt-0.5 block text-xs uppercase tracking-wide text-slate-400">{{ $courier->code }}</span>
                                </span>
                            </span>

                            <input
                                id="courier-{{ $courier->code }}"
                                name="couriers[]"
                                type="checkbox"
                                value="{{ $courier->code }}"
                                @checked(in_array($courier->code, $selectedCodes, true))
                                class="h-5 w-5 shrink-0 rounded border-slate-300 text-brand-dark focus:ring-brand-dark"
                            >
                        </label>
                    @empty
                        <p class="col-span-full rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                            Daftar ekspedisi belum tersedia. Jalankan seeder database untuk memuat daftar awal.
                        </p>
                    @endforelse
                </div>

                <div class="border-t border-slate-100 bg-slate-50/70 px-5 py-4 sm:px-6">
                    <p class="text-xs leading-5 text-slate-500">
                        Pastikan layanan ekspedisi yang dipilih tersedia pada akun RajaOngkir Anda. Tarif dan layanan yang
                        muncul tetap mengikuti ketersediaan dari RajaOngkir untuk alamat tujuan customer.
                    </p>
                </div>
            </section>
        </form>
    </div>
@endsection

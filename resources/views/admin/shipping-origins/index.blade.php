@extends('layouts.admin')

@section('title', 'Lokasi Pengiriman')
@section('page-heading', 'Lokasi Pengiriman')

@section('content')
    <div class="mx-auto max-w-6xl space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Titik asal pengiriman</h1>
                <p class="mt-2 max-w-3xl text-sm text-slate-500">
                    Customer memilih satu lokasi aktif untuk seluruh isi keranjang. Lokasi utama dipilih otomatis saat keranjang dibuka.
                </p>
            </div>
            <a
                href="{{ route('admin.shipping-origins.create') }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-dark px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-accent focus:outline-none focus:ring-2 focus:ring-brand-dark focus:ring-offset-2"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14"/>
                </svg>
                Tambah Lokasi
            </a>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <p class="font-semibold">Lokasi belum dapat dihapus atau disimpan.</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="font-semibold text-slate-900">Daftar lokasi</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $origins->total() }} lokasi terdaftar</p>
            </div>

            @if ($origins->isEmpty())
                <div class="px-6 py-12 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-brand-light text-brand-dark">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 21s7-4.35 7-11a7 7 0 1 0-14 0c0 6.65 7 11 7 11Zm0-8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/>
                        </svg>
                    </div>
                    <h3 class="mt-4 font-semibold text-slate-900">Belum ada lokasi pengiriman</h3>
                    <p class="mt-1 text-sm text-slate-500">Tambahkan titik asal agar customer dapat menghitung ongkir.</p>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($origins as $origin)
                        <article class="flex flex-col gap-4 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-semibold text-slate-900">{{ $origin->name }}</h3>
                                    @if ($origin->is_default)
                                        <span class="rounded-full bg-brand-light px-2.5 py-1 text-xs font-semibold text-brand-dark">Lokasi utama</span>
                                    @endif
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $origin->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $origin->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                                <p class="mt-1 text-sm font-medium text-slate-700">{{ $origin->rajaongkir_destination }}</p>
                                <p class="mt-1 whitespace-pre-line text-sm text-slate-500">{{ $origin->address ?: 'Alamat lengkap belum diisi.' }}</p>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <a
                                    href="{{ route('admin.shipping-origins.edit', $origin) }}"
                                    class="rounded-lg border border-slate-200 px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:border-brand-dark hover:text-brand-dark"
                                >
                                    Ubah
                                </a>
                                <form
                                    action="{{ route('admin.shipping-origins.destroy', $origin) }}"
                                    method="POST"
                                    onsubmit="return confirm('Hapus lokasi pengiriman ini?')"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="rounded-lg border border-red-200 px-3.5 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50"
                                    >
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($origins->hasPages())
                    <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                        {{ $origins->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection

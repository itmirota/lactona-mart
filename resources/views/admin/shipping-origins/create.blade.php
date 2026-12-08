@extends('layouts.admin')

@section('title', 'Tambah Lokasi Pengiriman')
@section('page-heading', 'Tambah Lokasi Pengiriman')

@section('content')
    <div class="mx-auto max-w-3xl space-y-5">
        <a href="{{ route('admin.shipping-origins.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-brand-dark">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 18-6-6 6-6"/>
            </svg>
            Kembali ke lokasi pengiriman
        </a>

        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Tambah titik asal</h1>
            <p class="mt-1 text-sm text-slate-500">Tentukan alamat dan wilayah RajaOngkir yang menjadi asal perhitungan ongkir.</p>
        </div>

        @include('admin.shipping-origins.partials.form')
    </div>
@endsection

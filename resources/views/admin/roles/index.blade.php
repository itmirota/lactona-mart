@extends('layouts.admin')

@section('title', 'Hak Akses')
@section('page-heading', 'Hak Akses')

@section('content')
@php($permissionCatalog = config('admin.permissions', []))

<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Hak Akses Kategori</h1>
        <p class="mt-1 text-sm text-slate-500">Tentukan menu yang tersedia untuk setiap kategori akun admin.</p>
    </div>

    @if (session('success'))
        <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
            {{ session('success') }}
        </div>
    @endif

    <div class="grid gap-5 lg:grid-cols-2">
        @forelse ($roles as $role)
            @php($roleLabel = config('admin.roles.'.$role->name, $role->name))
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">{{ $roleLabel }}</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $role->permissions->count() }} menu dapat diakses.
                        </p>
                    </div>
                    <a
                        href="{{ route('admin.roles.edit', $role->name) }}"
                        class="inline-flex items-center justify-center rounded-lg bg-brand-dark px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-accent"
                    >
                        Atur Hak Akses
                    </a>
                </div>

                <div class="mt-5 flex flex-wrap gap-2">
                    @forelse ($role->permissions->sortBy('name') as $permission)
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">
                            {{ $permissionCatalog[$permission->name]['label'] ?? $permission->name }}
                        </span>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada menu yang diberikan.</p>
                    @endforelse
                </div>
            </section>
        @empty
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                Kategori akun belum tersedia. Jalankan migration terbaru untuk menyiapkan kategori Administrator dan Staff.
            </div>
        @endforelse
    </div>
</div>
@endsection

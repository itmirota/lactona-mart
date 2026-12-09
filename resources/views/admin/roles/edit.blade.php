@extends('layouts.admin')

@section('title', 'Atur Hak Akses')
@section('page-heading', 'Atur Hak Akses')

@section('content')
@php($roleLabel = config('admin.roles.'.$role->name, $role->name))
@php($selectedPermissions = old('permissions', $selectedPermissions))

<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Atur Hak Akses</h1>
            <p class="mt-1 text-sm text-slate-500">Pilih menu yang dapat dibuka kategori {{ $roleLabel }}.</p>
        </div>
        <a href="{{ route('admin.roles.index') }}" class="text-sm font-medium text-brand-dark hover:text-brand-accent">Kembali ke kategori</a>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.roles.update', $role->name) }}" method="POST" class="space-y-5">
        @csrf
        @method('PUT')

        @foreach ($permissionGroups as $groupName => $permissions)
            <section class="rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">{{ $groupName }}</h2>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach ($permissions as $permissionName => $permission)
                        @php($isRequired = $permission['required'] ?? false)
                        <label for="permission-{{ Str::slug($permissionName) }}" class="flex cursor-pointer items-start gap-3 px-5 py-4 {{ $isRequired ? 'cursor-not-allowed bg-slate-50' : '' }}">
                            <input
                                id="permission-{{ Str::slug($permissionName) }}"
                                type="checkbox"
                                name="permissions[]"
                                value="{{ $permissionName }}"
                                @checked($isRequired || in_array($permissionName, $selectedPermissions, true))
                                @disabled($isRequired)
                                class="mt-1 h-4 w-4 rounded border-slate-300 text-brand-dark focus:ring-brand-dark disabled:opacity-70"
                            >
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-2 text-sm font-medium text-slate-800">
                                    {{ $permission['label'] }}
                                    @if ($isRequired)
                                        <span class="rounded-full bg-brand-light px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-brand-dark">Wajib</span>
                                    @endif
                                </span>
                                <span class="mt-1 block text-xs leading-5 text-slate-500">{{ $permission['description'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </section>
        @endforeach

        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.roles.index') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-brand-dark px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-accent">Simpan Hak Akses</button>
        </div>
    </form>
</div>
@endsection

@extends('layouts.admin')

@section('title', 'Edit Akun')
@section('page-heading', 'Edit Akun')

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        {{-- Tombol Kembali --}}
        <div>
            <a href="{{ route('admin.users.index') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 shadow-sm transition hover:border-slate-300 hover:bg-slate-50 hover:text-brand-dark">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 18-6-6 6-6"/>
                </svg>
                Kembali ke Daftar Akun
            </a>
        </div>

        {{-- Header --}}
        <div class="flex flex-col gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div class="min-w-0">
                <div class="inline-flex items-center gap-1.5 rounded-full bg-brand-light px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-brand-dark">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-dark"></span>
                    Akses Lactona Mart
                </div>
                <h1 class="mt-2.5 text-2xl font-bold tracking-tight text-slate-900">Edit Akun Dashboard</h1>
                <p class="mt-1 truncate text-sm text-slate-500">
                    Memperbarui profil dan hak akses untuk <span class="font-semibold text-slate-700">{{ $user->name }}</span> ({{ $user->email }}).
                </p>
            </div>

            <span @class([
                'inline-flex shrink-0 items-center gap-1.5 self-start whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-bold ring-1 ring-inset sm:self-center',
                'bg-emerald-50 text-emerald-700 ring-emerald-200/80' => $user->is_active,
                'bg-slate-100 text-slate-600 ring-slate-200' => ! $user->is_active,
            ])>
                <span @class([
                    'h-2 w-2 rounded-full',
                    'bg-emerald-500' => $user->is_active,
                    'bg-slate-400' => ! $user->is_active,
                ])></span>
                {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>

        {{-- Form Edit Akun --}}
        <form action="{{ route('admin.users.update', $user) }}" method="POST"
            class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
            @csrf
            @method('PUT')

            <div class="divide-y divide-slate-100">
                {{-- Bagian 1: Informasi Dasar --}}
                <div class="p-5 sm:p-7">
                    <div class="mb-5">
                        <h2 class="text-base font-bold text-slate-900">Informasi Akun</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Identitas utama yang digunakan untuk masuk dan ditampilkan di log aktivitas.</p>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="name" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">
                                Nama admin <span class="text-rose-500">*</span>
                            </label>
                            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}"
                                required maxlength="255" autocomplete="name"
                                placeholder="Masukkan nama lengkap"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 transition focus:border-brand-dark focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                            @error('name')
                                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">
                                Email <span class="text-rose-500">*</span>
                            </label>
                            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}"
                                required maxlength="255" autocomplete="email"
                                placeholder="admin@lactonamart.com"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 transition focus:border-brand-dark focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                            @error('email')
                                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Bagian 2: Hak Akses & Status --}}
                <div class="p-5 sm:p-7">
                    <div class="mb-5">
                        <h2 class="text-base font-bold text-slate-900">Hak Akses &amp; Status</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Ubah kategori untuk memperbarui menu yang dapat diakses akun ini.</p>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="role" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">
                                Kategori akses <span class="text-rose-500">*</span>
                            </label>
                            <select id="role" name="role" required
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm font-medium text-slate-800 transition focus:border-brand-dark focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                                @foreach ($roles as $roleName => $roleLabel)
                                    <option value="{{ $roleName }}" @selected(old('role', $user->getRoleNames()->first()) === $roleName)>
                                        {{ $roleLabel }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1.5 text-xs text-slate-400">Menu yang dapat dibuka akun mengikuti hak akses kategori ini.</p>
                            @error('role')
                                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="is_active" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">
                                Status akun <span class="text-rose-500">*</span>
                            </label>
                            <select id="is_active" name="is_active" required
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-2.5 text-sm font-medium text-slate-800 transition focus:border-brand-dark focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                                <option value="1" @selected((string) old('is_active', (int) $user->is_active) === '1')>Aktif</option>
                                <option value="0" @selected((string) old('is_active', (int) $user->is_active) === '0')>Nonaktif</option>
                            </select>
                            <p class="mt-1.5 text-xs text-slate-400">Admin nonaktif tidak dapat masuk ke dashboard.</p>
                            @error('is_active')
                                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Bagian 3: Ganti Kata Sandi --}}
                <div class="p-5 sm:p-7">
                    <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4 sm:p-5">
                        <div class="flex items-start gap-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-slate-500 shadow-sm ring-1 ring-inset ring-slate-200/80">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Ganti Kata Sandi</h2>
                                <p class="mt-0.5 text-xs text-slate-500">Kosongkan kedua kolom di bawah ini jika kata sandi tidak ingin diubah.</p>
                            </div>
                        </div>

                        <div class="mt-4 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="password" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">
                                    Kata sandi baru
                                </label>
                                <div class="relative">
                                    <input id="password" name="password" type="password" minlength="8" autocomplete="new-password"
                                        placeholder="Minimal 8 karakter"
                                        class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-800 placeholder-slate-400 transition focus:border-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                                    <button type="button" data-toggle-password="password" aria-label="Tampilkan kata sandi baru"
                                        class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition hover:text-slate-700">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 12s3.75-7 9.75-7 9.75 7 9.75 7-3.75 7-9.75 7-9.75-7-9.75-7Z"/>
                                            <circle cx="12" cy="12" r="3" stroke-width="1.8"/>
                                        </svg>
                                    </button>
                                </div>
                                @error('password')
                                    <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password_confirmation" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">
                                    Konfirmasi kata sandi baru
                                </label>
                                <div class="relative">
                                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password"
                                        placeholder="Ulangi kata sandi baru"
                                        class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-3.5 pr-10 text-sm text-slate-800 placeholder-slate-400 transition focus:border-brand-dark focus:outline-none focus:ring-2 focus:ring-brand-dark/15">
                                    <button type="button" data-toggle-password="password_confirmation" aria-label="Tampilkan konfirmasi kata sandi"
                                        class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition hover:text-slate-700">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.25 12s3.75-7 9.75-7 9.75 7 9.75 7-3.75 7-9.75 7-9.75-7-9.75-7Z"/>
                                            <circle cx="12" cy="12" r="3" stroke-width="1.8"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Footer Aksi --}}
            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50/50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                <p class="text-center text-xs text-slate-400 sm:text-left">
                    @if ($user->updated_at)
                        Terakhir diperbarui {{ $user->updated_at->format('d M Y, H:i') }} WIB
                    @endif
                </p>
                <div class="flex flex-col-reverse gap-2.5 sm:flex-row">
                    <a href="{{ route('admin.users.index') }}"
                        class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-300 hover:bg-slate-50">
                        Batal
                    </a>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-dark px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-brand-accent hover:shadow-md focus:outline-none focus:ring-2 focus:ring-brand-dark focus:ring-offset-2">
                        Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script>
        (function () {
            document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const input = document.getElementById(btn.dataset.togglePassword);
                    if (!input) return;
                    const show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    btn.classList.toggle('text-brand-dark', show);
                    btn.classList.toggle('text-slate-400', !show);
                });
            });
        })();
    </script>
@endsection
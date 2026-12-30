@props(['toastNotifications' => false, 'toastDefault' => null])

@php
    $initialNotifications = [];

    foreach (['success', 'error', 'warning'] as $type) {
        if (session()->has($type)) {
            $initialNotifications[] = [
                'type' => $type,
                'message' => session($type),
            ];
        }
    }

    $status = session('status');
    $statusMessages = [
        'verification-link-sent' => 'Tautan verifikasi baru telah dikirim ke alamat email Anda.',
        'profile-updated' => 'Profil berhasil diperbarui.',
        'password-updated' => 'Kata sandi berhasil diperbarui.',
    ];

    if ($status) {
        $initialNotifications[] = [
            'type' => 'success',
            'message' => $statusMessages[$status] ?? $status,
        ];
    }

    $validationErrors = collect($errors->getBags())
        ->flatMap(fn ($bag) => $bag->all())
        ->unique()
        ->values()
        ->all();

    if ($validationErrors) {
        $initialNotifications[] = [
            'type' => 'error',
            'message' => implode("\n", $validationErrors),
        ];
    }
@endphp

<script type="application/json" data-notification-initial>@json($initialNotifications)</script>

@if ($toastNotifications)
    <div
        data-notification-toast-container
        data-notification-toast-default="{{ ($toastDefault ?? $toastNotifications) ? 'true' : 'false' }}"
        role="region"
        aria-label="Notifikasi"
        aria-live="polite"
        aria-relevant="additions"
        class="fixed right-4 top-4 z-[110] flex w-[min(24rem,calc(100vw-2rem))] flex-col gap-3 sm:right-6 sm:top-6"
    ></div>

    <template data-notification-toast-template>
        <article class="notification-toast flex items-start gap-3 rounded-xl border border-l-4 bg-white p-4 shadow-xl" data-notification-type="success" role="status">
            <div class="notification-toast-icon flex h-10 w-10 shrink-0 items-center justify-center rounded-full" data-notification-toast-icon="success">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m5 12 4 4L19 6"/>
                </svg>
            </div>
            <div class="notification-toast-icon flex h-10 w-10 shrink-0 items-center justify-center rounded-full" data-notification-toast-icon="error" hidden>
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M10.3 3.9 1.8 18.2a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
                </svg>
            </div>
            <div class="notification-toast-icon flex h-10 w-10 shrink-0 items-center justify-center rounded-full" data-notification-toast-icon="warning" hidden>
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.3 3.9 1.8 18.2a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-sm font-bold text-slate-900" data-notification-toast-title></p>
                <p class="mt-1 whitespace-pre-line break-words text-sm leading-relaxed text-slate-600" data-notification-toast-message></p>
            </div>
            <button type="button" data-notification-toast-dismiss aria-label="Tutup notifikasi" class="rounded-md p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-300">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 6 12 12M18 6 6 18"/>
                </svg>
            </button>
        </article>
    </template>
@endif

<div
    data-notification-modal
    hidden
    aria-hidden="true"
    class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
>
    <section
        data-notification-dialog
        role="dialog"
        aria-modal="true"
        aria-labelledby="notification-title"
        aria-describedby="notification-message"
        tabindex="-1"
        class="notification-dialog w-full max-w-md rounded-2xl border border-slate-100 bg-white p-6 shadow-2xl sm:p-8"
    >
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-600" data-notification-icon="success" hidden>
            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="m5 12 4 4L19 6"/>
            </svg>
        </div>
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-rose-50 text-rose-600" data-notification-icon="error" hidden>
            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4m0 4h.01M10.3 3.9 1.8 18.2a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
            </svg>
        </div>
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-50 text-amber-600" data-notification-icon="warning" hidden>
            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v4m0 4h.01M10.3 3.9 1.8 18.2a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
            </svg>
        </div>
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-brand-light text-brand-dark" data-notification-icon="confirmation" hidden>
            <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9.1 9a3 3 0 1 1 5.8 1c-.6 1.2-2.9 1.5-2.9 3m0 3h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
            </svg>
        </div>

        <h2 id="notification-title" data-notification-title class="mt-5 text-center text-xl font-bold tracking-tight text-slate-900"></h2>
        <p id="notification-message" data-notification-message class="mt-2 whitespace-pre-line text-center text-sm leading-relaxed text-slate-600"></p>

        <div class="mt-7 flex flex-col-reverse gap-3 sm:flex-row sm:justify-center">
            <button
                type="button"
                data-notification-cancel
                class="hidden rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 focus:ring-offset-2"
            >
                Batal
            </button>
            <button
                type="button"
                data-notification-accept
                class="rounded-xl bg-brand-dark px-5 py-3 text-sm font-semibold text-white transition hover:bg-brand-accent focus:outline-none focus:ring-2 focus:ring-brand-dark focus:ring-offset-2"
            >
                Mengerti
            </button>
        </div>
    </section>
</div>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0B2340">

        <title>{{ $title ?? 'Masuk · SISRI' }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen lg:grid lg:grid-cols-2">
            {{-- Brand panel --}}
            <aside class="relative hidden overflow-hidden bg-gradient-to-br from-navy-900 via-navy to-navy-950 p-12 text-white lg:flex lg:flex-col lg:justify-between">
                <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-brand-500/30 blur-3xl"></div>
                <div class="pointer-events-none absolute -bottom-28 -left-16 h-80 w-80 rounded-full bg-accent-500/20 blur-3xl"></div>
                <div class="pointer-events-none absolute inset-0 opacity-[0.07]" style="background-image: linear-gradient(to right, white 1px, transparent 1px), linear-gradient(to bottom, white 1px, transparent 1px); background-size: 44px 44px;"></div>

                <div class="relative flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/15 backdrop-blur">
                        <x-icon name="graduation-cap" class="h-6 w-6 text-white" stroke-width="1.7" />
                    </span>
                    <div class="leading-tight">
                        <p class="text-base font-extrabold tracking-[0.14em]">SISRI</p>
                        <p class="text-[11px] font-medium text-brand-200/70">Sistem Informasi Skripsi</p>
                    </div>
                </div>

                <div class="relative max-w-md">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-brand-100 ring-1 ring-white/15">
                        <x-icon name="sparkles" class="h-3.5 w-3.5 text-accent-400" />
                        Smart Thesis Monitoring
                    </span>

                    <h1 class="mt-5 text-3xl font-bold leading-tight text-white">
                        Pantau progres skripsi dengan transparan dan terukur.
                    </h1>

                    <p class="mt-4 text-sm leading-relaxed text-brand-100/75">
                        Sistem Informasi Pemantauan Progres Skripsi dan Deteksi Inaktivitas Mahasiswa
                        Universitas Trunojoyo Madura.
                    </p>

                    <ul class="mt-8 space-y-3.5 text-sm text-brand-100/85">
                        <li class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/10"><x-icon name="trending-up" class="h-4 w-4 text-accent-400" /></span>
                            Progres fase skripsi yang jelas
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/10"><x-icon name="shield-check" class="h-4 w-4 text-accent-400" /></span>
                            Deteksi dini mahasiswa tidak aktif
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/10"><x-icon name="file-check" class="h-4 w-4 text-accent-400" /></span>
                            Verifikasi bimbingan &amp; draf terpusat
                        </li>
                    </ul>
                </div>

                <p class="relative text-xs text-brand-200/50">
                    &copy; {{ now()->year }} Universitas Trunojoyo Madura
                </p>
            </aside>

            {{-- Form panel --}}
            <main class="flex min-h-screen items-center justify-center bg-canvas px-5 py-10 sm:px-8">
                <div class="w-full max-w-md">
                    <div class="mb-8 flex items-center justify-center gap-3 lg:hidden">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-navy text-white">
                            <x-icon name="graduation-cap" class="h-6 w-6" stroke-width="1.7" />
                        </span>
                        <div class="leading-tight">
                            <p class="text-sm font-extrabold tracking-[0.14em] text-navy">SISRI</p>
                            <p class="text-[11px] font-medium text-muted">Sistem Informasi Skripsi</p>
                        </div>
                    </div>

                    <div class="sisri-card p-6 shadow-card sm:p-8">
                        {{ $slot }}
                    </div>

                    <p class="mt-6 text-center text-xs text-muted">
                        Akses hanya untuk akun resmi Universitas Trunojoyo Madura.
                    </p>
                </div>
            </main>
        </div>
    </body>
</html>

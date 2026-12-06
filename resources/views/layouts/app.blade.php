<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0B2340">
        <meta name="description" content="SIPROGRES — Sistem Pemantauan Progres Skripsi dan Deteksi Inaktivitas Mahasiswa, Universitas Trunojoyo Madura.">

        <title>{{ $title ?? 'SIPROGRES · Sistem Pemantauan Progres Skripsi' }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        @php
            $shellUser = auth()->user();
            $shellRoleLabels = [
                'admin' => 'Administrator',
                'dosen' => 'Dosen Pembimbing',
                'korprodi' => 'Koordinator Prodi',
                'mahasiswa' => 'Mahasiswa',
            ];
            $shellRole = $shellRoleLabels[$shellUser->role] ?? ucfirst((string) $shellUser->role);
            $shellInitials = collect(explode(' ', trim((string) $shellUser->name)))
                ->filter()
                ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                ->take(2)
                ->implode('');
            $unreadNavCount = $unreadNavCount ?? $shellUser->unreadNotifications()->count();
        @endphp

        <div x-data="{ mobileOpen: false, collapsed: false }" class="min-h-screen">
            {{-- Mobile overlay --}}
            <div
                x-show="mobileOpen"
                x-cloak
                x-transition.opacity
                @click="mobileOpen = false"
                class="fixed inset-0 z-40 bg-navy-950/60 backdrop-blur-sm lg:hidden"
            ></div>

            {{-- Sidebar --}}
            <aside
                class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col bg-gradient-to-b from-navy-900 via-navy to-navy-950 text-white shadow-sidebar transition-all duration-300 lg:translate-x-0"
                :class="[
                    mobileOpen ? '!translate-x-0' : '',
                    collapsed ? 'lg:!w-[5.25rem]' : 'lg:!w-72',
                ]"
            >
                {{-- Brand --}}
                <div class="flex h-[4.5rem] shrink-0 items-center gap-3 border-b border-white/5 px-5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-brand-400 to-brand-700 shadow-lg shadow-brand-900/40 ring-1 ring-white/10">
                        <x-icon name="graduation-cap" class="h-6 w-6 text-white" stroke-width="1.7" />
                    </span>
                    <span x-show="!collapsed" x-transition.opacity class="min-w-0 leading-tight">
                        <span class="block text-[15px] font-extrabold tracking-[0.12em] text-white">SIPROGRES</span>
                        <span class="block truncate text-[11px] font-medium text-brand-200/70">Sistem Pemantauan Progres Skripsi</span>
                    </span>
                </div>

                {{-- User identity --}}
                <div class="mx-3 mt-4 shrink-0 rounded-2xl border border-white/5 bg-white/5 p-3">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-accent-400 to-accent-600 text-sm font-bold text-navy-900">
                            {{ $shellInitials ?: 'U' }}
                        </span>
                        <span x-show="!collapsed" x-transition.opacity class="min-w-0 flex-1 leading-tight">
                            <span class="block truncate text-sm font-semibold text-white">{{ $shellUser->name }}</span>
                            <span class="mt-0.5 block truncate text-[11px] text-brand-200/70">{{ $shellRole }}</span>
                        </span>
                    </div>
                </div>

                @include('layouts.partials.sidebar-nav')

                {{-- Footer actions --}}
                <div class="mt-auto shrink-0 space-y-1 border-t border-white/5 p-3">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="sisri-nav-link w-full"
                            title="Keluar"
                        >
                            <span class="sisri-nav-icon">
                                <x-icon name="log-out" class="h-[18px] w-[18px]" />
                            </span>
                            <span x-show="!collapsed" x-transition.opacity class="truncate">Keluar</span>
                        </button>
                    </form>
                </div>
            </aside>

            {{-- Main column --}}
            <div
                class="flex min-h-screen flex-col transition-all duration-300"
                :class="collapsed ? 'lg:!pl-[5.25rem]' : 'lg:!pl-72'"
            >
                @include('layouts.partials.topbar')

                <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                    <div class="mx-auto w-full max-w-7xl">
                        @isset($header)
                            <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                {{ $header }}
                            </div>
                        @endisset

                        {{ $slot }}
                    </div>
                </main>

                <footer class="border-t border-line/70 px-4 py-5 sm:px-6 lg:px-8">
                    <div class="mx-auto flex w-full max-w-7xl flex-col items-center justify-between gap-2 text-xs text-muted sm:flex-row">
                        <p>&copy; {{ now()->year }} SIPROGRES · Universitas Trunojoyo Madura</p>
                        <p class="flex items-center gap-1.5">
                            <span class="inline-block h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            Sistem Pemantauan Skripsi
                        </p>
                    </div>
                </footer>
            </div>
        </div>
    </body>
</html>

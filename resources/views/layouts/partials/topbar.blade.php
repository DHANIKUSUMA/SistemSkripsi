@php
    $navUser = auth()->user();
    $roleLabels = [
        'admin' => 'Administrator',
        'dosen' => 'Dosen Pembimbing',
        'korprodi' => 'Koordinator Prodi',
        'mahasiswa' => 'Mahasiswa',
    ];
    $roleLabel = $roleLabels[$navUser->role] ?? ucfirst((string) $navUser->role);
    $initials = collect(explode(' ', trim((string) $navUser->name)))
        ->filter()
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->take(2)
        ->implode('');
@endphp

<header class="sticky top-0 z-30 border-b border-line bg-white/80 backdrop-blur-md">
    <div class="flex h-16 items-center gap-2 px-4 sm:px-6 lg:px-8">
        {{-- Mobile drawer toggle --}}
        <button
            type="button"
            @click="mobileOpen = true"
            class="inline-flex h-10 w-10 items-center justify-center rounded-xl text-muted transition hover:bg-brand-50 hover:text-brand-700 lg:hidden"
            aria-label="Buka menu navigasi"
        >
            <x-icon name="menu" class="h-5 w-5" />
        </button>

        {{-- Desktop collapse toggle --}}
        <button
            type="button"
            @click="collapsed = ! collapsed"
            class="hidden h-10 w-10 items-center justify-center rounded-xl text-muted transition hover:bg-brand-50 hover:text-brand-700 lg:inline-flex"
            :title="collapsed ? 'Perluas sidebar' : 'Ringkas sidebar'"
            aria-label="Ringkas atau perluas sidebar"
        >
            <x-icon name="panel-left-close" class="h-5 w-5" x-show="! collapsed" />
            <x-icon name="panel-left-open" class="h-5 w-5" x-show="collapsed" x-cloak />
        </button>

        <div class="ml-1 min-w-0 flex-1">
            @include('layouts.partials.breadcrumbs')
        </div>

        {{-- Notifications --}}
        <a
            href="{{ route('notifications.index') }}"
            class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl text-muted transition hover:bg-brand-50 hover:text-brand-700"
            aria-label="Notifikasi"
        >
            <x-icon name="bell" class="h-5 w-5" />
            @if (($unreadNavCount ?? 0) > 0)
                <span class="absolute right-1.5 top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-accent-500 px-1 text-[10px] font-bold text-navy-900">
                    {{ $unreadNavCount > 9 ? '9+' : $unreadNavCount }}
                </span>
            @endif
        </a>

        <div class="mx-1 hidden h-7 w-px bg-line sm:block"></div>

        {{-- Profile dropdown --}}
        <x-dropdown align="right" width="60">
            <x-slot name="trigger">
                <button
                    type="button"
                    class="flex items-center gap-2.5 rounded-xl p-1 pr-2 text-left transition hover:bg-brand-50"
                >
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-brand-500 to-brand-700 text-xs font-bold text-white shadow-sm">
                        {{ $initials ?: 'U' }}
                    </span>
                    <span class="hidden min-w-0 leading-tight sm:block">
                        <span class="block max-w-[10rem] truncate text-sm font-semibold text-ink">{{ $navUser->name }}</span>
                        <span class="block text-[11px] text-muted">{{ $roleLabel }}</span>
                    </span>
                    <x-icon name="chevron-down" class="hidden h-4 w-4 text-muted sm:block" />
                </button>
            </x-slot>

            <x-slot name="content">
                <div class="border-b border-line px-4 py-3">
                    <p class="truncate text-sm font-semibold text-ink">{{ $navUser->name }}</p>
                    <p class="truncate text-xs text-muted">{{ $navUser->email }}</p>
                    <span class="mt-2 inline-flex rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-semibold text-brand-700">
                        {{ $roleLabel }}
                    </span>
                </div>

                <div class="py-1">
                    <x-dropdown-link :href="route('profile.edit')" class="flex items-center gap-2.5">
                        <x-icon name="user" class="h-4 w-4 text-muted" />
                        Profil Saya
                    </x-dropdown-link>

                    <x-dropdown-link :href="route('notifications.index')" class="flex items-center gap-2.5">
                        <x-icon name="bell" class="h-4 w-4 text-muted" />
                        Notifikasi
                    </x-dropdown-link>
                </div>

                <div class="border-t border-line py-1">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-dropdown-link
                            :href="route('logout')"
                            class="flex items-center gap-2.5 text-red-600 hover:bg-red-50"
                            onclick="event.preventDefault(); this.closest('form').submit();"
                        >
                            <x-icon name="log-out" class="h-4 w-4" />
                            Keluar
                        </x-dropdown-link>
                    </form>
                </div>
            </x-slot>
        </x-dropdown>
    </div>
</header>

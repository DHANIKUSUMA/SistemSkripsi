@php
    $role = auth()->user()->role;
    $navUnreadCount = $navUnreadCount ?? auth()->user()->unreadNotifications()->count();
@endphp

<nav class="flex-1 space-y-6 overflow-y-auto overflow-x-hidden px-3 pb-6 pt-2">
    {{-- Utama --}}
    <div class="space-y-1">
        <p x-show="!collapsed" class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-brand-200/60">
            Utama
        </p>

        <x-sidebar-link :href="route('dashboard')" icon="layout-dashboard" :active="request()->routeIs('dashboard')">
            Dashboard
        </x-sidebar-link>

        <x-sidebar-link
            :href="route('notifications.index')"
            icon="bell"
            :active="request()->routeIs('notifications.*')"
            :badge="$navUnreadCount"
        >
            Notifikasi
        </x-sidebar-link>
    </div>

    @if ($role === 'mahasiswa')
        <div class="space-y-1">
            <p x-show="!collapsed" class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-brand-200/60">
                Skripsi
            </p>

            <x-sidebar-link
                :href="route('mahasiswa.pengajuan-pembimbing.index')"
                icon="user-check"
                :active="request()->routeIs('mahasiswa.pengajuan-pembimbing.*')"
            >
                Pengajuan Pembimbing
            </x-sidebar-link>

            <x-sidebar-link
                :href="route('mahasiswa.bimbingan.index')"
                icon="book-open"
                :active="request()->routeIs('mahasiswa.bimbingan.*')"
            >
                Bimbingan &amp; Draf
            </x-sidebar-link>

            <x-sidebar-link
                :href="route('mahasiswa.sesi-lab.index')"
                icon="flask"
                :active="request()->routeIs('mahasiswa.sesi-lab.*')"
            >
                Sesi Laboratorium
            </x-sidebar-link>
        </div>
    @elseif ($role === 'dosen')
        <div class="space-y-1">
            <p x-show="!collapsed" class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-brand-200/60">
                Pembimbingan
            </p>

            <x-sidebar-link
                :href="route('dosen.pengajuan-pembimbing.index')"
                icon="user-check"
                :active="request()->routeIs('dosen.pengajuan-pembimbing.*')"
            >
                Pengajuan Mahasiswa
            </x-sidebar-link>

            <x-sidebar-link
                :href="route('dosen.bimbingan.index')"
                icon="file-check"
                :active="request()->routeIs('dosen.bimbingan.*')"
            >
                Bimbingan &amp; Verifikasi
            </x-sidebar-link>

            <x-sidebar-link
                :href="route('dosen.sesi-lab.index')"
                icon="flask"
                :active="request()->routeIs('dosen.sesi-lab.*')"
            >
                Verifikasi Sesi Lab
            </x-sidebar-link>
        </div>
    @elseif ($role === 'korprodi')
        <div class="space-y-1">
            <p x-show="!collapsed" class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-brand-200/60">
                Pemantauan
            </p>

            <x-sidebar-link
                :href="route('korprodi.kapasitas-pembimbing.index')"
                icon="users"
                :active="request()->routeIs('korprodi.kapasitas-pembimbing.*')"
            >
                Kapasitas Dosen
            </x-sidebar-link>

            <x-sidebar-link
                :href="route('korprodi.rekap-sesi-lab.index')"
                icon="clipboard-list"
                :active="request()->routeIs('korprodi.rekap-sesi-lab.*')"
            >
                Rekap Sesi Lab
            </x-sidebar-link>
        </div>
    @elseif ($role === 'admin')
        <div class="space-y-1">
            <p x-show="!collapsed" class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-brand-200/60">
                Manajemen
            </p>

            <x-sidebar-link
                :href="route('admin.users.index')"
                icon="users"
                :active="request()->routeIs('admin.users.*')"
            >
                Kelola Akun
            </x-sidebar-link>

            <x-sidebar-link
                :href="route('admin.inactivity-configuration.index')"
                icon="settings"
                :active="request()->routeIs('admin.inactivity-configuration.*')"
            >
                Threshold Inaktivitas
            </x-sidebar-link>
        </div>

        <div class="space-y-1">
            <p x-show="!collapsed" class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-brand-200/60">
                Integrasi
            </p>

            <x-sidebar-link
                :href="route('admin.siakad-sync.index')"
                icon="refresh-cw"
                :active="request()->routeIs('admin.siakad-sync.*')"
            >
                Sinkronisasi SIAKAD
            </x-sidebar-link>

            <x-sidebar-link
                :href="route('admin.siakad-logs.index')"
                icon="history"
                :active="request()->routeIs('admin.siakad-logs.*')"
            >
                Log Sinkronisasi
            </x-sidebar-link>
        </div>
    @endif
</nav>

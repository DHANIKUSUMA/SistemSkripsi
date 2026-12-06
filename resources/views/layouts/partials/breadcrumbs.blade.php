@php
    $crudParent = [['label' => 'Dashboard', 'url' => route('dashboard')]];

    if (request()->routeIs('dashboard')) {
        $trail = [];
    } elseif (request()->routeIs('notifications.*')) {
        $trail = [['label' => 'Pusat Notifikasi', 'url' => null]];
    } elseif (request()->routeIs('profile.*')) {
        $trail = [['label' => 'Profil Saya', 'url' => null]];
    } elseif (request()->routeIs('mahasiswa.pengajuan-pembimbing.*')) {
        $trail = [['label' => 'Pengajuan Pembimbing', 'url' => null]];
    } elseif (request()->routeIs('mahasiswa.bimbingan.*')) {
        $trail = [['label' => 'Bimbingan & Draf', 'url' => null]];
    } elseif (request()->routeIs('mahasiswa.sesi-lab.*')) {
        $trail = [['label' => 'Sesi Laboratorium', 'url' => null]];
    } elseif (request()->routeIs('dosen.pengajuan-pembimbing.*')) {
        $trail = [['label' => 'Pengajuan Mahasiswa', 'url' => null]];
    } elseif (request()->routeIs('dosen.bimbingan.*')) {
        $trail = [['label' => 'Bimbingan & Verifikasi', 'url' => null]];
    } elseif (request()->routeIs('dosen.sesi-lab.*')) {
        $trail = [['label' => 'Verifikasi Sesi Lab', 'url' => null]];
    } elseif (request()->routeIs('korprodi.kapasitas-pembimbing.*')) {
        $trail = [['label' => 'Kapasitas Dosen', 'url' => null]];
    } elseif (request()->routeIs('korprodi.rekap-sesi-lab.*')) {
        $trail = [['label' => 'Rekap Sesi Lab', 'url' => null]];
    } elseif (request()->routeIs('admin.users.*')) {
        $trail = [['label' => 'Kelola Akun', 'url' => null]];
    } elseif (request()->routeIs('admin.inactivity-configuration.*')) {
        $trail = [['label' => 'Threshold Inaktivitas', 'url' => null]];
    } elseif (request()->routeIs('admin.siakad-sync.*')) {
        $trail = [['label' => 'Sinkronisasi SIAKAD', 'url' => null]];
    } elseif (request()->routeIs('admin.siakad-logs.*')) {
        $trail = [['label' => 'Log Sinkronisasi', 'url' => null]];
    } else {
        $trail = [];
    }

    $crumbs = $trail === [] ? [['label' => 'Dashboard', 'url' => null]] : array_merge($crudParent, $trail);
    $current = end($crumbs);
@endphp

<nav aria-label="Breadcrumb" class="flex min-w-0 items-center gap-1.5 text-xs">
    @foreach ($crumbs as $crumb)
        @if (! $loop->last)
            <a href="{{ $crumb['url'] ?? route('dashboard') }}" class="hidden shrink-0 font-medium text-muted transition hover:text-brand-600 sm:inline">
                {{ $crumb['label'] }}
            </a>
            <x-icon name="chevron-right" class="hidden h-3.5 w-3.5 shrink-0 text-line sm:inline" />
        @else
            <span class="truncate text-[13px] font-semibold text-ink">{{ $crumb['label'] }}</span>
        @endif
    @endforeach
</nav>

<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Dashboard Dosen</h1>
            <p class="mt-1 text-sm text-muted">Pantau mahasiswa bimbingan dan verifikasi aktivitas akademik.</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-navy-900 via-navy to-brand-900 p-6 text-white shadow-card sm:p-8">
            <div class="pointer-events-none absolute -right-16 -top-20 h-64 w-64 rounded-full bg-brand-500/30 blur-3xl"></div>
            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-medium uppercase tracking-[0.18em] text-brand-200/70">Selamat datang</p>
                    <h2 class="mt-1.5 text-2xl font-bold text-white">{{ $user->name }}</h2>
                    <p class="mt-1 text-sm text-brand-100/70">Anda login sebagai Dosen Pembimbing Skripsi.</p>
                </div>
                <a href="{{ route('dosen.pengajuan-pembimbing.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-accent-500 px-4 py-2.5 text-sm font-semibold text-navy-900 transition hover:bg-accent-400">
                    <x-icon name="inbox" class="h-4 w-4" />
                    Lihat Pengajuan Mahasiswa
                </a>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat-card label="Total Bimbingan" :value="$totalBimbingan" icon="users" tone="brand" hint="Mahasiswa bimbingan aktif" />
            <x-ui.stat-card label="Aktif" :value="$aktifCount" icon="activity" tone="success" hint="Dalam batas aman" />
            <x-ui.stat-card label="Peringatan" :value="$peringatanCount" icon="alert-triangle" tone="warning" hint="Perlu pendampingan" />
            <x-ui.stat-card label="Pasif" :value="$pasifCount" icon="user-x" tone="danger" hint="Perlu intervensi akademik" />
        </div>

        @if ($pasifCount > 0)
            <x-ui.alert tone="danger" title="Peringatan Intervensi Akademik">
                Terdapat {{ $pasifCount }} mahasiswa bimbingan yang berstatus Pasif dan memerlukan tindak lanjut pembimbingan.
            </x-ui.alert>
        @endif

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <x-ui.card title="Mahasiswa Bimbingan" subtitle="Status keaktifan mahasiswa yang Anda bimbing" icon="users" class="xl:col-span-2" :padding="false">
                @if ($bimbinganList->isEmpty())
                    <x-ui.empty-state icon="users" title="Belum ada mahasiswa bimbingan" message="Belum ada mahasiswa bimbingan aktif yang ditetapkan." />
                @else
                    <div class="overflow-x-auto">
                        <table class="sisri-table">
                            <thead>
                                <tr>
                                    <th>Mahasiswa</th>
                                    <th>Peran</th>
                                    <th>Fase</th>
                                    <th>Status Keaktifan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($bimbinganList as $item)
                                    @php
                                        $mhs = $item->mahasiswa;
                                        $tone = match ($mhs?->status_keaktifan) {
                                            'peringatan' => 'warning',
                                            'pasif' => 'danger',
                                            default => 'success',
                                        };
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="font-semibold text-ink">{{ $mhs?->user?->name ?? 'Nama tidak tersedia' }}</div>
                                            <div class="text-xs text-muted">{{ $mhs?->nim ?? '-' }}</div>
                                        </td>
                                        <td class="text-muted">{{ $item->posisiLabel() }}</td>
                                        <td class="text-muted">{{ $mhs?->tahapSkripsiLabel() ?? '-' }}</td>
                                        <td>
                                            <x-ui.badge :tone="$tone" dot>{{ $mhs?->statusKeaktifanLabel() ?? 'Aktif' }}</x-ui.badge>
                                            <span class="ml-1 text-xs text-muted">({{ $mhs?->hari_inaktif ?? 0 }} hari)</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>

            <div class="space-y-6">
                <x-ui.card title="Draf Menunggu Verifikasi" icon="file-clock">
                    <p class="text-3xl font-bold leading-none text-ink">{{ $pendingDrafCount }}</p>
                    <p class="mt-1.5 text-xs text-muted">Draf revisi mahasiswa bimbingan menunggu peninjauan.</p>
                    <a href="{{ route('dosen.bimbingan.index') }}" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-brand-600 hover:text-brand-700">
                        Tinjau draf
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </x-ui.card>

                <x-ui.card title="Notifikasi Terbaru" icon="bell">
                    <x-slot name="actions">
                        <a href="{{ route('notifications.index') }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700">Lihat semua</a>
                    </x-slot>

                    @if ($recentNotifications->isEmpty())
                        <p class="text-sm text-muted">Belum ada notifikasi.</p>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($recentNotifications as $notification)
                                @php($data = $notification->data)
                                <li class="flex gap-3 py-3 first:pt-0 last:pb-0">
                                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                                        <x-icon name="bell" class="h-4 w-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-ink">{{ $data['title'] ?? 'Notifikasi Sistem' }}</p>
                                        <p class="mt-0.5 line-clamp-2 text-xs text-muted">{{ $data['message'] ?? '' }}</p>
                                        <p class="mt-1 text-[11px] text-muted">{{ $notification->created_at?->diffForHumans() }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            </div>
        </div>
    </div>
</x-app-layout>

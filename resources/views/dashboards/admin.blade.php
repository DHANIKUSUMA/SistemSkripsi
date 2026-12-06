<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Dashboard Admin</h1>
                <p class="mt-1 text-sm text-muted">Ringkasan sistem, akun pengguna, dan aktivitas sinkronisasi.</p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-navy-900 via-navy to-brand-900 p-6 text-white shadow-card sm:p-8">
            <div class="pointer-events-none absolute -right-16 -top-20 h-64 w-64 rounded-full bg-brand-500/30 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 right-24 h-56 w-56 rounded-full bg-accent-500/20 blur-3xl"></div>
            <div class="relative">
                <p class="text-xs font-medium uppercase tracking-[0.18em] text-brand-200/70">Selamat datang</p>
                <h2 class="mt-1.5 text-2xl font-bold text-white">{{ $user->name }}</h2>
                <p class="mt-1 text-sm text-brand-100/70">Anda login sebagai Administrator sistem.</p>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat-card label="Mahasiswa" :value="$stats['mahasiswa']" icon="graduation-cap" tone="brand" hint="Profil mahasiswa terdaftar" />
            <x-ui.stat-card label="Dosen" :value="$stats['dosen']" icon="users" tone="accent" hint="Profil dosen terdaftar" />
            <x-ui.stat-card label="Akun Aktif" :value="$stats['akun_aktif']" icon="shield-check" tone="success" hint="Dapat mengakses sistem" />
            <x-ui.stat-card label="Akun Nonaktif" :value="$stats['akun_nonaktif']" icon="user-x" tone="danger" hint="Akses dinonaktifkan" />
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <x-ui.card title="Konfigurasi Inaktivitas" subtitle="Ambang batas auto-flagging status mahasiswa" icon="settings-2" class="xl:col-span-1">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-4 rounded-xl bg-amber-50 px-4 py-3 ring-1 ring-amber-100">
                        <dt class="font-medium text-amber-800">Ambang Peringatan</dt>
                        <dd class="font-bold text-amber-900">{{ $thresholds['warning_days'] }} hari</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 rounded-xl bg-red-50 px-4 py-3 ring-1 ring-red-100">
                        <dt class="font-medium text-red-800">Ambang Pasif</dt>
                        <dd class="font-bold text-red-900">{{ $thresholds['passive_days'] }} hari</dd>
                    </div>
                </dl>

                <a href="{{ route('admin.inactivity-configuration.index') }}" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-brand-600 hover:text-brand-700">
                    Ubah konfigurasi
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </x-ui.card>

            <x-ui.card title="Aktivitas Sinkronisasi Terbaru" subtitle="Riwayat sinkronisasi SISRI / SIAKAD" icon="refresh-cw" class="xl:col-span-2" :padding="false">
                <x-slot name="actions">
                    <a href="{{ route('admin.siakad-logs.index') }}" class="text-sm font-semibold text-brand-600 hover:text-brand-700">Lihat log</a>
                </x-slot>

                @if ($recentLogs->isEmpty())
                    <x-ui.empty-state icon="refresh-cw" title="Belum ada aktivitas sinkronisasi" message="Log akan muncul setelah proses sinkronisasi dijalankan." />
                @else
                    <div class="overflow-x-auto">
                        <table class="sisri-table">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Sumber</th>
                                    <th>Jenis</th>
                                    <th>Status</th>
                                    <th>Diproses</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentLogs as $log)
                                    <tr>
                                        <td class="whitespace-nowrap text-muted">{{ $log->occurred_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                        <td class="font-semibold text-ink">{{ $log->sourceLabel() }}</td>
                                        <td class="text-muted">{{ $log->syncTypeLabel() }}</td>
                                        <td>
                                            <x-ui.badge :tone="$log->status === 'success' ? 'success' : 'danger'" dot>
                                                {{ $log->status === 'success' ? 'Berhasil' : 'Gagal' }}
                                            </x-ui.badge>
                                        </td>
                                        <td class="text-muted">{{ $log->processed_count }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <x-ui.card title="Pintasan Pengelolaan" icon="layout-grid">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 rounded-xl border border-line bg-canvas px-4 py-3 text-sm font-semibold text-ink transition hover:border-brand-200 hover:bg-brand-50">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-icon name="users" class="h-4 w-4" /></span>
                        Kelola Akun
                    </a>
                    <a href="{{ route('admin.siakad-sync.index') }}" class="flex items-center gap-3 rounded-xl border border-line bg-canvas px-4 py-3 text-sm font-semibold text-ink transition hover:border-brand-200 hover:bg-brand-50">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-icon name="refresh-cw" class="h-4 w-4" /></span>
                        Sinkronisasi
                    </a>
                    <a href="{{ route('admin.siakad-logs.index') }}" class="flex items-center gap-3 rounded-xl border border-line bg-canvas px-4 py-3 text-sm font-semibold text-ink transition hover:border-brand-200 hover:bg-brand-50">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-icon name="file-text" class="h-4 w-4" /></span>
                        Log Sinkronisasi
                    </a>
                    <a href="{{ route('admin.inactivity-configuration.index') }}" class="flex items-center gap-3 rounded-xl border border-line bg-canvas px-4 py-3 text-sm font-semibold text-ink transition hover:border-brand-200 hover:bg-brand-50">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-icon name="settings-2" class="h-4 w-4" /></span>
                        Konfigurasi Inaktivitas
                    </a>
                </div>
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
</x-app-layout>

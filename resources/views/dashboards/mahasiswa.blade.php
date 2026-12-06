<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Dashboard Mahasiswa</h1>
                <p class="mt-1 text-sm text-muted">Ringkasan progres skripsi dan aktivitas akademik Anda.</p>
            </div>
            <span class="inline-flex items-center gap-1.5 text-xs font-medium text-muted">
                <x-icon name="calendar" class="h-4 w-4" />
                {{ now()->format('d M Y') }}
            </span>
        </div>
    </x-slot>

    @php
        $mahasiswa = $user->mahasiswa;
        $keaktifanTone = match ($progress['keaktifan_status']) {
            'peringatan' => 'warning',
            'pasif' => 'danger',
            default => 'success',
        };
        $barTone = match ($progress['keaktifan_status']) {
            'peringatan' => 'warning',
            'pasif' => 'danger',
            default => 'brand',
        };
    @endphp

    <div class="space-y-6">
        {{-- Greeting --}}
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-navy-900 via-navy to-brand-900 p-6 text-white shadow-card sm:p-8">
            <div class="pointer-events-none absolute -right-16 -top-20 h-64 w-64 rounded-full bg-brand-500/30 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 right-24 h-56 w-56 rounded-full bg-accent-500/20 blur-3xl"></div>

            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-[0.18em] text-brand-200/70">Selamat datang</p>
                    <h2 class="mt-1.5 truncate text-2xl font-bold text-white">{{ $user->name }}</h2>
                    <p class="mt-1 text-sm text-brand-100/70">
                        {{ $mahasiswa?->nim ? 'NIM '.$mahasiswa->nim : 'Profil mahasiswa belum lengkap' }}
                        @if ($mahasiswa?->program_studi)
                            &middot; {{ $mahasiswa->program_studi }}
                        @endif
                    </p>

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-white ring-1 ring-white/15">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                            {{ $progress['keaktifan_label'] }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-white ring-1 ring-white/15">
                            <x-icon name="clock" class="h-3.5 w-3.5 text-accent-400" />
                            {{ $progress['last_activity_at'] ?? 'Belum ada aktivitas tercatat' }}
                        </span>
                    </div>
                </div>

                <div class="shrink-0">
                    <a href="{{ route('mahasiswa.bimbingan.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-accent-500 px-4 py-2.5 text-sm font-semibold text-navy-900 transition hover:bg-accent-400">
                        <x-icon name="book-open" class="h-4 w-4" />
                        Catat Bimbingan
                    </a>
                </div>
            </div>
        </section>

        {{-- Stat cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat-card
                label="Progres Skripsi"
                :value="$progress['percentage'].'%'"
                icon="trending-up"
                tone="brand"
                :hint="$progress['completed_count'].' dari '.$progress['total_phases'].' fase selesai'"
            />
            <x-ui.stat-card
                label="Status Keaktifan"
                :value="$progress['keaktifan_label']"
                icon="activity"
                :tone="$keaktifanTone"
                :hint="$progress['hari_inaktif'].' hari sejak aktivitas'"
            />
            <x-ui.stat-card
                label="Riwayat Bimbingan"
                :value="$bimbinganCount"
                icon="book-open"
                tone="accent"
                hint="Total sesi bimbingan tercatat"
            />
            <x-ui.stat-card
                label="Sesi Lab Terverifikasi"
                :value="$verifiedLabSessions.'/'.$minLabSessions"
                icon="flask-conical"
                tone="navy"
                hint="Target minimal sesi laboratorium"
            />
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            {{-- Progress + phases --}}
            <x-ui.card title="Progres Skripsi" subtitle="Pemantauan fase skripsi secara berkala" icon="bar-chart" class="xl:col-span-2">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-4xl font-extrabold leading-none text-ink">{{ $progress['percentage'] }}<span class="text-2xl text-muted">%</span></p>
                        <p class="mt-1.5 text-sm text-muted">{{ $progress['completed_count'] }} dari {{ $progress['total_phases'] }} fase selesai</p>
                    </div>
                    <x-ui.badge :tone="$keaktifanTone" dot>{{ $progress['keaktifan_label'] }}</x-ui.badge>
                </div>

                <x-ui.progress :value="$progress['percentage']" :tone="$barTone" class="mt-5" />

                <div class="mt-6 rounded-xl border border-brand-100 bg-brand-50/60 p-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-600">Fase Saat Ini</p>
                    <p class="mt-1 text-sm font-semibold text-ink">{{ $progress['active_phase_label'] }}</p>
                </div>

                <ol class="mt-6 space-y-1">
                    @foreach ($progress['phases'] as $index => $phase)
                        @php
                            $statusTone = match ($phase['status']) {
                                'completed' => 'success',
                                'current' => 'info',
                                default => 'neutral',
                            };
                            $statusLabel = match ($phase['status']) {
                                'completed' => 'Selesai',
                                'current' => 'Fase Saat Ini',
                                default => 'Berikutnya',
                            };
                        @endphp
                        <li class="flex gap-3">
                            <div class="flex flex-col items-center">
                                <span @class([
                                    'flex h-8 w-8 items-center justify-center rounded-full text-xs font-bold ring-1',
                                    'bg-emerald-50 text-emerald-600 ring-emerald-200' => $phase['status'] === 'completed',
                                    'bg-brand-50 text-brand-600 ring-brand-200' => $phase['status'] === 'current',
                                    'bg-slate-50 text-slate-400 ring-slate-200' => $phase['status'] === 'upcoming',
                                ])>
                                    <x-icon name="check" class="h-4 w-4" />
                                </span>
                                @if (! $loop->last)
                                    <span class="my-1 w-px flex-1 bg-line"></span>
                                @endif
                            </div>

                            <div class="min-w-0 flex-1 pb-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-ink">{{ $phase['label'] }}</p>
                                    <x-ui.badge :tone="$statusTone">{{ $statusLabel }}</x-ui.badge>
                                </div>
                                <p class="mt-0.5 text-xs text-muted">{{ $phase['description'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </x-ui.card>

            {{-- Profile --}}
            <div class="space-y-6">
                <x-ui.card title="Profil Skripsi" icon="user-round">
                    <dl class="space-y-3.5 text-sm">
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-muted">NIM</dt>
                            <dd class="text-right font-semibold text-ink">{{ $mahasiswa?->nim ?? '-' }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-muted">Program Studi</dt>
                            <dd class="text-right font-semibold text-ink">{{ $mahasiswa?->program_studi ?? '-' }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-muted">Angkatan</dt>
                            <dd class="text-right font-semibold text-ink">{{ $mahasiswa?->angkatan ?? '-' }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-muted">Tahap Skripsi</dt>
                            <dd class="text-right font-semibold text-ink">{{ $mahasiswa?->tahapSkripsiLabel() ?? '-' }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-muted">Status Registrasi</dt>
                            <dd class="text-right font-semibold text-ink">{{ ucfirst($progress['registration_status']) }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-muted">Aktivitas Terakhir</dt>
                            <dd class="text-right font-semibold text-ink">{{ $progress['last_activity_at'] ?? 'Belum ada aktivitas tercatat' }}</dd>
                        </div>
                    </dl>
                </x-ui.card>

                <x-ui.card title="Dosen Pembimbing" icon="users">
                    @if ($pembimbingList->isEmpty())
                        <p class="text-sm text-muted">Belum ada penetapan pembimbing skripsi.</p>
                    @else
                        <ul class="space-y-3">
                            @foreach ($pembimbingList as $pembimbing)
                                <li class="flex items-center gap-3 rounded-xl border border-line bg-canvas px-3 py-2.5">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                                        <x-icon name="user-round" class="h-4 w-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-ink">{{ $pembimbing->dosen?->user?->name ?? 'Dosen tidak ditemukan' }}</p>
                                        <p class="text-xs text-muted">{{ $pembimbing->posisiLabel() }}@if ($pembimbing->dosen?->nidn) &middot; NIDN {{ $pembimbing->dosen->nidn }}@endif</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Lab sessions --}}
            <x-ui.card title="Presensi Laboratorium" subtitle="Sesi lab yang telah diverifikasi dosen" icon="flask-conical">
                <div class="flex items-end justify-between">
                    <div>
                        <p class="text-3xl font-bold leading-none text-ink">{{ $verifiedLabSessions }}<span class="text-lg font-semibold text-muted">/{{ $minLabSessions }}</span></p>
                        <p class="mt-1 text-xs text-muted">Sesi terverifikasi</p>
                    </div>
                    <a href="{{ route('mahasiswa.sesi-lab.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-600 hover:text-brand-700">
                        Kelola
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>
                <x-ui.progress :value="$minLabSessions > 0 ? min(100, (int) round(($verifiedLabSessions / $minLabSessions) * 100)) : 0" class="mt-4" />
            </x-ui.card>

            {{-- Notifications --}}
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

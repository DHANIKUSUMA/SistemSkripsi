<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Dashboard Korprodi</h1>
                <p class="mt-1 text-sm text-muted">
                    Pantau progres skripsi dan keaktifan mahasiswa{{ $user->program_studi ? ' Program Studi '.$user->program_studi : '' }}.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('korprodi.kapasitas-pembimbing.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700">
                    <x-icon name="settings-2" class="h-4 w-4" />
                    Atur Kapasitas
                </a>
                <a href="{{ route('korprodi.rekap-sesi-lab.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-line bg-white px-4 py-2 text-sm font-semibold text-ink shadow-sm transition hover:bg-canvas">
                    <x-icon name="clipboard-list" class="h-4 w-4" />
                    Rekap Sesi Lab
                </a>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-navy-900 via-navy to-brand-900 p-6 text-white shadow-card sm:p-8">
            <div class="pointer-events-none absolute -right-16 -top-20 h-64 w-64 rounded-full bg-brand-500/30 blur-3xl"></div>
            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-medium uppercase tracking-[0.18em] text-brand-200/70">Selamat datang</p>
                    <h2 class="mt-1.5 text-2xl font-bold text-white">{{ $user->name }}</h2>
                    <p class="mt-1 text-sm text-brand-100/70">Koordinator Program Studi{{ $user->program_studi ? ' — '.$user->program_studi : '' }}</p>
                </div>
                <span class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-white/15">
                    <x-icon name="shield-check" class="h-4 w-4 text-accent-400" />
                    Monitoring Akademik
                </span>
            </div>
        </section>

        <x-ui.card title="Pemantauan Status Keaktifan Mahasiswa" subtitle="Ringkasan dan daftar mahasiswa pada program studi Anda" icon="activity">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="flex items-center gap-3 rounded-xl border border-emerald-100 bg-emerald-50/70 p-4">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
                        <x-icon name="activity" class="h-5 w-5" />
                    </span>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-700">Aktif</p>
                        <p class="text-2xl font-bold leading-tight text-emerald-900">{{ $keaktifanSummary['aktif'] }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-xl border border-amber-100 bg-amber-50/70 p-4">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-100 text-amber-600">
                        <x-icon name="alert-triangle" class="h-5 w-5" />
                    </span>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-700">Peringatan</p>
                        <p class="text-2xl font-bold leading-tight text-amber-900">{{ $keaktifanSummary['peringatan'] }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-xl border border-red-100 bg-red-50/70 p-4">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-red-100 text-red-600">
                        <x-icon name="user-x" class="h-5 w-5" />
                    </span>
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-red-700">Pasif</p>
                        <p class="text-2xl font-bold leading-tight text-red-900">{{ $keaktifanSummary['pasif'] }}</p>
                    </div>
                </div>
            </div>

            @if ($keaktifanSummary['pasif'] > 0)
                <x-ui.alert tone="danger" title="Peringatan Intervensi Akademik" class="mt-5">
                    Terdapat {{ $keaktifanSummary['pasif'] }} mahasiswa berstatus Pasif yang memerlukan perhatian dan intervensi akademik.
                </x-ui.alert>
            @endif

            <form method="GET" action="{{ route('dashboard') }}" class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-[1fr_16rem_auto]">
                <div>
                    <x-input-label for="search" value="Cari mahasiswa (nama atau NIM)" />
                    <x-text-input
                        id="search"
                        name="search"
                        type="search"
                        class="mt-1 block w-full"
                        :value="$search"
                        placeholder="Ketik nama atau NIM…"
                    />
                </div>

                <div>
                    <x-input-label for="status" value="Filter status keaktifan" />
                    <select id="status" name="status" class="sisri-select mt-1">
                        <option value="" @selected($statusFilter === '')>Semua status</option>
                        <option value="aktif" @selected($statusFilter === 'aktif')>Aktif</option>
                        <option value="peringatan" @selected($statusFilter === 'peringatan')>Peringatan</option>
                        <option value="pasif" @selected($statusFilter === 'pasif')>Pasif</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <x-primary-button>Filter</x-primary-button>
                    @if ($search !== '' || $statusFilter !== '')
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center rounded-xl border border-line bg-white px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:bg-canvas">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            @if ($mahasiswaList->isNotEmpty())
                <div class="mt-6 overflow-x-auto rounded-xl border border-line">
                    <table class="sisri-table">
                        <thead>
                            <tr>
                                <th>Mahasiswa</th>
                                <th>Fase Aktif</th>
                                <th>Aktivitas Terakhir</th>
                                <th>Status Keaktifan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($mahasiswaList as $mhs)
                                @php
                                    $isPassive = $mhs->status_keaktifan === \App\Models\Mahasiswa::KEAKTIFAN_PASIF;
                                    $tone = match ($mhs->status_keaktifan) {
                                        'peringatan' => 'warning',
                                        'pasif' => 'danger',
                                        default => 'success',
                                    };
                                @endphp
                                <tr @class(['bg-red-50/40' => $isPassive])>
                                    <td>
                                        <div class="font-semibold text-ink">{{ $mhs->user?->name ?? 'Nama tidak tersedia' }}</div>
                                        <div class="text-xs text-muted">{{ $mhs->nim ?? '-' }}</div>
                                    </td>
                                    <td class="text-muted">{{ $mhs->dashboard_active_phase }}</td>
                                    <td class="text-muted">{{ $mhs->aktivitas_terakhir_at?->format('d/m/Y H:i') ?? 'Belum tercatat' }}</td>
                                    <td>
                                        <x-ui.badge :tone="$tone" dot>{{ $mhs->statusKeaktifanLabel() }}</x-ui.badge>
                                        @if ($mhs->hari_inaktif !== null)
                                            <span @class([
                                                'ml-1 text-xs font-semibold',
                                                'text-red-700' => $isPassive,
                                                'text-muted' => ! $isPassive,
                                            ])>({{ $mhs->hari_inaktif }} hari inaktif)</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">
                    {{ $mahasiswaList->links() }}
                </div>
            @else
                <x-ui.empty-state
                    icon="search-x"
                    title="Tidak ada mahasiswa yang cocok"
                    message="Tidak ada mahasiswa yang cocok dengan pencarian atau filter pada program studi Anda."
                    class="mt-6"
                />
            @endif
        </x-ui.card>
    </div>
</x-app-layout>

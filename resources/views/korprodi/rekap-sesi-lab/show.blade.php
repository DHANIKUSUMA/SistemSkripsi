<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Detail Sesi Lab: {{ $mahasiswa->user->name }}</h1>
            <p class="mt-1 text-sm text-muted">Rincian presensi dan progres laboratorium mahasiswa.</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        <x-ui.card :padding="true">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-center gap-4">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-xl font-bold text-brand-600 ring-1 ring-brand-100">
                        {{ strtoupper(substr($mahasiswa->user->name, 0, 1)) }}
                    </span>
                    <div>
                        <h2 class="text-lg font-bold text-ink">{{ $mahasiswa->user->name }} ({{ $mahasiswa->nim ?? '-' }})</h2>
                        <p class="mt-0.5 text-sm text-muted">Program Studi: {{ $mahasiswa->program_studi ?? '-' }}</p>
                    </div>
                </div>

                <div class="rounded-xl border border-line bg-canvas px-5 py-4">
                    <div class="text-xl font-bold {{ $verifiedCount >= $minSessions ? 'text-emerald-700' : 'text-brand-700' }}">
                        {{ $verifiedCount }}/{{ $minSessions }} sesi terverifikasi
                    </div>
                    <div class="mt-1 text-xs text-muted">
                        Menunggu verifikasi: {{ $pendingCount }} | Ditolak: {{ $rejectedCount }}
                    </div>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Daftar Sesi & Status Verifikasi" icon="flask-conical" :padding="false">
            @if ($sesiList->isEmpty())
                <x-ui.empty-state icon="flask-conical" title="Belum ada sesi laboratorium" message="Mahasiswa ini belum mencatat sesi laboratorium." />
            @else
                <div class="overflow-x-auto">
                    <table class="sisri-table">
                        <thead>
                            <tr>
                                <th>Tanggal &amp; Waktu</th>
                                <th>Pembimbing</th>
                                <th>Log Progres</th>
                                <th>Status Verifikasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sesiList as $sesi)
                                @php
                                    $tone = match ($sesi->status) {
                                        \App\Models\SesiLab::STATUS_VERIFIED => 'success',
                                        \App\Models\SesiLab::STATUS_REJECTED => 'danger',
                                        default => 'warning',
                                    };
                                @endphp
                                <tr>
                                    <td class="whitespace-nowrap">
                                        <div class="font-semibold text-ink">{{ $sesi->tanggal_sesi?->format('d/m/Y') ?? '-' }}</div>
                                        <div class="text-xs text-muted">
                                            {{ substr((string) $sesi->waktu_mulai, 0, 5) }} - {{ substr((string) $sesi->waktu_selesai, 0, 5) }}
                                        </div>
                                        @if ($sesi->ruang_lab)
                                            <div class="text-xs text-muted">{{ $sesi->ruang_lab }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="text-sm font-medium text-ink">{{ $sesi->pembimbingSkripsi?->posisiLabel() ?? 'Pembimbing' }}</div>
                                        <div class="text-xs text-muted">{{ $sesi->dosen->user->name }}</div>
                                    </td>
                                    <td class="text-sm text-muted">{{ $sesi->deskripsi_progres }}</td>
                                    <td>
                                        <x-ui.badge :tone="$tone" dot>{{ $sesi->statusLabel() }}</x-ui.badge>
                                        @if ($sesi->verifikator)
                                            <div class="mt-1 text-xs text-muted">Oleh: {{ $sesi->verifikator->user->name }}</div>
                                        @endif
                                        @if ($sesi->catatan_verifikasi)
                                            <div class="mt-1 text-xs text-muted">Catatan: {{ $sesi->catatan_verifikasi }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="border-t border-line p-6">
                <a href="{{ route('korprodi.rekap-sesi-lab.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-line bg-white px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:bg-canvas">
                    <x-icon name="arrow-left" class="h-4 w-4" />
                    Kembali ke Rekap
                </a>
            </div>
        </x-ui.card>
    </div>
</x-app-layout>

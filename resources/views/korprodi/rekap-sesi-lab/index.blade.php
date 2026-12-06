<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Rekap Presensi &amp; Progres Laboratorium</h1>
                <p class="mt-1 text-sm text-muted">
                    Capaian sesi lab terverifikasi mahasiswa{{ filled($korprodiProdi) ? ' Program Studi '.$korprodiProdi : '' }}.
                </p>
            </div>
        </div>
    </x-slot>

    <div class="space-y-6">
        <x-ui.card>
            <p class="mb-4 text-sm text-muted">
                Capaian dihitung langsung dari sesi berstatus <strong class="text-ink">Terverifikasi</strong> dibandingkan target minimal <strong class="text-ink">{{ $minSessions }} sesi</strong>. Sesi menunggu verifikasi atau ditolak ditampilkan terpisah.
            </p>

            <form method="GET" action="{{ route('korprodi.rekap-sesi-lab.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <x-input-label for="search" value="Cari Mahasiswa (Nama / Email / NIM)" />
                    <x-text-input
                        id="search"
                        name="search"
                        type="text"
                        class="mt-1 block w-full"
                        :value="$search"
                        placeholder="Nama atau NIM..."
                    />
                </div>

                <div>
                    <x-input-label for="status_capaian" value="Filter Capaian" />
                    <select id="status_capaian" name="status_capaian" class="sisri-select mt-1">
                        <option value="">Semua Capaian</option>
                        <option value="met" @selected($statusCapaian === 'met')>Memenuhi Minimum ({{ $minSessions }}/{{ $minSessions }})</option>
                        <option value="unmet" @selected($statusCapaian === 'unmet')>Belum Memenuhi Minimum</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <x-primary-button>Filter</x-primary-button>
                    <a href="{{ route('korprodi.rekap-sesi-lab.index') }}" class="inline-flex items-center rounded-xl border border-line bg-white px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:bg-canvas">
                        Reset
                    </a>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card :padding="false">
            <div class="overflow-x-auto">
                <table class="sisri-table">
                    <thead>
                        <tr>
                            <th>Mahasiswa</th>
                            <th>Program Studi</th>
                            <th>Capaian Terverifikasi</th>
                            <th>Status Lainnya</th>
                            <th class="text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($mahasiswaList as $mhs)
                            @php
                                $met = $mhs->sesi_terverifikasi_count >= $minSessions;
                            @endphp
                            <tr>
                                <td>
                                    <div class="font-semibold text-ink">{{ $mhs->user->name }}</div>
                                    <div class="text-xs text-muted">{{ $mhs->nim ?? '-' }}</div>
                                </td>
                                <td class="text-muted">{{ $mhs->program_studi ?? '-' }}</td>
                                <td>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-bold {{ $met ? 'text-emerald-700' : 'text-brand-700' }}">
                                            {{ $mhs->sesi_terverifikasi_count }}/{{ $minSessions }}
                                        </span>
                                        <x-ui.badge :tone="$met ? 'success' : 'warning'">
                                            {{ $met ? 'Memenuhi Minimum' : 'Belum Memenuhi' }}
                                        </x-ui.badge>
                                    </div>
                                </td>
                                <td class="text-xs text-muted">
                                    <div>Menunggu verifikasi: <strong class="text-ink">{{ $mhs->sesi_pending_count }}</strong></div>
                                    <div>Ditolak: <strong class="text-ink">{{ $mhs->sesi_ditolak_count }}</strong></div>
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('korprodi.rekap-sesi-lab.show', $mhs) }}" class="inline-flex items-center rounded-lg border border-line bg-white px-3 py-1.5 text-xs font-semibold text-ink transition hover:bg-canvas">
                                        Lihat Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <x-ui.empty-state icon="search-x" title="Tidak ada data mahasiswa yang sesuai." message="Tidak ada data mahasiswa yang sesuai." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($mahasiswaList->hasPages())
                <div class="border-t border-line px-6 py-4">
                    {{ $mahasiswaList->links() }}
                </div>
            @endif
        </x-ui.card>
    </div>
</x-app-layout>

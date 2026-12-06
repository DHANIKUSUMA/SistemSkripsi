<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Rekap Presensi & Progres Laboratorium
                </h2>
                @if (filled($korprodiProdi))
                    <p class="mt-1 text-xs text-gray-500">
                        Program Studi: {{ $korprodiProdi }}
                    </p>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <section class="rounded-lg bg-white p-6 shadow-sm">
                <p class="mb-4 text-sm text-gray-600">
                    Capaian dihitung langsung dari sesi berstatus <strong>Terverifikasi</strong> dibandingkan target minimal <strong>{{ $minSessions }} sesi</strong>. Sesi menunggu verifikasi atau ditolak ditampilkan terpisah.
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
                        <select
                            id="status_capaian"
                            name="status_capaian"
                            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Semua Capaian</option>
                            <option value="met" @selected($statusCapaian === 'met')>Memenuhi Minimum ({{ $minSessions }}/{{ $minSessions }})</option>
                            <option value="unmet" @selected($statusCapaian === 'unmet')>Belum Memenuhi Minimum</option>
                        </select>
                    </div>

                    <div class="flex items-end gap-2">
                        <x-primary-button>
                            Filter
                        </x-primary-button>
                        <a
                            href="{{ route('korprodi.rekap-sesi-lab.index') }}"
                            class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50"
                        >
                            Reset
                        </a>
                    </div>
                </form>
            </section>

            <section class="overflow-hidden rounded-lg bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Mahasiswa</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Program Studi</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Capaian Terverifikasi</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Status Lainnya</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($mahasiswaList as $mhs)
                                @php
                                    $met = $mhs->sesi_terverifikasi_count >= $minSessions;
                                @endphp
                                <tr>
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        <div class="font-medium">{{ $mhs->user->name }}</div>
                                        <div class="text-xs text-gray-500">{{ $mhs->nim ?? '-' }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-700">
                                        {{ $mhs->program_studi ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <span class="font-semibold {{ $met ? 'text-green-700' : 'text-indigo-700' }}">
                                            {{ $mhs->sesi_terverifikasi_count }}/{{ $minSessions }}
                                        </span>
                                        <span class="ml-2 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $met ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $met ? 'Memenuhi Minimum' : 'Belum Memenuhi' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-gray-600">
                                        <div>Menunggu verifikasi: <strong>{{ $mhs->sesi_pending_count }}</strong></div>
                                        <div>Ditolak: <strong>{{ $mhs->sesi_ditolak_count }}</strong></div>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <a
                                            href="{{ route('korprodi.rekap-sesi-lab.show', $mhs) }}"
                                            class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                                        >
                                            Lihat Detail
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-6 text-sm text-gray-600">
                                        Tidak ada data mahasiswa yang sesuai.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($mahasiswaList->hasPages())
                    <div class="border-t border-gray-200 px-6 py-4">
                        {{ $mahasiswaList->links() }}
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>

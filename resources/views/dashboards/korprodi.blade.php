<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard Korprodi
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="text-lg font-bold">
                    Selamat datang, {{ $user->name }}
                </h3>

                <p class="mt-2 text-gray-600">
                    Anda login sebagai Koordinator Program Studi
                    {{ $user->program_studi ? "({$user->program_studi})" : '' }}.
                </p>

                <p class="mt-4">
                    Pantau progres skripsi dan keaktifan mahasiswa.
                </p>

                <div class="mt-6 flex flex-wrap gap-3">
                    <a
                        href="{{ route('korprodi.kapasitas-pembimbing.index') }}"
                        class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                    >
                        Atur Kapasitas Dosen
                    </a>

                    <a
                        href="{{ route('korprodi.rekap-sesi-lab.index') }}"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        Rekap Sesi Laboratorium
                    </a>
                </div>
            </div>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900">
                    Pemantauan Status Keaktifan Mahasiswa
                </h3>

                @if ($keaktifanSummary['pasif'] > 0)
                    <div class="mt-4 rounded-md border border-red-300 bg-red-50 p-4 text-sm font-medium text-red-900" role="alert">
                        Peringatan Intervensi Akademik: terdapat {{ $keaktifanSummary['pasif'] }} mahasiswa berstatus Pasif yang memerlukan perhatian dan intervensi akademik.
                    </div>
                @endif

                <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-md border border-green-200 bg-green-50 p-4">
                        <dt class="text-xs font-medium uppercase text-green-700">Aktif</dt>
                        <dd class="mt-1 text-2xl font-bold text-green-900">{{ $keaktifanSummary['aktif'] }}</dd>
                    </div>
                    <div class="rounded-md border border-yellow-300 bg-yellow-50 p-4">
                        <dt class="text-xs font-medium uppercase text-yellow-800">Peringatan</dt>
                        <dd class="mt-1 text-2xl font-bold text-yellow-900">{{ $keaktifanSummary['peringatan'] }}</dd>
                    </div>
                    <div class="rounded-md border border-red-300 bg-red-50 p-4">
                        <dt class="text-xs font-medium uppercase text-red-800">Pasif</dt>
                        <dd class="mt-1 text-2xl font-bold text-red-900">{{ $keaktifanSummary['pasif'] }}</dd>
                    </div>
                </dl>

                <form method="GET" action="{{ route('dashboard') }}" class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-[1fr_16rem_auto]">
                    <div>
                        <x-input-label for="search" value="Cari mahasiswa (nama atau NIM)" />
                        <x-text-input
                            id="search"
                            name="search"
                            type="search"
                            class="mt-1 block w-full"
                            :value="$search"
                        />
                    </div>

                    <div>
                        <x-input-label for="status" value="Filter status keaktifan" />
                        <select
                            id="status"
                            name="status"
                            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="" @selected($statusFilter === '')>Semua status</option>
                            <option value="aktif" @selected($statusFilter === 'aktif')>Aktif</option>
                            <option value="peringatan" @selected($statusFilter === 'peringatan')>Peringatan</option>
                            <option value="pasif" @selected($statusFilter === 'pasif')>Pasif</option>
                        </select>
                    </div>

                    <div class="flex items-end gap-2">
                        <x-primary-button>Filter</x-primary-button>
                        @if ($search !== '' || $statusFilter !== '')
                            <a
                                href="{{ route('dashboard') }}"
                                class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50"
                            >
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                @if ($mahasiswaList->isNotEmpty())
                    <div class="mt-6 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Mahasiswa</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Fase Aktif</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Aktivitas Terakhir</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Status Keaktifan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach ($mahasiswaList as $mhs)
                                    @php
                                        $isPassive = $mhs->status_keaktifan === \App\Models\Mahasiswa::KEAKTIFAN_PASIF;
                                    @endphp
                                    <tr @class(['bg-red-50' => $isPassive])>
                                        <td class="px-4 py-3 text-sm text-gray-900">
                                            <div class="font-medium">{{ $mhs->user?->name ?? 'Nama tidak tersedia' }}</div>
                                            <div class="text-xs text-gray-500">{{ $mhs->nim ?? '-' }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-700">
                                            {{ $mhs->dashboard_active_phase }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-600">
                                            {{ $mhs->aktivitas_terakhir_at?->format('d/m/Y H:i') ?? 'Belum tercatat' }}
                                        </td>
                                        <td class="px-4 py-3 text-sm">
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $mhs->statusKeaktifanBadgeClasses() }}">
                                                {{ $mhs->statusKeaktifanLabel() }}
                                            </span>
                                            @if ($mhs->hari_inaktif !== null)
                                                <span @class([
                                                    'ml-1 text-xs font-semibold',
                                                    'text-red-800' => $isPassive,
                                                    'text-gray-500' => ! $isPassive,
                                                ])>
                                                    ({{ $mhs->hari_inaktif }} hari inaktif)
                                                </span>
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
                    <p class="mt-6 rounded-md bg-gray-50 p-4 text-sm text-gray-600">
                        Tidak ada mahasiswa yang cocok dengan pencarian atau filter pada program studi Anda.
                    </p>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
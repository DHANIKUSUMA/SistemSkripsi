<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Detail Sesi Lab: {{ $mahasiswa->user->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <section class="rounded-lg bg-white p-6 shadow-sm">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">
                            {{ $mahasiswa->user->name }} ({{ $mahasiswa->nim ?? '-' }})
                        </h3>
                        <p class="mt-1 text-sm text-gray-600">
                            Program Studi: {{ $mahasiswa->program_studi ?? '-' }}
                        </p>
                    </div>

                    <div class="text-left sm:text-right">
                        <div class="text-2xl font-bold {{ $verifiedCount >= $minSessions ? 'text-green-700' : 'text-indigo-600' }}">
                            {{ $verifiedCount }}/{{ $minSessions }} sesi terverifikasi
                        </div>
                        <div class="mt-1 text-xs text-gray-600">
                            Menunggu verifikasi: {{ $pendingCount }} | Ditolak: {{ $rejectedCount }}
                        </div>
                    </div>
                </div>
            </section>

            <section class="overflow-hidden rounded-lg bg-white shadow-sm">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">
                        Daftar Sesi & Status Verifikasi
                    </h3>
                </div>

                @if ($sesiList->isEmpty())
                    <p class="px-6 pb-6 text-sm text-gray-600">
                        Mahasiswa ini belum mencatat sesi laboratorium.
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Tanggal & Waktu</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Pembimbing</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Log Progres</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Status Verifikasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach ($sesiList as $sesi)
                                    <tr>
                                        <td class="px-6 py-4 text-sm text-gray-900 whitespace-nowrap">
                                            <div class="font-medium">{{ $sesi->tanggal_sesi?->format('d/m/Y') ?? '-' }}</div>
                                            <div class="text-xs text-gray-500">
                                                {{ substr((string) $sesi->waktu_mulai, 0, 5) }} - {{ substr((string) $sesi->waktu_selesai, 0, 5) }}
                                            </div>
                                            @if ($sesi->ruang_lab)
                                                <div class="text-xs text-gray-500">{{ $sesi->ruang_lab }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700">
                                            <div>{{ $sesi->pembimbingSkripsi?->posisiLabel() ?? 'Pembimbing' }}</div>
                                            <div class="text-gray-500">{{ $sesi->dosen->user->name }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700">
                                            {{ $sesi->deskripsi_progres }}
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $sesi->statusBadgeClasses() }}">
                                                {{ $sesi->statusLabel() }}
                                            </span>
                                            @if ($sesi->verifikator)
                                                <div class="mt-1 text-xs text-gray-500">
                                                    Oleh: {{ $sesi->verifikator->user->name }}
                                                </div>
                                            @endif
                                            @if ($sesi->catatan_verifikasi)
                                                <div class="mt-1 text-xs text-gray-600">
                                                    Catatan: {{ $sesi->catatan_verifikasi }}
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="border-t border-gray-200 p-6">
                    <a
                        href="{{ route('korprodi.rekap-sesi-lab.index') }}"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50"
                    >
                        Kembali ke Rekap
                    </a>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>

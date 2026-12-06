<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard Dosen
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="text-lg font-bold">
                    Selamat datang, {{ $user->name }}
                </h3>

                <p class="mt-2 text-gray-600">
                    Anda login sebagai Dosen.
                </p>

                <p class="mt-4">
                    Pantau mahasiswa bimbingan dan verifikasi aktivitas.
                </p>

                <div class="mt-6 flex flex-wrap gap-3">
                    <a
                        href="{{ route('dosen.pengajuan-pembimbing.index') }}"
                        class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                    >
                        Lihat Pengajuan Mahasiswa
                    </a>

                    <a
                        href="{{ route('dosen.bimbingan.index') }}"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        Bimbingan & Draf Mahasiswa
                    </a>

                    <a
                        href="{{ route('dosen.sesi-lab.index') }}"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        Verifikasi Sesi Lab
                    </a>
                </div>
            </div>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900">
                    Status Keaktifan Mahasiswa Bimbingan
                </h3>

                @if ($pasifCount > 0)
                    <div class="mt-4 rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                        Peringatan Intervensi Akademik: terdapat {{ $pasifCount }} mahasiswa bimbingan yang berstatus Pasif dan memerlukan tindak lanjut pembimbingan.
                    </div>
                @endif

                @if ($bimbinganList->isEmpty())
                    <p class="mt-4 text-sm text-gray-600">
                        Belum ada mahasiswa bimbingan aktif yang ditetapkan.
                    </p>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Mahasiswa</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Peran</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Fase</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Status Keaktifan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach ($bimbinganList as $item)
                                    @php
                                        $mhs = $item->mahasiswa;
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-3 text-sm text-gray-900">
                                            <div class="font-medium">{{ $mhs->user->name }}</div>
                                            <div class="text-xs text-gray-500">{{ $mhs->nim ?? '-' }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-700">
                                            {{ $item->posisiLabel() }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-700">
                                            {{ $mhs->tahapSkripsiLabel() }}
                                        </td>
                                        <td class="px-4 py-3 text-sm">
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $mhs->statusKeaktifanBadgeClasses() }}">
                                                {{ $mhs->statusKeaktifanLabel() }}
                                            </span>
                                            <span class="ml-1 text-xs text-gray-500">
                                                ({{ $mhs->hari_inaktif }} hari)
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>

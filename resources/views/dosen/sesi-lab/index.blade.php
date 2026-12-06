<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Verifikasi Sesi Laboratorium Mahasiswa
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-700">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-700">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <section class="overflow-hidden rounded-lg bg-white shadow-sm">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">
                        Daftar Sesi & Log Progres Laboratorium
                    </h3>
                </div>

                @if ($sesiList->isEmpty())
                    <p class="px-6 pb-6 text-sm text-gray-600">
                        Belum ada sesi laboratorium yang diajukan untuk verifikasi Anda.
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Tanggal & Waktu</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Mahasiswa</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Log Progres & File</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Verifikasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach ($sesiList as $sesi)
                                    <tr>
                                        <td class="px-6 py-4 align-top text-sm text-gray-900 whitespace-nowrap">
                                            <div class="font-medium">{{ $sesi->tanggal_sesi?->format('d/m/Y') ?? '-' }}</div>
                                            <div class="text-xs text-gray-500">
                                                {{ substr((string) $sesi->waktu_mulai, 0, 5) }} - {{ substr((string) $sesi->waktu_selesai, 0, 5) }}
                                            </div>
                                            @if ($sesi->ruang_lab)
                                                <div class="text-xs text-gray-500">{{ $sesi->ruang_lab }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-900">
                                            <div class="font-medium">{{ $sesi->mahasiswa->user->name }}</div>
                                            <div class="text-xs text-gray-500">{{ $sesi->mahasiswa->nim }}</div>
                                            <div class="text-xs text-gray-500">{{ $sesi->pembimbingSkripsi?->posisiLabel() ?? 'Pembimbing' }}</div>
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700">
                                            <div>{{ $sesi->deskripsi_progres }}</div>
                                            @if ($sesi->path_file)
                                                <div class="mt-2">
                                                    <a
                                                        href="{{ route('sesi-lab.download', $sesi) }}"
                                                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                                                    >
                                                        Unduh Log: {{ $sesi->nama_file_asli }}
                                                    </a>
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700">
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $sesi->statusBadgeClasses() }}">
                                                {{ $sesi->statusLabel() }}
                                            </span>

                                            @if ($sesi->catatan_verifikasi)
                                                <div class="mt-1 text-xs text-gray-600">
                                                    Catatan: {{ $sesi->catatan_verifikasi }}
                                                </div>
                                            @endif

                                            @if ($sesi->status === \App\Models\SesiLab::STATUS_PENDING)
                                                <form
                                                    method="POST"
                                                    action="{{ route('dosen.sesi-lab.verify', $sesi) }}"
                                                    class="mt-3 space-y-2"
                                                >
                                                    @csrf
                                                    @method('PATCH')
                                                    <select
                                                        name="keputusan"
                                                        class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                    >
                                                        <option value="{{ \App\Models\SesiLab::STATUS_VERIFIED }}">Terverifikasi</option>
                                                        <option value="{{ \App\Models\SesiLab::STATUS_REJECTED }}">Tolak</option>
                                                    </select>
                                                    <textarea
                                                        name="catatan_verifikasi"
                                                        rows="2"
                                                        maxlength="2000"
                                                        placeholder="Catatan verifikasi (wajib diisi jika menolak)"
                                                        class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                    ></textarea>
                                                    <x-primary-button>
                                                        Simpan Verifikasi
                                                    </x-primary-button>
                                                </form>
                                            @endif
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

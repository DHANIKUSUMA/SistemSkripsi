<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Bimbingan, Verifikasi Draf & ACC Tahap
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
                        Pengajuan ACC Seminar Proposal & Sidang
                    </h3>
                    <p class="mt-1 text-sm text-gray-600">
                        Persetujuan tahap memerlukan fase skripsi yang sesuai dan draf yang sudah diverifikasi/ACC.
                    </p>
                </div>

                @if ($pengajuanTahap->isEmpty())
                    <p class="px-6 pb-6 text-sm text-gray-600">
                        Belum ada pengajuan persetujuan seminar proposal atau sidang dari mahasiswa bimbingan Anda.
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Mahasiswa</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Tahap & Draf</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Status / Keputusan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach ($pengajuanTahap as $item)
                                    <tr>
                                        <td class="px-6 py-4 align-top text-sm text-gray-600 whitespace-nowrap">
                                            {{ $item->tanggal_pengajuan?->format('d/m/Y H:i') ?? '-' }}
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-900">
                                            <div class="font-medium">{{ $item->mahasiswa->user->name }}</div>
                                            <div class="text-xs text-gray-500">{{ $item->mahasiswa->nim }}</div>
                                            <div class="text-xs text-gray-500">
                                                Fase saat ini: {{ $item->mahasiswa->tahapSkripsiLabel() }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700">
                                            <div class="font-medium text-gray-900">{{ $item->tahapLabel() }}</div>
                                            @if ($item->drafRevisi)
                                                <div class="mt-1">
                                                    <a
                                                        href="{{ route('draf-revisi.download', $item->drafRevisi) }}"
                                                        class="text-xs text-indigo-600 hover:underline"
                                                    >
                                                        v{{ $item->drafRevisi->versi }} · {{ $item->drafRevisi->nama_file_asli }} ({{ $item->drafRevisi->statusLabel() }})
                                                    </a>
                                                </div>
                                            @endif
                                            @if ($item->catatan_mahasiswa)
                                                <div class="mt-1 text-xs text-gray-600">{{ $item->catatan_mahasiswa }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700">
                                            <div class="font-semibold">{{ $item->statusLabel() }}</div>
                                            @if ($item->diputuskanOleh)
                                                <div class="text-xs text-gray-500">
                                                    Oleh: {{ $item->diputuskanOleh->user->name }} ({{ $item->tanggal_keputusan?->format('d/m/Y H:i') ?? '-' }})
                                                </div>
                                            @endif
                                            @if ($item->catatan_dosen)
                                                <div class="mt-1 text-xs text-red-700">
                                                    Catatan: {{ $item->catatan_dosen }}
                                                </div>
                                            @endif

                                            @if ($item->status === \App\Models\PengajuanTahapSkripsi::STATUS_PENDING)
                                                <div class="mt-3 flex flex-col gap-3">
                                                    <form
                                                        method="POST"
                                                        action="{{ route('dosen.pengajuan-tahap.approve', $item) }}"
                                                    >
                                                        @csrf
                                                        @method('PATCH')
                                                        <x-primary-button>
                                                            Setujui (ACC)
                                                        </x-primary-button>
                                                    </form>

                                                    <form
                                                        method="POST"
                                                        action="{{ route('dosen.pengajuan-tahap.reject', $item) }}"
                                                        class="space-y-2"
                                                    >
                                                        @csrf
                                                        @method('PATCH')
                                                        <textarea
                                                            name="catatan_dosen"
                                                            rows="2"
                                                            maxlength="2000"
                                                            required
                                                            placeholder="Alasan penolakan / revisi"
                                                            class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                        ></textarea>
                                                        <x-danger-button>
                                                            Tolak / Revisi
                                                        </x-danger-button>
                                                    </form>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="overflow-hidden rounded-lg bg-white shadow-sm">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">
                        Daftar Unggahan Draf Revisi
                    </h3>
                </div>

                @if ($riwayatDraf->isEmpty())
                    <p class="px-6 pb-6 text-sm text-gray-600">
                        Belum ada draf revisi yang diunggah oleh mahasiswa bimbingan Anda.
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Tanggal Unggah</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Mahasiswa</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Versi & File</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Verifikasi Draf</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach ($riwayatDraf as $draf)
                                    <tr>
                                        <td class="px-6 py-4 align-top text-sm text-gray-600 whitespace-nowrap">
                                            {{ $draf->tanggal_unggah?->format('d/m/Y H:i') ?? '-' }}
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-900">
                                            <div class="font-medium">{{ $draf->mahasiswa->user->name }}</div>
                                            <div class="text-xs text-gray-500">{{ $draf->mahasiswa->nim }}</div>
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700">
                                            <div class="font-semibold text-gray-900">
                                                v{{ $draf->versi }} · {{ $draf->nama_file_asli }}
                                            </div>
                                            <div class="text-xs text-gray-500">{{ $draf->formattedSize() }}</div>
                                            @if ($draf->catatan)
                                                <div class="mt-1 text-xs text-gray-600">{{ $draf->catatan }}</div>
                                            @endif
                                            <div class="mt-2">
                                                <a
                                                    href="{{ route('draf-revisi.download', $draf) }}"
                                                    class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                                                >
                                                    Unduh Draf
                                                </a>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700">
                                            <div class="font-semibold">{{ $draf->statusLabel() }}</div>
                                            @if ($draf->verifikator)
                                                <div class="text-xs text-gray-500">
                                                    Oleh: {{ $draf->verifikator->user->name }} ({{ $draf->tanggal_verifikasi?->format('d/m/Y H:i') ?? '-' }})
                                                </div>
                                            @endif
                                            @if ($draf->catatan_revisi)
                                                <div class="mt-1 text-xs text-gray-600">
                                                    Catatan revisi: {{ $draf->catatan_revisi }}
                                                </div>
                                            @endif

                                            @if ($draf->status === \App\Models\DrafRevisi::STATUS_SUBMITTED)
                                                <form
                                                    method="POST"
                                                    action="{{ route('dosen.draf-revisi.verify', $draf) }}"
                                                    class="mt-3 space-y-2"
                                                >
                                                    @csrf
                                                    @method('PATCH')
                                                    <select
                                                        name="keputusan"
                                                        class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                                    >
                                                        <option value="{{ \App\Models\DrafRevisi::STATUS_APPROVED }}">Disetujui / ACC</option>
                                                        <option value="{{ \App\Models\DrafRevisi::STATUS_NEEDS_REVISION }}">Perlu Revisi</option>
                                                    </select>
                                                    <textarea
                                                        name="catatan_revisi"
                                                        rows="2"
                                                        maxlength="2000"
                                                        placeholder="Catatan revisi (wajib diisi jika perlu revisi)"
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

            <section class="overflow-hidden rounded-lg bg-white shadow-sm">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">
                        Catatan Bimbingan Mahasiswa Bimbingan
                    </h3>
                </div>

                @if ($riwayatBimbingan->isEmpty())
                    <p class="px-6 pb-6 text-sm text-gray-600">
                        Belum ada catatan bimbingan yang ditujukan kepada Anda.
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Mahasiswa</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Peran</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Topik & Keterangan</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">File Draf</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach ($riwayatBimbingan as $item)
                                    <tr>
                                        <td class="px-6 py-4 text-sm text-gray-900 whitespace-nowrap">
                                            {{ $item->tanggal_bimbingan?->format('d/m/Y') ?? '-' }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            <div class="font-medium">{{ $item->mahasiswa->user->name }}</div>
                                            <div class="text-xs text-gray-500">{{ $item->mahasiswa->nim }}</div>
                                            <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-xs font-semibold {{ $item->mahasiswa->statusKeaktifanBadgeClasses() }}">
                                                {{ $item->mahasiswa->statusKeaktifanLabel() }} ({{ $item->mahasiswa->hari_inaktif }} hari)
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700">
                                            {{ $item->pembimbingSkripsi?->posisiLabel() ?? 'Pembimbing' }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700">
                                            <div class="font-medium text-gray-900">{{ $item->topik }}</div>
                                            <div class="mt-1 text-gray-600">{{ $item->keterangan }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            @forelse ($item->drafRevisi as $draf)
                                                <div class="mb-1">
                                                    <a
                                                        href="{{ route('draf-revisi.download', $draf) }}"
                                                        class="text-indigo-600 hover:underline"
                                                    >
                                                        v{{ $draf->versi }} · {{ $draf->nama_file_asli }}
                                                    </a>
                                                </div>
                                            @empty
                                                <span class="text-gray-400">Tidak ada file</span>
                                            @endforelse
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

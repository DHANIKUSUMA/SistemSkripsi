<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Bimbingan Rutin & Draf Revisi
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

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">
                            Dosen Pembimbing Ditetapkan
                        </h3>
                        <p class="mt-1 text-sm text-gray-600">
                            Fase skripsi saat ini:
                            <strong>{{ $mahasiswa->tahapSkripsiLabel() }}</strong>
                            · Aktivitas bimbingan terakhir:
                            <strong>{{ $mahasiswa->aktivitas_terakhir_at?->format('d/m/Y H:i') ?? 'Belum ada aktivitas' }}</strong>
                        </p>
                    </div>
                </div>

                @if ($pembimbingList->isEmpty())
                    <div class="mt-4 rounded-md bg-amber-50 p-4 text-sm text-amber-800">
                        <p>
                            Anda belum memiliki penetapan dosen pembimbing. Catatan bimbingan dan unggahan draf baru dapat dilakukan setelah dosen pembimbing disetujui.
                        </p>
                        <a
                            href="{{ route('mahasiswa.pengajuan-pembimbing.index') }}"
                            class="mt-3 inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700"
                        >
                            Ajukan Dosen Pembimbing
                        </a>
                    </div>
                @else
                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @foreach ($pembimbingList as $pembimbing)
                            <div class="rounded-md border border-gray-200 p-4">
                                <div class="text-xs font-semibold uppercase text-gray-500">
                                    {{ $pembimbing->posisiLabel() }}
                                </div>
                                <div class="mt-1 font-medium text-gray-900">
                                    {{ $pembimbing->dosen->user->name }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    NIDN: {{ $pembimbing->dosen->nidn ?: '-' }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            @if ($pembimbingList->isNotEmpty())
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <section class="rounded-lg bg-white p-6 shadow-sm">
                        <h3 class="text-lg font-semibold text-gray-900">
                            Catat Bimbingan Rutin
                        </h3>
                        <p class="mt-1 text-sm text-gray-600">
                            Pilih Pembimbing 1 atau Pembimbing 2, isi pokok bahasan, keterangan, dan lampirkan file bimbingan bila ada.
                        </p>

                        <form
                            method="POST"
                            action="{{ route('mahasiswa.bimbingan.store') }}"
                            enctype="multipart/form-data"
                            class="mt-4 space-y-4"
                        >
                            @csrf

                            <div>
                                <x-input-label for="pembimbing_skripsi_id" value="Pembimbing Tujuan" />
                                <select
                                    id="pembimbing_skripsi_id"
                                    name="pembimbing_skripsi_id"
                                    class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    required
                                >
                                    <option value="">Pilih Pembimbing</option>
                                    @foreach ($pembimbingList as $pembimbing)
                                        <option
                                            value="{{ $pembimbing->id }}"
                                            @selected((string) old('pembimbing_skripsi_id') === (string) $pembimbing->id)
                                        >
                                            {{ $pembimbing->posisiLabel() }} - {{ $pembimbing->dosen->user->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('pembimbing_skripsi_id')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="tanggal_bimbingan" value="Tanggal Bimbingan" />
                                <x-text-input
                                    id="tanggal_bimbingan"
                                    name="tanggal_bimbingan"
                                    type="date"
                                    class="mt-1 block w-full"
                                    :value="old('tanggal_bimbingan', now()->toDateString())"
                                    required
                                />
                                <x-input-error :messages="$errors->get('tanggal_bimbingan')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="topik" value="Pokok / Topik Bimbingan" />
                                <x-text-input
                                    id="topik"
                                    name="topik"
                                    type="text"
                                    class="mt-1 block w-full"
                                    :value="old('topik')"
                                    maxlength="255"
                                    required
                                />
                                <x-input-error :messages="$errors->get('topik')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="keterangan" value="Ringkasan / Keterangan / Pesan" />
                                <textarea
                                    id="keterangan"
                                    name="keterangan"
                                    rows="4"
                                    maxlength="2000"
                                    required
                                    class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >{{ old('keterangan') }}</textarea>
                                <x-input-error :messages="$errors->get('keterangan')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="file_draf_bimbingan" value="File Draf Bimbingan (Opsional, PDF/DOC/DOCX maks. 10 MB)" />
                                <input
                                    id="file_draf_bimbingan"
                                    name="file_draf"
                                    type="file"
                                    accept=".pdf,.doc,.docx"
                                    class="mt-1 block w-full text-sm text-gray-700"
                                >
                                <x-input-error :messages="$errors->get('file_draf')" class="mt-2" />
                            </div>

                            <x-primary-button>
                                Simpan Catatan Bimbingan
                            </x-primary-button>
                        </form>
                    </section>

                    <section class="rounded-lg bg-white p-6 shadow-sm">
                        <h3 class="text-lg font-semibold text-gray-900">
                            Unggah Draf Revisi Baru
                        </h3>
                        <p class="mt-1 text-sm text-gray-600">
                            Setiap unggahan tercatat sebagai versi baru di penyimpanan privat tanpa menimpa versi sebelumnya.
                        </p>

                        <form
                            method="POST"
                            action="{{ route('mahasiswa.bimbingan.draf.store') }}"
                            enctype="multipart/form-data"
                            class="mt-4 space-y-4"
                        >
                            @csrf

                            <div>
                                <x-input-label for="draf_pembimbing_skripsi_id" value="Pembimbing Tujuan" />
                                <select
                                    id="draf_pembimbing_skripsi_id"
                                    name="pembimbing_skripsi_id"
                                    class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    required
                                >
                                    <option value="">Pilih Pembimbing</option>
                                    @foreach ($pembimbingList as $pembimbing)
                                        <option value="{{ $pembimbing->id }}">
                                            {{ $pembimbing->posisiLabel() }} - {{ $pembimbing->dosen->user->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            @if ($riwayatBimbingan->isNotEmpty())
                                <div>
                                    <x-input-label for="bimbingan_id" value="Tautkan ke Catatan Bimbingan (Opsional)" />
                                    <select
                                        id="bimbingan_id"
                                        name="bimbingan_id"
                                        class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        <option value="">Tanpa tautan catatan tertentu</option>
                                        @foreach ($riwayatBimbingan as $catatan)
                                            <option value="{{ $catatan->id }}">
                                                {{ $catatan->tanggal_bimbingan?->format('d/m/Y') }} - {{ $catatan->topik }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            <div>
                                <x-input-label for="file_draf_revisi" value="File Draf Revisi (PDF/DOC/DOCX maks. 10 MB)" />
                                <input
                                    id="file_draf_revisi"
                                    name="file_draf"
                                    type="file"
                                    accept=".pdf,.doc,.docx"
                                    required
                                    class="mt-1 block w-full text-sm text-gray-700"
                                >
                            </div>

                            <div>
                                <x-input-label for="catatan" value="Catatan Revisi (Opsional)" />
                                <textarea
                                    id="catatan"
                                    name="catatan"
                                    rows="3"
                                    maxlength="1000"
                                    class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >{{ old('catatan') }}</textarea>
                            </div>

                            <x-primary-button>
                                Unggah Draf Revisi
                            </x-primary-button>
                        </form>
                    </section>
                </div>
            @endif

            <section class="overflow-hidden rounded-lg bg-white shadow-sm">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">
                        Riwayat Catatan Bimbingan
                    </h3>
                </div>

                @if ($riwayatBimbingan->isEmpty())
                    <p class="px-6 pb-6 text-sm text-gray-600">
                        Belum ada catatan bimbingan yang tersimpan.
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Pembimbing</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Topik & Keterangan</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Lampiran Draf</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach ($riwayatBimbingan as $item)
                                    <tr>
                                        <td class="px-6 py-4 text-sm text-gray-900 whitespace-nowrap">
                                            {{ $item->tanggal_bimbingan?->format('d/m/Y') ?? '-' }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700">
                                            <div class="font-medium">{{ $item->pembimbingSkripsi?->posisiLabel() ?? 'Pembimbing' }}</div>
                                            <div class="text-gray-500">{{ $item->dosen->user->name }}</div>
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

            <section class="overflow-hidden rounded-lg bg-white shadow-sm">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">
                        Riwayat Versi Draf Revisi
                    </h3>
                </div>

                @if ($riwayatDraf->isEmpty())
                    <p class="px-6 pb-6 text-sm text-gray-600">
                        Belum ada draf revisi yang diunggah.
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Versi</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Tanggal Unggah</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Pembimbing</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">File & Catatan</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Status & Catatan Revisi</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Unduh</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach ($riwayatDraf as $draf)
                                    <tr>
                                        <td class="px-6 py-4 text-sm font-semibold text-gray-900">
                                            v{{ $draf->versi }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600 whitespace-nowrap">
                                            {{ $draf->tanggal_unggah?->format('d/m/Y H:i') ?? '-' }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700">
                                            <div>{{ $draf->pembimbingSkripsi?->posisiLabel() ?? 'Pembimbing' }}</div>
                                            <div class="text-gray-500">{{ $draf->dosen->user->name }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700">
                                            <div class="font-medium">{{ $draf->nama_file_asli }}</div>
                                            <div class="text-xs text-gray-500">{{ $draf->formattedSize() }}</div>
                                            @if ($draf->catatan)
                                                <div class="mt-1 text-xs text-gray-600">{{ $draf->catatan }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700">
                                            <div class="font-semibold">{{ $draf->statusLabel() }}</div>
                                            @if ($draf->verifikator)
                                                <div class="text-xs text-gray-500">
                                                    {{ $draf->verifikator->user->name }} · {{ $draf->tanggal_verifikasi?->format('d/m/Y H:i') ?? '-' }}
                                                </div>
                                            @endif
                                            @if ($draf->catatan_revisi)
                                                <div class="mt-1 text-xs text-gray-600">{{ $draf->catatan_revisi }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            <a
                                                href="{{ route('draf-revisi.download', $draf) }}"
                                                class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                                            >
                                                Unduh
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            @if ($pembimbingList->isNotEmpty())
                <section class="rounded-lg bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900">
                        Pengajuan ACC Seminar Proposal / Sidang Skripsi
                    </h3>

                    @php
                        $currentPhase = $mahasiswa->tahap_skripsi ?: \App\Models\Mahasiswa::TAHAP_BIMBINGAN;
                        $nextTahap = match ($currentPhase) {
                            \App\Models\Mahasiswa::TAHAP_BIMBINGAN => \App\Models\PengajuanTahapSkripsi::TAHAP_SEMINAR_PROPOSAL,
                            \App\Models\Mahasiswa::TAHAP_ACC_SEMINAR_PROPOSAL => \App\Models\PengajuanTahapSkripsi::TAHAP_SIDANG,
                            default => null,
                        };
                    @endphp

                    @if ($nextTahap === null)
                        <p class="mt-2 text-sm text-green-700">
                            Anda telah memperoleh ACC Sidang Skripsi.
                        </p>
                    @elseif ($drafApprovedList->isEmpty())
                        <p class="mt-2 text-sm text-amber-700">
                            Minimal satu draf revisi harus diverifikasi/ACC oleh dosen pembimbing sebelum Anda dapat mengajukan persetujuan {{ $nextTahap === \App\Models\PengajuanTahapSkripsi::TAHAP_SEMINAR_PROPOSAL ? 'Seminar Proposal' : 'Sidang Skripsi' }}.
                        </p>
                    @else
                        <form method="POST" action="{{ route('mahasiswa.pengajuan-tahap.store') }}" class="mt-4 space-y-4">
                            @csrf
                            <input type="hidden" name="tahap" value="{{ $nextTahap }}">

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <x-input-label for="tahap_pembimbing_skripsi_id" value="Dosen Pembimbing Tujuan" />
                                    <select
                                        id="tahap_pembimbing_skripsi_id"
                                        name="pembimbing_skripsi_id"
                                        class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        required
                                    >
                                        @foreach ($pembimbingList as $pembimbing)
                                            <option value="{{ $pembimbing->id }}">
                                                {{ $pembimbing->posisiLabel() }} - {{ $pembimbing->dosen->user->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <x-input-label for="draf_revisi_id" value="Referensi Draf yang Sudah ACC" />
                                    <select
                                        id="draf_revisi_id"
                                        name="draf_revisi_id"
                                        class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        @foreach ($drafApprovedList as $approvedDraft)
                                            <option value="{{ $approvedDraft->id }}">
                                                v{{ $approvedDraft->versi }} - {{ $approvedDraft->nama_file_asli }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div>
                                <x-input-label for="tahap_catatan_mahasiswa" value="Catatan Pengajuan (Opsional)" />
                                <textarea
                                    id="tahap_catatan_mahasiswa"
                                    name="catatan_mahasiswa"
                                    rows="2"
                                    maxlength="1000"
                                    class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                ></textarea>
                            </div>

                            <x-primary-button>
                                Ajukan ACC {{ $nextTahap === \App\Models\PengajuanTahapSkripsi::TAHAP_SEMINAR_PROPOSAL ? 'Seminar Proposal' : 'Sidang Skripsi' }}
                            </x-primary-button>
                        </form>
                    @endif

                    @if ($pengajuanTahapList->isNotEmpty())
                        <div class="mt-6 overflow-x-auto border-t border-gray-200 pt-4">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Tanggal</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Tahap</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Pembimbing</th>
                                        <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Status & Catatan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    @foreach ($pengajuanTahapList as $pengajuan)
                                        <tr>
                                            <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">
                                                {{ $pengajuan->tanggal_pengajuan?->format('d/m/Y H:i') ?? '-' }}
                                            </td>
                                            <td class="px-4 py-3 text-sm font-medium text-gray-900">
                                                {{ $pengajuan->tahapLabel() }}
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-700">
                                                {{ $pengajuan->pembimbingSkripsi?->posisiLabel() ?? 'Pembimbing' }} - {{ $pengajuan->dosen->user->name }}
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-700">
                                                <div class="font-semibold">{{ $pengajuan->statusLabel() }}</div>
                                                @if ($pengajuan->diputuskanOleh)
                                                    <div class="text-xs text-gray-500">
                                                        Oleh: {{ $pengajuan->diputuskanOleh->user->name }} ({{ $pengajuan->tanggal_keputusan?->format('d/m/Y H:i') ?? '-' }})
                                                    </div>
                                                @endif
                                                @if ($pengajuan->catatan_dosen)
                                                    <div class="mt-1 text-xs text-red-700">{{ $pengajuan->catatan_dosen }}</div>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @endif
        </div>
    </div>
</x-app-layout>

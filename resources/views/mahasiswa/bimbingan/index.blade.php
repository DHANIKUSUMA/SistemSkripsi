<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Bimbingan Rutin &amp; Draf Revisi</h1>
            <p class="mt-1 text-sm text-muted">Catat bimbingan rutin, unggah draf revisi, dan pantau riwayat skripsi Anda.</p>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if (session('success'))
            <x-ui.alert tone="success">{{ session('success') }}</x-ui.alert>
        @endif

        @if ($errors->any())
            <x-ui.alert tone="danger">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </x-ui.alert>
        @endif

        <x-ui.card title="Dosen Pembimbing Ditetapkan" icon="users">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-sm text-muted">
                        Fase skripsi saat ini:
                        <strong class="font-semibold text-ink">{{ $mahasiswa->tahapSkripsiLabel() }}</strong>
                        Aktivitas bimbingan terakhir:
                        <strong class="font-semibold text-ink">{{ $mahasiswa->aktivitas_terakhir_at?->format('d/m/Y H:i') ?? 'Belum ada aktivitas' }}</strong>
                    </p>
                </div>
            </div>

            @if ($pembimbingList->isEmpty())
                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    <p>
                        Anda belum memiliki penetapan dosen pembimbing. Catatan bimbingan dan unggahan draf baru dapat dilakukan setelah dosen pembimbing disetujui.
                    </p>
                    <a href="{{ route('mahasiswa.pengajuan-pembimbing.index') }}" class="mt-3 inline-flex items-center gap-2 rounded-xl bg-accent-500 px-4 py-2.5 text-sm font-semibold text-navy-900 transition hover:bg-accent-400">
                        <x-icon name="user-plus" class="h-4 w-4" />
                        Ajukan Dosen Pembimbing
                    </a>
                </div>
            @else
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ($pembimbingList as $pembimbing)
                        <div class="rounded-xl border border-line bg-canvas p-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">{{ $pembimbing->posisiLabel() }}</p>
                            <p class="mt-2 text-sm font-semibold text-ink">{{ $pembimbing->dosen->user->name }}</p>
                            <p class="mt-0.5 text-xs text-muted">NIDN: {{ $pembimbing->dosen->nidn ?: '-' }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>

        @if ($pembimbingList->isNotEmpty())
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <x-ui.card title="Catat Bimbingan Rutin" icon="book-open">
                    <p class="text-sm text-muted">
                        Pilih Pembimbing 1 atau Pembimbing 2, isi pokok bahasan, keterangan, dan lampirkan file bimbingan bila ada.
                    </p>

                    <form method="POST" action="{{ route('mahasiswa.bimbingan.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                        @csrf

                        <div>
                            <x-input-label for="pembimbing_skripsi_id" value="Pembimbing Tujuan" />
                            <select id="pembimbing_skripsi_id" name="pembimbing_skripsi_id" class="sisri-select" required>
                                <option value="">Pilih Pembimbing</option>
                                @foreach ($pembimbingList as $pembimbing)
                                    <option value="{{ $pembimbing->id }}" @selected((string) old('pembimbing_skripsi_id') === (string) $pembimbing->id)>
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
                                :value="old('topik')"
                                maxlength="255"
                            />
                            <x-input-error :messages="$errors->get('topik')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="keterangan" value="Ringkasan / Keterangan / Pesan" />
                            <textarea id="keterangan" name="keterangan" rows="4" maxlength="2000" required class="sisri-textarea">{{ old('keterangan') }}</textarea>
                            <x-input-error :messages="$errors->get('keterangan')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="file_draf_bimbingan" value="File Draf Bimbingan (Opsional, PDF/DOC/DOCX maks. 10 MB)" />
                            <input
                                id="file_draf_bimbingan"
                                name="file_draf"
                                type="file"
                                accept=".pdf,.doc,.docx"
                                class="sisri-input"
                            />
                            <x-input-error :messages="$errors->get('file_draf')" class="mt-2" />
                        </div>

                        <x-primary-button>
                            Simpan Catatan Bimbingan
                        </x-primary-button>
                    </form>
                </x-ui.card>

                <x-ui.card title="Unggah Draf Revisi Baru" icon="upload">
                    <p class="text-sm text-muted">
                        Setiap unggahan tercatat sebagai versi baru di penyimpanan privat tanpa menimpa versi sebelumnya.
                    </p>

                    <form method="POST" action="{{ route('mahasiswa.bimbingan.draf.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                        @csrf

                        <div>
                            <x-input-label for="draf_pembimbing_skripsi_id" value="Pembimbing Tujuan" />
                            <select id="draf_pembimbing_skripsi_id" name="pembimbing_skripsi_id" class="sisri-select" required>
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
                                <select id="bimbingan_id" name="bimbingan_id" class="sisri-select">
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
                                class="sisri-input"
                            />
                        </div>

                        <div>
                            <x-input-label for="catatan" value="Catatan Revisi (Opsional)" />
                            <textarea id="catatan" name="catatan" rows="3" maxlength="1000" class="sisri-textarea">{{ old('catatan') }}</textarea>
                        </div>

                        <x-primary-button>
                            Unggah Draf Revisi
                        </x-primary-button>
                    </form>
                </x-ui.card>
            </div>
        @endif

        <x-ui.card title="Riwayat Catatan Bimbingan" icon="clipboard-list">
            @if ($riwayatBimbingan->isEmpty())
                <p class="text-sm text-muted">Belum ada catatan bimbingan yang tersimpan.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="sisri-table min-w-[42rem]">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Pembimbing</th>
                                <th>Topik &amp; Keterangan</th>
                                <th>Lampiran Draf</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($riwayatBimbingan as $item)
                                <tr>
                                    <td class="whitespace-nowrap">{{ $item->tanggal_bimbingan?->format('d/m/Y') ?? '-' }}</td>
                                    <td>
                                        <div class="font-semibold text-ink">{{ $item->pembimbingSkripsi?->posisiLabel() ?? 'Pembimbing' }}</div>
                                        <div class="text-sm text-muted">{{ $item->dosen->user->name }}</div>
                                    </td>
                                    <td>
                                        <div class="font-semibold text-ink">{{ $item->topik }}</div>
                                        <div class="mt-1 text-sm text-muted">{{ $item->keterangan }}</div>
                                    </td>
                                    <td>
                                        @forelse ($item->drafRevisi as $draf)
                                            <div class="mb-1">
                                                <a href="{{ route('draf-revisi.download', $draf) }}" class="text-sm font-medium text-brand-600 transition hover:text-brand-700">
                                                    v{{ $draf->versi }} {{ $draf->nama_file_asli }}
                                                </a>
                                            </div>
                                        @empty
                                            <span class="text-sm text-muted">Tidak ada file</span>
                                        @endforelse
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card title="Riwayat Versi Draf Revisi" icon="history">
            @if ($riwayatDraf->isEmpty())
                <p class="text-sm text-muted">Belum ada draf revisi yang diunggah.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="sisri-table min-w-[42rem]">
                        <thead>
                            <tr>
                                <th>Versi</th>
                                <th>Tanggal Unggah</th>
                                <th>Pembimbing</th>
                                <th>File &amp; Catatan</th>
                                <th>Status &amp; Catatan Revisi</th>
                                <th>Unduh</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($riwayatDraf as $draf)
                                <tr>
                                    <td class="font-semibold text-ink">v{{ $draf->versi }}</td>
                                    <td class="whitespace-nowrap text-muted">{{ $draf->tanggal_unggah?->format('d/m/Y H:i') ?? '-' }}</td>
                                    <td>
                                        <div>{{ $draf->pembimbingSkripsi?->posisiLabel() ?? 'Pembimbing' }}</div>
                                        <div class="text-sm text-muted">{{ $draf->dosen->user->name }}</div>
                                    </td>
                                    <td>
                                        <div class="font-semibold text-ink">{{ $draf->nama_file_asli }}</div>
                                        <div class="text-xs text-muted">{{ $draf->formattedSize() }}</div>
                                        @if ($draf->catatan)
                                            <div class="mt-1 text-xs text-muted">{{ $draf->catatan }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="font-semibold text-ink">{{ $draf->statusLabel() }}</div>
                                        @if ($draf->verifikator)
                                            <div class="text-xs text-muted">
                                                {{ $draf->verifikator->user->name }} {{ $draf->tanggal_verifikasi?->format('d/m/Y H:i') ?? '-' }}
                                            </div>
                                        @endif
                                        @if ($draf->catatan_revisi)
                                            <div class="mt-1 text-xs text-muted">{{ $draf->catatan_revisi }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('draf-revisi.download', $draf) }}" class="inline-flex items-center rounded-xl border border-line bg-white px-4 py-2 text-xs font-semibold text-ink shadow-sm transition hover:bg-canvas">
                                            Unduh
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        @if ($pembimbingList->isNotEmpty())
            <x-ui.card title="Pengajuan ACC Seminar Proposal / Sidang Skripsi" icon="award">
                @php
                    $currentPhase = $mahasiswa->tahap_skripsi ?: \App\Models\Mahasiswa::TAHAP_BIMBINGAN;
                    $nextTahap = match ($currentPhase) {
                        \App\Models\Mahasiswa::TAHAP_BIMBINGAN => \App\Models\PengajuanTahapSkripsi::TAHAP_SEMINAR_PROPOSAL,
                        \App\Models\Mahasiswa::TAHAP_ACC_SEMINAR_PROPOSAL => \App\Models\PengajuanTahapSkripsi::TAHAP_SIDANG,
                        default => null,
                    };
                @endphp

                @if ($nextTahap === null)
                    <p class="text-sm text-emerald-700">
                        Anda telah memperoleh ACC Sidang Skripsi.
                    </p>
                @elseif ($drafApprovedList->isEmpty())
                    <p class="text-sm text-amber-700">
                        Minimal satu draf revisi harus diverifikasi/ACC oleh dosen pembimbing sebelum Anda dapat mengajukan persetujuan {{ $nextTahap === \App\Models\PengajuanTahapSkripsi::TAHAP_SEMINAR_PROPOSAL ? 'Seminar Proposal' : 'Sidang Skripsi' }}.
                    </p>
                @else
                    <form method="POST" action="{{ route('mahasiswa.pengajuan-tahap.store') }}" class="mt-4 space-y-4">
                        @csrf
                        <input type="hidden" name="tahap" value="{{ $nextTahap }}">

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <x-input-label for="tahap_pembimbing_skripsi_id" value="Dosen Pembimbing Tujuan" />
                                <select id="tahap_pembimbing_skripsi_id" name="pembimbing_skripsi_id" class="sisri-select" required>
                                    @foreach ($pembimbingList as $pembimbing)
                                        <option value="{{ $pembimbing->id }}">
                                            {{ $pembimbing->posisiLabel() }} - {{ $pembimbing->dosen->user->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <x-input-label for="draf_revisi_id" value="Referensi Draf yang Sudah ACC" />
                                <select id="draf_revisi_id" name="draf_revisi_id" class="sisri-select">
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
                            <textarea id="tahap_catatan_mahasiswa" name="catatan_mahasiswa" rows="2" maxlength="1000" class="sisri-textarea"></textarea>
                        </div>

                        <x-primary-button>
                            Ajukan ACC {{ $nextTahap === \App\Models\PengajuanTahapSkripsi::TAHAP_SEMINAR_PROPOSAL ? 'Seminar Proposal' : 'Sidang Skripsi' }}
                        </x-primary-button>
                    </form>
                @endif

                @if ($pengajuanTahapList->isNotEmpty())
                    <div class="mt-6 overflow-x-auto border-t border-line pt-4">
                        <table class="sisri-table min-w-[42rem]">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Tahap</th>
                                    <th>Pembimbing</th>
                                    <th>Status &amp; Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pengajuanTahapList as $pengajuan)
                                    <tr>
                                        <td class="whitespace-nowrap text-muted">{{ $pengajuan->tanggal_pengajuan?->format('d/m/Y H:i') ?? '-' }}</td>
                                        <td class="font-semibold text-ink">{{ $pengajuan->tahapLabel() }}</td>
                                        <td>
                                            {{ $pengajuan->pembimbingSkripsi?->posisiLabel() ?? 'Pembimbing' }} - {{ $pengajuan->dosen->user->name }}
                                        </td>
                                        <td>
                                            <div class="font-semibold text-ink">{{ $pengajuan->statusLabel() }}</div>
                                            @if ($pengajuan->diputuskanOleh)
                                                <div class="text-xs text-muted">
                                                    Oleh: {{ $pengajuan->diputuskanOleh->user->name }} ({{ $pengajuan->tanggal_keputusan?->format('d/m/Y H:i') ?? '-' }})
                                                </div>
                                            @endif
                                            @if ($pengajuan->catatan_dosen)
                                                <div class="mt-1 text-xs text-red-600">{{ $pengajuan->catatan_dosen }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        @endif
    </div>
</x-app-layout>
<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Bimbingan, Verifikasi Draf &amp; ACC Tahap</h1>
            <p class="mt-1 text-sm text-muted">Kelola verifikasi draf, persetujuan tahap skripsi, dan catatan bimbingan mahasiswa Anda.</p>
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

        <x-ui.card title="Pengajuan ACC Seminar Proposal" icon="award">
            @if ($pengajuanTahap->isEmpty())
                <p class="text-sm text-muted">Belum ada pengajuan persetujuan seminar proposal atau sidang dari mahasiswa bimbingan Anda.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="sisri-table min-w-[42rem]">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Mahasiswa</th>
                                <th>Tahap &amp; Draf</th>
                                <th>Status / Keputusan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pengajuanTahap as $item)
                                <tr>
                                    <td class="whitespace-nowrap text-muted">{{ $item->tanggal_pengajuan?->format('d/m/Y H:i') ?? '-' }}</td>
                                    <td>
                                        <div class="font-semibold text-ink">{{ $item->mahasiswa->user->name }}</div>
                                        <div class="text-sm text-muted">{{ $item->mahasiswa->nim }}</div>
                                        <div class="text-sm text-muted">
                                            Fase saat ini: {{ $item->mahasiswa->tahapSkripsiLabel() }}
                                        </div>
                                    </td>
                                    <td>
                                        <div class="font-semibold text-ink">{{ $item->tahapLabel() }}</div>
                                        @if ($item->drafRevisi)
                                            <div class="mt-1">
                                                <a href="{{ route('draf-revisi.download', $item->drafRevisi) }}" class="text-sm font-medium text-brand-600 transition hover:text-brand-700">
                                                    v{{ $item->drafRevisi->versi }} {{ $item->drafRevisi->nama_file_asli }} ({{ $item->drafRevisi->statusLabel() }})
                                                </a>
                                            </div>
                                        @endif
                                        @if ($item->catatan_mahasiswa)
                                            <div class="mt-1 text-sm text-muted">{{ $item->catatan_mahasiswa }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <x-ui.badge :tone="$item->status === \App\Models\PengajuanTahapSkripsi::STATUS_PENDING ? 'warning' : 'info'">
                                            {{ $item->statusLabel() }}
                                        </x-ui.badge>
                                        @if ($item->diputuskanOleh)
                                            <div class="mt-1 text-sm text-muted">
                                                Oleh: {{ $item->diputuskanOleh->user->name }} ({{ $item->tanggal_keputusan?->format('d/m/Y H:i') ?? '-' }})
                                            </div>
                                        @endif
                                        @if ($item->catatan_dosen)
                                            <div class="mt-1 text-sm font-medium text-red-600">
                                                Catatan: {{ $item->catatan_dosen }}
                                            </div>
                                        @endif

                                        @if ($item->status === \App\Models\PengajuanTahapSkripsi::STATUS_PENDING)
                                            <div class="mt-3 flex flex-col gap-3">
                                                <form method="POST" action="{{ route('dosen.pengajuan-tahap.approve', $item) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <x-primary-button>
                                                        Setujui (ACC)
                                                    </x-primary-button>
                                                </form>

                                                <form method="POST" action="{{ route('dosen.pengajuan-tahap.reject', $item) }}" class="space-y-2">
                                                    @csrf
                                                    @method('PATCH')
                                                    <textarea
                                                        name="catatan_dosen"
                                                        rows="2"
                                                        maxlength="2000"
                                                        required
                                                        placeholder="Alasan penolakan / revisi"
                                                        class="sisri-textarea"
                                                    ></textarea>
                                                    <x-danger-button>
                                                        Tolak / Revisi
                                                    </x-danger-button>
                                                </form>
                                            </div>
                                        @endif
                                    </td>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>

        <x-ui.card title="Daftar Unggahan Draf Revisi" icon="upload">
            @if ($riwayatDraf->isEmpty())
                <p class="text-sm text-muted">Belum ada draf revisi yang diunggah oleh mahasiswa bimbingan Anda.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="sisri-table min-w-[42rem]">
                        <thead>
                            <tr>
                                <th>Tanggal Unggah</th>
                                <th>Mahasiswa</th>
                                <th>Versi &amp; File</th>
                                <th>Verifikasi Draf</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($riwayatDraf as $draf)
                                <tr>
                                    <td class="whitespace-nowrap text-muted">{{ $draf->tanggal_unggah?->format('d/m/Y H:i') ?? '-' }}</td>
                                    <td>
                                        <div class="font-semibold text-ink">{{ $draf->mahasiswa->user->name }}</div>
                                        <div class="text-sm text-muted">{{ $draf->mahasiswa->nim }}</div>
                                    </td>
                                    <td>
                                        <div class="font-semibold text-ink">
                                            v{{ $draf->versi }} {{ $draf->nama_file_asli }}
                                        </div>
                                        <div class="text-sm text-muted">{{ $draf->formattedSize() }}</div>
                                        @if ($draf->catatan)
                                            <div class="mt-1 text-sm text-muted">{{ $draf->catatan }}</div>
                                        @endif
                                        <div class="mt-2">
                                            <a href="{{ route('draf-revisi.download', $draf) }}" class="inline-flex items-center rounded-xl border border-line bg-white px-4 py-2 text-xs font-semibold text-ink shadow-sm transition hover:bg-canvas">
                                                Unduh Draf
                                            </a>
                                        </div>
                                    </td>
                                    <td>
                                        <x-ui.badge :tone="$draf->status === \App\Models\DrafRevisi::STATUS_SUBMITTED ? 'warning' : 'info'">
                                            {{ $draf->statusLabel() }}
                                        </x-ui.badge>
                                        @if ($draf->verifikator)
                                            <div class="mt-1 text-sm text-muted">
                                                Oleh: {{ $draf->verifikator->user->name }} ({{ $draf->tanggal_verifikasi?->format('d/m/Y H:i') ?? '-' }})
                                            </div>
                                        @endif
                                        @if ($draf->catatan_revisi)
                                            <div class="mt-1 text-sm font-medium text-red-600">
                                                Catatan revisi: {{ $draf->catatan_revisi }}
                                            </div>
                                        @endif

                                        @if ($draf->status === \App\Models\DrafRevisi::STATUS_SUBMITTED)
                                            <form method="POST" action="{{ route('dosen.draf-revisi.verify', $draf) }}" class="mt-3 space-y-2">
                                                @csrf
                                                @method('PATCH')
                                                <select name="keputusan" class="sisri-select">
                                                    <option value="{{ \App\Models\DrafRevisi::STATUS_APPROVED }}">Disetujui / ACC</option>
                                                    <option value="{{ \App\Models\DrafRevisi::STATUS_NEEDS_REVISION }}">Perlu Revisi</option>
                                                </select>
                                                <textarea name="catatan_revisi" rows="2" maxlength="2000" placeholder="Catatan revisi (wajib diisi jika perlu revisi)" class="sisri-textarea"></textarea>
                                                <x-primary-button>
                                                    Simpan Verifikasi
                                                </x-primary-button>
                                            </form>
                                        @endif
                                    </td>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card title="Catatan Bimbingan Mahasiswa Bimbingan" icon="book-open">
                @if ($riwayatBimbingan->isEmpty())
                    <p class="text-sm text-muted">Belum ada catatan bimbingan yang ditujukan kepada Anda.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="sisri-table min-w-[42rem]">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Mahasiswa</th>
                                    <th>Peran</th>
                                    <th>Topik &amp; Keterangan</th>
                                    <th>File Draf</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($riwayatBimbingan as $item)
                                    <tr>
                                        <td class="whitespace-nowrap text-muted">{{ $item->tanggal_bimbingan?->format('d/m/Y') ?? '-' }}</td>
                                        <td>
                                            <div class="font-semibold text-ink">{{ $item->mahasiswa->user->name }}</div>
                                            <div class="text-sm text-muted">{{ $item->mahasiswa->nim }}</div>
                                            <span class="mt-1 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->mahasiswa->statusKeaktifanBadgeClasses() }}">
                                                {{ $item->mahasiswa->statusKeaktifanLabel() }} ({{ $item->mahasiswa->hari_inaktif }} hari)
                                            </span>
                                        </td>
                                        <td class="text-sm text-ink">{{ $item->pembimbingSkripsi?->posisiLabel() ?? 'Pembimbing' }}</td>
                                        <td>
                                            <div class="font-semibold text-ink">{{ $item->topik }}</div>
                                            <div class="text-sm text-muted">{{ $item->keterangan }}</div>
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
    </div>
</x-app-layout>
<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Verifikasi Sesi Laboratorium Mahasiswa</h1>
            <p class="mt-1 text-sm text-muted">Pantau sesi laboratorium dan log progres yang diajukan oleh mahasiswa bimbingan Anda.</p>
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

        <x-ui.card title="Daftar Sesi &amp; Log Progres Laboratorium" icon="flask">
            @if ($sesiList->isEmpty())
                <p class="text-sm text-muted">Belum ada sesi laboratorium yang diajukan untuk verifikasi Anda.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="sisri-table min-w-[42rem]">
                        <thead>
                            <tr>
                                <th>Tanggal &amp; Waktu</th>
                                <th>Mahasiswa</th>
                                <th>Log Progres &amp; File</th>
                                <th>Verifikasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sesiList as $sesi)
                                <tr>
                                    <td class="whitespace-nowrap align-top">
                                        <div class="font-semibold text-ink">{{ $sesi->tanggal_sesi?->format('d/m/Y') ?? '-' }}</div>
                                        <div class="text-sm text-muted">
                                            {{ substr((string) $sesi->waktu_mulai, 0, 5) }} - {{ substr((string) $sesi->waktu_selesai, 0, 5) }}
                                        </div>
                                        @if ($sesi->ruang_lab)
                                            <div class="text-sm text-muted">{{ $sesi->ruang_lab }}</div>
                                        @endif
                                    </td>
                                    <td class="align-top">
                                        <div class="font-semibold text-ink">{{ $sesi->mahasiswa->user->name }}</div>
                                        <div class="text-sm text-muted">{{ $sesi->mahasiswa->nim }}</div>
                                        <div class="text-sm text-muted">{{ $sesi->pembimbingSkripsi?->posisiLabel() ?? 'Pembimbing' }}</div>
                                    </td>
                                    <td class="align-top">
                                        <div class="text-sm text-ink">{{ $sesi->deskripsi_progres }}</div>
                                        @if ($sesi->path_file)
                                            <div class="mt-2">
                                                <a href="{{ route('sesi-lab.download', $sesi) }}" class="text-sm font-medium text-brand-600 transition hover:text-brand-700">
                                                    Unduh Log: {{ $sesi->nama_file_asli }}
                                                </a>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="align-top">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $sesi->statusBadgeClasses() }}">
                                            {{ $sesi->statusLabel() }}
                                        </span>

                                        @if ($sesi->catatan_verifikasi)
                                            <div class="mt-1 text-sm text-muted">
                                                Catatan: {{ $sesi->catatan_verifikasi }}
                                            </div>
                                        @endif

                                        @if ($sesi->status === \App\Models\SesiLab::STATUS_PENDING)
                                            <form method="POST" action="{{ route('dosen.sesi-lab.verify', $sesi) }}" class="mt-3 space-y-2">
                                                @csrf
                                                @method('PATCH')
                                                <select name="keputusan" class="sisri-select">
                                                    <option value="{{ \App\Models\SesiLab::STATUS_VERIFIED }}">Terverifikasi</option>
                                                    <option value="{{ \App\Models\SesiLab::STATUS_REJECTED }}">Tolak</option>
                                                </select>
                                                <textarea name="catatan_verifikasi" rows="2" maxlength="2000" placeholder="Catatan verifikasi (wajib diisi jika menolak)" class="sisri-textarea"></textarea>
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
        </x-ui.card>
    </div>
</x-app-layout>
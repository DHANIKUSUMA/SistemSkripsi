<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Presensi &amp; Log Progres Laboratorium</h1>
            <p class="mt-1 text-sm text-muted">Catat presensi laboratorium dan pantau log progres pengerjaan skripsi.</p>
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

        <x-ui.card title="Capaian Sesi Laboratorium" icon="flask">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm text-muted">
                        Hanya sesi berstatus <strong class="font-semibold text-ink">Terverifikasi</strong> yang dihitung dalam capaian minimal {{ $minSessions }} sesi.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 sm:text-right">
                    <p class="text-2xl font-bold text-ink">{{ $verifiedCount }} / {{ $minSessions }} sesi</p>
                    <x-ui.badge :tone="$verifiedCount >= $minSessions ? 'success' : 'warning'" dot>
                        {{ $verifiedCount >= $minSessions ? 'Memenuhi Minimum Sesi' : 'Belum Memenuhi Minimum' }}
                    </x-ui.badge>
                </div>
            </div>

            @if ($pembimbingList->isEmpty())
                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    <p>
                        Anda belum memiliki penetapan dosen pembimbing. Sesi laboratorium baru dapat dicatat setelah pembimbing ditetapkan.
                    </p>
                    <a href="{{ route('mahasiswa.pengajuan-pembimbing.index') }}" class="mt-3 inline-flex items-center gap-2 rounded-xl bg-accent-500 px-4 py-2.5 text-sm font-semibold text-navy-900 transition hover:bg-accent-400">
                        <x-icon name="user-plus" class="h-4 w-4" />
                        Ajukan Dosen Pembimbing
                    </a>
                </div>
            @endif
        </x-ui.card>

        @if ($pembimbingList->isNotEmpty())
            <x-ui.card title="Catat Sesi Pengerjaan Laboratorium" icon="calendar">
                <p class="text-sm text-muted">
                    Catatan kehadiran diisi oleh mahasiswa bersama log progres fisik dan diverifikasi oleh dosen pembimbing (belum terhubung ke perangkat QR/GPS laboratorium).
                </p>

                <form method="POST" action="{{ route('mahasiswa.sesi-lab.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <x-input-label for="pembimbing_skripsi_id" value="Pembimbing Verifikator" />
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
                            <x-input-label for="tanggal_sesi" value="Tanggal Sesi" />
                            <x-text-input
                                id="tanggal_sesi"
                                name="tanggal_sesi"
                                type="date"
                                :value="old('tanggal_sesi', now()->toDateString())"
                                required
                            />
                            <x-input-error :messages="$errors->get('tanggal_sesi')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="waktu_mulai" value="Waktu Mulai" />
                            <x-text-input
                                id="waktu_mulai"
                                name="waktu_mulai"
                                type="time"
                                :value="old('waktu_mulai', '08:00')"
                                required
                            />
                            <x-input-error :messages="$errors->get('waktu_mulai')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="waktu_selesai" value="Waktu Selesai" />
                            <x-text-input
                                id="waktu_selesai"
                                name="waktu_selesai"
                                type="time"
                                :value="old('waktu_selesai', '10:00')"
                                required
                            />
                            <x-input-error :messages="$errors->get('waktu_selesai')" class="mt-2" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="ruang_lab" value="Ruang / Laboratorium (Opsional)" />
                            <x-text-input
                                id="ruang_lab"
                                name="ruang_lab"
                                type="text"
                                :value="old('ruang_lab')"
                                placeholder="Contoh: Lab Rekayasa Perangkat Lunak"
                            />
                            <x-input-error :messages="$errors->get('ruang_lab')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="file_log" value="File Log Progres Fisik (Opsional, PDF/JPG/PNG/DOC/DOCX maks. 5 MB)" />
                            <input
                                id="file_log"
                                name="file_log"
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                class="sisri-input"
                            />
                            <x-input-error :messages="$errors->get('file_log')" class="mt-2" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="deskripsi_progres" value="Deskripsi / Log Progres Pengerjaan" />
                        <textarea id="deskripsi_progres" name="deskripsi_progres" rows="3" maxlength="2000" required class="sisri-textarea">{{ old('deskripsi_progres') }}</textarea>
                        <x-input-error :messages="$errors->get('deskripsi_progres')" class="mt-2" />
                    </div>

                    <x-primary-button>
                        Simpan Sesi Laboratorium
                    </x-primary-button>
                </form>
            </x-ui.card>
        @endif

        <x-ui.card title="Riwayat Sesi Laboratorium" icon="history">
            @if ($sesiList->isEmpty())
                <p class="text-sm text-muted">Belum ada sesi laboratorium yang dicatat.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="sisri-table min-w-[42rem]">
                        <thead>
                            <tr>
                                <th>Tanggal &amp; Waktu</th>
                                <th>Pembimbing</th>
                                <th>Log Progres &amp; File</th>
                                <th>Status Verifikasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sesiList as $sesi)
                                <tr>
                                    <td class="whitespace-nowrap">
                                        <div class="font-semibold text-ink">{{ $sesi->tanggal_sesi?->format('d/m/Y') ?? '-' }}</div>
                                        <div class="text-sm text-muted">
                                            {{ substr((string) $sesi->waktu_mulai, 0, 5) }} - {{ substr((string) $sesi->waktu_selesai, 0, 5) }}
                                        </div>
                                        @if ($sesi->ruang_lab)
                                            <div class="text-sm text-muted">{{ $sesi->ruang_lab }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="font-semibold text-ink">{{ $sesi->pembimbingSkripsi?->posisiLabel() ?? 'Pembimbing' }}</div>
                                        <div class="text-sm text-muted">{{ $sesi->dosen->user->name }}</div>
                                    </td>
                                    <td>
                                        <div class="text-sm text-ink">{{ $sesi->deskripsi_progres }}</div>
                                        @if ($sesi->path_file)
                                            <div class="mt-2">
                                                <a href="{{ route('sesi-lab.download', $sesi) }}" class="text-sm font-medium text-brand-600 transition hover:text-brand-700">
                                                    Unduh: {{ $sesi->nama_file_asli }} ({{ $sesi->formattedSize() }})
                                                </a>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <x-ui.badge :tone="$sesi->status === \App\Models\SesiLab::STATUS_REJECTED ? 'danger' : (\App\Models\SesiLab::STATUS_VERIFIED === $sesi->status ? 'success' : 'info')">
                                            {{ $sesi->statusLabel() }}
                                        </x-ui.badge>
                                        @if ($sesi->verifikator)
                                            <div class="mt-1 text-xs text-muted">
                                                Oleh: {{ $sesi->verifikator->user->name }} ({{ $sesi->tanggal_verifikasi?->format('d/m/Y H:i') ?? '-' }})
                                            </div>
                                        @endif
                                        @if ($sesi->catatan_verifikasi)
                                            <div class="mt-1 text-xs {{ $sesi->status === \App\Models\SesiLab::STATUS_REJECTED ? 'text-red-600' : 'text-muted' }}">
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
        </x-ui.card>
    </div>
</x-app-layout>
<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Pengajuan Dosen Pembimbing</h1>
            <p class="mt-1 text-sm text-muted">Pantau status pengajuan dan penetapan dosen pembimbing skripsi Anda.</p>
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

        <x-ui.card title="Status Dosen Pembimbing Skripsi" icon="user-check">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @foreach ([1, 2] as $posisi)
                    @php
                        $pembimbing = $pembimbingAktif->get($posisi);
                        $pending = $pengajuanPending->get($posisi);
                        $penolakanTerakhir = $riwayatPenolakan->get($posisi)?->first();
                    @endphp

                    <div class="rounded-xl border border-line bg-canvas p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Pembimbing {{ $posisi }}</p>

                        @if ($pembimbing)
                            <p class="mt-2 text-sm font-semibold text-ink">
                                Disetujui: {{ $pembimbing->dosen->user->name }}
                            </p>
                            <p class="mt-0.5 text-xs text-muted">
                                Ditetapkan pada {{ $pembimbing->tanggal_penetapan?->format('d/m/Y') ?? '-' }}
                            </p>
                        @elseif ($pending)
                            <p class="mt-2 text-sm font-semibold text-amber-700">
                                Menunggu persetujuan: {{ $pending->dosen->user->name }}
                            </p>
                            <p class="mt-0.5 text-xs text-muted">
                                Dikirim pada {{ $pending->tanggal_pengajuan?->format('d/m/Y H:i') ?? '-' }}
                            </p>
                        @else
                            <p class="mt-2 text-sm text-muted">Belum ditetapkan</p>
                            @if ($penolakanTerakhir)
                                <p class="mt-2 rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-700">
                                    Pengajuan terakhir ke {{ $penolakanTerakhir->dosen->user->name }} ditolak: {{ $penolakanTerakhir->alasan_penolakan }}
                                </p>
                            @endif
                        @endif
                    </div>
                @endforeach
            </div>
        </x-ui.card>

        <x-ui.card title="Ketersediaan Dosen Pembimbing" icon="users">
            @if ($modePengajuan === 'complete')
                <p class="text-sm text-muted">
                    Anda sudah memiliki 2 dosen pembimbing skripsi (Pembimbing 1 dan Pembimbing 2).
                </p>
            @elseif ($modePengajuan === 'waiting')
                <p class="text-sm text-muted">
                    Seluruh posisi pembimbing yang belum disetujui sedang menunggu persetujuan dosen.
                </p>
            @elseif ($modePengajuan === 'package' && $dosen->count() < 2)
                <p class="text-sm text-muted">
                    Minimal harus tersedia 2 dosen pembimbing yang berbeda dan memiliki kuota. Silakan hubungi koordinator program studi.
                </p>
            @elseif ($modePengajuan === 'single_replacement' && $dosen->isEmpty())
                <p class="text-sm text-muted">
                    Belum ada dosen pembimbing pengganti yang tersedia. Silakan hubungi koordinator program studi.
                </p>
            @else
                <h3 class="text-lg font-semibold text-ink">
                    @if ($modePengajuan === 'package')
                        Pilih Pembimbing 1 dan Pembimbing 2
                    @else
                        Pilih Pengganti Pembimbing {{ $slotTerbuka }}
                    @endif
                </h3>

                <div class="mt-4 overflow-x-auto">
                    <table class="sisri-table min-w-[42rem]">
                        <thead>
                            <tr>
                                <th>Dosen</th>
                                <th>Bimbingan aktif</th>
                                <th>Kuota maksimal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($dosen as $item)
                                <tr>
                                    <td>
                                        <div class="font-semibold text-ink">{{ $item->user->name }}</div>
                                        <div class="text-sm text-muted">{{ $item->user->email }}</div>
                                        <div class="text-sm text-muted">NIDN: {{ $item->nidn ?: '-' }}</div>
                                    </td>
                                    <td>{{ $item->mahasiswa_bimbingan_count }}</td>
                                    <td>{{ $item->kapasitasPembimbing->kuota_maksimal }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <form method="POST" action="{{ route('mahasiswa.pengajuan-pembimbing.store') }}" class="mt-6 space-y-4">
                    @csrf

                    @if ($modePengajuan === 'package')
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <x-input-label for="dosen_pembimbing_1_id" :value="__('Dosen Pembimbing 1')" />
                                <select id="dosen_pembimbing_1_id" name="dosen_pembimbing_1_id" class="sisri-select" required>
                                    <option value="">Pilih Pembimbing 1</option>
                                    @foreach ($dosen as $item)
                                        <option value="{{ $item->id }}" @selected((string) old('dosen_pembimbing_1_id') === (string) $item->id)>
                                            {{ $item->user->name }} - {{ $item->mahasiswa_bimbingan_count }} dari {{ $item->kapasitasPembimbing->kuota_maksimal }} mahasiswa
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('dosen_pembimbing_1_id')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="dosen_pembimbing_2_id" :value="__('Dosen Pembimbing 2')" />
                                <select id="dosen_pembimbing_2_id" name="dosen_pembimbing_2_id" class="sisri-select" required>
                                    <option value="">Pilih Pembimbing 2</option>
                                    @foreach ($dosen as $item)
                                        <option value="{{ $item->id }}" @selected((string) old('dosen_pembimbing_2_id') === (string) $item->id)>
                                            {{ $item->user->name }} - {{ $item->mahasiswa_bimbingan_count }} dari {{ $item->kapasitasPembimbing->kuota_maksimal }} mahasiswa
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('dosen_pembimbing_2_id')" class="mt-2" />
                            </div>
                        </div>
                    @else
                        <div>
                            <x-input-label for="dosen_id" :value="__('Dosen Pembimbing '.$slotTerbuka)" />
                            <select id="dosen_id" name="dosen_id" class="sisri-select" required>
                                <option value="">Pilih dosen</option>
                                @foreach ($dosen as $item)
                                    <option value="{{ $item->id }}" @selected((string) old('dosen_id') === (string) $item->id)>
                                        {{ $item->user->name }} - {{ $item->mahasiswa_bimbingan_count }} dari {{ $item->kapasitasPembimbing->kuota_maksimal }} mahasiswa
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('dosen_id')" class="mt-2" />
                        </div>
                    @endif

                    <div>
                        <x-input-label for="catatan_mahasiswa" :value="__('Catatan (opsional)')" />
                        <textarea id="catatan_mahasiswa" name="catatan_mahasiswa" rows="4" maxlength="1000" class="sisri-textarea">{{ old('catatan_mahasiswa') }}</textarea>
                        <x-input-error :messages="$errors->get('catatan_mahasiswa')" class="mt-2" />
                    </div>

                    <x-primary-button>
                        <x-icon name="check" class="h-4 w-4" />
                        Kirim Pengajuan
                    </x-primary-button>
                </form>
            @endif
        </x-ui.card>
    </div>
</x-app-layout>
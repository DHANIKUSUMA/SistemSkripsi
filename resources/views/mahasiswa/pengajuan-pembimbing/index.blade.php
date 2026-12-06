<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Pengajuan Dosen Pembimbing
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
                <h3 class="text-lg font-semibold text-gray-900">
                    Status Dosen Pembimbing Skripsi
                </h3>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ([1, 2] as $posisi)
                        @php
                            $pembimbing = $pembimbingAktif->get($posisi);
                            $pending = $pengajuanPending->get($posisi);
                            $penolakanTerakhir = $riwayatPenolakan->get($posisi)?->first();
                        @endphp
                        <div class="rounded-md border border-gray-200 p-4">
                            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                                Pembimbing {{ $posisi }}
                            </div>

                            @if ($pembimbing)
                                <p class="mt-1 font-medium text-green-700">
                                    Disetujui: {{ $pembimbing->dosen->user->name }}
                                </p>
                                <p class="text-xs text-gray-500">
                                    Ditetapkan pada {{ $pembimbing->tanggal_penetapan?->format('d/m/Y') ?? '-' }}
                                </p>
                            @elseif ($pending)
                                <p class="mt-1 font-medium text-amber-700">
                                    Menunggu persetujuan: {{ $pending->dosen->user->name }}
                                </p>
                                <p class="text-xs text-gray-500">
                                    Dikirim pada {{ $pending->tanggal_pengajuan?->format('d/m/Y H:i') ?? '-' }}
                                </p>
                            @else
                                <p class="mt-1 text-sm text-gray-600">
                                    Belum ditetapkan
                                </p>
                                @if ($penolakanTerakhir)
                                    <p class="mt-2 rounded bg-red-50 p-2 text-xs text-red-700">
                                        Pengajuan terakhir ke {{ $penolakanTerakhir->dosen->user->name }} ditolak: {{ $penolakanTerakhir->alasan_penolakan }}
                                    </p>
                                @endif
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                @if ($modePengajuan === 'complete')
                    <p class="text-gray-700">
                        Anda sudah memiliki 2 dosen pembimbing skripsi (Pembimbing 1 dan Pembimbing 2).
                    </p>
                @elseif ($modePengajuan === 'waiting')
                    <p class="text-gray-700">
                        Seluruh posisi pembimbing yang belum disetujui sedang menunggu persetujuan dosen.
                    </p>
                @elseif ($modePengajuan === 'package' && $dosen->count() < 2)
                    <p class="text-gray-700">
                        Minimal harus tersedia 2 dosen pembimbing yang berbeda dan memiliki kuota. Silakan hubungi koordinator program studi.
                    </p>
                @elseif ($modePengajuan === 'single_replacement' && $dosen->isEmpty())
                    <p class="text-gray-700">
                        Belum ada dosen pembimbing pengganti yang tersedia. Silakan hubungi koordinator program studi.
                    </p>
                @else
                    <h3 class="text-lg font-semibold text-gray-900">
                        @if ($modePengajuan === 'package')
                            Pilih Pembimbing 1 dan Pembimbing 2
                        @else
                            Pilih Pengganti Pembimbing {{ $slotTerbuka }}
                        @endif
                    </h3>

                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Dosen</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Bimbingan aktif</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase text-gray-500">Kuota maksimal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach ($dosen as $item)
                                    <tr>
                                        <td class="px-4 py-3 text-sm text-gray-900">
                                            <div class="font-medium">{{ $item->user->name }}</div>
                                            <div class="text-gray-500">{{ $item->user->email }}</div>
                                            <div class="text-gray-500">NIDN: {{ $item->nidn ?: '-' }}</div>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-600">
                                            {{ $item->mahasiswa_bimbingan_count }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-600">
                                            {{ $item->kapasitasPembimbing->kuota_maksimal }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('mahasiswa.pengajuan-pembimbing.store') }}"
                        class="mt-4 space-y-4"
                    >
                        @csrf

                        @if ($modePengajuan === 'package')
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <x-input-label for="dosen_pembimbing_1_id" :value="__('Dosen Pembimbing 1')" />
                                    <select
                                        id="dosen_pembimbing_1_id"
                                        name="dosen_pembimbing_1_id"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        required
                                    >
                                        <option value="">Pilih Pembimbing 1</option>
                                        @foreach ($dosen as $item)
                                            <option
                                                value="{{ $item->id }}"
                                                @selected((string) old('dosen_pembimbing_1_id') === (string) $item->id)
                                            >
                                                {{ $item->user->name }} - {{ $item->mahasiswa_bimbingan_count }} dari {{ $item->kapasitasPembimbing->kuota_maksimal }} mahasiswa
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('dosen_pembimbing_1_id')" class="mt-2" />
                                </div>

                                <div>
                                    <x-input-label for="dosen_pembimbing_2_id" :value="__('Dosen Pembimbing 2')" />
                                    <select
                                        id="dosen_pembimbing_2_id"
                                        name="dosen_pembimbing_2_id"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        required
                                    >
                                        <option value="">Pilih Pembimbing 2</option>
                                        @foreach ($dosen as $item)
                                            <option
                                                value="{{ $item->id }}"
                                                @selected((string) old('dosen_pembimbing_2_id') === (string) $item->id)
                                            >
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
                                <select
                                    id="dosen_id"
                                    name="dosen_id"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    required
                                >
                                    <option value="">Pilih dosen</option>
                                    @foreach ($dosen as $item)
                                        <option
                                            value="{{ $item->id }}"
                                            @selected((string) old('dosen_id') === (string) $item->id)
                                        >
                                            {{ $item->user->name }} - {{ $item->mahasiswa_bimbingan_count }} dari {{ $item->kapasitasPembimbing->kuota_maksimal }} mahasiswa
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('dosen_id')" class="mt-2" />
                            </div>
                        @endif

                        <div>
                            <x-input-label for="catatan_mahasiswa" :value="__('Catatan (opsional)')" />
                            <textarea
                                id="catatan_mahasiswa"
                                name="catatan_mahasiswa"
                                rows="4"
                                maxlength="1000"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >{{ old('catatan_mahasiswa') }}</textarea>
                            <x-input-error :messages="$errors->get('catatan_mahasiswa')" class="mt-2" />
                        </div>

                        <x-primary-button>
                            Kirim Pengajuan
                        </x-primary-button>
                    </form>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>

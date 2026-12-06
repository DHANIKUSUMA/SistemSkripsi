<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Presensi & Log Progres Laboratorium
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
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">
                            Capaian Sesi Laboratorium
                        </h3>
                        <p class="mt-1 text-sm text-gray-600">
                            Hanya sesi berstatus <strong>Terverifikasi</strong> yang dihitung dalam capaian minimal {{ $minSessions }} sesi.
                        </p>
                    </div>

                    <div class="text-left sm:text-right">
                        <div class="text-2xl font-bold {{ $verifiedCount >= $minSessions ? 'text-green-700' : 'text-indigo-600' }}">
                            {{ $verifiedCount }} / {{ $minSessions }} sesi
                        </div>
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $verifiedCount >= $minSessions ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ $verifiedCount >= $minSessions ? 'Memenuhi Minimum Sesi' : 'Belum Memenuhi Minimum' }}
                        </span>
                    </div>
                </div>

                @if ($pembimbingList->isEmpty())
                    <div class="mt-4 rounded-md bg-amber-50 p-4 text-sm text-amber-800">
                        <p>
                            Anda belum memiliki penetapan dosen pembimbing. Sesi laboratorium baru dapat dicatat setelah pembimbing ditetapkan.
                        </p>
                        <a
                            href="{{ route('mahasiswa.pengajuan-pembimbing.index') }}"
                            class="mt-3 inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-indigo-700"
                        >
                            Ajukan Dosen Pembimbing
                        </a>
                    </div>
                @endif
            </section>

            @if ($pembimbingList->isNotEmpty())
                <section class="rounded-lg bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-900">
                        Catat Sesi Pengerjaan Laboratorium
                    </h3>
                    <p class="mt-1 text-xs text-gray-500">
                        Catatan kehadiran diisi oleh mahasiswa bersama log progres fisik dan diverifikasi oleh dosen pembimbing (belum terhubung ke perangkat QR/GPS laboratorium).
                    </p>

                    <form
                        method="POST"
                        action="{{ route('mahasiswa.sesi-lab.store') }}"
                        enctype="multipart/form-data"
                        class="mt-4 space-y-4"
                    >
                        @csrf

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <x-input-label for="pembimbing_skripsi_id" value="Pembimbing Verifikator" />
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
                                <x-input-label for="tanggal_sesi" value="Tanggal Sesi" />
                                <x-text-input
                                    id="tanggal_sesi"
                                    name="tanggal_sesi"
                                    type="date"
                                    class="mt-1 block w-full"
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
                                    class="mt-1 block w-full"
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
                                    class="mt-1 block w-full"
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
                                    class="mt-1 block w-full"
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
                                    class="mt-1 block w-full text-sm text-gray-700"
                                >
                                <x-input-error :messages="$errors->get('file_log')" class="mt-2" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="deskripsi_progres" value="Deskripsi / Log Progres Pengerjaan" />
                            <textarea
                                id="deskripsi_progres"
                                name="deskripsi_progres"
                                rows="3"
                                maxlength="2000"
                                required
                                class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >{{ old('deskripsi_progres') }}</textarea>
                            <x-input-error :messages="$errors->get('deskripsi_progres')" class="mt-2" />
                        </div>

                        <x-primary-button>
                            Simpan Sesi Laboratorium
                        </x-primary-button>
                    </form>
                </section>
            @endif

            <section class="overflow-hidden rounded-lg bg-white shadow-sm">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">
                        Riwayat Sesi Laboratorium
                    </h3>
                </div>

                @if ($sesiList->isEmpty())
                    <p class="px-6 pb-6 text-sm text-gray-600">
                        Belum ada sesi laboratorium yang dicatat.
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Tanggal & Waktu</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Pembimbing</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Log Progres & File</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Status Verifikasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach ($sesiList as $sesi)
                                    <tr>
                                        <td class="px-6 py-4 text-sm text-gray-900 whitespace-nowrap">
                                            <div class="font-medium">{{ $sesi->tanggal_sesi?->format('d/m/Y') ?? '-' }}</div>
                                            <div class="text-xs text-gray-500">
                                                {{ substr((string) $sesi->waktu_mulai, 0, 5) }} - {{ substr((string) $sesi->waktu_selesai, 0, 5) }}
                                            </div>
                                            @if ($sesi->ruang_lab)
                                                <div class="text-xs text-gray-500">{{ $sesi->ruang_lab }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700">
                                            <div>{{ $sesi->pembimbingSkripsi?->posisiLabel() ?? 'Pembimbing' }}</div>
                                            <div class="text-gray-500">{{ $sesi->dosen->user->name }}</div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700">
                                            <div>{{ $sesi->deskripsi_progres }}</div>
                                            @if ($sesi->path_file)
                                                <div class="mt-2">
                                                    <a
                                                        href="{{ route('sesi-lab.download', $sesi) }}"
                                                        class="text-xs text-indigo-600 hover:underline"
                                                    >
                                                        Unduh: {{ $sesi->nama_file_asli }} ({{ $sesi->formattedSize() }})
                                                    </a>
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $sesi->statusBadgeClasses() }}">
                                                {{ $sesi->statusLabel() }}
                                            </span>
                                            @if ($sesi->verifikator)
                                                <div class="mt-1 text-xs text-gray-500">
                                                    Oleh: {{ $sesi->verifikator->user->name }} ({{ $sesi->tanggal_verifikasi?->format('d/m/Y H:i') ?? '-' }})
                                                </div>
                                            @endif
                                            @if ($sesi->catatan_verifikasi)
                                                <div class="mt-1 text-xs {{ $sesi->status === \App\Models\SesiLab::STATUS_REJECTED ? 'text-red-700' : 'text-gray-600' }}">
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
            </section>
        </div>
    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Sinkronisasi SISRI / SIAKAD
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
                    Status Konfigurasi Koneksi
                </h3>
                <p class="mt-1 text-sm text-gray-600">
                    Kredensial dan URL API dikelola melalui environment aplikasi dan tidak ditampilkan pada antarmuka.
                </p>

                <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    <div class="rounded-md border border-gray-200 p-4">
                        <dt class="text-xs font-medium uppercase text-gray-500">Base URL</dt>
                        <dd class="mt-1 text-sm font-semibold {{ $configStatus['base_url_configured'] ? 'text-green-700' : 'text-amber-700' }}">
                            {{ $configStatus['base_url_configured'] ? 'Terkonfigurasi' : 'Belum dikonfigurasi' }}
                        </dd>
                    </div>
                    <div class="rounded-md border border-gray-200 p-4">
                        <dt class="text-xs font-medium uppercase text-gray-500">Token API</dt>
                        <dd class="mt-1 text-sm font-semibold {{ $configStatus['token_configured'] ? 'text-green-700' : 'text-amber-700' }}">
                            {{ $configStatus['token_configured'] ? 'Terkonfigurasi' : 'Belum dikonfigurasi' }}
                        </dd>
                    </div>
                    <div class="rounded-md border border-gray-200 p-4">
                        <dt class="text-xs font-medium uppercase text-gray-500">Endpoint Mahasiswa</dt>
                        <dd class="mt-1 text-sm font-semibold {{ $configStatus['endpoints']['mahasiswa'] ? 'text-green-700' : 'text-amber-700' }}">
                            {{ $configStatus['endpoints']['mahasiswa'] ? 'Terkonfigurasi' : 'Belum dikonfigurasi' }}
                        </dd>
                    </div>
                    <div class="rounded-md border border-gray-200 p-4">
                        <dt class="text-xs font-medium uppercase text-gray-500">Endpoint Dosen</dt>
                        <dd class="mt-1 text-sm font-semibold {{ $configStatus['endpoints']['dosen'] ? 'text-green-700' : 'text-amber-700' }}">
                            {{ $configStatus['endpoints']['dosen'] ? 'Terkonfigurasi' : 'Belum dikonfigurasi' }}
                        </dd>
                    </div>
                    <div class="rounded-md border border-gray-200 p-4">
                        <dt class="text-xs font-medium uppercase text-gray-500">Endpoint Registrasi</dt>
                        <dd class="mt-1 text-sm font-semibold {{ $configStatus['endpoints']['registrasi_akademik'] ? 'text-green-700' : 'text-amber-700' }}">
                            {{ $configStatus['endpoints']['registrasi_akademik'] ? 'Terkonfigurasi' : 'Belum dikonfigurasi' }}
                        </dd>
                    </div>
                </dl>

                <div class="mt-4 flex flex-wrap gap-6 text-sm text-gray-600">
                    <span>Total profil mahasiswa lokal: <strong>{{ $stats['mahasiswa_count'] }}</strong></span>
                    <span>Total profil dosen lokal: <strong>{{ $stats['dosen_count'] }}</strong></span>
                </div>
            </section>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900">
                    Jalankan Sinkronisasi Manual
                </h3>
                <p class="mt-1 text-sm text-gray-600">
                    Sinkronisasi bersifat idempotent dan tidak menimpa role, status aktif akun, maupun data progres skripsi lokal.
                </p>

                <form method="POST" action="{{ route('admin.siakad-sync.store') }}" class="mt-4 space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="sync_type" value="Jenis Sinkronisasi" />
                            <select
                                id="sync_type"
                                name="sync_type"
                                class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            >
                                <option value="all" @selected(old('sync_type', 'all') === 'all')>Semua (Mahasiswa, Dosen, Registrasi Akademik)</option>
                                <option value="mahasiswa" @selected(old('sync_type') === 'mahasiswa')>Profil Mahasiswa</option>
                                <option value="dosen" @selected(old('sync_type') === 'dosen')>Profil Dosen</option>
                                <option value="registrasi_akademik" @selected(old('sync_type') === 'registrasi_akademik')>Status Registrasi Akademik</option>
                            </select>
                        </div>

                        <div>
                            <x-input-label for="identifier" value="Identifier Spesifik (Opsional)" />
                            <x-text-input
                                id="identifier"
                                name="identifier"
                                type="text"
                                class="mt-1 block w-full"
                                :value="old('identifier')"
                                placeholder="NIM, NIDN, atau email institusional"
                            />
                        </div>
                    </div>

                    <div>
                        <x-primary-button>
                            Jalankan Sinkronisasi
                        </x-primary-button>
                    </div>
                </form>
            </section>

            @if (session('sync_results'))
                <section class="overflow-hidden rounded-lg bg-white shadow-sm">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900">
                            Ringkasan Hasil Sinkronisasi
                        </h3>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Tipe</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Diproses</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Dibuat</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Diperbarui</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Tidak Berubah</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Tidak Ditemukan</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Konflik</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach (session('sync_results') as $row)
                                    <tr>
                                        <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $row['sync_type'] }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-600">{{ $row['processed'] }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-600">{{ $row['created'] }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-600">{{ $row['updated'] }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-600">{{ $row['unchanged'] }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-600">{{ $row['not_found'] }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-600">{{ $row['conflicts'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @foreach (session('sync_results') as $row)
                        @if (! empty($row['warnings']))
                            <div class="border-t border-gray-200 bg-amber-50 p-4 text-sm text-amber-800">
                                <p class="font-semibold">Peringatan ({{ $row['sync_type'] }}):</p>
                                <ul class="mt-1 list-disc pl-5">
                                    @foreach ($row['warnings'] as $warning)
                                        <li>{{ $warning }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    @endforeach
                </section>
            @endif
        </div>
    </div>
</x-app-layout>

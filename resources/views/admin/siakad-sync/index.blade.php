<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Sinkronisasi SISRI / SIAKAD</h1>
                <p class="mt-1 text-sm text-muted">Kelola koneksi dan jalankan sinkronisasi data akademik.</p>
            </div>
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

        <x-ui.card title="Status Konfigurasi Koneksi" subtitle="Kredensial dikelola aman melalui environment aplikasi" icon="plug-zap">
            <p class="text-sm text-muted">
                Kredensial dan URL API dikelola melalui environment aplikasi dan tidak ditampilkan pada antarmuka.
            </p>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                @php
                    $configItems = [
                        ['label' => 'Base URL', 'ok' => $configStatus['base_url_configured']],
                        ['label' => 'Token API', 'ok' => $configStatus['token_configured']],
                        ['label' => 'Endpoint Mahasiswa', 'ok' => $configStatus['endpoints']['mahasiswa']],
                        ['label' => 'Endpoint Dosen', 'ok' => $configStatus['endpoints']['dosen']],
                        ['label' => 'Endpoint Registrasi', 'ok' => $configStatus['endpoints']['registrasi_akademik']],
                    ];
                @endphp

                @foreach ($configItems as $item)
                    <div class="rounded-xl border border-line bg-canvas p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">{{ $item['label'] }}</p>
                        <p class="mt-1.5 text-sm font-semibold {{ $item['ok'] ? 'text-emerald-700' : 'text-amber-700' }}">
                            {{ $item['ok'] ? 'Terkonfigurasi' : 'Belum dikonfigurasi' }}
                        </p>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 flex flex-wrap gap-6 rounded-xl bg-brand-50/60 px-4 py-3 text-sm text-brand-800 ring-1 ring-brand-100">
                <span>Total profil mahasiswa lokal: <strong>{{ $stats['mahasiswa_count'] }}</strong></span>
                <span>Total profil dosen lokal: <strong>{{ $stats['dosen_count'] }}</strong></span>
            </div>
        </x-ui.card>

        <x-ui.card title="Jalankan Sinkronisasi Manual" subtitle="Idempotent — tidak menimpa role, status akun, atau progres lokal" icon="refresh-cw">
            <form method="POST" action="{{ route('admin.siakad-sync.store') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="sync_type" value="Jenis Sinkronisasi" />
                        <select id="sync_type" name="sync_type" class="sisri-select mt-1">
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
                        <x-icon name="refresh-cw" class="h-4 w-4" />
                        Jalankan Sinkronisasi
                    </x-primary-button>
                </div>
            </form>
        </x-ui.card>

        @if (session('sync_results'))
            <x-ui.card title="Ringkasan Hasil Sinkronisasi" icon="clipboard-list" :padding="false">
                <div class="overflow-x-auto">
                    <table class="sisri-table">
                        <thead>
                            <tr>
                                <th>Tipe</th>
                                <th>Diproses</th>
                                <th>Dibuat</th>
                                <th>Diperbarui</th>
                                <th>Tidak Berubah</th>
                                <th>Tidak Ditemukan</th>
                                <th>Konflik</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (session('sync_results') as $row)
                                <tr>
                                    <td class="font-semibold text-ink">{{ $row['sync_type'] }}</td>
                                    <td class="text-muted">{{ $row['processed'] }}</td>
                                    <td class="text-muted">{{ $row['created'] }}</td>
                                    <td class="text-muted">{{ $row['updated'] }}</td>
                                    <td class="text-muted">{{ $row['unchanged'] }}</td>
                                    <td class="text-muted">{{ $row['not_found'] }}</td>
                                    <td class="text-muted">{{ $row['conflicts'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @foreach (session('sync_results') as $row)
                    @if (! empty($row['warnings']))
                        <x-ui.alert tone="warning" :title="'Peringatan ('.$row['sync_type'].')'" class="m-4">
                            <ul class="list-disc space-y-1 pl-5">
                                @foreach ($row['warnings'] as $warning)
                                    <li>{{ $warning }}</li>
                                @endforeach
                            </ul>
                        </x-ui.alert>
                    @endif
                @endforeach
            </x-ui.card>
        @endif
    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard Mahasiswa
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="text-lg font-bold">
                    Selamat datang, {{ $user->name }}
                </h3>

                <p class="mt-2 text-gray-600">
                    Anda login sebagai Mahasiswa.
                </p>

                <p class="mt-4">
                    Pantau progres skripsi, bimbingan, dan status keaktifan Anda.
                </p>

                <div class="mt-6 flex flex-wrap gap-3">
                    <a
                        href="{{ route('mahasiswa.pengajuan-pembimbing.index') }}"
                        class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                    >
                        Ajukan Dosen Pembimbing
                    </a>

                    <a
                        href="{{ route('mahasiswa.bimbingan.index') }}"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        Bimbingan & Unggah Draf
                    </a>

                    <a
                        href="{{ route('mahasiswa.sesi-lab.index') }}"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        Sesi Laboratorium
                    </a>
                </div>
            </div>

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">
                            Progres Fase Skripsi
                        </h3>
                        <p class="mt-1 text-sm text-gray-600">
                            Fase aktif:
                            <strong class="text-gray-900">{{ $progress['active_phase_label'] }}</strong>
                        </p>
                    </div>

                    <div class="text-left sm:text-right">
                        <span class="text-2xl font-bold text-indigo-600">
                            {{ $progress['percentage'] }}%
                        </span>
                        <p class="text-xs text-gray-500">
                            {{ $progress['completed_count'] }} dari {{ $progress['total_phases'] }} fase selesai
                        </p>
                    </div>
                </div>

                <div
                    class="mt-4 h-3 w-full overflow-hidden rounded-full bg-gray-200"
                    role="progressbar"
                    aria-label="Progres fase skripsi"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-valuenow="{{ $progress['percentage'] }}"
                >
                    <div
                        class="h-full rounded-full bg-indigo-600 transition-all duration-300"
                        style="width: {{ $progress['percentage'] }}%"
                    ></div>
                </div>

                <dl class="mt-4 grid grid-cols-1 gap-4 rounded-md border border-gray-200 bg-gray-50 p-4 sm:grid-cols-3">
                    <div>
                        <dt class="text-xs font-medium uppercase text-gray-500">Status Keaktifan Skripsi</dt>
                        <dd class="mt-1 flex items-center gap-2">
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $progress['keaktifan_badge_classes'] }}">
                                {{ $progress['keaktifan_label'] }}
                            </span>
                            <span class="text-xs text-gray-600">
                                ({{ $progress['hari_inaktif'] }} hari sejak aktivitas)
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase text-gray-500">Status Registrasi Akademik</dt>
                        <dd class="mt-1 text-sm font-semibold text-gray-900">
                            {{ ucfirst($progress['registration_status']) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase text-gray-500">Aktivitas Bimbingan Terakhir</dt>
                        <dd class="mt-1 text-sm font-semibold text-gray-900">
                            {{ $progress['last_activity_at'] ?? 'Belum ada aktivitas tercatat' }}
                        </dd>
                    </div>
                </dl>

                <ol class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                    @foreach ($progress['phases'] as $index => $phase)
                        @php
                            $cardClasses = match ($phase['status']) {
                                'completed' => 'border-green-200 bg-green-50',
                                'current' => 'border-indigo-300 bg-indigo-50',
                                default => 'border-gray-200 bg-white',
                            };
                            $badgeClasses = match ($phase['status']) {
                                'completed' => 'bg-green-100 text-green-800',
                                'current' => 'bg-indigo-100 text-indigo-800',
                                default => 'bg-gray-100 text-gray-600',
                            };
                            $statusLabel = match ($phase['status']) {
                                'completed' => 'Selesai',
                                'current' => 'Fase Saat Ini',
                                default => 'Berikutnya',
                            };
                        @endphp
                        <li class="rounded-md border p-4 {{ $cardClasses }}">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-gray-500">
                                    Tahap {{ $index + 1 }}
                                </span>
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeClasses }}">
                                    {{ $statusLabel }}
                                </span>
                            </div>
                            <h4 class="mt-2 text-sm font-semibold text-gray-900">
                                {{ $phase['label'] }}
                            </h4>
                            <p class="mt-1 text-xs text-gray-600">
                                {{ $phase['description'] }}
                            </p>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>
</x-app-layout>

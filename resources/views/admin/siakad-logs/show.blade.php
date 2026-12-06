<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Detail Log Sinkronisasi #{{ $log->id }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <div class="rounded-lg bg-white p-6 shadow-sm">
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium uppercase text-gray-500">Waktu Eksekusi</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $log->occurred_at->format('Y-m-d H:i:s') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase text-gray-500">Sumber</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $log->sourceLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase text-gray-500">Jenis Data</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $log->syncTypeLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase text-gray-500">Status</dt>
                        <dd class="mt-1 text-sm font-semibold {{ $log->status === 'success' ? 'text-green-700' : 'text-red-700' }}">
                            {{ $log->status === 'success' ? 'Berhasil' : 'Gagal' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase text-gray-500">Cakupan Target</dt>
                        <dd class="mt-1 text-sm text-gray-900">
                            {{ $log->has_identifier ? 'Identifier Spesifik (Disamarkan)' : 'Sinkronisasi Massal' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase text-gray-500">Dipicu Oleh</dt>
                        <dd class="mt-1 text-sm text-gray-900">
                            {{ $log->triggeredBy ? "{$log->triggeredBy->name} ({$log->triggeredBy->role})" : 'CLI / Sistem' }}
                        </dd>
                    </div>
                </dl>

                <div class="mt-6 border-t border-gray-200 pt-6">
                    <h3 class="text-sm font-semibold text-gray-800">Statistik Data</h3>
                    <dl class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-6">
                        <div class="rounded-md border border-gray-200 p-3">
                            <dt class="text-xs text-gray-500">Dibaca</dt>
                            <dd class="mt-1 text-base font-semibold text-gray-900">{{ $log->processed_count }}</dd>
                        </div>
                        <div class="rounded-md border border-gray-200 p-3">
                            <dt class="text-xs text-gray-500">Ditambahkan</dt>
                            <dd class="mt-1 text-base font-semibold text-gray-900">{{ $log->created_count }}</dd>
                        </div>
                        <div class="rounded-md border border-gray-200 p-3">
                            <dt class="text-xs text-gray-500">Diperbarui</dt>
                            <dd class="mt-1 text-base font-semibold text-gray-900">{{ $log->updated_count }}</dd>
                        </div>
                        <div class="rounded-md border border-gray-200 p-3">
                            <dt class="text-xs text-gray-500">Tetap</dt>
                            <dd class="mt-1 text-base font-semibold text-gray-900">{{ $log->unchanged_count }}</dd>
                        </div>
                        <div class="rounded-md border border-gray-200 p-3">
                            <dt class="text-xs text-gray-500">Tidak Ada</dt>
                            <dd class="mt-1 text-base font-semibold text-gray-900">{{ $log->not_found_count }}</dd>
                        </div>
                        <div class="rounded-md border border-gray-200 p-3">
                            <dt class="text-xs text-gray-500">Konflik</dt>
                            <dd class="mt-1 text-base font-semibold text-gray-900">{{ $log->conflict_count }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="mt-6 border-t border-gray-200 pt-6">
                    <h3 class="text-sm font-semibold text-gray-800">
                        {{ $log->status === 'failed' ? 'Ringkasan Error' : 'Ringkasan Hasil' }}
                    </h3>
                    @if ($log->error_code)
                        <p class="mt-1 text-xs font-medium text-red-700">Kode Error: {{ $log->error_code }}</p>
                    @endif
                    <p class="mt-2 text-sm text-gray-700">
                        {{ \App\Models\SiakadSyncLog::sanitizeText($log->summary_message) ?? '-' }}
                    </p>
                </div>

                @if (! empty($log->warnings))
                    <div class="mt-6 rounded-md bg-amber-50 p-4 text-sm text-amber-800">
                        <p class="font-semibold">Peringatan Ter-sanitasi:</p>
                        <ul class="mt-1 list-disc pl-5">
                            @foreach ($log->warnings as $warning)
                                <li>{{ \App\Models\SiakadSyncLog::sanitizeText($warning) }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mt-6">
                    <a
                        href="{{ route('admin.siakad-logs.index') }}"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50"
                    >
                        Kembali ke Daftar Log
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

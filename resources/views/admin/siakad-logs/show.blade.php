<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Detail Log Sinkronisasi #{{ $log->id }}</h1>
                <p class="mt-1 text-sm text-muted">Informasi lengkap hasil eksekusi sinkronisasi.</p>
            </div>
            <x-ui.badge :tone="$log->status === 'success' ? 'success' : 'danger'" dot>
                {{ $log->status === 'success' ? 'Berhasil' : 'Gagal' }}
            </x-ui.badge>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl space-y-6">
        <x-ui.card title="Informasi Eksekusi" icon="file-text">
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @php
                    $meta = [
                        ['label' => 'Waktu Eksekusi', 'value' => $log->occurred_at->format('Y-m-d H:i:s')],
                        ['label' => 'Sumber', 'value' => $log->sourceLabel()],
                        ['label' => 'Jenis Data', 'value' => $log->syncTypeLabel()],
                        ['label' => 'Cakupan Target', 'value' => $log->has_identifier ? 'Identifier Spesifik (Disamarkan)' : 'Sinkronisasi Massal'],
                        ['label' => 'Dipicu Oleh', 'value' => $log->triggeredBy ? "{$log->triggeredBy->name} ({$log->triggeredBy->role})" : 'CLI / Sistem'],
                    ];
                @endphp

                @foreach ($meta as $item)
                    <div class="rounded-xl border border-line bg-canvas p-4">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-muted">{{ $item['label'] }}</dt>
                        <dd class="mt-1 text-sm font-semibold text-ink">{{ $item['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-ui.card>

        <x-ui.card title="Statistik Data" icon="bar-chart">
            <dl class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
                @php
                    $stats = [
                        ['label' => 'Dibaca', 'value' => $log->processed_count],
                        ['label' => 'Ditambahkan', 'value' => $log->created_count],
                        ['label' => 'Diperbarui', 'value' => $log->updated_count],
                        ['label' => 'Tetap', 'value' => $log->unchanged_count],
                        ['label' => 'Tidak Ada', 'value' => $log->not_found_count],
                        ['label' => 'Konflik', 'value' => $log->conflict_count],
                    ];
                @endphp

                @foreach ($stats as $stat)
                    <div class="rounded-xl border border-line bg-canvas p-4">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-muted">{{ $stat['label'] }}</dt>
                        <dd class="mt-1 text-xl font-bold text-ink">{{ $stat['value'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-ui.card>

        <x-ui.card :title="$log->status === 'failed' ? 'Ringkasan Error' : 'Ringkasan Hasil'" icon="info">
            @if ($log->error_code)
                <p class="text-xs font-semibold text-red-700">Kode Error: {{ $log->error_code }}</p>
            @endif
            <p class="mt-2 text-sm text-ink">
                {{ \App\Models\SiakadSyncLog::sanitizeText($log->summary_message) ?? '-' }}
            </p>
        </x-ui.card>

        @if (! empty($log->warnings))
            <x-ui.alert tone="warning" title="Peringatan Ter-sanitasi">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($log->warnings as $warning)
                        <li>{{ \App\Models\SiakadSyncLog::sanitizeText($warning) }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <div>
            <a href="{{ route('admin.siakad-logs.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-line bg-white px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:bg-canvas">
                <x-icon name="arrow-left" class="h-4 w-4" />
                Kembali ke Daftar Log
            </a>
        </div>
    </div>
</x-app-layout>

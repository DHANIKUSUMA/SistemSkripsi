<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Log Sinkronisasi SISRI / SIAKAD</h1>
                <p class="mt-1 text-sm text-muted">Catatan audit read-only proses sinkronisasi data akademik.</p>
            </div>
            <a href="{{ route('admin.siakad-sync.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-line bg-white px-4 py-2 text-sm font-semibold text-ink shadow-sm transition hover:bg-canvas">
                <x-icon name="refresh-cw" class="h-4 w-4" />
                Jalankan Sinkronisasi
            </a>
        </div>
    </x-slot>

    <div class="space-y-6">
        @if ($errors->any())
            <x-ui.alert tone="danger">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </x-ui.alert>
        @endif

        <x-ui.card>
            <p class="mb-4 text-sm text-muted">
                Catatan audit sinkronisasi bersifat read-only. Pesan error disanitasi untuk menjaga keamanan kredensial dan privasi.
            </p>

            <form method="GET" action="{{ route('admin.siakad-logs.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <x-input-label for="source" value="Sumber" />
                    <select id="source" name="source" class="sisri-select mt-1">
                        <option value="">Semua Sumber</option>
                        @foreach ($sources as $sourceOption)
                            <option value="{{ $sourceOption }}" @selected($source === $sourceOption)>
                                {{ strtoupper($sourceOption) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-input-label for="status" value="Status" />
                    <select id="status" name="status" class="sisri-select mt-1">
                        <option value="">Semua Status</option>
                        <option value="success" @selected($status === 'success')>Berhasil</option>
                        <option value="failed" @selected($status === 'failed')>Gagal</option>
                    </select>
                </div>

                <div>
                    <x-input-label for="date_from" value="Dari Tanggal" />
                    <x-text-input id="date_from" name="date_from" type="date" class="mt-1 block w-full" :value="$dateFrom" />
                </div>

                <div>
                    <x-input-label for="date_to" value="Sampai Tanggal" />
                    <x-text-input id="date_to" name="date_to" type="date" class="mt-1 block w-full" :value="$dateTo" />
                </div>

                <div class="flex items-end gap-2">
                    <x-primary-button>Filter</x-primary-button>
                    <a href="{{ route('admin.siakad-logs.index') }}" class="inline-flex items-center rounded-xl border border-line bg-white px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:bg-canvas">
                        Reset
                    </a>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card :padding="false">
            <div class="overflow-x-auto">
                <table class="sisri-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Sumber &amp; Jenis</th>
                            <th>Status</th>
                            <th>Ringkasan Hasil</th>
                            <th class="text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td class="whitespace-nowrap">
                                    {{ $log->occurred_at->format('Y-m-d H:i:s') }}
                                </td>
                                <td>
                                    <div class="font-semibold text-ink">{{ $log->sourceLabel() }}</div>
                                    <div class="text-xs text-muted">{{ $log->syncTypeLabel() }}</div>
                                </td>
                                <td>
                                    @if ($log->status === 'success')
                                        <x-ui.badge tone="success" dot>Berhasil</x-ui.badge>
                                    @else
                                        <x-ui.badge tone="danger" dot>Gagal</x-ui.badge>
                                    @endif
                                </td>
                                <td>
                                    @if ($log->status === 'success')
                                        <div class="text-xs text-muted">
                                            Dibaca: <strong class="text-ink">{{ $log->processed_count }}</strong> &middot;
                                            Ditambahkan: <strong class="text-ink">{{ $log->created_count }}</strong> &middot;
                                            Diperbarui: <strong class="text-ink">{{ $log->updated_count }}</strong>
                                        </div>
                                        <div class="mt-1 text-xs text-muted">
                                            {{ \App\Models\SiakadSyncLog::sanitizeText($log->summary_message) }}
                                        </div>
                                    @else
                                        <div class="text-xs font-semibold text-red-700">
                                            Kode: {{ $log->error_code ?? 'siakad_error' }}
                                        </div>
                                        <div class="mt-1 text-xs text-muted">
                                            {{ \App\Models\SiakadSyncLog::sanitizeText($log->summary_message) }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('admin.siakad-logs.show', $log) }}" class="inline-flex items-center rounded-lg border border-line bg-white px-3 py-1.5 text-xs font-semibold text-ink transition hover:bg-canvas">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <x-ui.empty-state icon="file-text" title="Belum ada catatan log" message="Belum ada catatan log sinkronisasi." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="border-t border-line px-6 py-4">
                    {{ $logs->links() }}
                </div>
            @endif
        </x-ui.card>
    </div>
</x-app-layout>

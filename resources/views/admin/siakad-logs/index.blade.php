<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Log Sinkronisasi SISRI / SIAKAD
            </h2>

            <a
                href="{{ route('admin.siakad-sync.index') }}"
                class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50"
            >
                Jalankan Sinkronisasi
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-700">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <p class="mb-4 text-sm text-gray-600">
                    Catatan audit sinkronisasi bersifat read-only. Pesan error disanitasi untuk menjaga keamanan kredensial dan privasi.
                </p>

                <form method="GET" action="{{ route('admin.siakad-logs.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-5">
                    <div>
                        <x-input-label for="source" value="Sumber" />
                        <select
                            id="source"
                            name="source"
                            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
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
                        <select
                            id="status"
                            name="status"
                            class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Semua Status</option>
                            <option value="success" @selected($status === 'success')>Berhasil</option>
                            <option value="failed" @selected($status === 'failed')>Gagal</option>
                        </select>
                    </div>

                    <div>
                        <x-input-label for="date_from" value="Dari Tanggal" />
                        <x-text-input
                            id="date_from"
                            name="date_from"
                            type="date"
                            class="mt-1 block w-full"
                            :value="$dateFrom"
                        />
                    </div>

                    <div>
                        <x-input-label for="date_to" value="Sampai Tanggal" />
                        <x-text-input
                            id="date_to"
                            name="date_to"
                            type="date"
                            class="mt-1 block w-full"
                            :value="$dateTo"
                        />
                    </div>

                    <div class="flex items-end gap-2">
                        <x-primary-button>
                            Filter
                        </x-primary-button>
                        <a
                            href="{{ route('admin.siakad-logs.index') }}"
                            class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50"
                        >
                            Reset
                        </a>
                    </div>
                </form>
            </section>

            <section class="overflow-hidden rounded-lg bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Waktu</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Sumber & Jenis</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Ringkasan Hasil</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($logs as $log)
                                <tr>
                                    <td class="px-6 py-4 text-sm text-gray-900 whitespace-nowrap">
                                        {{ $log->occurred_at->format('Y-m-d H:i:s') }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-700">
                                        <div class="font-semibold">{{ $log->sourceLabel() }}</div>
                                        <div class="text-gray-500">{{ $log->syncTypeLabel() }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        @if ($log->status === 'success')
                                            <span class="inline-flex rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-semibold text-green-700">
                                                Berhasil
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-red-700">
                                                Gagal
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        @if ($log->status === 'success')
                                            <div>
                                                Dibaca: <strong>{{ $log->processed_count }}</strong> |
                                                Ditambahkan: <strong>{{ $log->created_count }}</strong> |
                                                Diperbarui: <strong>{{ $log->updated_count }}</strong>
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                {{ \App\Models\SiakadSyncLog::sanitizeText($log->summary_message) }}
                                            </div>
                                        @else
                                            <div class="font-medium text-red-700">
                                                Kode: {{ $log->error_code ?? 'siakad_error' }}
                                            </div>
                                            <div class="text-xs text-gray-600">
                                                {{ \App\Models\SiakadSyncLog::sanitizeText($log->summary_message) }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <a
                                            href="{{ route('admin.siakad-logs.show', $log) }}"
                                            class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                                        >
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-6 text-sm text-gray-600">
                                        Belum ada catatan log sinkronisasi.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($logs->hasPages())
                    <div class="border-t border-gray-200 px-6 py-4">
                        {{ $logs->links() }}
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>

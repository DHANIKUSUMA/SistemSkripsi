<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Pengajuan Mahasiswa</h1>
            <p class="mt-1 text-sm text-muted">Kelola permintaan pengajuan dosen pembimbing dari mahasiswa aktif.</p>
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

        <x-ui.card title="Kapasitas Bimbingan" icon="users">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-muted">
                    {{ $jumlahBimbingan }} dari {{ $kapasitas->kuota_maksimal }} mahasiswa
                </p>

                @if ($kapasitas)
                    <x-ui.badge :tone="$kapasitas->is_available ? 'success' : 'danger'" dot>
                        {{ $kapasitas->is_available ? 'Tersedia' : 'Tidak tersedia' }}
                    </x-ui.badge>
                @else
                    <x-ui.badge tone="warning" dot>Kapasitas Belum Diatur</x-ui.badge>
                @endif
            </div>
        </x-ui.card>

        <x-ui.card title="Daftar Pengajuan" icon="inbox">
            @if ($pengajuan->isEmpty())
                <p class="text-sm text-muted">Belum ada mahasiswa yang mengajukan Anda sebagai dosen pembimbing.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="sisri-table min-w-[42rem]">
                        <thead>
                            <tr>
                                <th>Mahasiswa</th>
                                <th>Posisi</th>
                                <th>Catatan</th>
                                <th>Tanggal</th>
                                <th>Status / Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pengajuan as $item)
                                <tr>
                                    <td>
                                        <div class="font-semibold text-ink">{{ $item->mahasiswa->user->name }}</div>
                                        <div class="text-sm text-muted">{{ $item->mahasiswa->nim }}</div>
                                        <div class="text-sm text-muted">{{ $item->mahasiswa->user->email }}</div>
                                    </td>
                                    <td>
                                        <x-ui.badge tone="info">{{ $item->posisiLabel() }}</x-ui.badge>
                                    </td>
                                    <td>
                                        <p class="text-sm text-muted">{{ $item->catatan_mahasiswa ?: '-' }}</p>
                                        @if ($item->alasan_penolakan)
                                            <p class="mt-2 text-sm font-medium text-red-600">
                                                Alasan penolakan: {{ $item->alasan_penolakan }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap text-muted">
                                        {{ $item->tanggal_pengajuan?->format('d/m/Y H:i') ?? '-' }}
                                    </td>
                                    <td>
                                        <p class="mb-3 font-medium text-ink">{{ $item->status }}</p>

                                        @if ($item->status === 'pending')
                                            <div class="flex flex-col gap-3">
                                                <form method="POST" action="{{ route('dosen.pengajuan-pembimbing.approve', $item->id) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <x-primary-button>
                                                        Setujui
                                                    </x-primary-button>
                                                </form>

                                                <form method="POST" action="{{ route('dosen.pengajuan-pembimbing.reject', $item->id) }}" class="space-y-2">
                                                    @csrf
                                                    @method('PATCH')
                                                    <textarea
                                                        name="alasan_penolakan"
                                                        rows="2"
                                                        maxlength="1000"
                                                        required
                                                        placeholder="Alasan penolakan"
                                                        class="sisri-textarea"
                                                    ></textarea>
                                                    <x-danger-button>
                                                        Tolak
                                                    </x-danger-button>
                                                </form>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    </div>
</x-app-layout>
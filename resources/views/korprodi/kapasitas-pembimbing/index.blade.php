<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Kapasitas Dosen Pembimbing</h1>
            <p class="mt-1 text-sm text-muted">Atur kuota dan ketersediaan dosen pembimbing skripsi.</p>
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

        <x-ui.card :padding="false">
            <div class="p-6">
                <p class="text-sm text-muted">
                    Atur kuota dan ketersediaan setiap dosen. Dosen yang tersedia dan masih memiliki kuota akan ditampilkan kepada mahasiswa.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="sisri-table">
                    <thead>
                        <tr>
                            <th>Dosen</th>
                            <th>Bimbingan aktif</th>
                            <th>Kuota maksimal</th>
                            <th>Ketersediaan</th>
                            <th class="text-right">Simpan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data as $item)
                            @php
                                $kapasitas = $item['kapasitas'];
                                $kuotaMaksimal = old('kuota_maksimal', $kapasitas?->kuota_maksimal ?? 1);
                                $isAvailable = old('is_available', $kapasitas?->is_available ?? true);
                            @endphp
                            <tr>
                                <td>
                                    <div class="font-semibold text-ink">{{ $item['dosen']->user->name }}</div>
                                    <div class="text-xs text-muted">{{ $item['dosen']->user->email }}</div>
                                    <div class="text-xs text-muted">NIDN: {{ $item['dosen']->nidn }}</div>
                                </td>
                                <td>
                                    <span class="inline-flex min-w-8 items-center justify-center rounded-lg bg-brand-50 px-2.5 py-1 text-sm font-bold text-brand-700">{{ $item['jumlah_bimbingan'] }}</span>
                                </td>
                                <td>
                                    <form
                                        id="capacity-{{ $item['dosen']->id }}"
                                        method="POST"
                                        action="{{ route('korprodi.kapasitas-pembimbing.update', $item['dosen']->id) }}"
                                    >
                                        @csrf
                                        @method('PUT')
                                        <input
                                            type="number"
                                            name="kuota_maksimal"
                                            min="1"
                                            value="{{ $kuotaMaksimal }}"
                                            required
                                            class="sisri-input w-28 py-2"
                                        >
                                    </form>
                                </td>
                                <td>
                                    <select
                                        name="is_available"
                                        form="capacity-{{ $item['dosen']->id }}"
                                        class="sisri-select w-40 py-2"
                                    >
                                        <option value="1" @selected((string) $isAvailable === '1')>Tersedia</option>
                                        <option value="0" @selected((string) $isAvailable === '0')>Tidak tersedia</option>
                                    </select>
                                </td>
                                <td class="text-right">
                                    <x-primary-button form="capacity-{{ $item['dosen']->id }}" class="px-3 py-2 text-xs">
                                        Simpan
                                    </x-primary-button>
                                    <p class="mt-1 text-xs text-muted">
                                        Sisa kuota: {{ $item['sisa_kuota'] }}
                                    </p>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <x-ui.empty-state icon="users" title="Belum ada data dosen" message="Belum ada data dosen." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    </div>
</x-app-layout>

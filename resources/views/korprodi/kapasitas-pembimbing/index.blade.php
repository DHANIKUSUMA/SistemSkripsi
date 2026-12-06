<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Kapasitas Dosen Pembimbing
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

            <section class="overflow-hidden rounded-lg bg-white shadow-sm">
                <div class="p-6">
                    <p class="text-sm text-gray-600">
                        Atur kuota dan ketersediaan setiap dosen. Dosen yang tersedia dan masih memiliki kuota akan ditampilkan kepada mahasiswa.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Dosen</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Bimbingan aktif</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Kuota maksimal</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Ketersediaan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Simpan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($data as $item)
                                @php
                                    $kapasitas = $item['kapasitas'];
                                    $kuotaMaksimal = old('kuota_maksimal', $kapasitas?->kuota_maksimal ?? 1);
                                    $isAvailable = old('is_available', $kapasitas?->is_available ?? true);
                                @endphp
                                <tr>
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        <div class="font-medium">{{ $item['dosen']->user->name }}</div>
                                        <div class="text-gray-500">{{ $item['dosen']->user->email }}</div>
                                        <div class="text-gray-500">NIDN: {{ $item['dosen']->nidn }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-600">
                                        {{ $item['jumlah_bimbingan'] }}
                                    </td>
                                    <td class="px-6 py-4 text-sm">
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
                                                class="block w-28 rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                            >
                                        </form>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <select
                                            name="is_available"
                                            form="capacity-{{ $item['dosen']->id }}"
                                            class="rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                            <option value="1" @selected((string) $isAvailable === '1')>Tersedia</option>
                                            <option value="0" @selected((string) $isAvailable === '0')>Tidak tersedia</option>
                                        </select>
                                    </td>
                                    <td class="px-6 py-4 text-sm">
                                        <x-primary-button form="capacity-{{ $item['dosen']->id }}">
                                            Simpan
                                        </x-primary-button>
                                        <p class="mt-1 text-xs text-gray-500">
                                            Sisa kuota: {{ $item['sisa_kuota'] }}
                                        </p>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-6 text-sm text-gray-600">
                                        Belum ada data dosen.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>

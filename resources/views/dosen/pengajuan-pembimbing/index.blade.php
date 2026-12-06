<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Pengajuan Mahasiswa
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
                <div class="flex flex-col justify-between gap-2 sm:flex-row">
                    <h3 class="text-lg font-semibold text-gray-900">
                        Kapasitas bimbingan
                    </h3>
                    @if ($kapasitas)
                        <p class="text-sm text-gray-600">
                            {{ $jumlahBimbingan }} dari {{ $kapasitas->kuota_maksimal }} mahasiswa
                            · {{ $kapasitas->is_available ? 'Tersedia' : 'Tidak tersedia' }}
                        </p>
                    @else
                        <p class="text-sm text-amber-700">
                            Kapasitas belum diatur oleh korprodi.
                        </p>
                    @endif
                </div>
            </section>

            <section class="overflow-hidden rounded-lg bg-white shadow-sm">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">
                        Daftar pengajuan
                    </h3>
                </div>

                @if ($pengajuan->isEmpty())
                    <p class="px-6 pb-6 text-gray-600">
                        Belum ada mahasiswa yang mengajukan Anda sebagai dosen pembimbing.
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Mahasiswa</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Posisi</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Catatan</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium uppercase text-gray-500">Status / Tindakan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach ($pengajuan as $item)
                                    <tr>
                                        <td class="px-6 py-4 align-top text-sm text-gray-900">
                                            <div class="font-medium">{{ $item->mahasiswa->user->name }}</div>
                                            <div class="text-gray-500">{{ $item->mahasiswa->nim }}</div>
                                            <div class="text-gray-500">{{ $item->mahasiswa->user->email }}</div>
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-700">
                                            <span class="inline-flex rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
                                                {{ $item->posisiLabel() }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-600">
                                            {{ $item->catatan_mahasiswa ?: '-' }}
                                            @if ($item->alasan_penolakan)
                                                <p class="mt-2 text-red-700">
                                                    Alasan penolakan: {{ $item->alasan_penolakan }}
                                                </p>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-600">
                                            {{ $item->tanggal_pengajuan?->format('d/m/Y H:i') ?? '-' }}
                                        </td>
                                        <td class="px-6 py-4 align-top text-sm text-gray-600">
                                            <p class="mb-3 font-medium capitalize">{{ $item->status }}</p>

                                            @if ($item->status === 'pending')
                                                <div class="flex flex-col gap-3">
                                                    <form
                                                        method="POST"
                                                        action="{{ route('dosen.pengajuan-pembimbing.approve', $item->id) }}"
                                                    >
                                                        @csrf
                                                        @method('PATCH')
                                                        <x-primary-button>
                                                            Setujui
                                                        </x-primary-button>
                                                    </form>

                                                    <form
                                                        method="POST"
                                                        action="{{ route('dosen.pengajuan-pembimbing.reject', $item->id) }}"
                                                        class="space-y-2"
                                                    >
                                                        @csrf
                                                        @method('PATCH')
                                                        <textarea
                                                            name="alasan_penolakan"
                                                            rows="2"
                                                            maxlength="1000"
                                                            required
                                                            placeholder="Alasan penolakan"
                                                            class="block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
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
            </section>
        </div>
    </div>
</x-app-layout>

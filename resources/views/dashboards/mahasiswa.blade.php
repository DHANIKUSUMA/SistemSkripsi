<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard Mahasiswa
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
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

                <a
                    href="{{ route('mahasiswa.pengajuan-pembimbing.index') }}"
                    class="mt-6 inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                >
                    Ajukan Dosen Pembimbing
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
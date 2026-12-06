<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard Admin
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="text-lg font-bold">
                    Selamat datang, {{ $user->name }}
                </h3>

                <p class="mt-2 text-gray-600">
                    Anda login sebagai Administrator.
                </p>

                <p class="mt-4">
                    Kelola akun dan hak akses pengguna sistem.
                </p>

                <div class="mt-6 flex flex-wrap gap-3">
                    <a
                        href="{{ route('admin.users.index') }}"
                        class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                    >
                        Kelola Akun Pengguna
                    </a>

                    <a
                        href="{{ route('admin.siakad-sync.index') }}"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        Sinkronisasi SISRI / SIAKAD
                    </a>

                    <a
                        href="{{ route('admin.siakad-logs.index') }}"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        Log Sinkronisasi
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
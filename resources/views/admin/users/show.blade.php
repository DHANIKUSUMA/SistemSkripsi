<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Detail Akun Pengguna
            </h2>

            <a
                href="{{ route('admin.users.edit', $user) }}"
                class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
            >
                Ubah Akun
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <div class="rounded-lg bg-white p-6 shadow-sm">
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium uppercase text-gray-500">Nama</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $user->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase text-gray-500">Email</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $user->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase text-gray-500">Role</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ ucfirst($user->role) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase text-gray-500">Status Akun</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</dd>
                    </div>
                </dl>

                @if ($user->mahasiswa)
                    <div class="mt-6 border-t border-gray-200 pt-6">
                        <h3 class="text-sm font-semibold text-gray-800">Profil Mahasiswa</h3>
                        <dl class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-medium uppercase text-gray-500">NIM</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ $user->mahasiswa->nim ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase text-gray-500">Program Studi</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ $user->mahasiswa->program_studi ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase text-gray-500">Angkatan</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ $user->mahasiswa->angkatan ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase text-gray-500">Status Registrasi</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ $user->mahasiswa->status_registrasi }}</dd>
                            </div>
                        </dl>
                    </div>
                @elseif ($user->dosen)
                    <div class="mt-6 border-t border-gray-200 pt-6">
                        <h3 class="text-sm font-semibold text-gray-800">Profil Dosen</h3>
                        <dl class="mt-3">
                            <div>
                                <dt class="text-xs font-medium uppercase text-gray-500">NIDN</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ $user->dosen->nidn ?? '-' }}</dd>
                            </div>
                        </dl>
                    </div>
                @endif

                <div class="mt-6">
                    <a
                        href="{{ route('admin.users.index') }}"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50"
                    >
                        Kembali ke Daftar
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

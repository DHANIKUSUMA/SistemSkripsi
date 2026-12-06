<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Manajemen Akun Pengguna</h1>
                <p class="mt-1 text-sm text-muted">Kelola akun, hak akses, dan status aktivasi pengguna sistem.</p>
            </div>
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

        <x-ui.card>
            <form method="GET" action="{{ route('admin.users.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <x-input-label for="search" value="Cari Nama / Email / NIM / NIDN" />
                    <x-text-input
                        id="search"
                        name="search"
                        type="text"
                        class="mt-1 block w-full"
                        :value="$search"
                        placeholder="Kata kunci..."
                    />
                </div>

                <div>
                    <x-input-label for="role" value="Filter Role" />
                    <select id="role" name="role" class="sisri-select mt-1">
                        <option value="">Semua Role</option>
                        @foreach ($roles as $roleOption)
                            <option value="{{ $roleOption }}" @selected($roleFilter === $roleOption)>
                                {{ ucfirst($roleOption) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <x-input-label for="status" value="Filter Status" />
                    <select id="status" name="status" class="sisri-select mt-1">
                        <option value="">Semua Status</option>
                        <option value="active" @selected($statusFilter === 'active')>Aktif</option>
                        <option value="inactive" @selected($statusFilter === 'inactive')>Nonaktif</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <x-primary-button>Filter</x-primary-button>
                    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center rounded-xl border border-line bg-white px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:bg-canvas">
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
                            <th>Identitas</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Profil Terkait</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $account)
                            <tr>
                                <td>
                                    <div class="font-semibold text-ink">{{ $account->name }}</div>
                                    <div class="text-xs text-muted">{{ $account->email }}</div>
                                    <div class="mt-0.5 text-[11px] {{ $account->google_id ? 'text-emerald-600' : 'text-muted' }}">
                                        {{ $account->google_id ? 'Google OAuth terhubung' : 'Belum tertaut Google' }}
                                    </div>
                                </td>
                                <td>
                                    <x-ui.badge tone="info">{{ ucfirst($account->role) }}</x-ui.badge>
                                </td>
                                <td>
                                    @if ($account->is_active)
                                        <x-ui.badge tone="success" dot>Aktif</x-ui.badge>
                                    @else
                                        <x-ui.badge tone="danger" dot>Nonaktif</x-ui.badge>
                                    @endif
                                </td>
                                <td class="text-muted">
                                    @if ($account->mahasiswa)
                                        <div class="text-xs">NIM: <span class="font-medium text-ink">{{ $account->mahasiswa->nim ?? '-' }}</span></div>
                                        <div class="text-xs">Prodi: {{ $account->mahasiswa->program_studi ?? '-' }}</div>
                                        <div class="text-xs">Angkatan: {{ $account->mahasiswa->angkatan ?? '-' }} &middot; Registrasi: {{ $account->mahasiswa->status_registrasi }}</div>
                                    @elseif ($account->dosen)
                                        <div class="text-xs">NIDN: <span class="font-medium text-ink">{{ $account->dosen->nidn ?? '-' }}</span></div>
                                    @else
                                        <span class="text-xs text-muted">Akun {{ $account->role }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <a href="{{ route('admin.users.show', $account) }}" class="inline-flex items-center rounded-lg border border-line bg-white px-3 py-1.5 text-xs font-semibold text-ink transition hover:bg-canvas">
                                            Detail
                                        </a>
                                        <a href="{{ route('admin.users.edit', $account) }}" class="inline-flex items-center rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-brand-700">
                                            Ubah
                                        </a>
                                        @if ($account->id !== auth()->id())
                                            <form method="POST" action="{{ route('admin.users.toggle-status', $account) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="inline-flex items-center rounded-lg px-3 py-1.5 text-xs font-semibold text-white transition {{ $account->is_active ? 'bg-red-600 hover:bg-red-700' : 'bg-emerald-600 hover:bg-emerald-700' }}">
                                                    {{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <x-ui.empty-state icon="users" title="Tidak ada akun pengguna" message="Tidak ada akun pengguna yang sesuai." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="border-t border-line px-6 py-4">
                    {{ $users->links() }}
                </div>
            @endif
        </x-ui.card>
    </div>
</x-app-layout>

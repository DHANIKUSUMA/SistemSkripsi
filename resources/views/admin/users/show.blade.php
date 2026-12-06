<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Detail Akun Pengguna</h1>
                <p class="mt-1 text-sm text-muted">Informasi akun dan profil akademik terkait.</p>
            </div>
            <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex items-center gap-2 rounded-xl bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700">
                <x-icon name="pencil" class="h-4 w-4" />
                Ubah Akun
            </a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl space-y-6">
        <x-ui.card title="Informasi Akun" icon="user-round">
            <div class="mb-6 flex items-center gap-4">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-xl font-bold text-brand-600 ring-1 ring-brand-100">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </span>
                <div class="min-w-0">
                    <p class="truncate text-lg font-bold text-ink">{{ $user->name }}</p>
                    <p class="text-sm text-muted">{{ $user->email }}</p>
                </div>
            </div>

            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-line bg-canvas p-4">
                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-muted">Role</dt>
                    <dd class="mt-1.5"><x-ui.badge tone="info">{{ ucfirst($user->role) }}</x-ui.badge></dd>
                </div>
                <div class="rounded-xl border border-line bg-canvas p-4">
                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-muted">Status Akun</dt>
                    <dd class="mt-1.5">
                        @if ($user->is_active)
                            <x-ui.badge tone="success" dot>Aktif</x-ui.badge>
                        @else
                            <x-ui.badge tone="danger" dot>Nonaktif</x-ui.badge>
                        @endif
                    </dd>
                </div>
            </dl>
        </x-ui.card>

        @if ($user->mahasiswa)
            <x-ui.card title="Profil Mahasiswa" icon="graduation-cap">
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="rounded-xl border border-line bg-canvas p-4">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-muted">NIM</dt>
                        <dd class="mt-1 text-sm font-semibold text-ink">{{ $user->mahasiswa->nim ?? '-' }}</dd>
                    </div>
                    <div class="rounded-xl border border-line bg-canvas p-4">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-muted">Program Studi</dt>
                        <dd class="mt-1 text-sm font-semibold text-ink">{{ $user->mahasiswa->program_studi ?? '-' }}</dd>
                    </div>
                    <div class="rounded-xl border border-line bg-canvas p-4">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-muted">Angkatan</dt>
                        <dd class="mt-1 text-sm font-semibold text-ink">{{ $user->mahasiswa->angkatan ?? '-' }}</dd>
                    </div>
                    <div class="rounded-xl border border-line bg-canvas p-4">
                        <dt class="text-[11px] font-semibold uppercase tracking-wider text-muted">Status Registrasi</dt>
                        <dd class="mt-1 text-sm font-semibold text-ink">{{ $user->mahasiswa->status_registrasi }}</dd>
                    </div>
                </dl>
            </x-ui.card>
        @elseif ($user->dosen)
            <x-ui.card title="Profil Dosen" icon="users">
                <div class="max-w-sm rounded-xl border border-line bg-canvas p-4">
                    <dt class="text-[11px] font-semibold uppercase tracking-wider text-muted">NIDN</dt>
                    <dd class="mt-1 text-sm font-semibold text-ink">{{ $user->dosen->nidn ?? '-' }}</dd>
                </div>
            </x-ui.card>
        @endif

        <div>
            <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-line bg-white px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:bg-canvas">
                <x-icon name="arrow-left" class="h-4 w-4" />
                Kembali ke Daftar
            </a>
        </div>
    </div>
</x-app-layout>

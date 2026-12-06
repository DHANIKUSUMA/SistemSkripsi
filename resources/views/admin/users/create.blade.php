<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Tambah Akun Pengguna</h1>
            <p class="mt-1 text-sm text-muted">Buat akun baru beserta profil akademik yang sesuai.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl">
        <x-ui.card>
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-6">
                @csrf

                @include('admin.users.partials.form-fields', ['user' => null])

                <div class="flex flex-wrap items-center gap-3 border-t border-line pt-6">
                    <x-primary-button>
                        <x-icon name="check" class="h-4 w-4" />
                        Simpan Akun
                    </x-primary-button>
                    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center rounded-xl border border-line bg-white px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:bg-canvas">
                        Batal
                    </a>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>

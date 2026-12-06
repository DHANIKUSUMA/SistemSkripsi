<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Ubah Akun Pengguna</h1>
            <p class="mt-1 text-sm text-muted">Perbarui data akun dan hak akses pengguna.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl">
        <x-ui.card>
            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-6">
                @csrf
                @method('PUT')

                @include('admin.users.partials.form-fields', ['user' => $user])

                <div class="flex flex-wrap items-center gap-3 border-t border-line pt-6">
                    <x-primary-button>
                        <x-icon name="check" class="h-4 w-4" />
                        Simpan Perubahan
                    </x-primary-button>
                    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center rounded-xl border border-line bg-white px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:bg-canvas">
                        Kembali
                    </a>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>

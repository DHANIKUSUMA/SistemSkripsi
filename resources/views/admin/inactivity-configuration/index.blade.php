<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">Konfigurasi Threshold Auto-Flagging</h1>
            <p class="mt-1 text-sm text-muted">Atur ambang batas hari untuk status peringatan dan pasif mahasiswa.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl space-y-6">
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

        <x-ui.card title="Pengaturan Threshold" icon="settings-2">
            <p class="text-sm text-muted">
                Perubahan berlaku pada evaluasi inaktivitas berikutnya. Menyimpan threshold tidak langsung menjalankan evaluasi atau mengirim notifikasi.
            </p>

            <form method="POST" action="{{ route('admin.inactivity-configuration.update') }}" class="mt-6 space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div class="rounded-xl border border-amber-100 bg-amber-50/60 p-4">
                        <x-input-label for="warning_days" value="Threshold Peringatan (hari)" />
                        <x-text-input
                            id="warning_days"
                            name="warning_days"
                            type="number"
                            min="1"
                            step="1"
                            class="mt-1 block w-full"
                            :value="old('warning_days', $thresholds['warning_days'])"
                            required
                        />
                        @error('warning_days')
                            <p class="mt-1.5 text-sm font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="rounded-xl border border-red-100 bg-red-50/60 p-4">
                        <x-input-label for="passive_days" value="Threshold Pasif (hari)" />
                        <x-text-input
                            id="passive_days"
                            name="passive_days"
                            type="number"
                            min="1"
                            step="1"
                            class="mt-1 block w-full"
                            :value="old('passive_days', $thresholds['passive_days'])"
                            required
                        />
                        @error('passive_days')
                            <p class="mt-1.5 text-sm font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <p class="text-sm text-muted">
                    Threshold Peringatan harus lebih kecil daripada threshold Pasif.
                </p>

                <x-primary-button>
                    <x-icon name="check" class="h-4 w-4" />
                    Simpan Threshold
                </x-primary-button>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>

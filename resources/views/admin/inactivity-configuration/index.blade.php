<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Konfigurasi Threshold Auto-Flagging
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto space-y-6 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-700" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-700" role="alert">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <section class="rounded-lg bg-white p-6 shadow-sm">
                <p class="text-sm text-gray-600">
                    Perubahan berlaku pada evaluasi inaktivitas berikutnya. Menyimpan threshold tidak langsung menjalankan evaluasi atau mengirim notifikasi.
                </p>

                <form method="POST" action="{{ route('admin.inactivity-configuration.update') }}" class="mt-6 space-y-6">
                    @csrf
                    @method('PUT')

                    <div>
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
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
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
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <p class="text-sm text-gray-600">
                        Threshold Peringatan harus lebih kecil daripada threshold Pasif.
                    </p>

                    <x-primary-button>
                        Simpan Threshold
                    </x-primary-button>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>

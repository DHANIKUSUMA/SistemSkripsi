<x-guest-layout>

    <div class="mb-6 text-center">
        <h1 class="text-2xl font-bold text-gray-800">
            Sistem Pemantauan Skripsi
        </h1>

        <p class="mt-2 text-sm text-gray-500">
            Universitas Trunojoyo Madura
        </p>
    </div>

    <div class="mb-6 text-center">
        <p class="text-sm text-gray-600">
            @if (app()->environment(['local', 'testing']))
                Login email/password tersedia untuk pengembangan lokal.
            @else
                Silakan masuk menggunakan akun Google kampus Anda.
            @endif
        </p>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-md bg-red-50 p-4 text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if (app()->environment(['local', 'testing']))
        <form method="POST" action="{{ route('login') }}" class="mb-6 space-y-4">
            @csrf

            <div>
                <x-input-label for="email" :value="__('Email akun dummy')" />
                <x-text-input
                    id="email"
                    class="mt-1 block w-full"
                    type="email"
                    name="email"
                    :value="old('email')"
                    required
                    autofocus
                    autocomplete="username"
                />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password" :value="__('Password lokal')" />
                <x-text-input
                    id="password"
                    class="mt-1 block w-full"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <x-primary-button class="w-full justify-center">
                Login akun dummy
            </x-primary-button>
        </form>

        <div class="mb-6 border-t border-gray-200"></div>
    @endif

    <a
        href="{{ route('google.redirect') }}"
        class="flex w-full items-center justify-center gap-3
               rounded-md border border-gray-300 bg-white
               px-4 py-3 font-medium text-gray-700
               shadow-sm transition hover:bg-gray-50"
    >
        <svg
            class="h-5 w-5"
            viewBox="0 0 48 48"
            xmlns="http://www.w3.org/2000/svg"
        >
            <path fill="#EA4335"
                d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85
                C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22
                l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"
            />
            <path fill="#4285F4"
                d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02
                h12.94c-.58 2.96-2.24 5.48-4.7 7.18l7.19 5.59
                c4.2-3.87 6.55-9.57 6.55-17.24z"
            />
            <path fill="#FBBC05"
                d="M10.53 28.59A14.4 14.4 0 0 1 9.75 24
                c0-1.59.27-3.13.76-4.59l-7.98-6.19A23.9
                23.9 0 0 0 0 24c0 3.87.93 7.55 2.56
                10.78l7.97-6.19z"
            />
            <path fill="#34A853"
                d="M24 48c6.48 0 11.93-2.13 15.9-5.79
                l-7.19-5.59c-2 1.35-4.57 2.15-8.71
                2.15-6.26 0-11.57-4.22-13.46-9.91
                l-7.98 6.19C6.51 42.62 14.62 48 24 48z"
            />
        </svg>

        Login dengan Google Kampus
    </a>

    <div class="mt-6 text-center text-xs text-gray-500">
        Akses hanya untuk akun resmi Universitas Trunojoyo Madura.
    </div>

</x-guest-layout>

<x-guest-layout>
    <div class="text-center">
        <h1 class="text-2xl font-bold tracking-tight text-ink">Selamat datang kembali</h1>
        <p class="mt-1.5 text-sm text-muted">
            Masuk untuk melanjutkan pemantauan skripsi Anda.
        </p>
    </div>

    @if ($errors->any())
        <x-ui.alert tone="danger" class="mt-6">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </x-ui.alert>
    @endif

    @if (app()->environment(['local', 'testing']))
        <div class="mt-6 rounded-xl border border-brand-200 bg-brand-50 px-3.5 py-2.5 text-xs text-brand-700">
            Login email/password tersedia untuk pengembangan lokal.
        </div>

        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
            @csrf

            <div>
                <x-input-label for="email" :value="__('Email akun')" />
                <x-text-input
                    id="email"
                    class="mt-1 block w-full"
                    type="email"
                    name="email"
                    :value="old('email')"
                    placeholder="nama@trunojoyo.ac.id"
                    required
                    autofocus
                    autocomplete="username"
                />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password" :value="__('Kata sandi')" />
                <x-text-input
                    id="password"
                    class="mt-1 block w-full"
                    type="password"
                    name="password"
                    placeholder="••••••••"
                    required
                    autocomplete="current-password"
                />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <x-primary-button class="w-full justify-center">
                <x-icon name="lock" class="h-4 w-4" />
                Masuk
            </x-primary-button>
        </form>

        <div class="my-6 flex items-center gap-3">
            <span class="h-px flex-1 bg-line"></span>
            <span class="text-[11px] font-medium uppercase tracking-wider text-muted">atau</span>
            <span class="h-px flex-1 bg-line"></span>
        </div>
    @else
        <div class="mt-6 text-center text-sm text-muted">
            Silakan masuk menggunakan akun Google kampus Anda.
        </div>
    @endif

    <a
        href="{{ route('google.redirect') }}"
        class="mt-2 flex w-full items-center justify-center gap-3 rounded-xl border border-line bg-white px-4 py-3 text-sm font-semibold text-ink shadow-sm transition hover:border-brand-200 hover:bg-brand-50"
    >
        <svg class="h-5 w-5" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z" />
            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.24 5.48-4.7 7.18l7.19 5.59c4.2-3.87 6.55-9.57 6.55-17.24z" />
            <path fill="#FBBC05" d="M10.53 28.59A14.4 14.4 0 0 1 9.75 24c0-1.59.27-3.13.76-4.59l-7.98-6.19A23.9 23.9 0 0 0 0 24c0 3.87.93 7.55 2.56 10.78l7.97-6.19z" />
            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.9-5.79l-7.19-5.59c-2 1.35-4.57 2.15-8.71 2.15-6.26 0-11.57-4.22-13.46-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z" />
        </svg>
        Login dengan Google Kampus
    </a>
</x-guest-layout>

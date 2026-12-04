<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class GoogleAuthController extends Controller
{
    /**
     * Domain email yang diperbolehkan.
     */
    private const STUDENT_DOMAIN = 'student.trunojoyo.ac.id';

    private const STAFF_DOMAIN = 'trunojoyo.ac.id';

    /**
     * Mengarahkan pengguna ke Google.
     */
    public function redirect()
    {
        return Socialite::driver('google')
            ->with([
                'prompt' => 'select_account',
            ])
            ->redirect();
    }

    /**
     * Menangani callback Google.
     */
    public function callback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException $e) {
            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Sesi autentikasi Google tidak valid. Silakan coba lagi.',
                ]);
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('login')
                ->withErrors([
                    'email' => 'Autentikasi Google gagal. Silakan coba lagi.',
                ]);
        }

        $email = strtolower(trim($googleUser->getEmail() ?? ''));
        $googleId = $googleUser->getId();
        $googleName = $googleUser->getName() ?: 'Pengguna Kampus';

        $raw = $googleUser->getRaw();

        // Pastikan informasi email tersedia.
        if (!$email || !$googleId || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->rejectLogin('Informasi akun Google tidak lengkap.');
        }

        // Pastikan email sudah diverifikasi Google.
        $emailVerified = filter_var(
            $raw['email_verified'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );

        if (!$emailVerified) {
            return $this->rejectLogin('Email Google belum terverifikasi.');
        }

        // Ambil domain email.
        $domain = strtolower(substr(strrchr($email, '@'), 1));

        // Periksa klaim hosted domain Google Workspace.
        $hostedDomain = strtolower($raw['hd'] ?? '');

        $allowedHostedDomains = config(
            'services.google.allowed_hosted_domains',
            []
        );

        if (
            !$hostedDomain ||
            !in_array($hostedDomain, $allowedHostedDomains, true)
        ) {
            return $this->rejectLogin(
                'Akun Google bukan anggota organisasi Workspace yang diizinkan.'
            );
}

        // Identifikasi jenis akun.
        if ($domain === self::STUDENT_DOMAIN) {
            $roleType = 'mahasiswa';
        } elseif ($domain === self::STAFF_DOMAIN) {
            $roleType = 'staff';
        } else {
            return $this->rejectLogin(
                'Gunakan email resmi Universitas Trunojoyo Madura.'
            );
        }

        try {
            $user = DB::transaction(function () use (
                $email,
                $googleId,
                $googleName,
                $roleType
            ) {

                // Cari akun berdasarkan ID Google terlebih dahulu.
                $user = User::where('google_id', $googleId)->first();

                // Jika belum ditemukan, cari berdasarkan email.
                if (!$user) {
                    $user = User::where('email', $email)->first();
                }

                // Jika mahasiswa belum memiliki akun lokal,
                // buat akun dan profil secara otomatis.
                if (!$user && $roleType === 'mahasiswa') {

                    $user = User::create([
                        'name' => $googleName,
                        'email' => $email,
                        'google_id' => $googleId,
                        'password' => Str::random(64),
                        'role' => 'mahasiswa',
                        'is_active' => true,
                    ]);

                    $user->forceFill([
                        'email_verified_at' => now(),
                    ])->save();

                    $user->mahasiswa()->create([
                        'status_registrasi' => 'aktif',
                    ]);
                }

                // Akun non-mahasiswa wajib sudah terdaftar.
                if (!$user && $roleType === 'staff') {
                    abort(403, 'Akun Anda belum terdaftar dalam sistem.');
                }

                // Periksa role sesuai domain.
                if ($roleType === 'mahasiswa' && $user->role !== 'mahasiswa') {
                    abort(403, 'Role akun tidak sesuai dengan domain mahasiswa.');
                }

                if (
                    $roleType === 'staff' &&
                    !in_array($user->role, ['dosen', 'korprodi', 'admin'], true)
                ) {
                    abort(403, 'Role akun tidak diizinkan untuk domain tersebut.');
                }

                // Cegah satu akun lokal ditautkan ke Google ID berbeda.
                if (
                    $user->google_id !== null &&
                    $user->google_id !== $googleId
                ) {
                    abort(403, 'Akun sudah terhubung dengan Google lain.');
                }

                // Cegah perubahan email diam-diam pada akun yang
                // sudah terhubung dengan Google.
                if (
                    $user->google_id !== null &&
                    strtolower($user->email) !== $email
                ) {
                    abort(403, 'Email Google tidak sesuai dengan akun terhubung.');
                }

                // Akun harus aktif.
                if (!$user->is_active) {
                    abort(403, 'Akun Anda sedang dinonaktifkan.');
                }

                // Tautkan Google ID untuk akun yang sudah terdaftar.
                if ($user->google_id === null) {
                    $user->forceFill([
                        'google_id' => $googleId,
                        'email_verified_at' => $user->email_verified_at ?? now(),
                    ])->save();
                }

                // Pastikan profil mahasiswa tersedia.
                if ($user->role === 'mahasiswa') {
                    $user->mahasiswa()->firstOrCreate(
                        [],
                        ['status_registrasi' => 'aktif']
                    );
                }

                return $user;
            });

            // Login menggunakan session Laravel.
            Auth::login($user);

            request()->session()->regenerate();

            return redirect()->intended(route('dashboard'));

        } catch (Throwable $e) {

            if (
                $e instanceof HttpExceptionInterface &&
                $e->getStatusCode() === 403
            ) {
                return $this->rejectLogin($e->getMessage());
            }

            report($e);

            return $this->rejectLogin(
                'Terjadi kesalahan saat memproses akun. Silakan hubungi administrator.'
            );
        }
    }

    /**
     * Menolak akses pengguna.
     */
    private function rejectLogin(string $message)
    {
        return redirect()
            ->route('login')
            ->withErrors([
                'email' => $message,
            ]);
    }
}

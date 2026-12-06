<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    private const LOCAL_LOGIN_PASSWORD = 'password';

    private const LOCAL_DEFAULT_ADVISOR_QUOTA = 5;

    public function run(): void
    {
        $isLocal = app()->environment('local');

        $accounts = [
            [
                'email' => env('INITIAL_ADMIN_EMAIL'),
                'name' => 'Administrator',
                'role' => 'admin',
            ],
            [
                'email' => env('INITIAL_KORPRODI_EMAIL'),
                'name' => 'Koordinator Program Studi',
                'role' => 'korprodi',
            ],
            [
                'email' => env('INITIAL_DOSEN_EMAIL'),
                'name' => 'Dosen',
                'role' => 'dosen',
            ],
        ];

        foreach ($accounts as $account) {

            if (empty($account['email'])) {
                $this->command->warn(
                    "Email untuk role {$account['role']} belum dikonfigurasi."
                );

                continue;
            }

            $email = strtolower(trim($account['email']));

            // Pastikan akun non-mahasiswa menggunakan domain staf.
            if (! str_ends_with($email, '@trunojoyo.ac.id')) {
                $this->command->error(
                    "Email {$email} tidak menggunakan domain staf."
                );

                continue;
            }

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $account['name'],
                    'password' => $isLocal
                        ? self::LOCAL_LOGIN_PASSWORD
                        : Str::random(64),
                    'role' => $account['role'],
                    'is_active' => true,
                ]
            );

            $attributes = [
                'role' => $account['role'],
                'is_active' => true,
            ];

            if ($isLocal) {
                $attributes['password'] = self::LOCAL_LOGIN_PASSWORD;
            }

            $user->forceFill($attributes)->save();

            // Buat profil dosen.
            if ($account['role'] === 'dosen') {
                $dosen = $user->dosen()->firstOrCreate([]);

                if ($isLocal) {
                    $dosen->kapasitasPembimbing()->firstOrCreate([], [
                        'kuota_maksimal' => self::LOCAL_DEFAULT_ADVISOR_QUOTA,
                        'is_available' => true,
                    ]);
                }
            }

            $this->command->info(
                "Akun {$account['role']} tersedia: {$email}"
            );
        }
    }
}

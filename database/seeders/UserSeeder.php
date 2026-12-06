<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\KapasitasPembimbing;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\Skripsi\InactivityEvaluationService;
use App\Services\Skripsi\InactivityThresholdService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    private const LOCAL_LOGIN_PASSWORD = 'password';

    private const DEFAULT_ADVISOR_QUOTA = 5;

    public function run(): void
    {
        $isLocal = app()->environment(['local', 'testing']);
        $accounts = [
            [
                'email' => 'admin@trunojoyo.ac.id',
                'legacy_email' => 'admin@demo.test',
                'name' => 'Administrator Demo',
                'role' => 'admin',
                'program_studi' => null,
            ],
            [
                'email' => 'doni.abdul.fatah@trunojoyo.ac.id',
                'legacy_email' => 'doni.abdul.fatah@demo.test',
                'name' => 'Doni Abdul Fatah, S.Kom., M.Kom.',
                'role' => 'korprodi',
                'program_studi' => 'Sistem Informasi',
            ],
            [
                'email' => 'achmad.yasid@trunojoyo.ac.id',
                'legacy_email' => 'achmad.yasid@demo.test',
                'name' => 'Achmad Yasid, S.Kom., M.Kom.',
                'role' => 'dosen',
                'program_studi' => null,
            ],
            [
                'email' => 'budi.dwi.satoto@trunojoyo.ac.id',
                'legacy_email' => 'budi.dwi.satoto@demo.test',
                'name' => 'Dr. Budi Dwi Satoto, ST., M.Kom.',
                'role' => 'dosen',
                'program_studi' => null,
            ],
            [
                'email' => 'yeni.kustiyahningsih@trunojoyo.ac.id',
                'legacy_email' => 'yeni.kustiyahningsih@demo.test',
                'name' => 'Dr. Yeni Kustiyahningsih, S.Kom., M.Kom.',
                'role' => 'dosen',
                'program_studi' => null,
            ],
            [
                'email' => 'budi.soesilo@trunojoyo.ac.id',
                'legacy_email' => 'budi.soesilo@demo.test',
                'name' => 'Drs. Budi Soesilo, M.T.',
                'role' => 'dosen',
                'program_studi' => null,
            ],
            [
                'email' => 'eza.rahmanita@trunojoyo.ac.id',
                'legacy_email' => 'eza.rahmanita@demo.test',
                'name' => 'Eza Rahmanita, ST., MT',
                'role' => 'dosen',
                'program_studi' => null,
            ],
        ];

        foreach ($accounts as $account) {
            $user = $this->upsertUser(
                email: $account['email'],
                name: $account['name'],
                role: $account['role'],
                programStudi: $account['program_studi'],
                legacyEmail: $account['legacy_email'],
                isLocal: $isLocal,
            );

            if ($account['role'] === 'dosen') {
                $dosen = Dosen::updateOrCreate(
                    ['user_id' => $user->id],
                    ['nidn' => null]
                );

                KapasitasPembimbing::firstOrCreate(
                    ['dosen_id' => $dosen->id],
                    [
                        'kuota_maksimal' => self::DEFAULT_ADVISOR_QUOTA,
                        'is_available' => true,
                    ]
                );
            }
        }

        $thresholds = app(InactivityThresholdService::class)->current();
        $warningDays = $thresholds['warning_days'];
        $passiveDays = $thresholds['passive_days'];

        if ($passiveDays <= $warningDays) {
            throw new \RuntimeException('Ambang batas pasif harus lebih besar daripada ambang batas peringatan.');
        }

        $warningDaysBelowPassive = min($warningDays + 1, $passiveDays - 1);
        $students = [
            [
                'nim' => '240411100001',
                'name' => 'Mahasiswa Demo Aktif 1',
                'days_inactive' => 0,
            ],
            [
                'nim' => '240411100002',
                'name' => 'Mahasiswa Demo Aktif 2',
                'days_inactive' => max(0, $warningDays - 1),
            ],
            [
                'nim' => '240411100003',
                'name' => 'Mahasiswa Demo Peringatan 1',
                'days_inactive' => $warningDays,
            ],
            [
                'nim' => '240411100004',
                'name' => 'Mahasiswa Demo Peringatan 2',
                'days_inactive' => $warningDaysBelowPassive,
            ],
            [
                'nim' => '240411100005',
                'name' => 'Mahasiswa Demo Pasif',
                'days_inactive' => $passiveDays,
            ],
        ];

        $inactivityEvaluator = app(InactivityEvaluationService::class);

        foreach ($students as $studentData) {
            $user = $this->upsertUser(
                email: "{$studentData['nim']}@student.trunojoyo.ac.id",
                name: $studentData['name'],
                role: 'mahasiswa',
                programStudi: null,
                legacyEmail: "{$studentData['nim']}@student.demo.test",
                isLocal: $isLocal,
            );

            $mahasiswa = Mahasiswa::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nim' => $studentData['nim'],
                    'program_studi' => 'Sistem Informasi',
                    'angkatan' => 2024,
                    'status_registrasi' => 'aktif',
                ]
            );
            $mahasiswa->aktivitas_terakhir_at = now()->subDays($studentData['days_inactive']);
            $mahasiswa->save();

            $inactivityEvaluator->evaluateMahasiswa($mahasiswa);
        }
    }

    private function upsertUser(
        string $email,
        string $name,
        string $role,
        ?string $programStudi,
        ?string $legacyEmail,
        bool $isLocal,
    ): User {
        $user = User::where('email', $email)->first();

        if ($user === null && $legacyEmail !== null) {
            $user = User::where('email', $legacyEmail)->first();
        }

        $user ??= new User;
        $isNew = ! $user->exists;
        $user->email = $email;

        $user->fill([
            'name' => $name,
            'role' => $role,
            'program_studi' => $programStudi,
            'is_active' => true,
        ]);

        if ($isLocal || $isNew) {
            $user->password = $isLocal
                ? self::LOCAL_LOGIN_PASSWORD
                : Str::random(64);
        }

        $user->save();

        return $user;
    }
}

<?php

namespace App\Services\Siakad;

use App\Events\SiakadSyncCompleted;
use App\Events\SiakadSyncFailed;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\Siakad\Contracts\SiakadClientInterface;
use App\Services\Siakad\Data\AcademicRegistrationData;
use App\Services\Siakad\Data\DosenProfileData;
use App\Services\Siakad\Data\MahasiswaProfileData;
use App\Services\Siakad\Data\SyncResultData;
use App\Services\Siakad\Exceptions\SiakadException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SiakadSyncService
{
    private const STAFF_ROLES = ['dosen', 'korprodi', 'admin'];

    public function __construct(
        private readonly SiakadClientInterface $client,
    ) {}

    public function syncMahasiswa(?string $identifier = null, ?int $triggeredByUserId = null): SyncResultData
    {
        return $this->executeSync(
            syncType: 'mahasiswa',
            identifier: $identifier,
            triggeredByUserId: $triggeredByUserId,
            handler: function (?string $cleanIdentifier): SyncResultData {
                $profiles = $this->client->fetchMahasiswaProfiles($cleanIdentifier);

                return $this->processBatch(
                    syncType: 'mahasiswa',
                    items: $profiles,
                    processor: fn (MahasiswaProfileData $item): array => $this->upsertMahasiswa($item)
                );
            }
        );
    }

    public function syncDosen(?string $identifier = null, ?int $triggeredByUserId = null): SyncResultData
    {
        return $this->executeSync(
            syncType: 'dosen',
            identifier: $identifier,
            triggeredByUserId: $triggeredByUserId,
            handler: function (?string $cleanIdentifier): SyncResultData {
                $profiles = $this->client->fetchDosenProfiles($cleanIdentifier);

                return $this->processBatch(
                    syncType: 'dosen',
                    items: $profiles,
                    processor: fn (DosenProfileData $item): array => $this->upsertDosen($item)
                );
            }
        );
    }

    public function syncRegistrasiAkademik(?string $identifier = null, ?int $triggeredByUserId = null): SyncResultData
    {
        return $this->executeSync(
            syncType: 'registrasi_akademik',
            identifier: $identifier,
            triggeredByUserId: $triggeredByUserId,
            handler: function (?string $cleanIdentifier): SyncResultData {
                $registrations = $this->client->fetchAcademicRegistrations($cleanIdentifier);

                return $this->processBatch(
                    syncType: 'registrasi_akademik',
                    items: $registrations,
                    processor: fn (AcademicRegistrationData $item): array => $this->upsertRegistrationStatus($item)
                );
            }
        );
    }

    /**
     * @return array{
     *     mahasiswa: SyncResultData,
     *     dosen: SyncResultData,
     *     registrasi_akademik: SyncResultData
     * }
     */
    public function syncAll(?string $identifier = null, ?int $triggeredByUserId = null): array
    {
        return [
            'mahasiswa' => $this->syncMahasiswa($identifier, $triggeredByUserId),
            'dosen' => $this->syncDosen($identifier, $triggeredByUserId),
            'registrasi_akademik' => $this->syncRegistrasiAkademik($identifier, $triggeredByUserId),
        ];
    }

    /**
     * @param  callable(?string): SyncResultData  $handler
     */
    private function executeSync(
        string $syncType,
        ?string $identifier,
        ?int $triggeredByUserId,
        callable $handler
    ): SyncResultData {
        $cleanIdentifier = $identifier !== null ? trim($identifier) : null;

        if ($cleanIdentifier === '') {
            $cleanIdentifier = null;
        }

        try {
            $result = $handler($cleanIdentifier);
        } catch (SiakadException $exception) {
            Log::error('Sinkronisasi SISRI/SIAKAD gagal.', [
                'sync_type' => $syncType,
                'has_identifier' => $cleanIdentifier !== null,
                'error_code' => $exception->errorCode,
                'http_status' => $exception->httpStatus,
                'triggered_by' => $triggeredByUserId,
            ]);

            event(new SiakadSyncFailed(
                syncType: $syncType,
                identifier: $cleanIdentifier,
                errorCode: $exception->errorCode,
                message: $exception->getMessage(),
                triggeredByUserId: $triggeredByUserId,
                occurredAt: CarbonImmutable::now(),
            ));

            throw $exception;
        }

        Log::info('Sinkronisasi SISRI/SIAKAD selesai.', [
            'sync_type' => $syncType,
            'has_identifier' => $cleanIdentifier !== null,
            'processed' => $result->processed,
            'created' => $result->created,
            'updated' => $result->updated,
            'unchanged' => $result->unchanged,
            'not_found' => $result->notFound,
            'conflicts' => $result->conflicts,
            'triggered_by' => $triggeredByUserId,
        ]);

        event(new SiakadSyncCompleted(
            syncType: $syncType,
            identifier: $cleanIdentifier,
            result: $result,
            triggeredByUserId: $triggeredByUserId,
            occurredAt: CarbonImmutable::now(),
        ));

        return $result;
    }

    /**
     * @template TItem
     *
     * @param  list<TItem>  $items
     * @param  callable(TItem): array{outcome: string, warning: ?string}  $processor
     */
    private function processBatch(string $syncType, array $items, callable $processor): SyncResultData
    {
        $counts = [
            'processed' => 0,
            'created' => 0,
            'updated' => 0,
            'unchanged' => 0,
            'not_found' => 0,
            'conflicts' => 0,
        ];
        $warnings = [];

        foreach ($items as $item) {
            $counts['processed']++;
            $outcome = $processor($item);
            $key = $outcome['outcome'];

            if (array_key_exists($key, $counts)) {
                $counts[$key]++;
            }

            if ($outcome['warning'] !== null) {
                $warnings[] = $outcome['warning'];
            }
        }

        return new SyncResultData(
            syncType: $syncType,
            processed: $counts['processed'],
            created: $counts['created'],
            updated: $counts['updated'],
            unchanged: $counts['unchanged'],
            notFound: $counts['not_found'],
            conflicts: $counts['conflicts'],
            warnings: $warnings,
        );
    }

    /**
     * @return array{outcome: string, warning: ?string}
     */
    private function upsertMahasiswa(MahasiswaProfileData $dto): array
    {
        return DB::transaction(function () use ($dto): array {
            $mahasiswaByNim = $dto->nim !== null
                ? Mahasiswa::where('nim', $dto->nim)->lockForUpdate()->first()
                : null;

            $userByEmail = $dto->email !== null
                ? User::where('email', $dto->email)->lockForUpdate()->first()
                : null;

            if (
                $mahasiswaByNim !== null &&
                $userByEmail !== null &&
                $mahasiswaByNim->user_id !== $userByEmail->id
            ) {
                return [
                    'outcome' => 'conflicts',
                    'warning' => "Konflik data mahasiswa untuk NIM {$dto->nim}: terhubung ke akun berbeda.",
                ];
            }

            if ($userByEmail !== null && $userByEmail->role !== 'mahasiswa') {
                return [
                    'outcome' => 'conflicts',
                    'warning' => "Konflik role untuk email {$dto->email}: bukan akun mahasiswa.",
                ];
            }

            if ($mahasiswaByNim === null && $userByEmail === null) {
                if ($dto->email === null) {
                    return [
                        'outcome' => 'conflicts',
                        'warning' => 'Mahasiswa baru dilewati karena email institusional tidak tersedia.',
                    ];
                }

                $user = User::create([
                    'name' => $dto->name ?? $dto->nim ?? $dto->email,
                    'email' => $dto->email,
                    'password' => Str::random(64),
                    'role' => 'mahasiswa',
                    'is_active' => true,
                ]);

                Mahasiswa::create([
                    'user_id' => $user->id,
                    'nim' => $dto->nim,
                    'program_studi' => $dto->programStudi,
                    'angkatan' => $dto->angkatan,
                    'status_registrasi' => $dto->statusRegistrasi ?? 'aktif',
                ]);

                return [
                    'outcome' => 'created',
                    'warning' => null,
                ];
            }

            if ($mahasiswaByNim !== null) {
                $mahasiswa = $mahasiswaByNim;
                $user = User::whereKey($mahasiswa->user_id)->lockForUpdate()->firstOrFail();

                if ($user->role !== 'mahasiswa') {
                    return [
                        'outcome' => 'conflicts',
                        'warning' => "Konflik role pada profil mahasiswa NIM {$dto->nim}.",
                    ];
                }
            } else {
                $user = $userByEmail;
                $mahasiswa = Mahasiswa::where('user_id', $user->id)->lockForUpdate()->first();

                if (
                    $mahasiswa !== null &&
                    $dto->nim !== null &&
                    $mahasiswa->nim !== null &&
                    $mahasiswa->nim !== $dto->nim
                ) {
                    return [
                        'outcome' => 'conflicts',
                        'warning' => "Konflik NIM pada akun {$user->email}: sudah terikat ke NIM lain.",
                    ];
                }
            }

            $dirty = false;

            if ($dto->name !== null && $user->name !== $dto->name) {
                $user->name = $dto->name;
            }

            if ($user->google_id === null && $dto->email !== null && $user->email !== $dto->email) {
                $user->email = $dto->email;
            }

            if ($user->isDirty()) {
                $user->save();
                $dirty = true;
            }

            if ($mahasiswa === null) {
                Mahasiswa::create([
                    'user_id' => $user->id,
                    'nim' => $dto->nim,
                    'program_studi' => $dto->programStudi,
                    'angkatan' => $dto->angkatan,
                    'status_registrasi' => $dto->statusRegistrasi ?? 'aktif',
                ]);

                return [
                    'outcome' => 'updated',
                    'warning' => null,
                ];
            }

            if ($dto->nim !== null && $mahasiswa->nim === null) {
                $mahasiswa->nim = $dto->nim;
            }

            if ($dto->programStudi !== null) {
                $mahasiswa->program_studi = $dto->programStudi;
            }

            if ($dto->angkatan !== null) {
                $mahasiswa->angkatan = $dto->angkatan;
            }

            if ($dto->statusRegistrasi !== null) {
                $mahasiswa->status_registrasi = $dto->statusRegistrasi;
            }

            if ($mahasiswa->isDirty()) {
                $mahasiswa->save();
                $dirty = true;
            }

            return [
                'outcome' => $dirty ? 'updated' : 'unchanged',
                'warning' => null,
            ];
        }, attempts: 3);
    }

    /**
     * @return array{outcome: string, warning: ?string}
     */
    private function upsertDosen(DosenProfileData $dto): array
    {
        return DB::transaction(function () use ($dto): array {
            $dosenByNidn = $dto->nidn !== null
                ? Dosen::where('nidn', $dto->nidn)->lockForUpdate()->first()
                : null;

            $userByEmail = $dto->email !== null
                ? User::where('email', $dto->email)->lockForUpdate()->first()
                : null;

            if (
                $dosenByNidn !== null &&
                $userByEmail !== null &&
                $dosenByNidn->user_id !== $userByEmail->id
            ) {
                return [
                    'outcome' => 'conflicts',
                    'warning' => "Konflik data dosen untuk NIDN {$dto->nidn}: terhubung ke akun berbeda.",
                ];
            }

            if ($userByEmail !== null && ! in_array($userByEmail->role, self::STAFF_ROLES, true)) {
                return [
                    'outcome' => 'conflicts',
                    'warning' => "Konflik role untuk email {$dto->email}: bukan akun dosen/staf.",
                ];
            }

            if ($dosenByNidn === null && $userByEmail === null) {
                if ($dto->email === null) {
                    return [
                        'outcome' => 'conflicts',
                        'warning' => 'Dosen baru dilewati karena email institusional tidak tersedia.',
                    ];
                }

                $user = User::create([
                    'name' => $dto->name ?? $dto->nidn ?? $dto->email,
                    'email' => $dto->email,
                    'password' => Str::random(64),
                    'role' => 'dosen',
                    'is_active' => true,
                ]);

                Dosen::create([
                    'user_id' => $user->id,
                    'nidn' => $dto->nidn,
                ]);

                return [
                    'outcome' => 'created',
                    'warning' => null,
                ];
            }

            if ($dosenByNidn !== null) {
                $dosen = $dosenByNidn;
                $user = User::whereKey($dosen->user_id)->lockForUpdate()->firstOrFail();

                if (! in_array($user->role, self::STAFF_ROLES, true)) {
                    return [
                        'outcome' => 'conflicts',
                        'warning' => "Konflik role pada profil dosen NIDN {$dto->nidn}.",
                    ];
                }
            } else {
                $user = $userByEmail;
                $dosen = Dosen::where('user_id', $user->id)->lockForUpdate()->first();

                if (
                    $dosen !== null &&
                    $dto->nidn !== null &&
                    $dosen->nidn !== null &&
                    $dosen->nidn !== $dto->nidn
                ) {
                    return [
                        'outcome' => 'conflicts',
                        'warning' => "Konflik NIDN pada akun {$user->email}: sudah terikat ke NIDN lain.",
                    ];
                }
            }

            $dirty = false;

            if ($dto->name !== null && $user->name !== $dto->name) {
                $user->name = $dto->name;
            }

            if ($user->google_id === null && $dto->email !== null && $user->email !== $dto->email) {
                $user->email = $dto->email;
            }

            if ($user->isDirty()) {
                $user->save();
                $dirty = true;
            }

            if ($dosen === null) {
                Dosen::create([
                    'user_id' => $user->id,
                    'nidn' => $dto->nidn,
                ]);

                return [
                    'outcome' => 'updated',
                    'warning' => null,
                ];
            }

            if ($dto->nidn !== null && $dosen->nidn === null) {
                $dosen->nidn = $dto->nidn;
            }

            if ($dosen->isDirty()) {
                $dosen->save();
                $dirty = true;
            }

            return [
                'outcome' => $dirty ? 'updated' : 'unchanged',
                'warning' => null,
            ];
        }, attempts: 3);
    }

    /**
     * @return array{outcome: string, warning: ?string}
     */
    private function upsertRegistrationStatus(AcademicRegistrationData $dto): array
    {
        return DB::transaction(function () use ($dto): array {
            $mahasiswa = $dto->nim !== null
                ? Mahasiswa::where('nim', $dto->nim)->lockForUpdate()->first()
                : null;

            if ($mahasiswa === null && $dto->email !== null) {
                $user = User::where('email', $dto->email)->lockForUpdate()->first();

                if ($user !== null) {
                    if ($user->role !== 'mahasiswa') {
                        return [
                            'outcome' => 'conflicts',
                            'warning' => "Konflik role untuk email {$dto->email}: bukan akun mahasiswa.",
                        ];
                    }

                    $mahasiswa = Mahasiswa::where('user_id', $user->id)->lockForUpdate()->first();
                }
            }

            if ($mahasiswa === null) {
                return [
                    'outcome' => 'not_found',
                    'warning' => 'Profil mahasiswa belum ditemukan untuk pembaruan status registrasi.',
                ];
            }

            if (
                $dto->nim !== null &&
                $mahasiswa->nim !== null &&
                $mahasiswa->nim !== $dto->nim
            ) {
                return [
                    'outcome' => 'conflicts',
                    'warning' => 'Konflik NIM saat memperbarui status registrasi akademik.',
                ];
            }

            $mahasiswa->status_registrasi = $dto->statusRegistrasi;

            if (! $mahasiswa->isDirty()) {
                return [
                    'outcome' => 'unchanged',
                    'warning' => null,
                ];
            }

            $mahasiswa->save();

            return [
                'outcome' => 'updated',
                'warning' => null,
            ];
        }, attempts: 3);
    }
}

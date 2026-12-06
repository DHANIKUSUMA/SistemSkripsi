<?php

namespace App\Services\Siakad;

use App\Services\Siakad\Data\AcademicRegistrationData;
use App\Services\Siakad\Data\DosenProfileData;
use App\Services\Siakad\Data\MahasiswaProfileData;
use App\Services\Siakad\Exceptions\SiakadInvalidResponseException;
use Illuminate\Support\Arr;

class SiakadPayloadMapper
{
    /**
     * @param  array<string, array<string, string>>  $fieldMap
     */
    public function __construct(
        private readonly array $fieldMap = [],
    ) {}

    /**
     * @param  array<string, mixed>  $row
     */
    public function mapMahasiswa(array $row): MahasiswaProfileData
    {
        $map = $this->fieldMap['mahasiswa'] ?? [];

        $nim = $this->normalizeString(Arr::get($row, $map['nim'] ?? 'nim'));
        $email = $this->normalizeEmail(Arr::get($row, $map['email'] ?? 'email'));
        $name = $this->normalizeString(Arr::get($row, $map['name'] ?? 'name'));
        $programStudi = $this->normalizeString(Arr::get($row, $map['program_studi'] ?? 'program_studi'));
        $angkatan = $this->normalizeAngkatan(Arr::get($row, $map['angkatan'] ?? 'angkatan'));
        $statusRegistrasi = $this->normalizeStatus(Arr::get($row, $map['status_registrasi'] ?? 'status_registrasi'));

        if ($nim === null && $email === null) {
            throw new SiakadInvalidResponseException(
                'Data profil mahasiswa dari SISRI/SIAKAD tidak memiliki identifier NIM atau email.'
            );
        }

        return new MahasiswaProfileData(
            nim: $nim,
            email: $email,
            name: $name,
            programStudi: $programStudi,
            angkatan: $angkatan,
            statusRegistrasi: $statusRegistrasi,
        );
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public function mapDosen(array $row): DosenProfileData
    {
        $map = $this->fieldMap['dosen'] ?? [];

        $nidn = $this->normalizeString(Arr::get($row, $map['nidn'] ?? 'nidn'));
        $email = $this->normalizeEmail(Arr::get($row, $map['email'] ?? 'email'));
        $name = $this->normalizeString(Arr::get($row, $map['name'] ?? 'name'));

        if ($nidn === null && $email === null) {
            throw new SiakadInvalidResponseException(
                'Data profil dosen dari SISRI/SIAKAD tidak memiliki identifier NIDN atau email.'
            );
        }

        return new DosenProfileData(
            nidn: $nidn,
            email: $email,
            name: $name,
        );
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public function mapAcademicRegistration(array $row): AcademicRegistrationData
    {
        $map = $this->fieldMap['registrasi_akademik'] ?? [];

        $nim = $this->normalizeString(Arr::get($row, $map['nim'] ?? 'nim'));
        $email = $this->normalizeEmail(Arr::get($row, $map['email'] ?? 'email'));
        $statusRegistrasi = $this->normalizeStatus(Arr::get($row, $map['status_registrasi'] ?? 'status_registrasi'));

        if ($nim === null && $email === null) {
            throw new SiakadInvalidResponseException(
                'Data status registrasi akademik dari SISRI/SIAKAD tidak memiliki identifier NIM atau email.'
            );
        }

        if ($statusRegistrasi === null) {
            throw new SiakadInvalidResponseException(
                'Data status registrasi akademik dari SISRI/SIAKAD tidak memiliki nilai status_registrasi.'
            );
        }

        return new AcademicRegistrationData(
            nim: $nim,
            email: $email,
            statusRegistrasi: $statusRegistrasi,
        );
    }

    private function normalizeString(mixed $value): ?string
    {
        if ($value === null || is_array($value) || is_object($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function normalizeEmail(mixed $value): ?string
    {
        $normalized = $this->normalizeString($value);

        if ($normalized === null) {
            return null;
        }

        $email = strtolower($normalized);

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new SiakadInvalidResponseException(
                'Format email pada respons SISRI/SIAKAD tidak valid.'
            );
        }

        return $email;
    }

    private function normalizeAngkatan(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_array($value) || is_object($value) || filter_var($value, FILTER_VALIDATE_INT) === false) {
            throw new SiakadInvalidResponseException(
                'Format angkatan pada respons SISRI/SIAKAD tidak valid.'
            );
        }

        $angkatan = (int) $value;

        if ($angkatan < 1950 || $angkatan > 2100) {
            throw new SiakadInvalidResponseException(
                'Nilai angkatan pada respons SISRI/SIAKAD berada di luar batas wajar.'
            );
        }

        return $angkatan;
    }

    private function normalizeStatus(mixed $value): ?string
    {
        $normalized = $this->normalizeString($value);

        return $normalized === null ? null : strtolower($normalized);
    }
}

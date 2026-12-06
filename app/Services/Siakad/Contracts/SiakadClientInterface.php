<?php

namespace App\Services\Siakad\Contracts;

use App\Services\Siakad\Data\AcademicRegistrationData;
use App\Services\Siakad\Data\DosenProfileData;
use App\Services\Siakad\Data\MahasiswaProfileData;

interface SiakadClientInterface
{
    /**
     * Mengambil data profil mahasiswa dari SISRI/SIAKAD.
     *
     * @return list<MahasiswaProfileData>
     */
    public function fetchMahasiswaProfiles(?string $identifier = null): array;

    /**
     * Mengambil data profil dosen dari SISRI/SIAKAD.
     *
     * @return list<DosenProfileData>
     */
    public function fetchDosenProfiles(?string $identifier = null): array;

    /**
     * Mengambil data status registrasi akademik mahasiswa dari SISRI/SIAKAD.
     *
     * @return list<AcademicRegistrationData>
     */
    public function fetchAcademicRegistrations(?string $identifier = null): array;
}

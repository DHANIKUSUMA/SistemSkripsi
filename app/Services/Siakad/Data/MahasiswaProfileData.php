<?php

namespace App\Services\Siakad\Data;

readonly class MahasiswaProfileData
{
    public function __construct(
        public ?string $nim,
        public ?string $email,
        public ?string $name,
        public ?string $programStudi,
        public ?int $angkatan,
        public ?string $statusRegistrasi,
    ) {}
}

<?php

namespace App\Services\Siakad\Data;

readonly class AcademicRegistrationData
{
    public function __construct(
        public ?string $nim,
        public ?string $email,
        public string $statusRegistrasi,
    ) {}
}

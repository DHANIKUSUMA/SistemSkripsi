<?php

namespace App\Services\Siakad\Data;

readonly class DosenProfileData
{
    public function __construct(
        public ?string $nidn,
        public ?string $email,
        public ?string $name,
    ) {}
}

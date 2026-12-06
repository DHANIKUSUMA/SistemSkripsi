<?php

namespace App\Services\Siakad\Exceptions;

use Throwable;

class SiakadNotFoundException extends SiakadException
{
    public function __construct(
        string $message = 'Data tidak ditemukan pada layanan SISRI/SIAKAD.',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 'not_found', 404, $previous);
    }
}

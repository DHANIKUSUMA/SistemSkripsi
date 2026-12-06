<?php

namespace App\Services\Siakad\Exceptions;

use Throwable;

class SiakadAuthenticationException extends SiakadException
{
    public function __construct(
        string $message = 'Kredensial layanan SISRI/SIAKAD tidak valid atau ditolak.',
        ?int $httpStatus = 401,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 'authentication_error', $httpStatus, $previous);
    }
}

<?php

namespace App\Services\Siakad\Exceptions;

use Throwable;

class SiakadInvalidResponseException extends SiakadException
{
    public function __construct(
        string $message = 'Respons dari layanan SISRI/SIAKAD tidak valid.',
        ?int $httpStatus = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 'invalid_response', $httpStatus, $previous);
    }
}

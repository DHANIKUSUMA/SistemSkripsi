<?php

namespace App\Services\Siakad\Exceptions;

use RuntimeException;
use Throwable;

class SiakadException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode = 'siakad_error',
        public readonly ?int $httpStatus = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}

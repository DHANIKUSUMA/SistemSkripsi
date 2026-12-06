<?php

namespace App\Services\Siakad\Exceptions;

use Throwable;

class SiakadConfigurationException extends SiakadException
{
    public function __construct(
        string $message = 'Konfigurasi integrasi SISRI/SIAKAD belum lengkap.',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 'configuration_error', null, $previous);
    }
}

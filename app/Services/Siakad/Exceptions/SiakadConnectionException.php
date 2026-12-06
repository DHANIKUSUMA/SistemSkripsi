<?php

namespace App\Services\Siakad\Exceptions;

use Throwable;

class SiakadConnectionException extends SiakadException
{
    public function __construct(
        string $message = 'Koneksi ke layanan SISRI/SIAKAD gagal atau melebihi batas waktu.',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 'connection_error', null, $previous);
    }
}

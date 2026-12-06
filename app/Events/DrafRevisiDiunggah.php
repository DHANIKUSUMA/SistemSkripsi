<?php

namespace App\Events;

use App\Models\Dosen;
use App\Models\DrafRevisi;
use App\Models\Mahasiswa;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Kontrak event integrasi untuk pusat notifikasi PB-09 saat mahasiswa mengunggah draf revisi.
 */
class DrafRevisiDiunggah
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly DrafRevisi $drafRevisi,
        public readonly Mahasiswa $mahasiswa,
        public readonly Dosen $dosen,
        public readonly CarbonImmutable $occurredAt,
    ) {}
}

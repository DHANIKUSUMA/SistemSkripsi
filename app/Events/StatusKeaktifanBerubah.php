<?php

namespace App\Events;

use App\Models\Mahasiswa;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Kontrak event integrasi PB-09 ketika status keaktifan skripsi mahasiswa berubah.
 */
class StatusKeaktifanBerubah
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Mahasiswa $mahasiswa,
        public readonly string $previousStatus,
        public readonly string $currentStatus,
        public readonly int $hariInaktif,
        public readonly CarbonImmutable $occurredAt,
    ) {}
}

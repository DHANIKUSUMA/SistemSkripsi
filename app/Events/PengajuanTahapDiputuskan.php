<?php

namespace App\Events;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\PengajuanTahapSkripsi;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PengajuanTahapDiputuskan
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly PengajuanTahapSkripsi $pengajuan,
        public readonly Mahasiswa $mahasiswa,
        public readonly Dosen $dosen,
        public readonly CarbonImmutable $occurredAt,
    ) {}
}

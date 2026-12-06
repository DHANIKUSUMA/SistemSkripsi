<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembimbingSkripsi extends Model
{
    protected $table = 'pembimbing_skripsi';

    protected $fillable = [
        'mahasiswa_id',
        'dosen_id',
        'pengajuan_pembimbing_id',
        'tanggal_penetapan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_penetapan' => 'date',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(PengajuanPembimbing::class, 'pengajuan_pembimbing_id');
    }
}

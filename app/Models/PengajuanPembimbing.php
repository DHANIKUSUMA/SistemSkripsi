<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PengajuanPembimbing extends Model
{
    protected $table = 'pengajuan_pembimbing';

    protected $fillable = [
        'mahasiswa_id',
        'dosen_id',
        'status',
        'catatan_mahasiswa',
        'alasan_penolakan',
        'tanggal_pengajuan',
        'tanggal_keputusan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'datetime',
            'tanggal_keputusan' => 'datetime',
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

    public function penetapan(): HasOne
    {
        return $this->hasOne(PembimbingSkripsi::class);
    }
}

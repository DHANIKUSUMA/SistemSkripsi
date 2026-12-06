<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PembimbingSkripsi extends Model
{
    protected $table = 'pembimbing_skripsi';

    protected $fillable = [
        'mahasiswa_id',
        'dosen_id',
        'posisi',
        'pengajuan_pembimbing_id',
        'tanggal_penetapan',
    ];

    protected function casts(): array
    {
        return [
            'posisi' => 'integer',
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

    public function bimbingan(): HasMany
    {
        return $this->hasMany(Bimbingan::class);
    }

    public function drafRevisi(): HasMany
    {
        return $this->hasMany(DrafRevisi::class);
    }

    public function sesiLab(): HasMany
    {
        return $this->hasMany(SesiLab::class);
    }

    public function posisiLabel(): string
    {
        return "Pembimbing {$this->posisi}";
    }
}

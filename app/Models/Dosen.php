<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Dosen extends Model
{
    protected $table = 'dosen';

    protected $fillable = [
        'user_id',
        'nidn',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kapasitasPembimbing(): HasOne
    {
        return $this->hasOne(KapasitasPembimbing::class);
    }

    public function pengajuanPembimbing(): HasMany
    {
        return $this->hasMany(PengajuanPembimbing::class);
    }

    public function mahasiswaBimbingan(): HasMany
    {
        return $this->hasMany(PembimbingSkripsi::class);
    }

    public function bimbingan(): HasMany
    {
        return $this->hasMany(Bimbingan::class)
            ->orderByDesc('tanggal_bimbingan')
            ->orderByDesc('id');
    }

    public function drafRevisi(): HasMany
    {
        return $this->hasMany(DrafRevisi::class)
            ->orderByDesc('tanggal_unggah')
            ->orderByDesc('versi');
    }

    public function pengajuanTahapSkripsi(): HasMany
    {
        return $this->hasMany(PengajuanTahapSkripsi::class)
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id');
    }

    public function sesiLab(): HasMany
    {
        return $this->hasMany(SesiLab::class)
            ->orderByDesc('tanggal_sesi')
            ->orderByDesc('waktu_mulai')
            ->orderByDesc('id');
    }
}

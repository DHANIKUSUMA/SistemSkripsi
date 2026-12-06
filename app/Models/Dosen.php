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
}

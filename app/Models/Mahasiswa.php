<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Mahasiswa extends Model
{
    protected $table = 'mahasiswa';

    protected $fillable = [
        'user_id',
        'nim',
        'program_studi',
        'angkatan',
        'status_registrasi',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pengajuanPembimbing(): HasMany
    {
        return $this->hasMany(PengajuanPembimbing::class);
    }

    public function pembimbingSkripsi(): HasOne
    {
        return $this->hasOne(PembimbingSkripsi::class);
    }
}

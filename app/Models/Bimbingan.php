<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bimbingan extends Model
{
    protected $table = 'bimbingan';

    protected $fillable = [
        'mahasiswa_id',
        'pembimbing_skripsi_id',
        'dosen_id',
        'tanggal_bimbingan',
        'topik',
        'keterangan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_bimbingan' => 'date',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function pembimbingSkripsi(): BelongsTo
    {
        return $this->belongsTo(PembimbingSkripsi::class);
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function drafRevisi(): HasMany
    {
        return $this->hasMany(DrafRevisi::class)->orderByDesc('versi');
    }
}

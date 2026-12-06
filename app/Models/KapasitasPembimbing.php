<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KapasitasPembimbing extends Model
{
    protected $table = 'kapasitas_pembimbing';

    protected $fillable = [
        'dosen_id',
        'kuota_maksimal',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'kuota_maksimal' => 'integer',
        ];
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }
}

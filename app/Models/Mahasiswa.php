<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
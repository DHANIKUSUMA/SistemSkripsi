<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DrafRevisi extends Model
{
    public const PRIVATE_DISK = 'local';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_NEEDS_REVISION = 'needs_revision';

    protected $table = 'draf_revisi';

    protected $fillable = [
        'mahasiswa_id',
        'pembimbing_skripsi_id',
        'dosen_id',
        'bimbingan_id',
        'versi',
        'nama_file_asli',
        'path_file',
        'mime_type',
        'ukuran_file',
        'catatan',
        'catatan_revisi',
        'diverifikasi_oleh_dosen_id',
        'tanggal_verifikasi',
        'tanggal_unggah',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'ukuran_file' => 'integer',
            'tanggal_verifikasi' => 'immutable_datetime',
            'tanggal_unggah' => 'immutable_datetime',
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

    public function bimbingan(): BelongsTo
    {
        return $this->belongsTo(Bimbingan::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'diverifikasi_oleh_dosen_id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'Disetujui / ACC',
            self::STATUS_NEEDS_REVISION => 'Perlu Revisi',
            default => 'Menunggu Verifikasi',
        };
    }

    public function formattedSize(): string
    {
        if ($this->ukuran_file < 1024) {
            return "{$this->ukuran_file} B";
        }

        if ($this->ukuran_file < 1048576) {
            return number_format($this->ukuran_file / 1024, 1).' KB';
        }

        return number_format($this->ukuran_file / 1048576, 2).' MB';
    }
}

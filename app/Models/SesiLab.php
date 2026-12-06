<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SesiLab extends Model
{
    public const PRIVATE_DISK = 'local';

    public const STATUS_PENDING = 'pending';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_REJECTED = 'rejected';

    protected $table = 'sesi_lab';

    protected $fillable = [
        'mahasiswa_id',
        'pembimbing_skripsi_id',
        'dosen_id',
        'tanggal_sesi',
        'waktu_mulai',
        'waktu_selesai',
        'ruang_lab',
        'deskripsi_progres',
        'nama_file_asli',
        'path_file',
        'mime_type',
        'ukuran_file',
        'status',
        'catatan_verifikasi',
        'diverifikasi_oleh_dosen_id',
        'tanggal_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_sesi' => 'date',
            'ukuran_file' => 'integer',
            'tanggal_verifikasi' => 'immutable_datetime',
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

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'diverifikasi_oleh_dosen_id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_VERIFIED => 'Terverifikasi',
            self::STATUS_REJECTED => 'Ditolak',
            default => 'Menunggu Verifikasi',
        };
    }

    public function statusBadgeClasses(): string
    {
        return match ($this->status) {
            self::STATUS_VERIFIED => 'bg-green-100 text-green-800',
            self::STATUS_REJECTED => 'bg-red-100 text-red-800',
            default => 'bg-amber-100 text-amber-800',
        };
    }

    public function formattedSize(): ?string
    {
        if ($this->ukuran_file === null) {
            return null;
        }

        if ($this->ukuran_file < 1024) {
            return "{$this->ukuran_file} B";
        }

        if ($this->ukuran_file < 1048576) {
            return number_format($this->ukuran_file / 1024, 1).' KB';
        }

        return number_format($this->ukuran_file / 1048576, 2).' MB';
    }
}

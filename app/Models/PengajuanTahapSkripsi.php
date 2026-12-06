<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanTahapSkripsi extends Model
{
    public const TAHAP_SEMINAR_PROPOSAL = 'seminar_proposal';

    public const TAHAP_SIDANG = 'sidang';

    public const VALID_TAHAP = [
        self::TAHAP_SEMINAR_PROPOSAL,
        self::TAHAP_SIDANG,
    ];

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $table = 'pengajuan_tahap_skripsi';

    protected $fillable = [
        'mahasiswa_id',
        'pembimbing_skripsi_id',
        'dosen_id',
        'draf_revisi_id',
        'tahap',
        'status',
        'catatan_mahasiswa',
        'catatan_dosen',
        'diputuskan_oleh_dosen_id',
        'tanggal_pengajuan',
        'tanggal_keputusan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'immutable_datetime',
            'tanggal_keputusan' => 'immutable_datetime',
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

    public function drafRevisi(): BelongsTo
    {
        return $this->belongsTo(DrafRevisi::class);
    }

    public function diputuskanOleh(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'diputuskan_oleh_dosen_id');
    }

    public function tahapLabel(): string
    {
        return match ($this->tahap) {
            self::TAHAP_SEMINAR_PROPOSAL => 'Seminar Proposal',
            self::TAHAP_SIDANG => 'Sidang Skripsi',
            default => ucfirst(str_replace('_', ' ', $this->tahap)),
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'Disetujui / ACC',
            self::STATUS_REJECTED => 'Perlu Revisi / Ditolak',
            default => 'Menunggu Persetujuan',
        };
    }
}

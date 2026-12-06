<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mahasiswa extends Model
{
    public const TAHAP_BIMBINGAN = 'bimbingan';

    public const TAHAP_ACC_SEMINAR_PROPOSAL = 'acc_seminar_proposal';

    public const TAHAP_ACC_SIDANG = 'acc_sidang';

    public const KEAKTIFAN_AKTIF = 'aktif';

    public const KEAKTIFAN_PERINGATAN = 'peringatan';

    public const KEAKTIFAN_PASIF = 'pasif';

    protected $table = 'mahasiswa';

    protected $fillable = [
        'user_id',
        'nim',
        'program_studi',
        'angkatan',
        'status_registrasi',
    ];

    protected function casts(): array
    {
        return [
            'aktivitas_terakhir_at' => 'immutable_datetime',
            'hari_inaktif' => 'integer',
            'status_keaktifan_updated_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pengajuanPembimbing(): HasMany
    {
        return $this->hasMany(PengajuanPembimbing::class);
    }

    public function pembimbingSkripsi(): HasMany
    {
        return $this->hasMany(PembimbingSkripsi::class)->orderBy('posisi');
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

    public function tahapSkripsiLabel(): string
    {
        return match ($this->tahap_skripsi) {
            self::TAHAP_ACC_SEMINAR_PROPOSAL => 'ACC Seminar Proposal',
            self::TAHAP_ACC_SIDANG => 'ACC Sidang Skripsi',
            default => 'Bimbingan Rutin',
        };
    }

    public function statusKeaktifanLabel(): string
    {
        return match ($this->status_keaktifan) {
            self::KEAKTIFAN_PERINGATAN => 'Peringatan',
            self::KEAKTIFAN_PASIF => 'Pasif',
            default => 'Aktif',
        };
    }

    public function statusKeaktifanBadgeClasses(): string
    {
        return match ($this->status_keaktifan) {
            self::KEAKTIFAN_PERINGATAN => 'bg-yellow-100 text-yellow-800',
            self::KEAKTIFAN_PASIF => 'bg-red-100 text-red-800',
            default => 'bg-green-100 text-green-800',
        };
    }
}

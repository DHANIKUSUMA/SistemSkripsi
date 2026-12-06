<?php

namespace App\Services\Skripsi;

use App\Models\DrafRevisi;
use App\Models\Mahasiswa;
use App\Models\PengajuanTahapSkripsi;

class SkripsiProgressService
{
    /**
     * Menghitung progres fase skripsi mahasiswa secara konsisten dari data aktual.
     *
     * Asumsi perhitungan: setiap fase terkonfigurasi pada config('skripsi.phases')
     * berbobot sama, sehingga persentase = round((fase_selesai / total_fase) * 100).
     *
     * @return array{
     *     percentage: int,
     *     completed_count: int,
     *     total_phases: int,
     *     active_phase_key: ?string,
     *     active_phase_label: string,
     *     keaktifan_status: string,
     *     keaktifan_label: string,
     *     keaktifan_badge_classes: string,
     *     hari_inaktif: int,
     *     registration_status: string,
     *     last_activity_at: ?string,
     *     phases: list<array{
     *         key: string,
     *         label: string,
     *         description: string,
     *         status: 'completed'|'current'|'upcoming'
     *     }>
     * }
     */
    public function calculateForMahasiswa(?Mahasiswa $mahasiswa): array
    {
        $configuredPhases = config('skripsi.phases', []);
        $totalPhases = count($configuredPhases);

        if ($mahasiswa === null) {
            return [
                'percentage' => 0,
                'completed_count' => 0,
                'total_phases' => $totalPhases,
                'active_phase_key' => null,
                'active_phase_label' => 'Profil Mahasiswa Belum Tersedia',
                'keaktifan_status' => Mahasiswa::KEAKTIFAN_AKTIF,
                'keaktifan_label' => 'Aktif',
                'keaktifan_badge_classes' => 'bg-green-100 text-green-800',
                'hari_inaktif' => 0,
                'registration_status' => '-',
                'last_activity_at' => null,
                'phases' => array_map(
                    fn (array $phase): array => [
                        'key' => $phase['key'],
                        'label' => $phase['label'],
                        'description' => $phase['description'],
                        'status' => 'upcoming',
                    ],
                    $configuredPhases
                ),
            ];
        }

        $completionMap = $this->resolveCompletionMap($mahasiswa);

        $phases = [];
        $completedCount = 0;
        $currentAssigned = false;
        $activePhaseKey = null;
        $activePhaseLabel = null;

        foreach ($configuredPhases as $phase) {
            $key = $phase['key'];
            $isCompleted = $completionMap[$key] ?? false;

            if ($isCompleted) {
                $status = 'completed';
                $completedCount++;
            } elseif (! $currentAssigned) {
                $status = 'current';
                $currentAssigned = true;
                $activePhaseKey = $key;
                $activePhaseLabel = $phase['label'];
            } else {
                $status = 'upcoming';
            }

            $phases[] = [
                'key' => $key,
                'label' => $phase['label'],
                'description' => $phase['description'],
                'status' => $status,
            ];
        }

        if ($activePhaseLabel === null && $totalPhases > 0 && $completedCount === $totalPhases) {
            $lastPhase = $configuredPhases[$totalPhases - 1];
            $activePhaseKey = $lastPhase['key'];
            $activePhaseLabel = "{$lastPhase['label']} (Selesai)";
        }

        $percentage = $totalPhases > 0
            ? (int) round(($completedCount / $totalPhases) * 100)
            : 0;

        return [
            'percentage' => $percentage,
            'completed_count' => $completedCount,
            'total_phases' => $totalPhases,
            'active_phase_key' => $activePhaseKey,
            'active_phase_label' => $activePhaseLabel ?? 'Belum Ada Fase',
            'keaktifan_status' => $mahasiswa->status_keaktifan ?: Mahasiswa::KEAKTIFAN_AKTIF,
            'keaktifan_label' => $mahasiswa->statusKeaktifanLabel(),
            'keaktifan_badge_classes' => $mahasiswa->statusKeaktifanBadgeClasses(),
            'hari_inaktif' => (int) $mahasiswa->hari_inaktif,
            'registration_status' => $mahasiswa->status_registrasi ?: '-',
            'last_activity_at' => $mahasiswa->aktivitas_terakhir_at?->format('d/m/Y H:i'),
            'phases' => $phases,
        ];
    }

    /**
     * @return array<string, bool>
     */
    private function resolveCompletionMap(Mahasiswa $mahasiswa): array
    {
        $tahap = $mahasiswa->tahap_skripsi;

        $hasAccSidang = $tahap === Mahasiswa::TAHAP_ACC_SIDANG
            || $mahasiswa->pengajuanTahapSkripsi()
                ->where('tahap', PengajuanTahapSkripsi::TAHAP_SIDANG)
                ->where('status', PengajuanTahapSkripsi::STATUS_APPROVED)
                ->exists();

        $hasAccSempro = $hasAccSidang
            || $tahap === Mahasiswa::TAHAP_ACC_SEMINAR_PROPOSAL
            || $mahasiswa->pengajuanTahapSkripsi()
                ->where('tahap', PengajuanTahapSkripsi::TAHAP_SEMINAR_PROPOSAL)
                ->where('status', PengajuanTahapSkripsi::STATUS_APPROVED)
                ->exists();

        $hasApprovedDraft = $mahasiswa->drafRevisi()
            ->where('status', DrafRevisi::STATUS_APPROVED)
            ->exists();

        $hasBimbinganDanDraf = $hasAccSempro || $hasApprovedDraft;

        $advisorCount = $mahasiswa->pembimbingSkripsi()->count();
        $hasPembimbing = $hasBimbinganDanDraf || $advisorCount >= 1;

        return [
            'penetapan_pembimbing' => $hasPembimbing,
            'bimbingan_dan_draf' => $hasBimbinganDanDraf,
            'acc_seminar_proposal' => $hasAccSempro,
            'acc_sidang' => $hasAccSidang,
        ];
    }
}

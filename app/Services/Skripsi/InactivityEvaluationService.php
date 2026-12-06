<?php

namespace App\Services\Skripsi;

use App\Events\StatusKeaktifanBerubah;
use App\Models\Bimbingan;
use App\Models\DrafRevisi;
use App\Models\Mahasiswa;
use App\Models\PembimbingSkripsi;
use App\Models\SesiLab;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class InactivityEvaluationService
{
    public function __construct(
        private readonly InactivityThresholdService $thresholds,
    ) {}

    /**
     * Mengevaluasi seluruh mahasiswa secara batch dan idempotent.
     *
     * @return array{
     *     evaluated: int,
     *     changed: int,
     *     aktif: int,
     *     peringatan: int,
     *     pasif: int
     * }
     */
    public function evaluateAll(?CarbonImmutable $now = null): array
    {
        $current = $now ?? CarbonImmutable::now();
        $summary = [
            'evaluated' => 0,
            'changed' => 0,
            'aktif' => 0,
            'peringatan' => 0,
            'pasif' => 0,
        ];
        $thresholds = $this->thresholds->current();

        Mahasiswa::query()
            ->orderBy('id')
            ->chunkById(100, function ($students) use ($current, $thresholds, &$summary): void {
                foreach ($students as $student) {
                    $result = $this->evaluateMahasiswa($student, $current, $thresholds);
                    $summary['evaluated']++;

                    if ($result['changed']) {
                        $summary['changed']++;
                    }

                    $statusKey = $result['current_status'];

                    if (array_key_exists($statusKey, $summary)) {
                        $summary[$statusKey]++;
                    }
                }
            });

        return $summary;
    }

    /**
     * Mengevaluasi status keaktifan satu mahasiswa berdasarkan aktivitas terakhir atau tanggal penetapan.
     *
     * @param  array{warning_days: int, passive_days: int}|null  $thresholds
     * @return array{
     *     previous_status: string,
     *     current_status: string,
     *     hari_inaktif: int,
     *     changed: bool
     * }
     */
    public function evaluateMahasiswa(
        Mahasiswa $mahasiswa,
        ?CarbonImmutable $now = null,
        ?array $thresholds = null,
    ): array {
        $current = $now ?? CarbonImmutable::now();
        $thresholds ??= $this->thresholds->current();

        return DB::transaction(function () use ($mahasiswa, $current, $thresholds): array {
            $locked = Mahasiswa::whereKey($mahasiswa->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousStatus = $locked->status_keaktifan ?: Mahasiswa::KEAKTIFAN_AKTIF;
            $referenceDate = $this->resolveReferenceDate($locked);
            $hariInaktif = $this->calculateInactiveDays($referenceDate, $current);
            $newStatus = $referenceDate === null
                ? Mahasiswa::KEAKTIFAN_AKTIF
                : $this->determineStatus($hariInaktif, $thresholds);

            $statusChanged = $previousStatus !== $newStatus;

            $locked->status_keaktifan = $newStatus;
            $locked->hari_inaktif = $hariInaktif;
            $locked->status_keaktifan_updated_at = $current;
            $locked->save();

            if ($statusChanged) {
                DB::afterCommit(function () use ($locked, $previousStatus, $newStatus, $hariInaktif, $current): void {
                    event(new StatusKeaktifanBerubah(
                        mahasiswa: $locked,
                        previousStatus: $previousStatus,
                        currentStatus: $newStatus,
                        hariInaktif: $hariInaktif,
                        occurredAt: $current,
                    ));
                });
            }

            return [
                'previous_status' => $previousStatus,
                'current_status' => $newStatus,
                'hari_inaktif' => $hariInaktif,
                'changed' => $statusChanged,
            ];
        }, attempts: 3);
    }

    /**
     * @param  array{warning_days: int, passive_days: int}|null  $thresholds
     */
    public function determineStatus(int $deltaDays, ?array $thresholds = null): string
    {
        $thresholds ??= $this->thresholds->current();
        $warningDays = $thresholds['warning_days'];
        $passiveDays = $thresholds['passive_days'];

        if ($deltaDays >= $passiveDays) {
            return Mahasiswa::KEAKTIFAN_PASIF;
        }

        if ($deltaDays >= $warningDays) {
            return Mahasiswa::KEAKTIFAN_PERINGATAN;
        }

        return Mahasiswa::KEAKTIFAN_AKTIF;
    }

    public function calculateInactiveDays(?CarbonImmutable $referenceDate, ?CarbonImmutable $now = null): int
    {
        if ($referenceDate === null) {
            return 0;
        }

        $current = $now ?? CarbonImmutable::now();
        $days = (int) $referenceDate->startOfDay()->diffInDays($current->startOfDay(), false);

        return max(0, $days);
    }

    public function resolveReferenceDate(Mahasiswa $mahasiswa): ?CarbonImmutable
    {
        $candidates = [];

        if ($mahasiswa->aktivitas_terakhir_at !== null) {
            $candidates[] = $mahasiswa->aktivitas_terakhir_at;
        }

        $latestGuidanceDate = Bimbingan::where('mahasiswa_id', $mahasiswa->id)
            ->max('tanggal_bimbingan');

        if ($latestGuidanceDate !== null) {
            $candidates[] = CarbonImmutable::parse((string) $latestGuidanceDate);
        }

        $latestDraftDate = DrafRevisi::where('mahasiswa_id', $mahasiswa->id)
            ->max('tanggal_unggah');

        if ($latestDraftDate !== null) {
            $candidates[] = CarbonImmutable::parse((string) $latestDraftDate);
        }

        $latestLabDate = SesiLab::where('mahasiswa_id', $mahasiswa->id)
            ->max('tanggal_sesi');

        if ($latestLabDate !== null) {
            $candidates[] = CarbonImmutable::parse((string) $latestLabDate);
        }

        if ($candidates !== []) {
            usort(
                $candidates,
                fn (CarbonImmutable $a, CarbonImmutable $b): int => $b->getTimestamp() <=> $a->getTimestamp()
            );

            return $candidates[0];
        }

        $earliestAssignmentDate = PembimbingSkripsi::where('mahasiswa_id', $mahasiswa->id)
            ->min('tanggal_penetapan');

        if ($earliestAssignmentDate !== null) {
            return CarbonImmutable::parse((string) $earliestAssignmentDate);
        }

        return null;
    }
}

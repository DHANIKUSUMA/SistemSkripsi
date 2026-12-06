<?php

namespace App\Console\Commands;

use App\Services\Skripsi\InactivityEvaluationService;
use Illuminate\Console\Command;

class EvaluateStudentInactivityCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'skripsi:evaluate-inactivity';

    /**
     * @var string
     */
    protected $description = 'Mengevaluasi selisih hari aktivitas terakhir mahasiswa dan memperbarui status keaktifan (Aktif/Peringatan/Pasif).';

    public function handle(InactivityEvaluationService $service): int
    {
        $summary = $service->evaluateAll();

        $this->table(
            ['Dievaluasi', 'Berubah', 'Aktif', 'Peringatan', 'Pasif'],
            [[
                $summary['evaluated'],
                $summary['changed'],
                $summary['aktif'],
                $summary['peringatan'],
                $summary['pasif'],
            ]]
        );

        $this->info('Evaluasi inaktivitas mahasiswa selesai.');

        return self::SUCCESS;
    }
}

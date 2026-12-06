<?php

namespace App\Console\Commands;

use App\Services\Siakad\Data\SyncResultData;
use App\Services\Siakad\Exceptions\SiakadException;
use App\Services\Siakad\SiakadSyncService;
use Illuminate\Console\Command;

class SyncSiakadDataCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'siakad:sync
        {--type=all : Jenis data yang disinkronkan (all, mahasiswa, dosen, registrasi_akademik)}
        {--identifier= : Identifier spesifik (NIM, NIDN, atau email institusional)}';

    /**
     * @var string
     */
    protected $description = 'Sinkronisasi profil mahasiswa, profil dosen, dan status registrasi akademik dari SISRI/SIAKAD.';

    public function handle(SiakadSyncService $syncService): int
    {
        $type = strtolower(trim((string) $this->option('type')));
        $identifier = $this->option('identifier');
        $cleanIdentifier = is_string($identifier) && trim($identifier) !== ''
            ? trim($identifier)
            : null;

        if (! in_array($type, ['all', 'mahasiswa', 'dosen', 'registrasi_akademik'], true)) {
            $this->error("Tipe sinkronisasi tidak valid: {$type}. Gunakan all, mahasiswa, dosen, atau registrasi_akademik.");

            return self::INVALID;
        }

        try {
            $results = match ($type) {
                'mahasiswa' => [$syncService->syncMahasiswa($cleanIdentifier)],
                'dosen' => [$syncService->syncDosen($cleanIdentifier)],
                'registrasi_akademik' => [$syncService->syncRegistrasiAkademik($cleanIdentifier)],
                'all' => array_values($syncService->syncAll($cleanIdentifier)),
            };
        } catch (SiakadException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $rows = array_map(fn (SyncResultData $result): array => [
            $result->syncType,
            $result->processed,
            $result->created,
            $result->updated,
            $result->unchanged,
            $result->notFound,
            $result->conflicts,
        ], $results);

        $this->table(
            ['Tipe', 'Diproses', 'Dibuat', 'Diperbarui', 'Tidak Berubah', 'Tidak Ditemukan', 'Konflik'],
            $rows
        );

        foreach ($results as $result) {
            foreach ($result->warnings as $warning) {
                $this->warn($warning);
            }
        }

        $this->info('Sinkronisasi SISRI/SIAKAD selesai.');

        return self::SUCCESS;
    }
}

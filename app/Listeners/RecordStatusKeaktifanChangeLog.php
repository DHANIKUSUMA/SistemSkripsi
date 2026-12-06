<?php

namespace App\Listeners;

use App\Events\StatusKeaktifanBerubah;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Notifications\InactivityStatusNotification;
use App\Services\Notifications\NotificationDispatchService;
use Illuminate\Support\Facades\Log;

class RecordStatusKeaktifanChangeLog
{
    public function __construct(
        private readonly NotificationDispatchService $dispatcher,
    ) {}

    public function handle(StatusKeaktifanBerubah $event): void
    {
        $mahasiswa = $event->mahasiswa->loadMissing(['user', 'pembimbingSkripsi.dosen.user']);
        $studentName = $mahasiswa->user?->name ?? 'Mahasiswa';
        $period = $this->resolveInactivityPeriod($mahasiswa, $event);

        if ($event->currentStatus === Mahasiswa::KEAKTIFAN_PERINGATAN) {
            $studentUser = $mahasiswa->user;

            if ($studentUser !== null) {
                $this->dispatcher->sendOnce(
                    recipient: $studentUser,
                    dedupKey: "keaktifan:{$mahasiswa->id}:{$studentUser->id}:peringatan:{$period}",
                    eventType: 'inactivity_warning',
                    notification: new InactivityStatusNotification(
                        category: 'inactivity_warning',
                        title: 'Pengingat Aktivitas Bimbingan Skripsi',
                        message: "Sudah {$event->hariInaktif} hari sejak aktivitas bimbingan terakhir Anda. Segera catat bimbingan atau unggah draf progres.",
                        actionUrl: route('mahasiswa.bimbingan.index'),
                        mahasiswaId: $mahasiswa->id,
                        statusKeaktifan: $event->currentStatus,
                        hariInaktif: $event->hariInaktif,
                    )
                );
            }
        } elseif ($event->currentStatus === Mahasiswa::KEAKTIFAN_PASIF) {
            $studentUser = $mahasiswa->user;

            if ($studentUser !== null) {
                $this->dispatcher->sendOnce(
                    recipient: $studentUser,
                    dedupKey: "keaktifan:{$mahasiswa->id}:{$studentUser->id}:pasif:{$period}",
                    eventType: 'inactivity_passive',
                    notification: new InactivityStatusNotification(
                        category: 'inactivity_passive',
                        title: 'Peringatan Status Skripsi Pasif',
                        message: "Status keaktifan skripsi Anda menjadi Pasif ({$event->hariInaktif} hari tanpa aktivitas bimbingan). Segera hubungi dosen pembimbing Anda.",
                        actionUrl: route('mahasiswa.bimbingan.index'),
                        mahasiswaId: $mahasiswa->id,
                        statusKeaktifan: $event->currentStatus,
                        hariInaktif: $event->hariInaktif,
                    )
                );
            }

            foreach ($mahasiswa->pembimbingSkripsi as $assignment) {
                $advisorUser = $assignment->dosen?->user;

                if ($advisorUser === null) {
                    continue;
                }

                $this->dispatcher->sendOnce(
                    recipient: $advisorUser,
                    dedupKey: "keaktifan:{$mahasiswa->id}:{$advisorUser->id}:pasif:{$period}",
                    eventType: 'inactivity_passive',
                    notification: new InactivityStatusNotification(
                        category: 'inactivity_passive',
                        title: 'Peringatan Intervensi Akademik (Mahasiswa Pasif)',
                        message: "Mahasiswa bimbingan {$studentName} berstatus Pasif ({$event->hariInaktif} hari tanpa aktivitas) dan memerlukan intervensi akademik.",
                        actionUrl: route('dashboard'),
                        mahasiswaId: $mahasiswa->id,
                        statusKeaktifan: $event->currentStatus,
                        hariInaktif: $event->hariInaktif,
                    )
                );
            }

            $korprodiUsers = User::where('role', 'korprodi')
                ->where('is_active', true)
                ->get();

            foreach ($korprodiUsers as $korprodiUser) {
                $this->dispatcher->sendOnce(
                    recipient: $korprodiUser,
                    dedupKey: "keaktifan:{$mahasiswa->id}:{$korprodiUser->id}:pasif:{$period}",
                    eventType: 'inactivity_passive',
                    notification: new InactivityStatusNotification(
                        category: 'inactivity_passive',
                        title: 'Peringatan Intervensi Akademik (Mahasiswa Pasif)',
                        message: "Mahasiswa {$studentName} berstatus Pasif ({$event->hariInaktif} hari tanpa aktivitas) dan memerlukan intervensi akademik.",
                        actionUrl: route('dashboard'),
                        mahasiswaId: $mahasiswa->id,
                        statusKeaktifan: $event->currentStatus,
                        hariInaktif: $event->hariInaktif,
                    )
                );
            }
        }

        Log::info('Perubahan status keaktifan skripsi mahasiswa.', [
            'mahasiswa_id' => $mahasiswa->id,
            'previous_status' => $event->previousStatus,
            'current_status' => $event->currentStatus,
            'hari_inaktif' => $event->hariInaktif,
            'occurred_at' => $event->occurredAt->toIso8601String(),
        ]);
    }

    private function resolveInactivityPeriod(Mahasiswa $mahasiswa, StatusKeaktifanBerubah $event): string
    {
        if ($mahasiswa->aktivitas_terakhir_at !== null) {
            return $mahasiswa->aktivitas_terakhir_at->toDateString();
        }

        $assignmentDate = $mahasiswa->pembimbingSkripsi()->min('tanggal_penetapan');

        if ($assignmentDate !== null) {
            return (string) $assignmentDate;
        }

        return $event->occurredAt->format('Y-m');
    }
}

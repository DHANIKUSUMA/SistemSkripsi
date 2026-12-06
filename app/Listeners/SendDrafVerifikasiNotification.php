<?php

namespace App\Listeners;

use App\Events\DrafRevisiDiverifikasi;
use App\Models\DrafRevisi;
use App\Notifications\KeputusanPembimbingNotification;
use App\Services\Notifications\NotificationDispatchService;

class SendDrafVerifikasiNotification
{
    public function __construct(
        private readonly NotificationDispatchService $dispatcher,
    ) {}

    public function handle(DrafRevisiDiverifikasi $event): void
    {
        $event->mahasiswa->loadMissing('user');
        $event->dosen->loadMissing('user');

        $studentUser = $event->mahasiswa->user;
        $advisorName = $event->dosen->user?->name ?? 'Dosen Pembimbing';
        $draf = $event->drafRevisi;

        $statusText = $draf->status === DrafRevisi::STATUS_APPROVED
            ? 'disetujui (ACC)'
            : 'memerlukan revisi';

        $this->dispatcher->sendOnce(
            recipient: $studentUser,
            dedupKey: "verifikasi_draf:{$draf->id}:{$draf->status}",
            eventType: 'draf_verified',
            notification: new KeputusanPembimbingNotification(
                category: 'draf_verified',
                title: "Hasil Verifikasi Draf v{$draf->versi}",
                message: "Draf v{$draf->versi} ({$draf->nama_file_asli}) {$statusText} oleh {$advisorName}.",
                actionUrl: route('mahasiswa.bimbingan.index'),
                mahasiswaId: $event->mahasiswa->id,
                status: $draf->status,
            )
        );
    }
}

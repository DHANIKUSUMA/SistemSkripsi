<?php

namespace App\Listeners;

use App\Events\DrafRevisiDiunggah;
use App\Notifications\DrafRevisiDiunggahNotification;
use App\Services\Notifications\NotificationDispatchService;
use Illuminate\Support\Facades\Log;

class RecordDrafRevisiUploadNotice
{
    public function __construct(
        private readonly NotificationDispatchService $dispatcher,
    ) {}

    public function handle(DrafRevisiDiunggah $event): void
    {
        $event->mahasiswa->loadMissing('user');
        $event->dosen->loadMissing('user');

        $advisorUser = $event->dosen->user;
        $studentName = $event->mahasiswa->user?->name ?? 'Mahasiswa Bimbingan';
        $versi = $event->drafRevisi->versi;

        $this->dispatcher->sendOnce(
            recipient: $advisorUser,
            dedupKey: "draf_diunggah:{$event->drafRevisi->id}:{$advisorUser?->id}",
            eventType: 'draf_uploaded',
            notification: new DrafRevisiDiunggahNotification(
                title: 'Draf Revisi Baru Diunggah',
                message: "{$studentName} mengunggah draf revisi v{$versi} ({$event->drafRevisi->nama_file_asli}).",
                actionUrl: route('dosen.bimbingan.index'),
                drafRevisiId: $event->drafRevisi->id,
                mahasiswaId: $event->mahasiswa->id,
                versi: $versi,
            )
        );

        Log::info('Notifikasi draf revisi baru untuk dosen pembimbing.', [
            'draf_revisi_id' => $event->drafRevisi->id,
            'versi' => $versi,
            'mahasiswa_id' => $event->mahasiswa->id,
            'dosen_id' => $event->dosen->id,
            'occurred_at' => $event->occurredAt->toIso8601String(),
        ]);
    }
}

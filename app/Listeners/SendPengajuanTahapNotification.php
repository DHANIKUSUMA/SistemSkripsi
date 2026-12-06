<?php

namespace App\Listeners;

use App\Events\PengajuanTahapDiputuskan;
use App\Models\PengajuanTahapSkripsi;
use App\Notifications\KeputusanPembimbingNotification;
use App\Services\Notifications\NotificationDispatchService;

class SendPengajuanTahapNotification
{
    public function __construct(
        private readonly NotificationDispatchService $dispatcher,
    ) {}

    public function handle(PengajuanTahapDiputuskan $event): void
    {
        $event->mahasiswa->loadMissing('user');
        $event->dosen->loadMissing('user');

        $studentUser = $event->mahasiswa->user;
        $advisorName = $event->dosen->user?->name ?? 'Dosen Pembimbing';
        $pengajuan = $event->pengajuan;

        $decisionText = $pengajuan->status === PengajuanTahapSkripsi::STATUS_APPROVED
            ? 'disetujui (ACC)'
            : 'ditolak / perlu revisi';

        $this->dispatcher->sendOnce(
            recipient: $studentUser,
            dedupKey: "keputusan_tahap:{$pengajuan->id}:{$pengajuan->status}",
            eventType: 'tahap_decided',
            notification: new KeputusanPembimbingNotification(
                category: 'tahap_decided',
                title: "Keputusan ACC {$pengajuan->tahapLabel()}",
                message: "Pengajuan {$pengajuan->tahapLabel()} Anda {$decisionText} oleh {$advisorName}.",
                actionUrl: route('mahasiswa.bimbingan.index'),
                mahasiswaId: $event->mahasiswa->id,
                status: $pengajuan->status,
            )
        );
    }
}

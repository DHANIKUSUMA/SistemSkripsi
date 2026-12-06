<?php

namespace App\Notifications;

class DrafRevisiDiunggahNotification extends AbstractSkripsiNotification
{
    public function __construct(
        public readonly string $title,
        public readonly string $message,
        public readonly string $actionUrl,
        public readonly int $drafRevisiId,
        public readonly int $mahasiswaId,
        public readonly int $versi,
    ) {}

    /**
     * @return array{
     *     category: string,
     *     title: string,
     *     message: string,
     *     action_url: string,
     *     draf_revisi_id: int,
     *     mahasiswa_id: int,
     *     versi: int
     * }
     */
    public function toArray(object $notifiable): array
    {
        return [
            'category' => 'draf_uploaded',
            'title' => $this->title,
            'message' => $this->message,
            'action_url' => $this->actionUrl,
            'draf_revisi_id' => $this->drafRevisiId,
            'mahasiswa_id' => $this->mahasiswaId,
            'versi' => $this->versi,
        ];
    }

    protected function notificationTitle(): string
    {
        return $this->title;
    }

    protected function notificationMessage(): string
    {
        return $this->message;
    }

    protected function notificationActionUrl(): string
    {
        return $this->actionUrl;
    }
}

<?php

namespace App\Notifications;

class InactivityStatusNotification extends AbstractSkripsiNotification
{
    public function __construct(
        public readonly string $category,
        public readonly string $title,
        public readonly string $message,
        public readonly string $actionUrl,
        public readonly int $mahasiswaId,
        public readonly string $statusKeaktifan,
        public readonly int $hariInaktif,
    ) {}

    /**
     * @return array{
     *     category: string,
     *     title: string,
     *     message: string,
     *     action_url: string,
     *     mahasiswa_id: int,
     *     status_keaktifan: string,
     *     hari_inaktif: int
     * }
     */
    public function toArray(object $notifiable): array
    {
        return [
            'category' => $this->category,
            'title' => $this->title,
            'message' => $this->message,
            'action_url' => $this->actionUrl,
            'mahasiswa_id' => $this->mahasiswaId,
            'status_keaktifan' => $this->statusKeaktifan,
            'hari_inaktif' => $this->hariInaktif,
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

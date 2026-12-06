<?php

namespace App\Notifications;

class KeputusanPembimbingNotification extends AbstractSkripsiNotification
{
    public function __construct(
        public readonly string $category,
        public readonly string $title,
        public readonly string $message,
        public readonly string $actionUrl,
        public readonly int $mahasiswaId,
        public readonly string $status,
    ) {}

    /**
     * @return array{
     *     category: string,
     *     title: string,
     *     message: string,
     *     action_url: string,
     *     mahasiswa_id: int,
     *     status: string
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
            'status' => $this->status,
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

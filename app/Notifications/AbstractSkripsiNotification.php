<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

abstract class AbstractSkripsiNotification extends Notification
{
    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if (config('skripsi.notifications.mail_enabled', false)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->notificationTitle())
            ->line($this->notificationMessage())
            ->action('Buka Halaman Terkait', url($this->notificationActionUrl()));
    }

    abstract protected function notificationTitle(): string;

    abstract protected function notificationMessage(): string;

    abstract protected function notificationActionUrl(): string;
}

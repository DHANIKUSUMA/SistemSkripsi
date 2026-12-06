<?php

namespace App\Services\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class NotificationDispatchService
{
    public function sendOnce(
        ?User $recipient,
        string $dedupKey,
        string $eventType,
        Notification $notification
    ): bool {
        if ($recipient === null || ! $recipient->is_active) {
            return false;
        }

        $inserted = DB::table('notification_deduplications')->insertOrIgnore([
            'dedup_key' => $dedupKey,
            'user_id' => $recipient->id,
            'event_type' => $eventType,
            'created_at' => now(),
        ]);

        if ($inserted === 0) {
            return false;
        }

        try {
            $recipient->notifyNow($notification);

            return true;
        } catch (Throwable $exception) {
            DB::table('notification_deduplications')
                ->where('dedup_key', $dedupKey)
                ->delete();

            Log::warning('Gagal mengirim notifikasi Laravel.', [
                'user_id' => $recipient->id,
                'event_type' => $eventType,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}

<?php

namespace App\Listeners;

use App\Events\SiakadSyncFailed;
use App\Models\SiakadSyncLog;

class RecordSiakadSyncFailedLog
{
    public function handle(SiakadSyncFailed $event): void
    {
        $source = SiakadSyncLog::resolveConfiguredSource();

        SiakadSyncLog::create([
            'source' => $source,
            'sync_type' => $event->syncType,
            'status' => 'failed',
            'has_identifier' => $event->identifier !== null && trim($event->identifier) !== '',
            'processed_count' => 0,
            'created_count' => 0,
            'updated_count' => 0,
            'unchanged_count' => 0,
            'not_found_count' => 0,
            'conflict_count' => 0,
            'error_code' => $event->errorCode,
            'summary_message' => SiakadSyncLog::sanitizeText($event->message)
                ?? 'Sinkronisasi gagal tanpa rincian tambahan.',
            'warnings' => [],
            'triggered_by_user_id' => $event->triggeredByUserId,
            'occurred_at' => $event->occurredAt,
        ]);
    }
}

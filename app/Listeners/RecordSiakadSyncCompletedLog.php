<?php

namespace App\Listeners;

use App\Events\SiakadSyncCompleted;
use App\Models\SiakadSyncLog;

class RecordSiakadSyncCompletedLog
{
    public function handle(SiakadSyncCompleted $event): void
    {
        $source = SiakadSyncLog::resolveConfiguredSource();

        $result = $event->result;
        $summary = sprintf(
            'Diproses %d, dibuat %d, diperbarui %d, tidak berubah %d, tidak ditemukan %d, konflik %d.',
            $result->processed,
            $result->created,
            $result->updated,
            $result->unchanged,
            $result->notFound,
            $result->conflicts
        );

        SiakadSyncLog::create([
            'source' => $source,
            'sync_type' => $event->syncType,
            'status' => 'success',
            'has_identifier' => $event->identifier !== null && trim($event->identifier) !== '',
            'processed_count' => $result->processed,
            'created_count' => $result->created,
            'updated_count' => $result->updated,
            'unchanged_count' => $result->unchanged,
            'not_found_count' => $result->notFound,
            'conflict_count' => $result->conflicts,
            'error_code' => null,
            'summary_message' => $summary,
            'warnings' => SiakadSyncLog::sanitizeWarnings($result->warnings),
            'triggered_by_user_id' => $event->triggeredByUserId,
            'occurred_at' => $event->occurredAt,
        ]);
    }
}

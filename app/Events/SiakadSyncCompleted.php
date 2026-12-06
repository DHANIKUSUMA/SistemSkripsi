<?php

namespace App\Events;

use App\Services\Siakad\Data\SyncResultData;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SiakadSyncCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $syncType,
        public readonly ?string $identifier,
        public readonly SyncResultData $result,
        public readonly ?int $triggeredByUserId,
        public readonly CarbonImmutable $occurredAt,
    ) {}
}

<?php

namespace App\Events;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SiakadSyncFailed
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $syncType,
        public readonly ?string $identifier,
        public readonly string $errorCode,
        public readonly string $message,
        public readonly ?int $triggeredByUserId,
        public readonly CarbonImmutable $occurredAt,
    ) {}
}

<?php

namespace App\Services\Siakad\Data;

readonly class SyncResultData
{
    /**
     * @param  list<string>  $warnings
     */
    public function __construct(
        public string $syncType,
        public int $processed = 0,
        public int $created = 0,
        public int $updated = 0,
        public int $unchanged = 0,
        public int $notFound = 0,
        public int $conflicts = 0,
        public array $warnings = [],
    ) {}

    /**
     * @return array{
     *     sync_type: string,
     *     processed: int,
     *     created: int,
     *     updated: int,
     *     unchanged: int,
     *     not_found: int,
     *     conflicts: int,
     *     warnings: list<string>
     * }
     */
    public function toArray(): array
    {
        return [
            'sync_type' => $this->syncType,
            'processed' => $this->processed,
            'created' => $this->created,
            'updated' => $this->updated,
            'unchanged' => $this->unchanged,
            'not_found' => $this->notFound,
            'conflicts' => $this->conflicts,
            'warnings' => $this->warnings,
        ];
    }
}

<?php

namespace App\Services\Skripsi;

use Illuminate\Support\Facades\DB;

class InactivityThresholdService
{
    private const CONFIGURATION_ID = 1;

    /**
     * @return array{warning_days: int, passive_days: int}
     */
    public function current(): array
    {
        $configuration = DB::table('inactivity_configurations')
            ->where('id', self::CONFIGURATION_ID)
            ->first();

        return [
            'warning_days' => (int) ($configuration?->warning_days ?? config('skripsi.inactivity.warning_days', 14)),
            'passive_days' => (int) ($configuration?->passive_days ?? config('skripsi.inactivity.passive_days', 30)),
        ];
    }

    public function update(int $warningDays, int $passiveDays): void
    {
        DB::transaction(function () use ($warningDays, $passiveDays): void {
            DB::table('inactivity_configurations')->insertOrIgnore([
                'id' => self::CONFIGURATION_ID,
                'warning_days' => $warningDays,
                'passive_days' => $passiveDays,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('inactivity_configurations')
                ->where('id', self::CONFIGURATION_ID)
                ->lockForUpdate()
                ->first();

            DB::table('inactivity_configurations')
                ->where('id', self::CONFIGURATION_ID)
                ->update([
                    'warning_days' => $warningDays,
                    'passive_days' => $passiveDays,
                    'updated_at' => now(),
                ]);
        }, attempts: 3);
    }
}

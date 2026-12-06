<?php

namespace App\Support;

use App\Models\PollingStation;
use Illuminate\Support\Facades\Schema;

/**
 * IEBC polling-station codes. HQ staff fill them in on the Polling Stations screen;
 * the tally form shows them automatically, and agents may enter a code only when HQ has not.
 */
class StationCodes
{
    /** The code HQ has recorded for this station, or null when not filled in yet. */
    public static function official(mixed $wardId, ?string $stationName): ?string
    {
        $name = trim((string) $stationName);

        if (! filled($wardId) || $name === '' || ! Schema::hasTable('polling_stations') || ! Schema::hasColumn('polling_stations', 'iebc_code')) {
            return null;
        }

        $code = PollingStation::query()
            ->where('ward_id', (int) $wardId)
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
            ->value('iebc_code');

        return filled($code) ? trim((string) $code) : null;
    }

    /**
     * An agent-entered code is saved on the station only if HQ has not set one
     * and no other station already uses that code.
     */
    public static function remember(mixed $wardId, ?string $stationName, ?string $code): void
    {
        $code = trim((string) $code);
        $name = trim((string) $stationName);

        if ($code === '' || $name === '' || ! filled($wardId)
            || ! Schema::hasTable('polling_stations') || ! Schema::hasColumn('polling_stations', 'iebc_code')) {
            return;
        }

        if (PollingStation::query()->where('iebc_code', $code)->exists()) {
            return;
        }

        PollingStation::query()
            ->where('ward_id', (int) $wardId)
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
            ->where(fn ($q) => $q->whereNull('iebc_code')->orWhere('iebc_code', ''))
            ->update(['iebc_code' => $code]);
    }
}

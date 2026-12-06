<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The database deletes related rows automatically (cascades). This helper lets a screen
 * refuse to delete a ward, village or sector while records still depend on it.
 */
class DeletionGuard
{
    public const WARD_TABLES = [
        'villages', 'citizen_views', 'campaign_meetings', 'meeting_action_items', 'social_events', 'projects', 'posts',
        'interest_groups', 'polling_stations', 'vote_tallies', 'campaigner_profiles', 'campaigner_ward_villages',
        'village_leaders', 'ward_social_group_leaders', 'suggested_ward_campaigners', 'election_agent_assignments',
    ];

    public const VILLAGE_TABLES = [
        'citizen_views', 'campaign_meetings', 'meeting_action_items', 'social_events', 'projects', 'posts',
        'polling_stations', 'vote_tallies', 'campaigner_profiles', 'ward_social_group_leaders', 'election_agent_assignments',
    ];

    public const SECTOR_TABLES = ['projects', 'posts', 'citizen_views'];

    /**
     * @return array<string,int> table => number of dependent rows
     */
    public static function dependents(string $column, int $id, array $tables): array
    {
        $found = [];

        foreach ($tables as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            $count = DB::table($table)->where($column, $id)->count();
            if ($count > 0) {
                $found[$table] = $count;
            }
        }

        return $found;
    }

    public static function hasDependents(string $column, int $id, array $tables): bool
    {
        return self::dependents($column, $id, $tables) !== [];
    }
}

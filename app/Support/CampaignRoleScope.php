<?php

namespace App\Support;

use App\Models\CampaignerProfile;
use App\Models\CampaignSetting;
use App\Models\Constituency;
use App\Models\County;
use App\Models\ElectionAgentAssignment;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CampaignRoleScope
{
    public static function activeElectiveSeat(): string
    {
        if (class_exists(CampaignSetting::class) && Schema::hasTable('campaign_settings')) {
            $seat = strtolower(trim((string) CampaignSetting::current()->elective_seat));
            if ($seat !== '') {
                return $seat;
            }
        }

        return 'governor';
    }

    public static function isHqOrAdmin(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $role = strtolower((string) ($user->role ?? $user->team_role ?? ''));
        $seat = self::activeElectiveSeat();

        // For MP seat, the aspirant and constituency chief campaigner constitute HQ staff
        if ($seat === 'mp' && in_array($role, ['chief_campaigner', 'constituency_chief_campaigner'], true)) {
            return true;
        }

        if ($seat === 'mp' && self::campaignerProfiles($user)->contains(
            fn (object $p): bool => strtolower((string) ($p->territory_level ?? '')) === 'constituency'
                && (bool) ($p->is_chief_ward_campaigner ?? false)
        )) {
            return true;
        }

        if (class_exists(CampaignTeamAccess::class)) {
            if (method_exists(CampaignTeamAccess::class, 'isAspirant') && CampaignTeamAccess::isAspirant($user)) {
                return true;
            }
            if (method_exists(CampaignTeamAccess::class, 'isChiefCampaigner') && CampaignTeamAccess::isChiefCampaigner($user)) {
                return true;
            }
            if (method_exists(CampaignTeamAccess::class, 'isPersonalAssistant') && CampaignTeamAccess::isPersonalAssistant($user)) {
                return true;
            }
        }

        if (method_exists($user, 'isExecutive') && $user->isExecutive()) {
            return true;
        }

        if (in_array($role, ['leader', 'aspirant', 'governor', 'candidate', 'chief_campaigner', 'pa', 'personal_assistant', 'admin', 'super_admin', 'hq', 'hq_staff'], true)) {
            return true;
        }

        if (class_exists(VoteAccess::class) && method_exists(VoteAccess::class, 'canManage')) {
            if (VoteAccess::canManage($user)) {
                return true;
            }
        }

        return false;
    }

    public static function isConstituencyChiefCampaigner(?User $user): bool
    {
        if (! $user || self::isHqOrAdmin($user)) {
            return false;
        }

        $role = strtolower((string) ($user->role ?? $user->team_role ?? ''));
        if (in_array($role, ['constituency_chief_campaigner', 'constituency_coordinator', 'regional_coordinator'], true)) {
            return true;
        }

        return self::campaignerProfiles($user)->contains(function (object $profile): bool {
            return strtolower((string) ($profile->territory_level ?? '')) === 'constituency';
        });
    }

    public static function isElectionAgent(?User $user): bool
    {
        if (! $user || self::isHqOrAdmin($user)) {
            return false;
        }

        if (class_exists(VoteAccess::class) && method_exists(VoteAccess::class, 'isPollingAgent') && VoteAccess::isPollingAgent($user)) {
            return true;
        }

        $role = strtolower((string) ($user->role ?? $user->team_role ?? ''));
        if (str_contains($role, 'agent')) {
            return true;
        }

        return self::agentAssignment($user) !== null;
    }

    public static function isCampaigner(?User $user): bool
    {
        if (! $user || self::isHqOrAdmin($user) || self::isElectionAgent($user)) {
            return false;
        }

        $role = strtolower((string) ($user->role ?? $user->team_role ?? ''));
        if (in_array($role, ['regional_coordinator', 'constituency_chief_campaigner', 'constituency_coordinator', 'ward_coordinator', 'village_mobilizer', 'campaigner', 'mobilizer'], true)) {
            return true;
        }

        return self::campaignerProfiles($user)->isNotEmpty();
    }

    /**
     * Supports multiple profiles/assignments per user across wards, villages, and social groups.
     */
    public static function campaignerProfiles(?User $user): Collection
    {
        if (! $user || ! class_exists(CampaignerProfile::class) || ! Schema::hasTable('campaigner_profiles')) {
            return collect();
        }

        $query = CampaignerProfile::query()->where('user_id', $user->getKey());
        if (Schema::hasColumn('campaigner_profiles', 'is_active')) {
            // Deactivated profiles must not grant any access.
            $query->where('is_active', true);
        }

        return $query->orderByDesc('id')->get();
    }

    public static function campaignerProfile(?User $user): ?CampaignerProfile
    {
        return self::campaignerProfiles($user)->first();
    }

    public static function isChiefWardCampaigner(?User $user): bool
    {
        if (! $user || ! self::isCampaigner($user)) {
            return false;
        }

        $role = strtolower((string) ($user->role ?? $user->team_role ?? ''));
        if (in_array($role, ['chief_ward_campaigner', 'ward_coordinator'], true)) {
            return true;
        }

        return self::campaignerProfiles($user)->contains(function (CampaignerProfile $p): bool {
            return (bool) ($p->is_chief_ward_campaigner ?? false);
        });
    }

    public static function resolvedConstituencyId(?User $user): ?int
    {
        $summary = self::campaignerAreaSummary($user);
        if (! empty($summary['constituency_id'])) {
            return (int) $summary['constituency_id'];
        }

        if (class_exists(CampaignSetting::class) && Schema::hasTable('campaign_settings')) {
            $settingConstituencyId = CampaignSetting::current()->constituency_id;
            if (! empty($settingConstituencyId)) {
                return (int) $settingConstituencyId;
            }
        }

        return null;
    }

    public static function agentAssignment(?User $user): ?ElectionAgentAssignment
    {
        if (! $user || ! class_exists(ElectionAgentAssignment::class) || ! Schema::hasTable('election_agent_assignments')) {
            return null;
        }

        $query = ElectionAgentAssignment::query()->where('user_id', $user->getKey());
        if (Schema::hasColumn('election_agent_assignments', 'status')) {
            $query->orderByRaw("CASE WHEN status IN ('active', 'approved', 'verified') THEN 0 ELSE 1 END");
        }

        return $query->orderByDesc('id')->first();
    }

    public static function campaignerAreaSummary(?User $user): array
    {
        $profiles = self::campaignerProfiles($user);
        $profile = $profiles->first();

        $countyId = $profile?->county_id ?? ($user?->county_id ?? null);
        $constituencyId = $profile?->constituency_id ?? ($user?->constituency_id ?? null);
        $wardId = $profile?->ward_id ?? ($user?->ward_id ?? null);
        $villageId = $profile?->village_id ?? ($user?->village_id ?? null);

        $villageName = null;
        if (filled($villageId) && Schema::hasTable('villages') && Schema::hasColumn('villages', 'name')) {
            $villageName = DB::table('villages')->where('id', (int) $villageId)->value('name');
        }

        $wardName = null;
        if (filled($wardId) && class_exists(Ward::class) && Schema::hasTable('wards')) {
            $wardName = Ward::query()->whereKey((int) $wardId)->value('name');
            if (blank($constituencyId) && Schema::hasColumn('wards', 'constituency_id')) {
                $constituencyId = Ward::query()->whereKey((int) $wardId)->value('constituency_id');
            }
        }

        $constituencyName = null;
        if (filled($constituencyId) && class_exists(Constituency::class) && Schema::hasTable('constituencies')) {
            $constituencyName = Constituency::query()->whereKey((int) $constituencyId)->value('name');
            if (blank($countyId) && Schema::hasColumn('constituencies', 'county_id')) {
                $countyId = Constituency::query()->whereKey((int) $constituencyId)->value('county_id');
            }
        }

        $countyName = null;
        if (filled($countyId) && class_exists(County::class) && Schema::hasTable('counties')) {
            $countyName = County::query()->whereKey((int) $countyId)->value('name');
        }

        $areaLabel = null;
        if (filled($villageName)) {
            $v = (string) $villageName;
            $areaLabel = stripos($v, 'village') !== false ? $v : "{$v} village";
        } elseif (filled($wardName)) {
            $w = (string) $wardName;
            $areaLabel = stripos($w, 'ward') !== false ? $w : "{$w} ward";
        } elseif (filled($constituencyName)) {
            $c = (string) $constituencyName;
            $areaLabel = stripos($c, 'constituency') !== false ? $c : "{$c} constituency";
        } elseif (filled($countyName)) {
            $co = (string) $countyName;
            $areaLabel = stripos($co, 'county') !== false ? $co : "{$co} county";
        } elseif (filled($profile?->group_scope_label ?? null)) {
            $areaLabel = (string) $profile->group_scope_label;
        }

        $assignedIds = [];
        foreach ($profiles as $p) {
            if (! empty($p->ward_id)) {
                $assignedIds[] = (int) $p->ward_id;
            }
        }
        foreach ([$user?->assigned_ward_ids ?? null] as $raw) {
            if (is_array($raw)) {
                foreach ($raw as $id) {
                    if (filled($id)) {
                        $assignedIds[] = (int) $id;
                    }
                }
            }
        }

        return [
            'county_id' => $countyId ? (int) $countyId : null,
            'constituency_id' => $constituencyId ? (int) $constituencyId : null,
            'ward_id' => $wardId ? (int) $wardId : null,
            'village_id' => $villageId ? (int) $villageId : null,
            'village_name' => $villageName ? (string) $villageName : null,
            'ward_name' => $wardName ? (string) $wardName : null,
            'constituency_name' => $constituencyName ? (string) $constituencyName : null,
            'county_name' => $countyName ? (string) $countyName : null,
            'area_label' => $areaLabel ?? 'our community',
            'assigned_ward_ids' => array_values(array_unique($assignedIds)),
        ];
    }

    public static function campaignerDefaultWardId(?User $user): ?int
    {
        $summary = self::campaignerAreaSummary($user);

        if (! empty($summary['ward_id'])) {
            return (int) $summary['ward_id'];
        }

        $assigned = $summary['assigned_ward_ids'] ?? [];
        if (count($assigned) === 1) {
            return (int) $assigned[0];
        }

        return null;
    }

    public static function campaignerDefaultVillageId(?User $user): ?int
    {
        $summary = self::campaignerAreaSummary($user);

        return ! empty($summary['village_id']) ? (int) $summary['village_id'] : null;
    }

    /**
     * The territory level a campaigner is limited to: county, constituency, ward or village.
     * Taken from the active profile; otherwise inferred from the user's own assignment.
     */
    public static function fieldScopeLevel(User $user): string
    {
        $level = strtolower((string) (self::campaignerProfile($user)?->territory_level ?? ''));

        if ($level === 'polling_station') {
            return 'ward';
        }

        if (in_array($level, ['county', 'constituency', 'ward', 'village'], true)) {
            return $level;
        }

        return match (true) {
            filled($user->village_id) => 'village',
            filled($user->ward_id) || ! empty($user->assigned_ward_ids) => 'ward',
            filled($user->constituency_id) => 'constituency',
            filled($user->county_id) => 'county',
            default => 'ward',
        };
    }

    public static function scopeFieldQueryToCampaigner(Builder $query, User $user): Builder
    {
        if (self::isHqOrAdmin($user)) {
            return $query;
        }

        $table = $query->getModel()->getTable();
        $area = self::campaignerAreaSummary($user);
        $level = self::fieldScopeLevel($user);

        // Only the area at the user's own level (and below) is visible. A parent area
        // (constituency or county) derived from a ward or village must never widen access.
        $wardIds = $area['assigned_ward_ids'];
        if (! empty($area['ward_id'])) {
            $wardIds[] = (int) $area['ward_id'];
        }
        $wardIds = array_values(array_unique(array_filter($wardIds)));

        $villageId = $level === 'village' ? $area['village_id'] : null;
        $constituencyId = in_array($level, ['constituency', 'county'], true) ? $area['constituency_id'] : null;
        $countyId = $level === 'county' ? $area['county_id'] : null;

        // A village-level user is limited to the village when the table has a village column.
        if ($level === 'village' && ! empty($villageId) && Schema::hasColumn($table, 'village_id')) {
            $wardIds = [];
        }

        if (in_array($level, ['constituency', 'county'], true) && ! empty($area['constituency_id'])
            && Schema::hasTable('wards') && Schema::hasColumn('wards', 'constituency_id') && Schema::hasColumn($table, 'ward_id')) {
            $constituencyWardIds = Ward::query()
                ->where('constituency_id', (int) $area['constituency_id'])
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $wardIds = array_values(array_unique(array_merge($wardIds, $constituencyWardIds)));
        }

        return $query->where(function (Builder $sub) use ($table, $wardIds, $villageId, $constituencyId, $countyId, $user): void {
            $applied = false;

            if (! empty($villageId) && Schema::hasColumn($table, 'village_id')) {
                $sub->orWhere('village_id', (int) $villageId);
                $applied = true;
            }

            if ($wardIds !== [] && Schema::hasColumn($table, 'ward_id')) {
                $sub->orWhereIn('ward_id', $wardIds);
                $applied = true;
            }

            if (! empty($constituencyId) && Schema::hasColumn($table, 'constituency_id')) {
                $sub->orWhere('constituency_id', (int) $constituencyId);
                $applied = true;
            }

            if (! empty($countyId) && Schema::hasColumn($table, 'county_id')) {
                $sub->orWhere('county_id', (int) $countyId);
                $applied = true;
            }

            foreach (['created_by', 'user_id', 'recorded_by', 'campaigner_id', 'captured_by', 'reported_by'] as $ownerCol) {
                if (Schema::hasColumn($table, $ownerCol)) {
                    $sub->orWhere($ownerCol, $user->getKey());
                    $applied = true;
                }
            }

            if (! $applied) {
                $sub->whereKey(-1);
            }
        });
    }

    public static function agentDefaults(?User $user): array
    {
        $assignment = self::agentAssignment($user);

        $countyId = $assignment?->county_id ?? ($user?->county_id ?? null);
        $constituencyId = $assignment?->constituency_id ?? ($user?->constituency_id ?? null);
        $wardId = $assignment?->ward_id ?? ($user?->ward_id ?? null);
        $villageId = $assignment?->village_id ?? ($user?->village_id ?? null);
        $stationName = $assignment?->polling_station_name
            ?? $assignment?->tallying_centre_name
            ?? ($user?->polling_station ?? $user?->assigned_polling_station ?? $user?->polling_station_name ?? null);
        $stationCode = $assignment?->polling_station_code
            ?? $assignment?->iebc_stream_or_code
            ?? ($user?->polling_station_code ?? null);
        $agentLevel = $assignment?->agent_level ?? 'polling_station';
        $tallyLevel = match ($agentLevel) {
            'constituency' => 'constituency',
            'county' => 'county',
            default => 'polling_station',
        };

        if (blank($constituencyId) && filled($wardId) && Schema::hasTable('wards') && Schema::hasColumn('wards', 'constituency_id')) {
            $constituencyId = DB::table('wards')->where('id', (int) $wardId)->value('constituency_id');
        }

        if (blank($countyId) && filled($constituencyId) && Schema::hasTable('constituencies') && Schema::hasColumn('constituencies', 'county_id')) {
            $countyId = DB::table('constituencies')->where('id', (int) $constituencyId)->value('county_id');
        }

        return [
            'tally_level' => $tallyLevel,
            'agent_level' => $agentLevel,
            'county_id' => $countyId,
            'constituency_id' => $constituencyId,
            'ward_id' => $wardId,
            'village_id' => $villageId,
            'polling_station_name' => $stationName,
            'polling_station_code' => $stationCode,
        ];
    }

    public static function scopeTallyQueryToAgent(Builder $query, User $user): Builder
    {
        if (self::isHqOrAdmin($user)) {
            return $query;
        }

        $table = $query->getModel()->getTable();
        $defaults = self::agentDefaults($user);
        $stationCode = $defaults['polling_station_code'] ?? null;
        $stationName = $defaults['polling_station_name'] ?? null;
        $wardId = $defaults['ward_id'] ?? null;
        $constituencyId = $defaults['constituency_id'] ?? null;

        return $query->where(function (Builder $sub) use ($table, $stationCode, $stationName, $wardId, $constituencyId, $user): void {
            $hasCondition = false;

            if (filled($stationCode) && Schema::hasColumn($table, 'polling_station_code')) {
                $sub->where('polling_station_code', (string) $stationCode);
                $hasCondition = true;
            }

            if (filled($stationName) && Schema::hasColumn($table, 'polling_station_name')) {
                $sub->where('polling_station_name', (string) $stationName);
                $hasCondition = true;
            }

            if (filled($wardId) && Schema::hasColumn($table, 'ward_id')) {
                $sub->where('ward_id', (int) $wardId);
                $hasCondition = true;
            }

            if (filled($constituencyId) && Schema::hasColumn($table, 'constituency_id')) {
                $sub->where('constituency_id', (int) $constituencyId);
                $hasCondition = true;
            }

            if (! $hasCondition) {
                if (Schema::hasColumn($table, 'recorded_by')) {
                    $sub->where('recorded_by', $user->getKey());
                } else {
                    $sub->whereKey(-1);
                }
            }
        });
    }

    public static function brandLabel(?User $user): string
    {
        if (! $user) {
            return 'Campaign Hub';
        }

        if (self::isElectionAgent($user)) {
            $defaults = self::agentDefaults($user);
            $station = $defaults['polling_station_name'] ?? null;

            return filled($station)
                ? "Agent Desk · {$station}"
                : 'Election Agent Desk';
        }

        if (self::isCampaigner($user)) {
            $area = self::campaignerAreaSummary($user);
            $areaLabel = $area['area_label'] ?? null;

            return filled($areaLabel) && $areaLabel !== 'our community'
                ? ucwords($areaLabel)
                : 'Community Champion';
        }

        return 'Campaign Hub HQ';
    }
}
<?php

namespace App\Support;

use App\Models\CampaignerProfile;
use App\Models\CampaignSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class CampaignTeamAccess
{
    public const array TRIAGE_FLAGS = [
        'important' => 'Important',
        'not_important' => 'Not Important',
        'scam' => 'Scam / Misinformation',
    ];

    public static function normalizedRole(?User $user): string
    {
        if (! $user) {
            return '';
        }

        foreach (['team_role', 'role', 'user_role', 'campaign_role'] as $attr) {
            $val = $user->getAttribute($attr);
            if (is_string($val) && trim($val) !== '') {
                return strtolower(str_replace(['-', ' '], '_', trim($val)));
            }
        }

        return '';
    }

    public static function isAspirant(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        // Only the top-authority roles count as Aspirant. Chief Campaigners and PAs
        // are executives, but they are deliberately NOT aspirants.
        return in_array(static::normalizedRole($user), ['aspirant', 'leader', 'governor', 'candidate', 'admin', 'super_admin'], true);
    }

    public static function isChiefCampaigner(?User $user): bool
    {
        return static::normalizedRole($user) === 'chief_campaigner';
    }

    public static function isPersonalAssistant(?User $user): bool
    {
        return in_array(static::normalizedRole($user), ['personal_assistant', 'pa'], true);
    }

    public static function canRegisterTeam(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if (static::isAspirant($user) || static::isChiefCampaigner($user)) {
            return true;
        }

        if (static::isPersonalAssistant($user)) {
            if (Schema::hasColumn('users', 'can_register_team') && (bool) $user->getAttribute('can_register_team')) {
                return true;
            }

            if (class_exists(CampaignSetting::class) && Schema::hasTable('campaign_settings') && Schema::hasColumn('campaign_settings', 'allow_pa_register_team')) {
                return (bool) CampaignSetting::current()->getAttribute('allow_pa_register_team');
            }
        }

        return false;
    }

    public static function campaignerProfileFor(?User $user): ?CampaignerProfile
    {
        if (! $user || ! class_exists(CampaignerProfile::class) || ! Schema::hasTable('campaigner_profiles')) {
            return null;
        }

        return CampaignerProfile::query()
            ->with('interestGroups')
            ->where('user_id', $user->getKey())
            ->where('is_active', true)
            ->first();
    }

    public static function canViewSubmitterContacts(?User $user, ?CampaignerProfile $profile = null): bool
    {
        if (! $user) {
            return false;
        }

        if (static::isAspirant($user) || static::isChiefCampaigner($user)) {
            return true;
        }

        $profile ??= static::campaignerProfileFor($user);

        if (Schema::hasColumn('users', 'can_view_issue_contacts') && (bool) $user->getAttribute('can_view_issue_contacts')) {
            return true;
        }

        return (bool) ($profile?->can_view_submitter_contacts ?? false);
    }

    public static function applyIssueTerritoryScope(Builder $query, User $user, ?CampaignerProfile $profile = null): Builder
    {
        if (static::isAspirant($user) || static::isChiefCampaigner($user)) {
            return $query;
        }

        $profile ??= static::campaignerProfileFor($user);
        if (! $profile) {
            return $query->whereKey(-1);
        }

        $level = $profile->territory_level;

        return $query->where(function (Builder $q) use ($user, $profile, $level): void {
            if (Schema::hasColumn($q->getModel()->getTable(), 'submitted_by_user_id')) {
                $q->orWhere('submitted_by_user_id', $user->getKey());
            }

            if ($level === 'county' && filled($profile->county_id) && Schema::hasColumn($q->getModel()->getTable(), 'county_id')) {
                $q->orWhere('county_id', (int) $profile->county_id);
            } elseif ($level === 'constituency' && filled($profile->constituency_id) && Schema::hasColumn($q->getModel()->getTable(), 'constituency_id')) {
                $q->orWhere('constituency_id', (int) $profile->constituency_id);
            } elseif ($level === 'ward' && filled($profile->ward_id) && Schema::hasColumn($q->getModel()->getTable(), 'ward_id')) {
                $q->orWhere('ward_id', (int) $profile->ward_id);
            } elseif ($level === 'village' && filled($profile->village_id) && Schema::hasColumn($q->getModel()->getTable(), 'village_id')) {
                $q->orWhere('village_id', (int) $profile->village_id);
            } elseif ($level === 'polling_station') {
                $q->orWhere(function (Builder $stationQ) use ($profile): void {
                    if (filled($profile->polling_station_name) && Schema::hasColumn($stationQ->getModel()->getTable(), 'polling_station_name')) {
                        $stationQ->where('polling_station_name', $profile->polling_station_name);
                    }
                    if (filled($profile->ward_id) && Schema::hasColumn($stationQ->getModel()->getTable(), 'ward_id')) {
                        $stationQ->orWhere('ward_id', (int) $profile->ward_id);
                    }
                    if (filled($profile->village_id) && Schema::hasColumn($stationQ->getModel()->getTable(), 'village_id')) {
                        $stationQ->orWhere('village_id', (int) $profile->village_id);
                    }
                });
            }
        });
    }
}

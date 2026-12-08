<?php

namespace App\Support;

use App\Models\CampaignerProfile;
use App\Models\User;
use App\Models\Ward;

/**
 * Who may an activity be delegated to?
 * HQ staff, plus campaigners whose area covers the activity:
 * the constituency, the ward and the village of the activity (nobody else).
 */
class DelegateOptions
{
    public const HQ_ROLES = ['chief_campaigner', 'pa', 'admin'];

    public const HQ_TEAM_ROLES = ['aspirant', 'chief_campaigner', 'pa', 'personal_assistant', 'admin'];

    /**
     * @return array<int, string> user id => label
     */
    public static function forArea(mixed $wardId, mixed $villageId = null, mixed $currentUserId = null): array
    {
        $options = [];

        $hq = User::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereIn('role', self::HQ_ROLES)->orWhereIn('team_role', self::HQ_TEAM_ROLES))
            ->orderBy('name')
            ->get(['id', 'name']);
        foreach ($hq as $u) {
            $options[(int) $u->id] = $u->name . ' (HQ)';
        }

        if (filled($wardId)) {
            $ward = Ward::query()->find((int) $wardId);
            $constituencyId = $ward?->constituency_id;

            $profiles = CampaignerProfile::query()
                ->with('user:id,name,is_active')
                ->where('is_active', true)
                ->where(function ($q) use ($wardId, $villageId, $constituencyId) {
                    $q->where(fn ($c) => $c->where('territory_level', 'ward')->where('ward_id', (int) $wardId));
                    if (filled($constituencyId)) {
                        $q->orWhere(fn ($c) => $c->where('territory_level', 'constituency')->where('constituency_id', (int) $constituencyId));
                    }
                    if (filled($villageId)) {
                        $q->orWhere(fn ($c) => $c->where('territory_level', 'village')->where('village_id', (int) $villageId));
                    }
                })
                ->get();

            $labels = ['constituency' => 'Constituency campaigner', 'ward' => 'Ward campaigner', 'village' => 'Village campaigner'];
            foreach ($profiles as $p) {
                if ($p->user && $p->user->is_active && ! isset($options[(int) $p->user_id])) {
                    $options[(int) $p->user_id] = $p->user->name . ' (' . ($labels[$p->territory_level] ?? 'Campaigner') . ')';
                }
            }

            // Older accounts that have an area on the user but no campaigner profile.
            $legacy = User::query()
                ->where('is_active', true)
                ->whereIn('role', ['ward_coordinator', 'village_mobilizer'])
                ->where('ward_id', (int) $wardId)
                ->whereNotIn('id', CampaignerProfile::query()->select('user_id'))
                ->get(['id', 'name', 'role', 'village_id']);
            foreach ($legacy as $u) {
                $isVillage = $u->role === 'village_mobilizer' && filled($u->village_id);
                if ($isVillage && (int) $u->village_id !== (int) $villageId) {
                    continue;
                }
                $options[(int) $u->id] ??= $u->name . ($isVillage ? ' (Village campaigner)' : ' (Ward campaigner)');
            }
        }

        // Keep an assignee that is already saved, so old records still open and save.
        if (filled($currentUserId) && ! isset($options[(int) $currentUserId])) {
            $name = User::query()->whereKey((int) $currentUserId)->value('name');
            if ($name !== null) {
                $options[(int) $currentUserId] = $name;
            }
        }

        return $options;
    }
}

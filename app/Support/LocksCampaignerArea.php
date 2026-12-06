<?php

namespace App\Support;

use App\Models\User;

/**
 * Disabled form fields can still be changed by a crafted request. For field campaigners
 * with a fixed ward/village, the server puts the locked values back before saving.
 */
class LocksCampaignerArea
{
    /**
     * @param  array<string,mixed>  $data  form data about to be saved
     * @param  object|null  $record  the existing record when editing
     * @return array<string,mixed>
     */
    public static function apply(array $data, ?User $user, ?object $record = null): array
    {
        if (! $user || ! CampaignRoleScope::isCampaigner($user)) {
            return $data;
        }

        $wardId = CampaignRoleScope::campaignerDefaultWardId($user);
        if (filled($wardId)) {
            $data['ward_id'] = $wardId;
        }

        $villageId = CampaignRoleScope::campaignerDefaultVillageId($user);
        if (filled($villageId)) {
            $data['village_id'] = $villageId;
        }

        return $data;
    }
}

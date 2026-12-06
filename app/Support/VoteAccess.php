<?php

namespace App\Support;

use App\Models\User;
use BackedEnum;

class VoteAccess
{
    public const array EXECUTIVE_ROLES = [
        'leader',
        'chief_campaigner',
        'chief campaigner',
        'pa',
        'admin',
        'super_admin',
    ];

    public const array FIELD_TALLY_ROLES = [
        'agent',
        'polling_agent',
        'tally_agent',
        'regional_coordinator',
        'ward_coordinator',
        'village_mobilizer',
    ];

    public static function normalizedRole(?User $user): string
    {
        if (! $user) {
            return '';
        }

        $rawRole = $user->role instanceof BackedEnum
            ? $user->role->value
            : (string) ($user->role ?? '');

        return strtolower(trim($rawRole));
    }

    /**
     * Full oversight: view VotesReport, verify/unverify tallies, and edit/delete any record.
     */
    public static function canManage(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'isExecutive') && $user->isExecutive()) {
            return true;
        }

        $role = static::normalizedRole($user);

        if (in_array($role, static::EXECUTIVE_ROLES, true)) {
            return true;
        }

        if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(static::EXECUTIVE_ROLES)) {
            return true;
        }

        return (bool) ($user->is_admin ?? false) || (bool) ($user->is_chief_campaigner ?? false);
    }

    /**
     * Field entry access: allows polling agents and authorized campaign coordinators to submit vote tallies.
     */
    public static function canEnterVotes(?User $user): bool
    {
        if (static::canManage($user)) {
            return true;
        }

        if (! $user) {
            return false;
        }

        $role = static::normalizedRole($user);

        if (in_array($role, static::FIELD_TALLY_ROLES, true)) {
            return true;
        }

        if (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(static::FIELD_TALLY_ROLES)) {
            return true;
        }

        return false;
    }

    public static function isPollingAgent(?User $user): bool
    {
        return in_array(static::normalizedRole($user), ['agent', 'polling_agent', 'tally_agent'], true);
    }
}

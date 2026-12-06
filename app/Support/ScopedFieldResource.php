<?php

namespace App\Support;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

trait ScopedFieldResource
{
    use EnforcesCanDelete;

    protected static function activeUser(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }

    protected static function allowCampaignerCreation(): bool
    {
        return false;
    }

    protected static function allowCampaignerEditingOwn(): bool
    {
        return false;
    }

    protected static function ownerColumn(string $table): ?string
    {
        foreach (['reported_by', 'captured_by', 'recorded_by', 'assigned_to', 'user_id', 'created_by'] as $col) {
            if (Schema::hasColumn($table, $col)) {
                return $col;
            }
        }

        return null;
    }

    public static function shouldRegisterNavigation(): bool
    {
        $user = self::activeUser();
        if (! $user) {
            return false;
        }

        if (CampaignRoleScope::isElectionAgent($user)) {
            return false;
        }

        return true;
    }

    public static function canAccess(): bool
    {
        $user = self::activeUser();
        if (! $user) {
            return false;
        }

        if (CampaignRoleScope::isElectionAgent($user)) {
            return false;
        }

        return true;
    }

    public static function canViewAny(): bool
    {
        return static::canAccess();
    }

    public static function canCreate(): bool
    {
        $user = self::activeUser();
        if (! $user) {
            return false;
        }

        if (CampaignRoleScope::isHqOrAdmin($user)) {
            return true;
        }

        if (CampaignRoleScope::isCampaigner($user)) {
            return static::allowCampaignerCreation();
        }

        return false;
    }

    public static function canEdit(Model $record): bool
    {
        $user = self::activeUser();
        if (! $user) {
            return false;
        }

        if (CampaignRoleScope::isHqOrAdmin($user)) {
            return true;
        }

        if (CampaignRoleScope::isCampaigner($user)) {
            if (! static::allowCampaignerEditingOwn()) {
                return false;
            }
            $ownerCol = static::ownerColumn($record->getTable());
            if ($ownerCol !== null) {
                return (int) $record->getAttribute($ownerCol) === (int) $user->getKey();
            }
        }

        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return CampaignRoleScope::isHqOrAdmin(self::activeUser());
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = self::activeUser();

        if (! $user) {
            return $query->whereKey(-1);
        }

        return CampaignRoleScope::scopeFieldQueryToCampaigner($query, $user);
    }
}

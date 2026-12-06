<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CampaignerProfile extends Model
{
    public const array TERRITORY_LEVELS = [
        'county' => 'Whole County',
        'constituency' => 'Constituency',
        'ward' => 'Ward',
        'village' => 'Village',
        'polling_station' => 'Polling Station',
    ];

    protected $fillable = [
        'user_id',
        'registered_by',
        'territory_level',
        'county_id',
        'constituency_id',
        'ward_id',
        'village_id',
        'polling_station_name',
        'polling_station_code',
        'group_scope_label',
        'can_view_submitter_contacts',
        'can_manage_ward_villages',
        'is_chief_ward_campaigner',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'can_view_submitter_contacts' => 'boolean',
        'can_manage_ward_villages' => 'boolean',
        'is_chief_ward_campaigner' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function county(): BelongsTo
    {
        return $this->belongsTo(County::class);
    }

    public function constituency(): BelongsTo
    {
        return $this->belongsTo(Constituency::class);
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function interestGroups(): BelongsToMany
    {
        return $this->belongsToMany(InterestGroup::class, 'campaigner_interest_group');
    }

    protected static function booted(): void
    {
        // The contact-viewing permission lives on the profile; the user's copy follows it.
        static::saved(function (CampaignerProfile $profile): void {
            if ($profile->wasRecentlyCreated && ! $profile->can_view_submitter_contacts) {
                return; // a new profile without the permission must not reset a user's existing access
            }

            if ($profile->wasRecentlyCreated
                || $profile->wasChanged(['can_view_submitter_contacts', 'is_active', 'user_id'])) {
                static::syncContactPermission($profile->user_id);
            }
        });

        // Switching "chief ward campaigner" on or off updates the ward's named chief too.
        static::saved(function (CampaignerProfile $profile): void {
            if (! $profile->ward_id || $profile->territory_level !== 'ward'
                || ! ($profile->wasRecentlyCreated || $profile->wasChanged('is_chief_ward_campaigner'))) {
                return;
            }

            if ($profile->is_chief_ward_campaigner) {
                \Illuminate\Support\Facades\DB::table('wards')->where('id', $profile->ward_id)->update(['chief_campaigner_id' => $profile->id]);
                static::query()
                    ->where('ward_id', $profile->ward_id)->where('territory_level', 'ward')->where('id', '!=', $profile->id)
                    ->update(['is_chief_ward_campaigner' => false]);
            } else {
                \Illuminate\Support\Facades\DB::table('wards')
                    ->where('id', $profile->ward_id)->where('chief_campaigner_id', $profile->id)
                    ->update(['chief_campaigner_id' => null]);
            }
        });

        static::deleted(function (CampaignerProfile $profile): void {
            static::syncContactPermission($profile->user_id);
        });
    }

    protected static function syncContactPermission($userId): void
    {
        if (! $userId || ! \Illuminate\Support\Facades\Schema::hasColumn('users', 'can_view_issue_contacts')) {
            return;
        }

        $grants = static::query()
            ->where('user_id', $userId)
            ->where('is_active', true)
            ->where('can_view_submitter_contacts', true)
            ->exists();

        User::query()->whereKey($userId)->update(['can_view_issue_contacts' => $grants]);
    }
}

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
}
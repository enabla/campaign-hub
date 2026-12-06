<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WardSocialGroupLeader extends Model
{
    public const array GROUP_CATEGORIES = [
        'bodaboda' => 'BodaBoda Group',
        'women_group' => 'Women Social Group',
        'clan_head' => 'Head of Clan',
        'church_leader' => 'Head of Church / Faith Group',
        'youth_group' => 'Youth Group',
        'teachers_group' => 'Teachers Group',
        'students_group' => 'Students Group',
        'business_sacco' => 'Business / Trader / SACCO',
        'other' => 'Other Social Group',
    ];

    protected $fillable = [
        'scope_level',
        'constituency_id',
        'ward_id',
        'village_id',
        'interest_group_id',
        'group_category',
        'group_name',
        'leader_name',
        'leader_phone',
        'leader_role',
        'members_count',
        'registered_by',
        'is_hq_confirmed',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'members_count' => 'integer',
            'is_hq_confirmed' => 'boolean',
        ];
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

    public function interestGroup(): BelongsTo
    {
        return $this->belongsTo(InterestGroup::class);
    }

    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }
}
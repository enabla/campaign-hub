<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignMeeting extends Model
{
    protected $fillable = [
        'ward_id',
        'village_id',
        'sector_id',
        'interest_group_id',
        'meeting_type',
        'title',
        'venue',
        'meeting_date',
        'status',
        'estimated_attendance',
        'key_discussions',
        'commitments_made',
        'next_visit_notes',
        'photos',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'meeting_date' => 'datetime',
            'estimated_attendance' => 'integer',
            'photos' => 'array',
        ];
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    public function interestGroup(): BelongsTo
    {
        return $this->belongsTo(InterestGroup::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function actionItems(): HasMany
    {
        return $this->hasMany(MeetingActionItem::class);
    }

    public function scopeForTerritory(Builder $query, User $user): Builder
    {
        if ($user->isExecutive()) {
            return $query;
        }

        if ($user->role === 'regional_coordinator') {
            $wardIds = $user->assigned_ward_ids ?? ($user->ward_id ? [$user->ward_id] : []);

            return $query->whereIn('ward_id', $wardIds);
        }

        if ($user->role === 'ward_coordinator') {
            return $query->where('ward_id', $user->ward_id);
        }

        if ($user->role === 'village_mobilizer') {
            return $query->where('ward_id', $user->ward_id)
                ->when($user->village_id, fn (Builder $q) => $q->where('village_id', $user->village_id));
        }

        return $query->whereKey(-1);
    }
}
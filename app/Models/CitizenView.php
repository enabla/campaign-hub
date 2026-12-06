<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CitizenView extends Model
{
    protected $fillable = [
        'ward_id',
        'village_id',
        'custom_village_name',
        'sector_id',
        'raw_custom_topic',
        'ai_assigned_sector_id',
        'ai_suggested_cluster',
        'sentiment',
        'message',
        'citizen_name',
        'phone',
        'consent_given',
        'captured_by',
        'status',
        'internal_notes',
    ];

    protected function casts(): array
    {
        return [
            'consent_given' => 'boolean',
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

    public function aiAssignedSector(): BelongsTo
    {
        return $this->belongsTo(Sector::class, 'ai_assigned_sector_id');
    }

    public function capturedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'captured_by');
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
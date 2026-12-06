<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class MeetingActionItem extends Model
{
    public const PRIORITIES = [
        'high' => 'High',
        'medium' => 'Medium',
        'low' => 'Low',
    ];

    public const STATUSES = [
        'pending' => 'Pending',
        'in_progress' => 'In Progress',
        'done' => 'Done',
        'overdue' => 'Overdue',
    ];

    protected $fillable = [
        'campaign_meeting_id',
        'ward_id',
        'village_id',
        'interest_group_id',
        'task_title',
        'details',
        'assigned_to',
        'due_date',
        'priority',
        'status',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (MeetingActionItem $item): void {
            if ($item->status === 'done' && ! $item->completed_at) {
                $item->completed_at = Carbon::now();
            } elseif ($item->status !== 'done') {
                $item->completed_at = null;
            }
        });
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(CampaignMeeting::class, 'campaign_meeting_id');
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

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function markDone(): bool
    {
        return $this->update([
            'status' => 'done',
            'completed_at' => Carbon::now(),
        ]);
    }

    public function scopeForTerritory(Builder $query, User $user): Builder
    {
        if ($user->isExecutive()) {
            return $query;
        }

        if ($user->role === 'regional_coordinator') {
            $wardIds = $user->assigned_ward_ids ?? ($user->ward_id ? [$user->ward_id] : []);

            return $query->whereIn('ward_id', array_map('intval', $wardIds));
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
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
        'action_taken',
        'issues_raised',
        'reported_at',
        'reported_by',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completed_at' => 'datetime',
            'reported_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Tell the person when something is assigned to them.
        static::saved(function (MeetingActionItem $item): void {
            if (blank($item->assigned_to) || $item->status === 'done') {
                return;
            }
            if (! $item->wasRecentlyCreated && ! $item->wasChanged('assigned_to')) {
                return;
            }
            if ((int) $item->assigned_to === (int) \Illuminate\Support\Facades\Auth::id()) {
                return;
            }

            $assignee = User::query()->find($item->assigned_to);
            if ($assignee) {
                try {
                    \Filament\Notifications\Notification::make()
                        ->title('New assignment')
                        ->body($item->task_title . ($item->due_date ? ' (due ' . $item->due_date->format('M d, Y') . ')' : ''))
                        ->icon('heroicon-o-clipboard-document-check')
                        ->sendToDatabase($assignee);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        });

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

    /** Unresolved items assigned to the given user. */
    public static function openAssignedTo(User $user): Builder
    {
        return static::query()
            ->where('assigned_to', $user->getKey())
            ->where('status', '!=', 'done');
    }

    /**
     * The assignee's completion report. Marks the item done and tells HQ.
     */
    public function submitReport(string $actionTaken, ?string $issuesRaised, User $by): void
    {
        $this->update([
            'status' => 'done',
            'completed_at' => Carbon::now(),
            'action_taken' => $actionTaken,
            'issues_raised' => filled($issuesRaised) ? $issuesRaised : null,
            'reported_at' => Carbon::now(),
            'reported_by' => $by->getKey(),
        ]);

        $hq = User::query()
            ->where('is_active', true)
            ->whereIn('role', ['chief_campaigner', 'pa', 'admin'])
            ->where('id', '!=', $by->getKey())
            ->get();

        foreach ($hq as $recipient) {
            try {
                \Filament\Notifications\Notification::make()
                    ->title('Assignment report: ' . $this->task_title)
                    ->body($by->name . ' reported the work done.' . (filled($issuesRaised) ? ' Issues were raised.' : ''))
                    ->icon(filled($issuesRaised) ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-check-circle')
                    ->sendToDatabase($recipient);
            } catch (\Throwable $e) {
                report($e);
            }
        }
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
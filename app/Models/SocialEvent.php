<?php

namespace App\Models;

use App\Notifications\UrgentSocialEventNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;

class SocialEvent extends Model
{
    public const EVENT_TYPES = [
        'burial' => 'Burial / Funeral',
        'harambee' => 'Harambee / Fundraiser',
        'wedding' => 'Wedding / Celebration',
        'church_service' => 'Church / Faith Service',
        'tournament' => 'Sports Tournament',
        'school_event' => 'School Event',
        'other' => 'Other Social Event',
    ];

    public const URGENCY_LEVELS = [
        'critical' => 'Critical',
        'high' => 'High',
        'moderate' => 'Moderate',
        'low' => 'Low',
    ];

    public const ATTENDANCE_LEVELS = [
        'very_high' => 'Very High',
        'high' => 'High',
        'moderate' => 'Moderate',
        'low' => 'Low',
    ];

    public const CANDIDATE_ACTIONS = [
        'must_attend' => 'Must Attend',
        'send_representative' => 'Send Representative',
        'send_contribution' => 'Send Contribution / Pledge',
        'condolence_message' => 'Send Condolence Message',
        'monitor' => 'Monitor Only',
    ];

    protected $fillable = [
        'ward_id',
        'village_id',
        'interest_group_id',
        'event_type',
        'title',
        'venue',
        'event_date',
        'family_or_host_contact',
        'urgency',
        'expected_attendance',
        'is_vip_or_high_impact',
        'candidate_action',
        'pledge_or_contribution',
        'is_resolved',
        'resolved_by',
        'resolved_at',
        'reported_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'datetime',
            'is_vip_or_high_impact' => 'boolean',
            'is_resolved' => 'boolean',
            'resolved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SocialEvent $event): void {
            if (! $event->reported_by && Auth::check()) {
                $event->reported_by = Auth::id();
            }

        });

        // Resolution time and person follow the "resolved" switch in both directions.
        static::saving(function (SocialEvent $event): void {
            if ($event->is_resolved) {
                $event->resolved_at ??= Carbon::now();
                $event->resolved_by ??= Auth::id();
            } else {
                $event->resolved_at = null;
                $event->resolved_by = null;
            }
        });

        static::created(function (SocialEvent $event): void {
            if (! $event->is_resolved
                && (in_array($event->urgency, ['critical', 'high'], true) || $event->is_vip_or_high_impact)) {
                static::alertHq($event);
            }
        });

        // Alert again only when urgency rises into high/critical, or the VIP flag is switched on.
        static::updated(function (SocialEvent $event): void {
            if ($event->is_resolved) {
                return;
            }

            $rank = ['low' => 0, 'moderate' => 1, 'medium' => 1, 'high' => 2, 'critical' => 3];
            $urgencyRose = $event->wasChanged('urgency')
                && ($rank[$event->urgency] ?? 0) >= 2
                && ($rank[$event->urgency] ?? 0) > ($rank[$event->getOriginal('urgency')] ?? 0);
            $becameVip = $event->wasChanged('is_vip_or_high_impact') && $event->is_vip_or_high_impact;

            if ($urgencyRose || $becameVip) {
                static::alertHq($event);
            }
        });
    }

    protected static function alertHq(SocialEvent $event): void
    {
        // Anyone at HQ level, whichever column holds their role.
        $executives = User::query()
            ->where('is_active', true)
            ->where(function (Builder $q): void {
                $q->whereIn('role', ['chief_campaigner', 'pa', 'leader']);
                if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'team_role')) {
                    $q->orWhereIn('team_role', ['aspirant', 'chief_campaigner', 'personal_assistant']);
                }
            })
            ->get();

        if ($executives->isNotEmpty()) {
            Notification::send($executives, new UrgentSocialEventNotification($event));
        }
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

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function isUrgentAlert(): bool
    {
        return ! $this->is_resolved
            && (in_array($this->urgency, ['critical', 'high'], true) || (bool) $this->is_vip_or_high_impact);
    }
public function markResolved(User $resolver): bool
    {
        return $this->update([
            'is_resolved' => true,
            'resolved_by' => $resolver->id,
            'resolved_at' => Carbon::now(),
        ]);
    }

    public function scopeUrgentForEnvelope(Builder $query): Builder
    {
        return $query->where('is_resolved', false)
            ->where(function (Builder $q): void {
                $q->whereIn('urgency', ['critical', 'high'])
                    ->orWhere('is_vip_or_high_impact', true);
            });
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
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ElectionAgentAssignment extends Model
{
    protected static function booted(): void
    {
        // When an agent's last assignment ends, the account is switched off instead of
        // quietly becoming an ordinary field campaigner.
        static::deleted(function (self $assignment): void {
            if (! $assignment->user_id) {
                return;
            }

            $user = \App\Models\User::query()->find($assignment->user_id);
            if (! $user || $user->team_role !== 'agent') {
                return;
            }

            if (! static::query()->where('user_id', $user->getKey())->exists()) {
                $user->forceFill(['is_active' => false])->save();
            }
        });
    }

    public const array AGENT_LEVELS = [
        'polling_station' => 'Polling Station Agent',
        'constituency' => 'Constituency Tallying Agent',
        'county' => 'County Tallying Agent',
    ];

    protected $fillable = [
        'user_id',
        'registered_by',
        'agent_level',
        'county_id',
        'constituency_id',
        'ward_id',
        'village_id',
        'polling_station_name',
        'polling_station_code',
        'tallying_centre_name',
        'iebc_stream_or_code',
        'oath_or_badge_number',
        'statutory_form_code',
        'statutory_form_serial',
        'statutory_form_upload_path',
        'credential_doc_path',
        'status',
        'notes',
        'submitted_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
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
}

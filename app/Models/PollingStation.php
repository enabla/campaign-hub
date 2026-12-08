<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PollingStation extends Model
{
    protected $fillable = [
    'ward_id',
    'name',
    'iebc_code',
    'reg_centre_code',
    'stream_number',
    'reg_centre_name',
    'registered_voters',
    'chief_campaigner_id',
    'aspirant_votes',
    'total_votes_cast',
    'total_votes_spoilt',
    'agent_name',
    'agent_phone',
];

public function chiefCampaigner(): BelongsTo
{
    return $this->belongsTo(CampaignerProfile::class, 'chief_campaigner_id');
}

    protected function casts(): array
    {
        return [
            'registered_voters' => 'integer',
            'aspirant_votes' => 'integer',
            'total_votes_cast' => 'integer',
            'total_votes_spoilt' => 'integer',
        ];
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function competitorVotes(): HasMany
    {
        return $this->hasMany(PollingStationCompetitorVote::class, 'station_id');
    }

    public function competitors(): BelongsToMany
    {
        return $this->belongsToMany(
            Competitor::class,
            'polling_station_competitor_votes',
            'station_id',
            'competitor_id'
        )->withPivot('votes')->withTimestamps();
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Competitor extends Model
{
    protected $fillable = [
        'name',
        'party',
        'total_votes',
    ];

    protected function casts(): array
    {
        return [
            'total_votes' => 'integer',
        ];
    }

    public function stationVotes(): HasMany
    {
        return $this->hasMany(PollingStationCompetitorVote::class, 'competitor_id');
    }

    public function pollingStations(): BelongsToMany
    {
        return $this->belongsToMany(
            PollingStation::class,
            'polling_station_competitor_votes',
            'competitor_id',
            'station_id'
        )->withPivot('votes')->withTimestamps();
    }
}
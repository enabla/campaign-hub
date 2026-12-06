<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PollingStationCompetitorVote extends Model
{
    protected $table = 'polling_station_competitor_votes';

    protected $fillable = [
        'station_id',
        'competitor_id',
        'votes',
    ];

    protected function casts(): array
    {
        return [
            'station_id' => 'integer',
            'competitor_id' => 'integer',
            'votes' => 'integer',
        ];
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(PollingStation::class, 'station_id');
    }

    public function competitor(): BelongsTo
    {
        return $this->belongsTo(Competitor::class, 'competitor_id');
    }
}
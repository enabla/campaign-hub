<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitorAspirant extends Model
{
    protected $fillable = [
        'name',
        'party_or_independent',
        'elective_seat',
        'county_id',
        'constituency_id',
        'ward_id',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'county_id' => 'integer',
            'constituency_id' => 'integer',
            'ward_id' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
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
}

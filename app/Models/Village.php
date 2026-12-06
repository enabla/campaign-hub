<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Village extends Model
{
    protected $fillable = [
    'ward_id',
    'name',
    'slug',
    'polling_station',
    'chief_campaigner_id',
    'sort_order',
];

public function chiefCampaigner(): BelongsTo
{
    return $this->belongsTo(CampaignerProfile::class, 'chief_campaigner_id');
}

    protected static function booted(): void
    {
        static::saving(function (Village $village) {
            if (blank($village->slug)) {
                $village->slug = Str::slug($village->name);
            }
        });
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }
}
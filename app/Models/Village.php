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
                // Unique inside the ward: a repeated name gets a number.
                $base = Str::slug((string) $village->name) ?: 'village';
                $slug = $base;
                $i = 2;
                while (static::query()->where('ward_id', $village->ward_id)->where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $village->slug = $slug;
            }
        });
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    /** An empty "Sort Order" box saves as 0 instead of failing. */
    public function setSortOrderAttribute($value): void
    {
        $this->attributes['sort_order'] = (is_numeric($value) ? (int) $value : 0);
    }
}

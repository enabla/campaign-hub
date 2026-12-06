<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Ward extends Model
{
    protected $fillable = [
    'constituency_id',
    'name',
    'slug',
    'registered_voters',
    'chief_campaigner_id',
    'sort_order',
];

public function chiefCampaigner(): BelongsTo
{
    return $this->belongsTo(CampaignerProfile::class, 'chief_campaigner_id');
}

    protected static function booted(): void
    {
        static::saving(function (Ward $ward) {
            if (blank($ward->slug)) {
                $ward->slug = Str::slug($ward->name);
            }
        });
    }

    public function villages(): HasMany
    {
        return $this->hasMany(Village::class)->orderBy('sort_order')->orderBy('name');
    }

    public function campaigners(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function constituency(): BelongsTo
{
    return $this->belongsTo(Constituency::class);
}
}
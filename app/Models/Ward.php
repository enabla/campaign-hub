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
    'code',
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
        // The named chief of a ward and the profile's "chief ward campaigner" switch stay together.
        static::saved(function (Ward $ward): void {
            if (! $ward->wasChanged('chief_campaigner_id')
                || ! \Illuminate\Support\Facades\Schema::hasColumn('campaigner_profiles', 'is_chief_ward_campaigner')) {
                return;
            }

            CampaignerProfile::query()
                ->where('ward_id', $ward->id)
                ->where('territory_level', 'ward')
                ->when($ward->chief_campaigner_id, fn ($q) => $q->where('id', '!=', $ward->chief_campaigner_id))
                ->update(['is_chief_ward_campaigner' => false]);

            if ($ward->chief_campaigner_id) {
                CampaignerProfile::query()
                    ->whereKey($ward->chief_campaigner_id)
                    ->where('ward_id', $ward->id)
                    ->update(['is_chief_ward_campaigner' => true]);
            }
        });

        static::saving(function (Ward $ward) {
            if (blank($ward->slug)) {
                // Ward names repeat across Kenya, so the slug gets a number when it is already taken.
                $base = Str::slug((string) $ward->name) ?: 'ward';
                $slug = $base;
                $i = 2;
                while (static::query()->where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $ward->slug = $slug;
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

    /** An empty "Sort Order" box saves as 0 instead of failing. */
    public function setSortOrderAttribute($value): void
    {
        $this->attributes['sort_order'] = (is_numeric($value) ? (int) $value : 0);
    }
}

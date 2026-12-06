<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class InterestGroup extends Model
{
    protected $fillable = [
        'name',
        'name_en',
        'name_sw',
        'slug',
        'category',
        'group_type',
        'description',
        'core_needs',
        'is_active',
        'sort_order',
        'county_id',
        'constituency_id',
        'ward_id',
        'village_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (InterestGroup $model): void {
            if (! Schema::hasTable('interest_groups')) {
                return;
            }

            $label = $model->name_en ?: $model->name ?: $model->name_sw ?: $model->title;

            if (Schema::hasColumn('interest_groups', 'name_en') && blank($model->name_en) && filled($label)) {
                $model->name_en = (string) $label;
            }
            if (Schema::hasColumn('interest_groups', 'name') && blank($model->name) && filled($label)) {
                $model->name = (string) $label;
            }

            if (! Schema::hasColumn('interest_groups', 'slug')) {
                unset($model->attributes['slug']);
            } elseif (blank($model->slug)) {
                $source = $label ?: 'interest-group';
                $model->slug = Str::slug((string) $source) . '-' . Str::lower(Str::random(4));
            }

            if (Schema::hasColumn('interest_groups', 'group_type') && blank($model->group_type)) {
                $model->group_type = filled($model->category) ? (string) $model->category : 'sector';
            }
        });
    }

    public function getDisplayNameAttribute(): string
    {
        foreach (['name_en', 'name', 'title', 'label', 'name_sw'] as $col) {
            $val = $this->getAttribute($col);
            if (is_string($val) && trim($val) !== '') {
                return $val;
            }
        }

        return 'Group #' . (string) $this->getKey();
    }

    public function campaignerProfiles(): BelongsToMany
    {
        return $this->belongsToMany(CampaignerProfile::class, 'campaigner_interest_group');
    }

    public function label(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        if ($locale === 'sw' && filled($this->name_sw)) {
            return (string) $this->name_sw;
        }

        return $this->display_name;
    }
}

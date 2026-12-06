<?php

namespace App\Models;

use App\Models\Concerns\HasBilingualFields;
use Illuminate\Database\Eloquent\Model;

class HeroSlide extends Model
{
    use HasBilingualFields;

    protected $fillable = [
        'placement',
        'badge_en',
        'badge_sw',
        'headline_en',
        'headline_sw',
        'subheadline_en',
        'subheadline_sw',
        'media_type',
        'media_path',
        'video_url',
        'poster_image',
        'cta_primary_text_en',
        'cta_primary_text_sw',
        'cta_primary_url',
        'cta_secondary_text_en',
        'cta_secondary_text_sw',
        'cta_secondary_url',
        'sw_status',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function mediaUrl(): ?string
    {
        if ($this->media_type === 'video_embed') {
            return $this->video_url;
        }

        if ($this->media_path) {
            return asset('uploads/' . ltrim($this->media_path, '/'));
        }

        return null;
    }

    public function posterUrl(): ?string
    {
        if ($this->poster_image) {
            return asset('uploads/' . ltrim($this->poster_image, '/'));
        }

        if ($this->media_type === 'image' && $this->media_path) {
            return asset('uploads/' . ltrim($this->media_path, '/'));
        }

        return null;
    }

    public function trans(string $field, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $fallbackLocale = config('app.fallback_locale', 'en');

        $localizedValue = $this->getAttribute("{$field}_{$locale}");
        if (is_string($localizedValue) && $localizedValue !== '') {
            return $localizedValue;
        }

        if ($locale !== $fallbackLocale) {
            $fallbackValue = $this->getAttribute("{$field}_{$fallbackLocale}");
            if (is_string($fallbackValue) && $fallbackValue !== '') {
                return $fallbackValue;
            }
        }

        $baseValue = $this->getAttribute($field);

        return is_string($baseValue) && $baseValue !== '' ? $baseValue : null;
    }
}
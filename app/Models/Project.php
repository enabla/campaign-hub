<?php

namespace App\Models;

use App\Models\Concerns\HasBilingualFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Project extends Model
{
    use HasBilingualFields;

    protected $fillable = [
        'sector_id',
        'ward_id',
        'village_id',
        'title_en',
        'title_sw',
        'before_image',
        'before_caption_en',
        'before_caption_sw',
        'after_image',
        'after_caption_en',
        'after_caption_sw',
        'summary_en',
        'summary_sw',
        'impact_metric_en',
        'impact_metric_sw',
        'status',
        'completed_at',
        'sw_status',
        'is_published',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'date',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function beforeImageUrl(): ?string
    {
        return $this->before_image
            ? asset('uploads/' . ltrim($this->before_image, '/'))
            : null;
    }

    public function afterImageUrl(): ?string
    {
        return $this->after_image
            ? asset('uploads/' . ltrim($this->after_image, '/'))
            : null;
    }
}
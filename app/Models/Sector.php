<?php

namespace App\Models;

use App\Models\Concerns\HasBilingualFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Sector extends Model
{
    use HasBilingualFields;

    protected $fillable = [
        'category_group',
        'slug',
        'icon',
        'title_en',
        'title_sw',
        'summary_en',
        'summary_sw',
        'body_en',
        'body_sw',
        'cover_image',
        'media_gallery',
        'is_featured',
        'views_count',
        'sw_status',
        'sw_reviewed_by',
        'sw_reviewed_at',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'media_gallery' => 'array',
            'is_featured' => 'boolean',
            'views_count' => 'integer',
            'sw_reviewed_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Sector $sector) {
            if (blank($sector->slug)) {
                $sector->slug = Str::slug($sector->title_en);
            }

            // Record who approved the Kiswahili text, on the server.
            if ($sector->sw_status === 'approved' && $sector->isDirty('sw_status')) {
                $sector->sw_reviewed_by = \Illuminate\Support\Facades\Auth::id();
                $sector->sw_reviewed_at = now();
            }
        });
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sw_reviewed_by');
    }
}
<?php

namespace App\Models;

use App\Models\Concerns\HasBilingualFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Post extends Model
{
    use HasBilingualFields;

    protected $fillable = [
        'sector_id',
        'ward_id',
        'village_id',
        'slug',
        'title_en',
        'title_sw',
        'excerpt_en',
        'excerpt_sw',
        'card_media_type',
        'featured_image',
        'featured_video',
        'content_blocks_en',
        'content_blocks_sw',
        'is_featured',
        'views_count',
        'sw_status',
        'sw_reviewed_by',
        'sw_reviewed_at',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'content_blocks_en' => 'array',
            'content_blocks_sw' => 'array',
            'is_featured' => 'boolean',
            'views_count' => 'integer',
            'sw_reviewed_at' => 'datetime',
            'published_at' => 'datetime',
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

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sw_reviewed_by');
    }

    public function activeBlocks(): array
    {
        if (app()->getLocale() === 'sw' && $this->sw_status === 'approved' && ! empty($this->content_blocks_sw)) {
            return $this->content_blocks_sw;
        }

        return $this->content_blocks_en ?? [];
    }

    public function featuredImageUrl(): ?string
    {
        return $this->featured_image
            ? asset('uploads/' . ltrim($this->featured_image, '/'))
            : null;
    }

    public function featuredVideoUrl(): ?string
    {
        if ($this->card_media_type === 'video_embed') {
            return $this->featured_video;
        }

        return $this->featured_video
            ? asset('uploads/' . ltrim($this->featured_video, '/'))
            : null;
    }

    /**
     * Safe HTML for rich text blocks: scripts, event handlers and unknown tags are removed.
     */
    public static function safeHtml(?string $html): string
    {
        $config = (new \Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig())->allowSafeElements();

        return (new \Symfony\Component\HtmlSanitizer\HtmlSanitizer($config))->sanitize((string) $html);
    }

    /**
     * Turns a YouTube or Vimeo link into an embeddable URL; any other host returns null.
     */
    public static function embedUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        if (preg_match('~^https://(?:www\.)?(?:youtube\.com/watch\?(?:[^#]*&)?v=|youtu\.be/|youtube\.com/embed/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/' . $m[1];
        }

        if (preg_match('~^https://(?:www\.)?vimeo\.com/(\d+)~', $url, $m)) {
            return 'https://player.vimeo.com/video/' . $m[1];
        }

        return null;
    }

    protected static function booted(): void
    {
        static::saving(function (Post $post): void {
            // Record who approved the Kiswahili text, on the server.
            if ($post->sw_status === 'approved' && $post->isDirty('sw_status')) {
                $post->sw_reviewed_by = \Illuminate\Support\Facades\Auth::id();
                $post->sw_reviewed_at = now();
            }
        });
    }
}

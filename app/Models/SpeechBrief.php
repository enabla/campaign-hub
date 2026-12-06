<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpeechBrief extends Model
{
    use HasFactory;

    public const array LANGUAGES = [
        'bilingual' => 'Bilingual (English & Kiswahili)',
        'en' => 'English',
        'sw' => 'Kiswahili',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ward_id',
        'village_id',
        'sector_id',
        'target_group',
        'language',
        'top_issues_json',
        'generated_speech',
        'generated_speech_sw',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'top_issues_json' => 'array',
        ];
    }

    public function getSpeechForLocale(string $locale): string
    {
        if ($locale === 'sw') {
            return trim((string) ($this->generated_speech_sw ?: $this->generated_speech));
        }

        return trim((string) ($this->generated_speech ?: $this->generated_speech_sw));
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
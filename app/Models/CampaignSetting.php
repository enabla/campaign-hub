<?php

namespace App\Models;

use App\Models\Concerns\HasBilingualFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class CampaignSetting extends Model
{
    use HasBilingualFields;

    public const array ELECTIVE_SEATS = [
        'president' => 'President',
        'governor' => 'Governor',
        'senator' => 'Senator',
        'women_rep' => 'Women Representative',
        'mp' => 'Member of Parliament (M.P.)',
        'mca' => 'Member of County Assembly (M.C.A.)',
    ];

    public const array ELECTIVE_SEATS_SW = [
        'president' => 'Rais',
        'governor' => 'Gavana',
        'senator' => 'Seneta',
        'women_rep' => 'Mwakilishi wa Wanawake',
        'mp' => 'Mbunge',
        'mca' => 'Diwani / Mwakilishi wa Wadi',
    ];

    public const array COUNTY_LEVEL_SEATS = [
        'governor',
        'senator',
        'women_rep',
    ];

    protected $fillable = [
        'candidate_name',
        'candidate_mode',
        'elective_seat',
        'county_id',
        'constituency_id',
        'ward_id',
        'seat_title_en',
        'seat_title_sw',
        'party_name',
        'whatsapp_number',
        'slogan',
        'slogan_en',
        'slogan_sw',
        'manifesto_summary',
        'primary_color',
        'secondary_color',
        'contact_email',
        'privacy_notice_en',
        'privacy_notice_sw',
        'allow_pa_register_team',
        'candidate_portrait',
    ];

    protected function casts(): array
    {
        return [
            'allow_pa_register_team' => 'boolean',
        ];
    }

    public function portraitUrl(): ?string
    {
        return filled($this->candidate_portrait)
            ? asset('uploads/' . ltrim((string) $this->candidate_portrait, '/'))
            : null;
    }

    protected $attributes = [
        'candidate_name' => '',
    ];

    protected static function booted(): void
    {
        static::saving(function (CampaignSetting $setting): void {
            $seat = strtolower(trim((string) $setting->elective_seat));
            if ($seat === '') {
                $seat = 'governor';
                $setting->elective_seat = $seat;
            }

            $canonicalEn = self::ELECTIVE_SEATS[$seat] ?? ucfirst($seat);
            $canonicalSw = self::ELECTIVE_SEATS_SW[$seat] ?? $canonicalEn;

            if ($setting->isDirty('elective_seat') || blank($setting->seat_title_en)) {
                $setting->seat_title_en = $canonicalEn;
            }

            if ($setting->isDirty('elective_seat') || blank($setting->seat_title_sw)) {
                $setting->seat_title_sw = $canonicalSw;
            }
        });
    }

    public function county(): BelongsTo
    {
        return $this->belongsTo(County::class);
    }

    public function constituency(): BelongsTo
    {
        return $this->belongsTo(Constituency::class);
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public static function current(): self
    {
        $relations = [];
        if (Schema::hasTable('campaign_settings')) {
            if (Schema::hasColumn('campaign_settings', 'county_id')) {
                $relations[] = 'county';
            }
            if (Schema::hasColumn('campaign_settings', 'constituency_id')) {
                $relations[] = 'constituency';
            }
            if (Schema::hasColumn('campaign_settings', 'ward_id')) {
                $relations[] = 'ward';
            }
        }

        $record = static::query()
            ->when($relations !== [], fn ($q) => $q->with($relations))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();

        if ($record) {
            return $record;
        }

        return static::query()->create([
            'elective_seat' => 'governor',
        ]);
    }

    public function getSeatLabelAttribute(): string
    {
        $seat = strtolower(trim((string) $this->elective_seat));
        if ($seat !== '' && isset(self::ELECTIVE_SEATS[$seat])) {
            return self::ELECTIVE_SEATS[$seat];
        }

        return $this->seat_title_en ?: 'Governor';
    }

    public function getAreaOfRepresentationAttribute(): string
    {
        $seat = strtolower(trim((string) $this->elective_seat));

        return match ($seat) {
            'president' => 'Republic of Kenya',
            'governor', 'senator', 'women_rep', 'woman_rep' => $this->formatJurisdiction($this->county?->name, 'County', 'County Not Set'),
            'mp' => $this->formatJurisdiction($this->constituency?->name, 'Constituency', 'Constituency Not Set'),
            'mca' => $this->formatJurisdiction($this->ward?->name, 'Ward', 'Ward Not Set'),
            default => $this->formatJurisdiction($this->county?->name ?? $this->constituency?->name, 'County', 'Area Not Set'),
        };
    }

    private function formatJurisdiction(?string $name, string $suffix, string $fallback): string
    {
        $trimmed = trim((string) $name);
        if ($trimmed === '') {
            return $fallback;
        }

        if (preg_match('/\b' . preg_quote($suffix, '/') . '\b$/i', $trimmed)) {
            return $trimmed;
        }

        return "{$trimmed} {$suffix}";
    }

    public function trans(string $field, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();

        if ($field === 'seat_title') {
            $seat = strtolower(trim((string) $this->elective_seat));
            if ($locale === 'sw' && $seat !== '' && isset(self::ELECTIVE_SEATS_SW[$seat])) {
                return self::ELECTIVE_SEATS_SW[$seat];
            }
            if ($seat !== '' && isset(self::ELECTIVE_SEATS[$seat])) {
                return self::ELECTIVE_SEATS[$seat];
            }
        }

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

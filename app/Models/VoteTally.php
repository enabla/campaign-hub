<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoteTally extends Model
{
    protected $fillable = [
        'county_id',
        'constituency_id',
        'ward_id',
        'tally_level',
        'form_type',
        'polling_station_name',
        'polling_station_code',
        'candidate_name',
        'party_or_label',
        'is_our_candidate',
        'votes_count',
        'other_aspirants',
        'registered_voters',
        'spoilt_votes',
        'total_valid_votes',
        'total_votes_cast',
        'form_serial_number',
        'form_photo_path',
        'status',
        'notes',
        'recorded_by',
        'tallied_at',
        'is_verified',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'is_our_candidate' => 'boolean',
            'votes_count' => 'integer',
            'other_aspirants' => 'array',
            'registered_voters' => 'integer',
            'spoilt_votes' => 'integer',
            'total_valid_votes' => 'integer',
            'total_votes_cast' => 'integer',
            'tallied_at' => 'datetime',
            'is_verified' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function ward(): BelongsTo
    {
        return $this->belongsTo(Ward::class);
    }

    public function constituency(): BelongsTo
    {
        return $this->belongsTo(Constituency::class);
    }

    public function county(): BelongsTo
    {
        return $this->belongsTo(County::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public static function normalizeOtherAspirantsInput(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $normalized = [];

        foreach ($rows as $key => $value) {
            if (is_array($value) && array_key_exists('votes', $value)) {
                $name = trim((string) ($value['aspirant_name'] ?? $value['name'] ?? 'Competitor Aspirant'));
                $party = trim((string) ($value['party'] ?? $value['party_or_independent'] ?? ''));
                $votes = max(0, (int) ($value['votes'] ?? 0));

                $normalized[] = [
                    'aspirant_name' => $name !== '' ? $name : 'Competitor Aspirant',
                    'party' => $party,
                    'votes' => $votes,
                ];
            } elseif (is_numeric($value) || is_string($value)) {
                $decoded = json_decode((string) $key, true);
                if (is_array($decoded)) {
                    $name = trim((string) ($decoded['name'] ?? 'Competitor Aspirant'));
                    $party = trim((string) ($decoded['party'] ?? ''));
                } else {
                    $parts = explode('||', (string) $key, 2);
                    $name = trim((string) ($parts[0] ?? 'Competitor Aspirant'));
                    $party = trim((string) ($parts[1] ?? ''));
                }

                $normalized[] = [
                    'aspirant_name' => $name !== '' ? $name : 'Competitor Aspirant',
                    'party' => $party,
                    'votes' => max(0, (int) $value),
                ];
            }
        }

        return $normalized;
    }

    public static function sumOtherAspirantsVotes(mixed $rows): int
    {
        $total = 0;
        foreach (static::normalizeOtherAspirantsInput($rows) as $item) {
            $total += max(0, (int) ($item['votes'] ?? 0));
        }

        return $total;
    }

    public function computeTotalsFromAttributes(): array
    {
        $ourVotes = max(0, (int) ($this->votes_count ?? 0));
        $spoilt = max(0, (int) ($this->spoilt_votes ?? 0));
        $othersTotal = static::sumOtherAspirantsVotes($this->other_aspirants);
        $totalValid = $ourVotes + $othersTotal;

        return [
            'total_valid_votes' => $totalValid,
            'total_votes_cast' => $totalValid + $spoilt,
        ];
    }

    protected static function booted(): void
    {
        // A code typed in by an agent becomes the station's code when HQ has not set one.
        static::saved(function (VoteTally $tally): void {
            if (filled($tally->polling_station_code)) {
                \App\Support\StationCodes::remember($tally->ward_id, $tally->polling_station_name, $tally->polling_station_code);
            }
        });
    }
}

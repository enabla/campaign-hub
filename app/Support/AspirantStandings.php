<?php

namespace App\Support;

use App\Models\CampaignSetting;
use App\Models\CompetitorAspirant;
use App\Models\VoteTally;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Every aspirant (our candidate and the competitors) with party, votes, share and a colour,
 * built from vote tally rows. Used by the dashboard widget, the Votes Report and the HQ detail page.
 */
class AspirantStandings
{
    public const OUR_COLOR = '#16a34a';

    /** Colours for competitors, assigned by name so a colour never changes as the ranking moves. */
    public const PALETTE = [
        '#2563eb', '#dc2626', '#f59e0b', '#7c3aed', '#0891b2', '#db2777',
        '#65a30d', '#ea580c', '#4f46e5', '#0d9488', '#9333ea', '#b45309',
    ];

    /**
     * @param  Collection<int, VoteTally>  $tallies
     * @return array{rows: array<int, array<string, mixed>>, total: int, ours: int, leader_votes: int}
     */
    public static function fromTallies(Collection $tallies, bool $includeRegistered = true): array
    {
        $ourName = static::ourCandidateName($tallies);
        $bucket = [];

        $add = function (string $name, ?string $party, int $votes, bool $ours) use (&$bucket): void {
            $name = trim($name) !== '' ? trim($name) : 'Unspecified Candidate';
            $key = $ours ? '__ours__' : mb_strtolower($name) . '|' . mb_strtolower(trim((string) $party));
            $bucket[$key] ??= ['name' => $name, 'party' => filled($party) ? trim((string) $party) : null, 'votes' => 0, 'is_ours' => $ours];
            $bucket[$key]['votes'] += max(0, $votes);
            if ($bucket[$key]['party'] === null && filled($party)) {
                $bucket[$key]['party'] = trim((string) $party);
            }
        };

        foreach ($tallies as $row) {
            $isOurs = (bool) ($row->is_our_candidate ?? false);
            $add(
                $isOurs && filled($ourName) ? $ourName : (string) ($row->candidate_name ?? ''),
                $row->party_or_label ?? null,
                (int) ($row->votes_count ?? 0),
                $isOurs
            );

            foreach (VoteTally::normalizeOtherAspirantsInput($row->other_aspirants ?? null) as $other) {
                $add((string) $other['aspirant_name'], $other['party'] ?? null, (int) $other['votes'], false);
            }
        }

        if ($includeRegistered && ! isset($bucket['__ours__']) && filled($ourName)) {
            $add($ourName, null, 0, true);
        }

        if ($includeRegistered) {
            foreach (static::registeredCompetitors() as $competitor) {
                $key = mb_strtolower(trim($competitor->name)) . '|' . mb_strtolower(trim((string) $competitor->party_or_independent));
                $sameName = collect($bucket)->contains(fn ($b) => ! $b['is_ours'] && mb_strtolower($b['name']) === mb_strtolower(trim($competitor->name)));
                if (! isset($bucket[$key]) && ! $sameName) {
                    $add($competitor->name, $competitor->party_or_independent, 0, false);
                }
            }
        }

        return static::finish(array_values($bucket));
    }

    /**
     * One tally row on its own (the HQ detail page).
     *
     * @return array{rows: array<int, array<string, mixed>>, total: int, ours: int, leader_votes: int}
     */
    public static function fromTally(VoteTally $tally): array
    {
        return static::fromTallies(collect([$tally]), includeRegistered: true);
    }

    /** @param array<int, array<string, mixed>> $list */
    protected static function finish(array $list): array
    {
        $total = (int) collect($list)->sum('votes');

        // Stable colour per competitor: by name order, not by rank.
        $names = collect($list)->reject(fn ($r) => $r['is_ours'])->map(fn ($r) => mb_strtolower($r['name'] . '|' . ($r['party'] ?? '')))->sort()->values()->all();

        $rows = collect($list)->map(function (array $r) use ($total, $names): array {
            $idx = array_search(mb_strtolower($r['name'] . '|' . ($r['party'] ?? '')), $names, true);

            return $r + [
                'percent' => $total > 0 ? round($r['votes'] / $total * 100, 1) : 0.0,
                'color' => $r['is_ours'] ? self::OUR_COLOR : self::PALETTE[((int) $idx) % count(self::PALETTE)],
            ];
        })->sortBy([['votes', 'desc'], ['name', 'asc']])->values()->all();

        return [
            'rows' => $rows,
            'total' => $total,
            'ours' => (int) collect($rows)->where('is_ours', true)->sum('votes'),
            'leader_votes' => (int) collect($rows)->max('votes'),
        ];
    }

    protected static function ourCandidateName(Collection $tallies): ?string
    {
        $fromSettings = Schema::hasTable('campaign_settings') ? CampaignSetting::current()->candidate_name : null;
        if (filled($fromSettings)) {
            return (string) $fromSettings;
        }

        return $tallies->first(fn ($t) => (bool) $t->is_our_candidate && filled($t->candidate_name))?->candidate_name;
    }

    /** @return Collection<int, CompetitorAspirant> */
    protected static function registeredCompetitors(): Collection
    {
        if (! Schema::hasTable('competitor_aspirants')) {
            return collect();
        }

        $seat = Schema::hasTable('campaign_settings') ? CampaignSetting::current()->elective_seat : null;

        return CompetitorAspirant::query()
            ->where('is_active', true)
            ->when(filled($seat), fn ($q) => $q->where(fn ($w) => $w->whereNull('elective_seat')->orWhere('elective_seat', $seat)))
            ->orderBy('sort_order')
            ->get();
    }
}

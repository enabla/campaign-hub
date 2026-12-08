<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\VotesReport;
use App\Filament\Resources\VoteTallyResource;
use App\Models\VoteTally;
use App\Support\VoteAccess;
use Filament\Widgets\Widget;
use Filament\Facades\Filament;

class VotesSummaryWidget extends Widget
{
    protected string $view = 'filament.widgets.votes-summary-widget';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 2;

    public static function canView(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = Filament::auth()->user();

        return VoteAccess::canManage($user);
    }
    /** Every aspirant with their votes, for the live bars under the summary. */
    public function getStandings(): array
    {
        $tallies = VoteTally::query()
            ->when(
                \Illuminate\Support\Facades\Schema::hasColumn('vote_tallies', 'tally_level'),
                fn ($q) => $q->where(fn ($w) => $w->whereNull('tally_level')->orWhere('tally_level', 'polling_station'))
            )
            ->get();

        return \App\Support\AspirantStandings::fromTallies($tallies);
    }

    public function getMetrics(): array
    {
        $tallyingNotBegan = 'Tallying has not yet begun. Please check back later.';
        $tallies = VoteTally::query()
            ->when(
                \Illuminate\Support\Facades\Schema::hasColumn('vote_tallies', 'tally_level'),
                fn ($q) => $q->where(fn ($w) => $w->whereNull('tally_level')->orWhere('tally_level', 'polling_station'))
            )
            ->get();
        $competitorVotes = (int) $tallies->sum(fn ($row) => VoteTally::sumOtherAspirantsVotes($row->other_aspirants));
        $totalVotes = (int) $tallies->sum('votes_count') + $competitorVotes;
        $ourVotes = (int) $tallies->where('is_our_candidate', true)->sum('votes_count');
        $stations = $tallies
            ->filter(fn ($row) => filled($row->polling_station_name))
            ->map(fn ($row) => ($row->ward_id ?? '').'|'.mb_strtolower(trim((string) ($row->polling_station_code ?: $row->polling_station_name))))
            ->unique()
            ->count();
        

        return [
            'our_votes' => $ourVotes,
            'total_votes' => $totalVotes,
            'stations' => $stations,
            'share_percent' => $totalVotes > 0 ? round(($ourVotes / $totalVotes) * 100, 1) : 0.0,
            'report_url' => VotesReport::getUrl(),
            'create_url' => VoteTallyResource::getUrl('create'),
        ];
    }
}
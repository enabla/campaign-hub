<?php

namespace App\Filament\Pages;

use App\Models\CampaignSetting;
use App\Models\Constituency;
use App\Models\User;
use App\Models\VoteTally;
use App\Support\CampaignRoleScope;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Schema;
use UnitEnum;

class HqVoteTallyBreakdownPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected static string|UnitEnum|null $navigationGroup = 'Elections & Parallel-Tallying';

    protected static ?string $navigationLabel = 'Station & Constituency Breakdown';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.hq-vote-tally-breakdown';

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && CampaignRoleScope::isHqOrAdmin($user);
    }

    public static function isCountyLevelSeatStatic(): bool
    {
        if (! class_exists(CampaignSetting::class) || ! Schema::hasTable('campaign_settings')) {
            return false;
        }

        $seat = (string) (CampaignSetting::current()->elective_seat ?? '');

        return in_array($seat, CampaignSetting::COUNTY_LEVEL_SEATS ?? ['president', 'governor', 'senator', 'women_rep', 'woman_rep'], true);
    }

    public function getStationFormLabel(): string
    {
        $seat = Schema::hasTable('campaign_settings') ? CampaignSetting::current()->elective_seat : null;

        return \App\Filament\Resources\VoteTallyResource::statutoryFormForSeat($seat);
    }

    public function isCountyLevelSeat(): bool
    {
        return static::isCountyLevelSeatStatic();
    }

    public static function formatTallyRowsStatic(string $levelFilter): array
    {
        if (! class_exists(VoteTally::class) || ! Schema::hasTable('vote_tallies')) {
            return [];
        }

        $query = VoteTally::query();

        if (Schema::hasColumn('vote_tallies', 'tally_level')) {
            if ($levelFilter === 'polling_station') {
                $query->where(function ($q): void {
                    $q->whereNull('tally_level')
                        ->orWhere('tally_level', 'polling_station');
                });
            } else {
                $query->where('tally_level', $levelFilter);
            }
        }

        return $query->orderByDesc('id')->get()->map(function (mixed $tally): array {
            if (! is_object($tally)) {
                return [];
            }

            $constituencyName = '—';
            if (Schema::hasColumn('vote_tallies', 'constituency_id') && filled($tally->constituency_id ?? null) && class_exists(Constituency::class)) {
                $constituencyName = (string) (Constituency::query()->whereKey((int) $tally->constituency_id)->value('name') ?? '—');
            } elseif (method_exists($tally, 'relationLoaded') && $tally->relationLoaded('ward') && ($tally->ward?->constituency?->name ?? null)) {
                $constituencyName = (string) $tally->ward->constituency->name;
            }

            $ourVotes = (int) ($tally->votes_count ?? 0);
            $others = VoteTally::normalizeOtherAspirantsInput($tally->other_aspirants ?? null);
            $othersSum = VoteTally::sumOtherAspirantsVotes($others);
            $totalValid = (int) ($tally->total_valid_votes ?? ($ourVotes + $othersSum));
            $filePath = $tally->form_photo_path ?? null;

            return [
                'id' => $tally->getKey(),
                'detail_url' => HqTallyDetailPage::getUrl(['tally' => $tally->getKey()]),
                'station_name' => (string) ($tally->polling_station_name ?? '—'),
                'iebc_code' => (string) ($tally->polling_station_code ?? '—'),
                'constituency' => $constituencyName,
                'total_valid_votes' => $totalValid,
                'our_aspirant_name' => (string) ($tally->candidate_name ?? 'Our Aspirant'),
                'our_aspirant_votes' => $ourVotes,
                'other_aspirants' => $others,
                'form_file_name' => filled($filePath) ? basename((string) $filePath) : null,
                'form_file_url' => filled($filePath) ? route('tally-forms.show', $tally->getKey()) : null,
            ];
        })->filter()->values()->all();
    }

    public static function stationRowsStatic(): array
    {
        return static::formatTallyRowsStatic('polling_station');
    }

    public static function constituencyRowsStatic(): array
    {
        if (! static::isCountyLevelSeatStatic()) {
            return [];
        }

        return static::formatTallyRowsStatic('constituency');
    }

    public function getPollingStationRows(): array
    {
        return static::stationRowsStatic();
    }

    public function getConstituencyRows(): array
    {
        return static::constituencyRowsStatic();
    }
}

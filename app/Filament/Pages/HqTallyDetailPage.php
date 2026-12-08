<?php

namespace App\Filament\Pages;

use App\Filament\Resources\VoteTallyResource;
use App\Models\CampaignSetting;
use App\Models\User;
use App\Models\VoteTally;
use App\Support\AspirantStandings;
use App\Support\CampaignRoleScope;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Schema;

/**
 * Every aspirant's votes at one polling station (or constituency tally), with bar graphs.
 * Reached by clicking a row on the HQ breakdown page.
 */
class HqTallyDetailPage extends Page
{
    protected string $view = 'filament.pages.hq-tally-detail';

    protected static bool $shouldRegisterNavigation = false;

    public VoteTally $tally;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && CampaignRoleScope::isHqOrAdmin($user);
    }

    /** The tally is passed as ?tally=ID so the page keeps a plain, fixed address. */
    public function mount(): void
    {
        $id = (int) request()->query('tally');
        abort_unless($id > 0, 404);

        $this->tally = VoteTally::query()->with(['ward', 'recorder', 'verifiedBy'])->findOrFail($id);
    }

    public function getTitle(): string
    {
        return (string) ($this->tally->polling_station_name ?: 'Tally #' . $this->tally->getKey());
    }

    public function getBreadcrumbs(): array
    {
        return [
            HqVoteTallyBreakdownPage::getUrl() => 'Station & Constituency Breakdown',
            '' => $this->getTitle(),
        ];
    }

    public function getBackUrl(): string
    {
        return HqVoteTallyBreakdownPage::getUrl();
    }

    public function getStandings(): array
    {
        return AspirantStandings::fromTally($this->tally);
    }

    /** @return array<string, string> label => value */
    public function getDetails(): array
    {
        $t = $this->tally;
        $level = (string) ($t->tally_level ?: 'polling_station');
        $seat = Schema::hasTable('campaign_settings') ? CampaignSetting::current()->elective_seat : null;

        $constituency = $t->constituency?->name ?? $t->ward?->constituency?->name ?? '—';

        return array_filter([
            'Level' => ucfirst(str_replace('_', ' ', $level)),
            'Statutory form' => VoteTallyResource::formCodeForSeatAndLevel($seat, $level),
            'IEBC code' => $t->polling_station_code ?: '—',
            'Ward' => $t->ward?->name ?? '—',
            'Constituency' => $constituency,
            'Registered voters' => $t->registered_voters !== null ? number_format($t->registered_voters) : null,
            'Spoilt votes' => $t->spoilt_votes !== null ? number_format($t->spoilt_votes) : null,
            'Total votes cast' => $t->total_votes_cast !== null ? number_format($t->total_votes_cast) : null,
            'Verification' => $t->is_verified ? 'Verified' . ($t->verifiedBy ? ' by ' . $t->verifiedBy->name : '') : 'Pending verification',
            'Recorded by' => $t->recorder?->name,
            'Tallied at' => $t->tallied_at?->format('M j, Y H:i'),
        ], fn ($v) => $v !== null);
    }
}

<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\ManageCampaignSettings;
use App\Filament\Resources\CampaignMeetingResource;
use App\Filament\Resources\CitizenViewResource;
use App\Filament\Resources\InterestGroupResource;
use App\Filament\Resources\MeetingActionItemResource;
use App\Filament\Resources\PostResource;
use App\Filament\Resources\ProjectResource;
use App\Filament\Resources\SectorResource;
use App\Filament\Resources\SocialEventResource;
use App\Filament\Resources\SpeechBriefResource;
use App\Filament\Resources\WardResource;
use Filament\Widgets\Widget;

class CampaignGuideWidget extends Widget
{
    protected string $view = 'filament.widgets.campaign-guide-widget';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    protected function resolveAdminUrl(string $className, string $fallback = '/admin'): string
    {
        if (class_exists($className) && method_exists($className, 'getUrl')) {
            try {
                return $className::getUrl();
            } catch (\Throwable) {
                return $fallback;
            }
        }

        return $fallback;
    }

    /**
     * Public & campaign team report shortcuts.
     *
     * @return array<int, array<string, string>>
     */
    public function getReportShortcuts(): array
    {
        return [
            [
                'label' => 'Citizen Views & Feedback',
                'description' => 'Issues, ideas & voices submitted by the public',
                'url' => $this->resolveAdminUrl(CitizenViewResource::class),
                'icon' => 'heroicon-o-chat-bubble-left-right',
                'accent' => 'sky',
            ],
            [
                'label' => 'Campaign Meetings & Action Items',
                'description' => 'Team briefings, ground tasks & follow-ups',
                'url' => $this->resolveAdminUrl(CampaignMeetingResource::class),
                'icon' => 'heroicon-o-user-group',
                'accent' => 'emerald',
            ],
            [
                'label' => 'Interest Groups & Social Events',
                'description' => 'Community groups, engagements & outreach events',
                'url' => $this->resolveAdminUrl(SocialEventResource::class),
                'icon' => 'heroicon-o-megaphone',
                'accent' => 'amber',
            ],
            [
                'label' => 'Votes Counting & Tally Report',
                'description' => 'Station-by-station tallies & vote counts',
                'url' => $this->resolveAdminUrl(\App\Filament\Pages\VotesReport::class),
                'icon' => 'heroicon-o-calculator',
                'accent' => 'rose',
            ],
        ];
    }

    /**
     * Logical step-by-step data entry guide cards.
     *
     * @return array<int, array<string, string>>
     */
    public function getWorkflowSteps(): array
    {
        return [
            [
                'step' => '1',
                'title' => 'Configure Campaign Settings',
                'what' => 'Set candidate details, elective seat, territory scope, bilingual text (EN/SW), and brand colors.',
                'why' => 'Establishes the campaign profile and localization defaults before team or public records are entered.',
                'url' => $this->resolveAdminUrl(ManageCampaignSettings::class),
                'cta' => 'Open Campaign Settings',
            ],
            [
                'step' => '2',
                'title' => 'Verify Wards, Villages & Sectors',
                'what' => 'Confirm wards and villages, then set up priority sectors and projects/posts.',
                'why' => 'Keeps citizen views, events, and track-record items accurately tied to locations and policy areas.',
                'url' => $this->resolveAdminUrl(WardResource::class),
                'cta' => 'Open Wards & Villages',
            ],
            [
                'step' => '3',
                'title' => 'Log Citizen Views, Events & Team Tasks',
                'what' => 'Review citizen views, manage interest groups & social events, and track meetings, action items & speech briefs.',
                'why' => 'Captures public sentiment and coordinates campaign team execution with clear accountability.',
                'url' => $this->resolveAdminUrl(MeetingActionItemResource::class),
                'cta' => 'Open Action Items',
            ],
            [
                'step' => '4',
                'title' => 'Tally Votes & Review Briefs',
                'what' => 'Record vote tallies as results come in and prepare speech briefs from live campaign data.',
                'why' => 'Ensures vote counts stay structured and messaging reflects real ground input.',
                'url' => $this->resolveAdminUrl(SpeechBriefResource::class),
                'cta' => 'Open Speech Briefs',
            ],
        ];
    }
}
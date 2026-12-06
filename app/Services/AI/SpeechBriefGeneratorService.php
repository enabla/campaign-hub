<?php

namespace App\Services\AI;

use App\Models\CampaignMeeting;
use App\Models\CampaignSetting;
use App\Models\CitizenView;
use App\Models\InterestGroup;
use App\Models\Sector;
use App\Models\SpeechBrief;
use App\Models\User;
use App\Models\Village;
use App\Models\Ward;

class SpeechBriefGeneratorService
{
    public function __construct(private readonly LlmClient $llm) {}

    /**
     * @param  array{ward_id?: int|null, village_id?: int|null, sector_id?: int|null, target_group?: string|null, language?: string}  $params
     */
    public function generate(array $params, User $author): SpeechBrief
    {
        $settings = CampaignSetting::query()->with(['county', 'constituency', 'ward'])->first();
        $candidateName = $settings?->candidate_name ?? 'our Candidate';
        $seatTitle = $settings?->seat_label ?? 'Candidate';
        $areaOfRepresentation = $settings?->area_of_representation ?? 'the constituency';
        $ward = ! empty($params['ward_id']) ? Ward::query()->find($params['ward_id']) : null;
        $village = ! empty($params['village_id']) ? Village::query()->find($params['village_id']) : null;
        $sector = ! empty($params['sector_id']) ? Sector::query()->find($params['sector_id']) : null;
        $targetGroup = filled($params['target_group'] ?? null)
            ? LlmClient::sanitizeText(mb_substr(trim((string) $params['target_group']), 0, 120))
            : null;
        $language = $params['language'] ?? 'bilingual';

        // STRICT PII STRIPPING: Only select non-PII columns (never citizen_name, phone, leader_phone)
        $views = CitizenView::query()
            ->select(['sector_id', 'raw_custom_topic', 'ai_suggested_cluster', 'sentiment', 'message'])
            ->whereIn('status', ['new', 'reviewed', 'actioned'])
            ->when($ward, fn ($q) => $q->where('ward_id', $ward->id))
            ->when($village, fn ($q) => $q->where('village_id', $village->id))
            ->when($sector, fn ($q) => $q->where('sector_id', $sector->id))
            ->latest()
            ->limit(25)
            ->get();

        $issuesList = $views->map(function ($view): string {
            /** @var CitizenView $view */
            $topic = LlmClient::sanitizeText(mb_substr((string) ($view->raw_custom_topic ?: $view->ai_suggested_cluster ?: 'General'), 0, 120));
            $sentiment = $view->sentiment ? '[' . LlmClient::sanitizeText((string) $view->sentiment) . '] ' : '';

            return $sentiment . "{$topic}: " . LlmClient::sanitizeText(mb_substr((string) $view->message, 0, 600));
        })->values()->all();

        $issuesBlock = $issuesList !== []
            ? '- ' . implode("\n- ", $issuesList)
            : '- No specific citizen submissions recorded yet for this filter; focus on core manifesto priorities.';

        $commitmentsText = CampaignMeeting::query()
            ->select(['title', 'commitments_made', 'next_visit_notes'])
            ->when($ward, fn ($q) => $q->where('ward_id', $ward->id))
            ->when($village, fn ($q) => $q->where('village_id', $village->id))
            ->whereNotNull('commitments_made')
            ->latest('meeting_date')
            ->limit(5)
            ->get()
            ->map(function ($m): string {
                /** @var CampaignMeeting $m */
                return LlmClient::sanitizeText("{$m->title}: {$m->commitments_made}");
            })
            ->implode("\n- ");

        $commitmentsBlock = $commitmentsText !== ''
            ? '- ' . $commitmentsText
            : '- None logged yet for this area.';

        $groupNeedsText = InterestGroup::query()
            ->select(['group_type', 'name', 'core_needs'])
            // Campaign-wide groups (no ward / village) apply everywhere.
            ->when($ward, fn ($q) => $q->where(fn ($w) => $w->where('ward_id', $ward->id)->orWhereNull('ward_id')))
            ->when($village, fn ($q) => $q->where(fn ($w) => $w->where('village_id', $village->id)->orWhereNull('village_id')))
            ->whereNotNull('core_needs')
            ->limit(8)
            ->get()
            ->map(function ($g): string {
                /** @var InterestGroup $g */
                return LlmClient::sanitizeText("{$g->name} ({$g->group_type}): {$g->core_needs}");
            })
            ->implode("\n- ");

        $groupNeedsBlock = $groupNeedsText !== ''
            ? '- ' . $groupNeedsText
            : '- General community groups (farmers, youth, women, traders).';

        $locationLabel = collect([$village?->name, $ward?->name])->filter()->implode(', ') ?: 'Constituency-wide';
        $sectorLabel = $sector?->title_en ?? 'All Sectors';
        $audienceLabel = $targetGroup ?? 'General Public / All Residents';

        $prompt = <<<PROMPT
Draft a persuasive, grounded campaign speech brief for a Kenyan political candidate.
- Location: {$locationLabel}
- Focus Sector: {$sectorLabel}
- Target Audience: {$audienceLabel}
- Output Language: {$language}

Top Citizen Views & Local Issues (phone numbers, ID numbers and emails removed; names may remain, do not repeat any name):
{$issuesBlock}

Prior Commitments Made in Recent Barazas/Meetings:
{$commitmentsBlock}

Local Interest Group Priorities:
{$groupNeedsBlock}

Structure the brief with:
1. Opening & Local Connection
2. Top 3-4 Community Priorities Addressed
3. Concrete Action Plan & Follow-Through on Prior Pledges
4. Memorable Closing Call-to-Action
PROMPT;

        $generated = $this->llm->chat([
            ['role' => 'system', 'content' => 'You are a Kenyan political speechwriter. Never invent personal names or contact numbers.'],
            ['role' => 'user', 'content' => $prompt],
        ], 0.4);

        return SpeechBrief::query()->create([
            'ward_id' => $ward?->id,
            'village_id' => $village?->id,
            'sector_id' => $sector?->id,
            'target_group' => $targetGroup,
            'language' => $language,
            'top_issues_json' => $issuesList,
            // A Kiswahili-only brief is kept only in the Kiswahili field (the English column cannot be NULL).
            'generated_speech' => $language === 'sw' ? '' : $generated,
            'generated_speech_sw' => $language === 'sw' ? $generated : null,
            'created_by' => $author->id,
        ]);
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\CampaignerProfile;
use App\Models\CampaignerWardVillage;
use App\Models\CampaignSetting;
use App\Models\CitizenView;
use App\Models\InterestGroup;
use App\Support\CampaignRoleScope;
use App\Support\CampaignTeamAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CampaignerPortalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $settings = class_exists(CampaignSetting::class) && Schema::hasTable('campaign_settings')
            ? CampaignSetting::current()
            : null;

        $profile = CampaignTeamAccess::campaignerProfileFor($user);
        $canViewContacts = CampaignTeamAccess::canViewSubmitterContacts($user, $profile);

        $wardVillages = collect();
        if ($profile?->ward_id && Schema::hasTable('campaigner_ward_villages')) {
            $wardVillages = CampaignerWardVillage::query()
                ->where('ward_id', (int) $profile->ward_id)
                ->orderBy('village_name')
                ->get();
        }

        // Issues come from the citizen_views table, limited to the user's own area.
        $issues = collect();
        if (Schema::hasTable('citizen_views')) {
            $query = CitizenView::query()->orderByDesc('id');

            if ($request->filled('triage') && Schema::hasColumn('citizen_views', 'triage_flag')) {
                $query->where('triage_flag', (string) $request->input('triage'));
            }

            $query = CampaignRoleScope::scopeFieldQueryToCampaigner($query, $user);

            $issues = $query->limit(100)->get()->map(fn (CitizenView $row) => (object) [
                'id' => $row->getKey(),
                'subject' => $row->raw_custom_topic ?: 'Citizen view #' . $row->getKey(),
                'message' => $row->message,
                // Names and phone numbers are only sent to the page when the user may see them.
                'citizen_name' => $canViewContacts ? $row->citizen_name : null,
                'phone' => $canViewContacts ? $row->phone : null,
                'triage_flag' => $row->triage_flag ?? null,
            ]);
        }

        $interestGroups = class_exists(InterestGroup::class) && Schema::hasTable('interest_groups')
            ? InterestGroup::query()->where('is_active', true)->orderBy('name_en')->get()
            : collect();

        return view('campaigner.portal', [
            'settings' => $settings,
            'profile' => $profile,
            'canViewContacts' => $canViewContacts,
            'wardVillages' => $wardVillages,
            'issues' => $issues,
            'interestGroups' => $interestGroups,
            'triageFlags' => CampaignTeamAccess::TRIAGE_FLAGS,
        ]);
    }

    public function storeVillage(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $profile = CampaignTeamAccess::campaignerProfileFor($user);
        abort_unless($profile !== null && $profile->territory_level === 'ward' && filled($profile->ward_id), 403);
        abort_unless((bool) ($profile->can_manage_ward_villages ?? false) || (bool) ($profile->is_chief_ward_campaigner ?? false), 403);

        $data = $request->validate([
            'village_name' => ['required', 'string', 'max:150'],
            'sub_location' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        // An existing village is never overwritten: its creator and notes stay as they were.
        $village = CampaignerWardVillage::query()->firstOrCreate(
            [
                'ward_id' => (int) $profile->ward_id,
                'village_name' => trim($data['village_name']),
            ],
            [
                'sub_location' => $data['sub_location'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->getKey(),
            ]
        );

        // Also register it as a real village, so the public form and admin screens can use it.
        \App\Models\Village::query()->firstOrCreate(
            ['ward_id' => (int) $profile->ward_id, 'name' => trim($data['village_name'])],
            ['sort_order' => 0]
        );

        return back()->with('status', $village->wasRecentlyCreated
            ? 'Village recorded for your ward.'
            : 'That village is already recorded for your ward.');
    }

    public function updateTriage(Request $request, int $issueId): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && Schema::hasTable('citizen_views') && Schema::hasColumn('citizen_views', 'triage_flag'), 403);

        $data = $request->validate([
            'triage_flag' => ['required', 'in:important,not_important,scam'],
        ]);

        // Only issues inside the user's own area can be flagged.
        $issue = CampaignRoleScope::scopeFieldQueryToCampaigner(CitizenView::query(), $user)
            ->whereKey($issueId)
            ->firstOrFail();

        $update = ['triage_flag' => $data['triage_flag']];
        if (Schema::hasColumn('citizen_views', 'flagged_by_user_id')) {
            $update['flagged_by_user_id'] = $user->getKey();
        }
        if (Schema::hasColumn('citizen_views', 'flagged_at')) {
            $update['flagged_at'] = now();
        }

        $issue->forceFill($update)->save();

        return back()->with('status', 'Issue flag updated without altering the original submission.');
    }
}

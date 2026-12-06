<?php

namespace App\Http\Controllers;

use App\Models\CampaignerProfile;
use App\Models\CampaignerWardVillage;
use App\Models\CampaignSetting;
use App\Models\InterestGroup;
use App\Support\CampaignTeamAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $issues = collect();
        if (Schema::hasTable('citizen_view_submissions')) {
            $query = DB::table('citizen_view_submissions')
                ->when($request->filled('triage'), fn ($q) => $q->where('triage_flag', $request->string('triage')))
                ->orderByDesc('id');

            if (! CampaignTeamAccess::isAspirant($user) && ! CampaignTeamAccess::isChiefCampaigner($user)) {
                if (! $profile) {
                    $query->whereRaw('1 = 0');
                } elseif ($profile->territory_level === 'county' && filled($profile->county_id) && Schema::hasColumn('citizen_view_submissions', 'county_id')) {
                    $query->where(function ($q) use ($profile, $user): void {
                        $q->where('county_id', (int) $profile->county_id);
                        if (Schema::hasColumn('citizen_view_submissions', 'submitted_by_user_id')) {
                            $q->orWhere('submitted_by_user_id', $user->getKey());
                        }
                    });
                } elseif ($profile->territory_level === 'constituency' && filled($profile->constituency_id) && Schema::hasColumn('citizen_view_submissions', 'constituency_id')) {
                    $query->where(function ($q) use ($profile, $user): void {
                        $q->where('constituency_id', (int) $profile->constituency_id);
                        if (Schema::hasColumn('citizen_view_submissions', 'submitted_by_user_id')) {
                            $q->orWhere('submitted_by_user_id', $user->getKey());
                        }
                    });
                } elseif ($profile->territory_level === 'ward' && filled($profile->ward_id) && Schema::hasColumn('citizen_view_submissions', 'ward_id')) {
                    $query->where(function ($q) use ($profile, $user): void {
                        $q->where('ward_id', (int) $profile->ward_id);
                        if (Schema::hasColumn('citizen_view_submissions', 'submitted_by_user_id')) {
                            $q->orWhere('submitted_by_user_id', $user->getKey());
                        }
                    });
                } elseif ($profile->territory_level === 'village' && filled($profile->village_id) && Schema::hasColumn('citizen_view_submissions', 'village_id')) {
                    $query->where(function ($q) use ($profile, $user): void {
                        $q->where('village_id', (int) $profile->village_id);
                        if (Schema::hasColumn('citizen_view_submissions', 'submitted_by_user_id')) {
                            $q->orWhere('submitted_by_user_id', $user->getKey());
                        }
                    });
                } elseif ($profile->territory_level === 'polling_station') {
                    $query->where(function ($q) use ($profile, $user): void {
                        if (filled($profile->polling_station_name) && Schema::hasColumn('citizen_view_submissions', 'polling_station_name')) {
                            $q->where('polling_station_name', $profile->polling_station_name);
                        }
                        if (filled($profile->ward_id) && Schema::hasColumn('citizen_view_submissions', 'ward_id')) {
                            $q->orWhere('ward_id', (int) $profile->ward_id);
                        }
                        if (filled($profile->village_id) && Schema::hasColumn('citizen_view_submissions', 'village_id')) {
                            $q->orWhere('village_id', (int) $profile->village_id);
                        }
                        if (Schema::hasColumn('citizen_view_submissions', 'submitted_by_user_id')) {
                            $q->orWhere('submitted_by_user_id', $user->getKey());
                        }
                    });
                }
            }

            $issues = $query->limit(100)->get()->map(function ($row) use ($canViewContacts) {
                $item = (array) $row;
                if (! $canViewContacts) {
                    foreach (['phone', 'phone_number', 'contact', 'contact_phone', 'email', 'whatsapp'] as $contactKey) {
                        if (array_key_exists($contactKey, $item) && filled($item[$contactKey])) {
                            $item[$contactKey] = 'Hidden (Contact privilege required)';
                        }
                    }
                }

                return (object) $item;
            });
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

        $data = $request->validate([
            'village_name' => ['required', 'string', 'max:150'],
            'sub_location' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        CampaignerWardVillage::query()->updateOrCreate(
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

        return back()->with('status', 'Village recorded for your ward.');
    }

    public function updateTriage(Request $request, int $issueId): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && Schema::hasTable('citizen_view_submissions'), 403);

        $data = $request->validate([
            'triage_flag' => ['required', 'in:important,not_important,scam'],
        ]);

        $update = [
            'triage_flag' => $data['triage_flag'],
        ];
        if (Schema::hasColumn('citizen_view_submissions', 'flagged_by_user_id')) {
            $update['flagged_by_user_id'] = $user->getKey();
        }
        if (Schema::hasColumn('citizen_view_submissions', 'flagged_at')) {
            $update['flagged_at'] = now();
        }

        DB::table('citizen_view_submissions')
            ->where('id', $issueId)
            ->update($update);

        return back()->with('status', 'Issue flag updated without altering the original submission.');
    }
}

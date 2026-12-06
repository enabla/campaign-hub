<?php

namespace App\Filament\Pages;

use App\Filament\Resources\CampaignMeetingResource;
use App\Filament\Resources\CitizenViewResource;
use App\Filament\Resources\MeetingActionItemResource;
use App\Filament\Resources\SocialEventResource;
use App\Filament\Resources\VoteTallyResource;
use App\Models\CampaignerProfile;
use App\Models\CitizenView;
use App\Models\PollingStation;
use App\Models\SocialEvent;
use App\Models\User;
use App\Models\Village;
use App\Models\VillageLeader;
use App\Models\Ward;
use App\Models\WardSocialGroupLeader;
use App\Support\CampaignRoleScope;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Dashboard extends BaseDashboard
{
    protected string $view = 'filament.pages.restricted-dashboard';

    public string $villageTab = 'registered';

    public string $newVillageName = '';

    public string $newVillagePollingStation = '';

    public ?int $newVillagePollingStationId = null;

    public string $suggestedLeaderName = '';

    public string $suggestedLeaderPhone = '';

    public string $suggestedLeaderRole = 'Village Leader';

    /** @var array<int, int|string> */
    public array $suggestedLeaderVillageIds = [];

    public string $groupCategory = 'bodaboda';

    public string $groupName = '';

    public string $groupLeaderName = '';

    public string $groupLeaderPhone = '';

    public string $groupLeaderRole = 'Chairman';

    public ?int $groupMembersCount = null;

    public ?int $groupPollingStationId = null;

    // Constituency Chief Campaigner state
    public ?int $villageWardFilter = null;

    public int $villagePage = 1;

    public int $villagePerPage = 10;

    public ?int $inspectedWardId = null;

    public ?int $inspectedVillageId = null;

    public string $constGroupCategory = 'bodaboda';

    public string $constGroupName = '';

    public string $constGroupLeaderName = '';

    public string $constGroupLeaderPhone = '';

    public string $constGroupLeaderRole = 'Chairman';

    public ?int $constGroupMembersCount = null;

    public ?int $suggestedCampaignerWardId = null;

    public string $suggestedCampaignerName = '';

    public string $suggestedCampaignerPhone = '';

    public static function shouldRegisterNavigation(): bool
    {
        return true;
    }

    protected function getUnsettledCounts(?int $constituencyId = null, ?int $wardId = null): array
    {
        $unsettledViews = 0;
        if (Schema::hasTable('citizen_views')) {
            $q = CitizenView::query();
            if (Schema::hasColumn('citizen_views', 'status')) {
                $q->whereNotIn('status', ['settled', 'archived']);
            }
            if ($wardId && Schema::hasColumn('citizen_views', 'ward_id')) {
                $q->where('ward_id', $wardId);
            } elseif ($constituencyId && Schema::hasTable('wards') && Schema::hasColumn('wards', 'constituency_id')) {
                $wardIds = Ward::query()->where('constituency_id', $constituencyId)->pluck('id')->all();
                $q->whereIn('ward_id', $wardIds !== [] ? $wardIds : [0]);
            }
            $unsettledViews = (int) $q->count();
        }

        $unsettledEvents = 0;
        if (Schema::hasTable('social_events')) {
            $q = SocialEvent::query();
            if (Schema::hasColumn('social_events', 'is_resolved')) {
                $q->where('is_resolved', false);
            }
            if ($wardId && Schema::hasColumn('social_events', 'ward_id')) {
                $q->where('ward_id', $wardId);
            } elseif ($constituencyId && Schema::hasTable('wards') && Schema::hasColumn('wards', 'constituency_id')) {
                $wardIds = Ward::query()->where('constituency_id', $constituencyId)->pluck('id')->all();
                $q->whereIn('ward_id', $wardIds !== [] ? $wardIds : [0]);
            }
            $unsettledEvents = (int) $q->count();
        }

        return [
            'unsettled_citizen_views' => $unsettledViews,
            'unsettled_social_events' => $unsettledEvents,
        ];
    }

    public function getConstituencyChiefData(): array
    {
        $user = Filament::auth()->user();
        $userModel = $user instanceof User ? $user : null;

        // Public Livewire methods can be called from the browser: check the role here.
        if (! CampaignRoleScope::isHqOrAdmin($userModel) && ! CampaignRoleScope::isConstituencyChiefCampaigner($userModel)) {
            return [];
        }
        $summary = CampaignRoleScope::campaignerAreaSummary($userModel);
        $constituencyId = CampaignRoleScope::resolvedConstituencyId($userModel);
        $constituencyLabel = (string) ($summary['constituency_name'] ?? $summary['area_label'] ?? 'Constituency');
        if (stripos($constituencyLabel, 'constituency') === false && $constituencyLabel !== 'Constituency') {
            $constituencyLabel .= ' Constituency';
        }

        $counts = $this->getUnsettledCounts($constituencyId);

        $wardsQuery = Ward::query()->orderBy('sort_order')->orderBy('name');
        if ($constituencyId && Schema::hasColumn('wards', 'constituency_id')) {
            $wardsQuery->where('constituency_id', $constituencyId);
        }
        $wardModels = $wardsQuery->get();
        $wardIds = $wardModels->pluck('id')->map(fn ($id) => (int) $id)->all();
        $wardNameMap = $wardModels->pluck('name', 'id')->all();

        $profilesByWard = [];
        $wardLeadersFlat = [];
        if (Schema::hasTable('campaigner_profiles') && $wardIds !== []) {
            $profiles = CampaignerProfile::query()
                ->whereIn('ward_id', $wardIds)
                ->when(Schema::hasColumn('campaigner_profiles', 'is_active'), fn ($q) => $q->where('is_active', true))
                ->with(['user', 'ward'])
                ->get();

            foreach ($profiles as $profile) {
                $wId = (int) $profile->ward_id;
                $leaderName = (string) ($profile->user->name ?? 'Campaigner');
                $isChief = (bool) ($profile->is_chief_ward_campaigner ?? false);
                $roleLabel = $isChief
                    ? 'Chief Ward Campaigner'
                    : (CampaignerProfile::TERRITORY_LEVELS[$profile->territory_level] ?? ucfirst((string) ($profile->territory_level ?? 'Ward Campaigner')));

                $profilesByWard[$wId][] = [
                    'name' => $leaderName,
                    'is_chief' => $isChief,
                ];

                $wardLeadersFlat[] = [
                    'id' => (int) $profile->id,
                    'ward_id' => $wId,
                    'ward_name' => (string) ($profile->ward->name ?? ($wardNameMap[$wId] ?? '—')),
                    'leader_name' => $leaderName,
                    'phone' => $profile->user->phone ?? null,
                    'role' => $roleLabel,
                    'is_chief' => $isChief,
                    'is_active' => (bool) ($profile->is_active ?? true),
                ];
            }
        }

        $villageCountByWard = [];
        if (Schema::hasTable('villages') && $wardIds !== []) {
            $villageCountByWard = Village::query()
                ->whereIn('ward_id', $wardIds)
                ->select('ward_id', DB::raw('count(*) as total'))
                ->groupBy('ward_id')
                ->pluck('total', 'ward_id')
                ->all();
        }

        $wardsList = [];
        $wardFilterOptions = [];
        foreach ($wardModels as $w) {
            $wId = (int) $w->id;
            $wardFilterOptions[$wId] = (string) $w->name;
            $wardsList[] = [
                'id' => $wId,
                'name' => (string) $w->name,
                'leaders' => $profilesByWard[$wId] ?? [],
                'villages_count' => (int) ($villageCountByWard[$wId] ?? 0),
            ];
        }

        // All village leaders across the constituency (both confirmed and pending HQ confirmation)
        $confirmedLeadersByVillage = [];
        $constituencyVillageLeaders = [];
        if (Schema::hasTable('village_leaders') && $wardIds !== []) {
            $with = ['ward'];
            if (Schema::hasTable('village_village_leader') && Schema::hasTable('villages')) {
                $with[] = 'villages';
            }

            $allLeaders = VillageLeader::query()
                ->whereIn('ward_id', $wardIds)
                ->with($with)
                ->orderByDesc('is_hq_confirmed')
                ->orderBy('full_name')
                ->get();

            foreach ($allLeaders as $leader) {
                $villageNames = [];
                $villageIds = [];
                if (isset($leader->villages) && is_iterable($leader->villages)) {
                    foreach ($leader->villages as $v) {
                        $vId = (int) ($v->id ?? 0);
                        $vName = (string) ($v->name ?? '');
                        if ($vId > 0) {
                            $villageIds[] = $vId;
                        }
                        if ($vName !== '') {
                            $villageNames[] = $vName;
                        }
                        if ((bool) ($leader->is_hq_confirmed ?? false) && $vId > 0) {
                            $confirmedLeadersByVillage[$vId][] = [
                                'name' => (string) $leader->full_name,
                                'phone' => $leader->phone,
                                'role' => (string) ($leader->role_title ?? 'Village Leader'),
                            ];
                        }
                    }
                }

                $constituencyVillageLeaders[] = [
                    'id' => (int) ($leader->id ?? 0),
                    'full_name' => (string) ($leader->full_name ?? ''),
                    'phone' => $leader->phone ?? null,
                    'role_title' => (string) ($leader->role_title ?? 'Village Leader'),
                    'ward_id' => (int) ($leader->ward_id ?? 0),
                    'ward_name' => (string) ($leader->ward->name ?? ($wardNameMap[(int) $leader->ward_id] ?? '—')),
                    'village_ids' => $villageIds,
                    'village_names' => $villageNames,
                    'is_hq_confirmed' => (bool) ($leader->is_hq_confirmed ?? false),
                ];
            }
        }

        $villagesQuery = Village::query()
            ->whereIn('ward_id', $wardIds !== [] ? $wardIds : [0]);

        if ($this->villageWardFilter) {
            $villagesQuery->where('ward_id', (int) $this->villageWardFilter);
        }

        $villagesQuery->orderBy('ward_id')->orderBy('sort_order')->orderBy('name');
        $totalVillages = (int) $villagesQuery->count();
        $totalPages = max(1, (int) ceil($totalVillages / max(1, $this->villagePerPage)));
        $currentPage = min(max(1, $this->villagePage), $totalPages);

        $paginatedVillages = $villagesQuery
            ->skip(($currentPage - 1) * $this->villagePerPage)
            ->take($this->villagePerPage)
            ->get()
            ->map(function (object $v) use ($wardNameMap, $confirmedLeadersByVillage): array {
                $vId = (int) ($v->id ?? 0);
                $wId = (int) ($v->ward_id ?? 0);

                return [
                    'id' => $vId,
                    'name' => (string) ($v->name ?? ''),
                    'ward_id' => $wId,
                    'ward_name' => (string) ($wardNameMap[$wId] ?? '—'),
                    'confirmed_leaders' => $confirmedLeadersByVillage[$vId] ?? [],
                ];
            })
            ->all();

        // Constituency polling stations across all wards in the constituency
        $constituencyPollingStations = [];
        if (Schema::hasTable('polling_stations') && Schema::hasColumn('polling_stations', 'ward_id') && $wardIds !== []) {
            $constituencyPollingStations = PollingStation::query()
                ->whereIn('ward_id', $wardIds)
                ->with('ward')
                ->orderBy('name')
                ->get(['id', 'ward_id', 'name', 'iebc_code', 'registered_voters'])
                ->map(function (object $ps) use ($wardNameMap): array {
                    $wId = (int) ($ps->ward_id ?? 0);

                    return [
                        'id' => $ps->id ?? null,
                        'ward_name' => (string) ($ps->ward->name ?? ($wardNameMap[$wId] ?? '—')),
                        'name' => (string) ($ps->name ?? ''),
                        'iebc_code' => $ps->iebc_code ?? null,
                        'registered_voters' => $ps->registered_voters ?? null,
                    ];
                })
                ->all();
        }

        // Drill-down details for a clicked ward or village
        $detail = null;
        if ($this->inspectedVillageId) {
            $vModel = Village::query()->with('ward')->whereIn('ward_id', $wardIds)->find((int) $this->inspectedVillageId);
            if ($vModel) {
                $vViews = Schema::hasTable('citizen_views')
                    ? CitizenView::query()->where('village_id', $vModel->id)->latest()->take(15)->get()->map(fn (object $cv): array => [
                        'message' => (string) ($cv->message ?? ''),
                        'status' => (string) ($cv->status ?? 'new'),
                    ])->all()
                    : [];
                $vEvents = Schema::hasTable('social_events')
                    ? SocialEvent::query()->where('village_id', $vModel->id)->latest()->take(15)->get()->map(fn (object $ev): array => [
                        'title' => (string) ($ev->title ?? ''),
                        'is_resolved' => (bool) ($ev->is_resolved ?? false),
                    ])->all()
                    : [];

                $detail = [
                    'type' => 'village',
                    'title' => "Village: {$vModel->name}",
                    'subtitle' => 'Ward: ' . ($vModel->ward->name ?? '—'),
                    'leaders' => $confirmedLeadersByVillage[(int) $vModel->id] ?? [],
                    'citizen_views' => $vViews,
                    'social_events' => $vEvents,
                ];
            }
        } elseif ($this->inspectedWardId) {
            $wModel = Ward::query()->whereIn('id', $wardIds)->find((int) $this->inspectedWardId);
            if ($wModel) {
                $wId = (int) $wModel->id;
                $wViews = Schema::hasTable('citizen_views')
                    ? CitizenView::query()->where('ward_id', $wId)->latest()->take(15)->get()->map(fn (object $cv): array => [
                        'message' => (string) ($cv->message ?? ''),
                        'status' => (string) ($cv->status ?? 'new'),
                    ])->all()
                    : [];
                $wEvents = Schema::hasTable('social_events')
                    ? SocialEvent::query()->where('ward_id', $wId)->latest()->take(15)->get()->map(fn (object $ev): array => [
                        'title' => (string) ($ev->title ?? ''),
                        'is_resolved' => (bool) ($ev->is_resolved ?? false),
                    ])->all()
                    : [];

                $detail = [
                    'type' => 'ward',
                    'title' => "Ward: {$wModel->name}",
                    'subtitle' => 'Ward Campaigners & Villages Overview',
                    'leaders' => array_map(fn (array $p): array => [
                        'name' => $p['name'],
                        'phone' => null,
                        'role' => $p['is_chief'] ? 'Chief Ward Campaigner' : 'Ward Campaigner',
                    ], $profilesByWard[$wId] ?? []),
                    'citizen_views' => $wViews,
                    'social_events' => $wEvents,
                ];
            }
        }

        $constituencyGroupLeaders = [];
        if (Schema::hasTable('ward_social_group_leaders') && Schema::hasColumn('ward_social_group_leaders', 'scope_level')) {
            $q = WardSocialGroupLeader::query()->where('scope_level', 'constituency');
            if ($constituencyId && Schema::hasColumn('ward_social_group_leaders', 'constituency_id')) {
                $q->where('constituency_id', $constituencyId);
            }
            $constituencyGroupLeaders = $q->latest()->take(20)->get()->map(function (object $item): array {
                $cat = (string) ($item->group_category ?? 'other');

                return [
                    'category_label' => WardSocialGroupLeader::GROUP_CATEGORIES[$cat] ?? 'Social Group',
                    'group_name' => (string) ($item->group_name ?? ''),
                    'leader_name' => (string) ($item->leader_name ?? ''),
                    'leader_phone' => $item->leader_phone ?? null,
                    'leader_role' => (string) ($item->leader_role ?? 'Chairman'),
                    'members_count' => $item->members_count ?? null,
                ];
            })->all();
        }

        $suggestedCampaigners = [];
        if (Schema::hasTable('suggested_ward_campaigners')) {
            $q = DB::table('suggested_ward_campaigners')
                ->leftJoin('wards', 'suggested_ward_campaigners.ward_id', '=', 'wards.id')
                ->select('suggested_ward_campaigners.*', 'wards.name as ward_name')
                ->orderByDesc('suggested_ward_campaigners.id')
                ->limit(20);
            if ($constituencyId && Schema::hasColumn('suggested_ward_campaigners', 'constituency_id')) {
                $q->where('suggested_ward_campaigners.constituency_id', $constituencyId);
            }
            $suggestedCampaigners = $q->get()->map(fn (object $row): array => [
                'candidate_name' => (string) ($row->candidate_name ?? ''),
                'phone' => $row->phone ?? null,
                'ward_name' => (string) ($row->ward_name ?? '—'),
                'is_hq_confirmed' => (bool) ($row->is_hq_confirmed ?? false),
            ])->all();
        }

        return [
            'chief_name' => $userModel?->name ?? 'Constituency Chief Campaigner',
            'constituency_label' => $constituencyLabel,
            'unsettled_citizen_views' => $counts['unsettled_citizen_views'],
            'unsettled_social_events' => $counts['unsettled_social_events'],
            'wards' => $wardsList,
            'ward_leaders' => $wardLeadersFlat,
            'village_leaders' => $constituencyVillageLeaders,
            'ward_filter_options' => $wardFilterOptions,
            'villages' => $paginatedVillages,
            'village_page' => $currentPage,
            'village_total_pages' => $totalPages,
            'village_total_count' => $totalVillages,
            'polling_stations' => $constituencyPollingStations,
            'detail' => $detail,
            'social_group_categories' => WardSocialGroupLeader::GROUP_CATEGORIES,
            'constituency_group_leaders' => $constituencyGroupLeaders,
            'suggested_campaigners' => $suggestedCampaigners,
            'citizen_views_url' => CitizenViewResource::getUrl('index'),
            'social_events_url' => SocialEventResource::getUrl('index'),
        ];
    }

    public function setVillageWardFilter(?string $wardId): void
    {
        $this->villageWardFilter = filled($wardId) ? (int) $wardId : null;
        $this->villagePage = 1;
    }

    public function setVillagePage(int $page): void
    {
        $this->villagePage = max(1, $page);
    }

    public function inspectWard(int $wardId): void
    {
        $this->inspectedVillageId = null;
        $this->inspectedWardId = $this->canAccessWard($wardId) ? $wardId : null;
    }

    public function inspectVillage(int $villageId): void
    {
        $this->inspectedWardId = null;
        $wardId = (int) Village::query()->whereKey($villageId)->value('ward_id');
        $this->inspectedVillageId = ($wardId > 0 && $this->canAccessWard($wardId)) ? $villageId : null;
    }

    /**
     * Is this ward inside the signed-in user's area? Used for every ID that arrives from the browser.
     */
    protected function canAccessWard(int $wardId): bool
    {
        $user = Filament::auth()->user();
        $userModel = $user instanceof User ? $user : null;
        if (! $userModel) {
            return false;
        }

        $ward = Ward::query()->find($wardId);
        if (! $ward) {
            return false;
        }

        if (CampaignRoleScope::isHqOrAdmin($userModel) || CampaignRoleScope::isConstituencyChiefCampaigner($userModel)) {
            $constituencyId = CampaignRoleScope::resolvedConstituencyId($userModel);

            return ! $constituencyId
                || ! Schema::hasColumn('wards', 'constituency_id')
                || (int) $ward->constituency_id === (int) $constituencyId;
        }

        if (CampaignRoleScope::isChiefWardCampaigner($userModel)) {
            return (int) (CampaignRoleScope::campaignerAreaSummary($userModel)['ward_id'] ?? 0) === $wardId;
        }

        return false;
    }

    /**
     * Validates browser input; shows the first problem as a notification.
     *
     * @param  array<string,mixed>  $data
     * @param  array<string,mixed>  $rules
     */
    protected function inputIsInvalid(array $data, array $rules): bool
    {
        $validator = \Illuminate\Support\Facades\Validator::make($data, $rules);

        if ($validator->fails()) {
            Notification::make()->title($validator->errors()->first())->warning()->send();

            return true;
        }

        return false;
    }

    public function clearInspection(): void
    {
        $this->inspectedWardId = null;
        $this->inspectedVillageId = null;
    }

    public function suggestWardCampaigner(): void
    {
        $user = Filament::auth()->user();
        $userModel = $user instanceof User ? $user : null;

        if (! $userModel || ! CampaignRoleScope::isConstituencyChiefCampaigner($userModel)) {
            return;
        }

        if (! $this->suggestedCampaignerWardId || trim($this->suggestedCampaignerName) === '') {
            Notification::make()
                ->title('Please select a ward and enter the suggested campaigner name.')
                ->warning()
                ->send();

            return;
        }

        if (! $this->canAccessWard((int) $this->suggestedCampaignerWardId)) {
            Notification::make()->title('That ward is outside your constituency.')->danger()->send();

            return;
        }

        if ($this->inputIsInvalid(
            ['name' => trim($this->suggestedCampaignerName), 'phone' => trim($this->suggestedCampaignerPhone)],
            ['name' => ['required', 'string', 'max:150'], 'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\\s.-]*$/']]
        )) {
            return;
        }

        if (Schema::hasTable('suggested_ward_campaigners')) {
            DB::table('suggested_ward_campaigners')->insert([
                'constituency_id' => CampaignRoleScope::resolvedConstituencyId($userModel),
                'ward_id' => (int) $this->suggestedCampaignerWardId,
                'candidate_name' => trim($this->suggestedCampaignerName),
                'phone' => trim($this->suggestedCampaignerPhone) !== '' ? trim($this->suggestedCampaignerPhone) : null,
                'role_title' => 'Ward Campaigner',
                'suggested_by' => $userModel->getKey(),
                'is_hq_confirmed' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->suggestedCampaignerWardId = null;
        $this->suggestedCampaignerName = '';
        $this->suggestedCampaignerPhone = '';

        Notification::make()
            ->title('Ward campaigner suggestion submitted to HQ.')
            ->success()
            ->send();
    }

    public function registerConstituencyGroupLeader(): void
    {
        $user = Filament::auth()->user();
        $userModel = $user instanceof User ? $user : null;

        if (! $userModel || ! CampaignRoleScope::isConstituencyChiefCampaigner($userModel)) {
            return;
        }

        if (trim($this->constGroupName) === '' || trim($this->constGroupLeaderName) === '') {
            Notification::make()
                ->title('Please provide both the group name and leader name.')
                ->warning()
                ->send();

            return;
        }

        if ($this->inputIsInvalid(
            [
                'category' => $this->constGroupCategory ?: 'other',
                'group' => trim($this->constGroupName),
                'leader' => trim($this->constGroupLeaderName),
                'phone' => trim($this->constGroupLeaderPhone),
                'role' => trim($this->constGroupLeaderRole),
                'members' => $this->constGroupMembersCount,
            ],
            [
                'category' => ['required', 'string', 'max:60'],
                'group' => ['required', 'string', 'max:150'],
                'leader' => ['required', 'string', 'max:150'],
                'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\\s.-]*$/'],
                'role' => ['nullable', 'string', 'max:80'],
                'members' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            ]
        )) {
            return;
        }

        if (Schema::hasTable('ward_social_group_leaders')) {
            $alreadyRecorded = WardSocialGroupLeader::query()
                ->where('group_name', trim($this->constGroupName))
                ->where('leader_name', trim($this->constGroupLeaderName))
                ->when(
                    Schema::hasColumn('ward_social_group_leaders', 'constituency_id'),
                    fn ($q) => $q->where('constituency_id', CampaignRoleScope::resolvedConstituencyId($userModel))
                )
                ->exists();
            if ($alreadyRecorded) {
                Notification::make()->title('This group and leader are already recorded.')->warning()->send();

                return;
            }

            $payload = [
                'group_category' => $this->constGroupCategory ?: 'other',
                'group_name' => trim($this->constGroupName),
                'leader_name' => trim($this->constGroupLeaderName),
                'leader_phone' => trim($this->constGroupLeaderPhone) !== '' ? trim($this->constGroupLeaderPhone) : null,
                'leader_role' => trim($this->constGroupLeaderRole) !== '' ? trim($this->constGroupLeaderRole) : 'Chairman',
                'registered_by' => $userModel->getKey(),
                'is_hq_confirmed' => false,
            ];

            if (Schema::hasColumn('ward_social_group_leaders', 'scope_level')) {
                $payload['scope_level'] = 'constituency';
            }
            if (Schema::hasColumn('ward_social_group_leaders', 'constituency_id')) {
                $payload['constituency_id'] = CampaignRoleScope::resolvedConstituencyId($userModel);
            }
            if (Schema::hasColumn('ward_social_group_leaders', 'members_count')) {
                $payload['members_count'] = $this->constGroupMembersCount !== null ? max(0, (int) $this->constGroupMembersCount) : null;
            }

            WardSocialGroupLeader::query()->create($payload);
        }

        $this->constGroupName = '';
        $this->constGroupLeaderName = '';
        $this->constGroupLeaderPhone = '';
        $this->constGroupLeaderRole = 'Chairman';
        $this->constGroupMembersCount = null;

        Notification::make()
            ->title('Constituency social group leader recorded.')
            ->success()
            ->send();
    }

    public function getCampaignerDashboardData(): array
    {
        $user = Filament::auth()->user();
        $userModel = $user instanceof User ? $user : null;
        $links = $this->getCampaignerLinks();

        $areaLabel = 'our community';
        $wardId = null;
        if (class_exists(CampaignRoleScope::class) && method_exists(CampaignRoleScope::class, 'campaignerAreaSummary')) {
            $summary = CampaignRoleScope::campaignerAreaSummary($userModel);
            $areaLabel = (string) ($summary['area_label'] ?? 'our community');
            $wardId = $summary['ward_id'] ?? null;
        }

        $name = (string) ($links['campaigner_name'] ?? 'Friend');
        $isChiefWard = $userModel ? CampaignRoleScope::isChiefWardCampaigner($userModel) : false;

        $villages = [];
        $allWardVillages = [];
        if ($wardId && Schema::hasTable('villages')) {
            $wardVillageModels = Village::query()
                ->where('ward_id', (int) $wardId)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();

            $allWardVillages = $wardVillageModels->pluck('name', 'id')->all();

            $confirmedLeadersByVillage = [];
            if (Schema::hasTable('village_leaders') && Schema::hasTable('village_village_leader')) {
                $leaders = VillageLeader::query()
                    ->where('ward_id', (int) $wardId)
                    ->where('is_hq_confirmed', true)
                    ->with('villages')
                    ->get();

                foreach ($leaders as $leader) {
                    foreach ($leader->villages as $v) {
                        $confirmedLeadersByVillage[(int) $v->id][] = [
                            'name' => $leader->full_name,
                            'phone' => $leader->phone,
                            'role' => $leader->role_title,
                        ];
                    }
                }
            }

            foreach ($wardVillageModels as $v) {
                $villages[] = [
                    'id' => $v->id,
                    'name' => $v->name,
                    'polling_station' => $v->polling_station,
                    'confirmed_leaders' => $confirmedLeadersByVillage[(int) $v->id] ?? [],
                ];
            }
        }

        $socialGroupLeaders = [];
        if ($wardId && Schema::hasTable('ward_social_group_leaders')) {
            $socialGroupLeaders = WardSocialGroupLeader::query()
                ->where('ward_id', (int) $wardId)
                ->latest()
                ->take(20)
                ->get()
                ->map(function (object $item): array {
                    $category = (string) ($item->group_category ?? 'other');

                    return [
                        'category_label' => WardSocialGroupLeader::GROUP_CATEGORIES[$category] ?? 'Social Group',
                        'group_name' => (string) ($item->group_name ?? ''),
                        'leader_name' => (string) ($item->leader_name ?? ''),
                        'leader_phone' => $item->leader_phone ?? null,
                        'leader_role' => (string) ($item->leader_role ?? 'Chairman'),
                        'members_count' => $item->members_count ?? null,
                        'is_hq_confirmed' => (bool) ($item->is_hq_confirmed ?? false),
                    ];
                })
                ->all();
        }

        $pollingStations = [];
        $wardPollingStationOptions = [];
        if ($wardId && Schema::hasTable('polling_stations') && Schema::hasColumn('polling_stations', 'ward_id')) {
            $stationModels = PollingStation::query()
                ->where('ward_id', (int) $wardId)
                ->orderBy('name')
                ->get(['id', 'name', 'iebc_code', 'registered_voters']);

            $wardPollingStationOptions = $stationModels->pluck('name', 'id')->all();

            $pollingStations = $stationModels
                ->map(function (object $ps): array {
                    return [
                        'id' => $ps->id ?? null,
                        'name' => (string) ($ps->name ?? ''),
                        'iebc_code' => $ps->iebc_code ?? null,
                        'registered_voters' => $ps->registered_voters ?? null,
                    ];
                })
                ->all();
        }

        $counts = $this->getUnsettledCounts(null, $wardId ? (int) $wardId : null);

        return [
            'area_kicker' => ucwords($areaLabel),
            'welcome_heading' => "Welcome, {$name}!",
            'welcome_message' => "Together we can uplift the lives of the people of {$areaLabel}. Every conversation, gathering, and voice you bring forward helps build a brighter, stronger future for {$areaLabel}.",
            'cards' => $links['cards'] ?? [],
            'ward_id' => $wardId,
            'is_chief_ward_campaigner' => $isChiefWard,
            'villages' => $villages,
            'ward_village_options' => $allWardVillages,
            'ward_polling_station_options' => $wardPollingStationOptions,
            'social_group_categories' => WardSocialGroupLeader::GROUP_CATEGORIES,
            'social_group_leaders' => $socialGroupLeaders,
            'polling_stations' => $pollingStations,
            'unsettled_citizen_views' => $counts['unsettled_citizen_views'],
            'unsettled_social_events' => $counts['unsettled_social_events'],
        ];
    }

    public function setVillageTab(string $tab): void
    {
        if (in_array($tab, ['registered', 'new'], true)) {
            $this->villageTab = $tab;
        }
    }

    public function registerVillageAndLeader(): void
    {
        $user = Filament::auth()->user();
        $userModel = $user instanceof User ? $user : null;

        if (! $userModel || ! CampaignRoleScope::isChiefWardCampaigner($userModel)) {
            Notification::make()
                ->title('Only the Chief Ward Campaigner can register villages and suggest leaders.')
                ->danger()
                ->send();

            return;
        }

        $summary = CampaignRoleScope::campaignerAreaSummary($userModel);
        $wardId = $summary['ward_id'] ?? null;

        if (! $wardId) {
            Notification::make()
                ->title('No ward is assigned to your profile.')
                ->danger()
                ->send();

            return;
        }

        $villageName = trim($this->newVillageName);
        if ($villageName === '') {
            Notification::make()
                ->title('Please enter a village name.')
                ->warning()
                ->send();

            return;
        }

        if ($this->inputIsInvalid(
            [
                'village' => $villageName,
                'station' => trim($this->newVillagePollingStation),
                'leader' => trim($this->suggestedLeaderName),
                'phone' => trim($this->suggestedLeaderPhone),
                'role' => trim($this->suggestedLeaderRole),
            ],
            [
                'village' => ['required', 'string', 'max:120'],
                'station' => ['nullable', 'string', 'max:150'],
                'leader' => ['nullable', 'string', 'max:150'],
                'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\\s.-]*$/'],
                'role' => ['nullable', 'string', 'max:100'],
            ]
        )) {
            return;
        }

        // IDs come from the browser: the station and the extra villages must belong to this ward.
        if ($this->newVillagePollingStationId
            && ! PollingStation::query()->whereKey((int) $this->newVillagePollingStationId)->where('ward_id', (int) $wardId)->exists()) {
            Notification::make()->title('That polling station is not in your ward.')->danger()->send();

            return;
        }

        $selectedStationName = $this->newVillagePollingStationId
            ? PollingStation::query()->whereKey((int) $this->newVillagePollingStationId)->value('name')
            : null;

        $pollingStationValue = $selectedStationName
            ?: (trim($this->newVillagePollingStation) !== '' ? trim($this->newVillagePollingStation) : null);

        DB::beginTransaction();
        try {
        $village = Village::query()->firstOrCreate(
            [
                'ward_id' => (int) $wardId,
                'name' => $villageName,
            ],
            [
                'slug' => Str::slug($villageName) . '-' . Str::lower(Str::random(4)),
                'polling_station' => $pollingStationValue,
                'sort_order' => 0,
            ]
        );

        if ($pollingStationValue && blank($village->polling_station)) {
            $village->update(['polling_station' => $pollingStationValue]);
        }

        $leaderName = trim($this->suggestedLeaderName);
        if ($leaderName !== '' && Schema::hasTable('village_leaders')) {
            // The same leader is not created twice by repeated submissions.
            $leader = VillageLeader::query()->firstOrCreate(
                [
                    'ward_id' => (int) $wardId,
                    'full_name' => $leaderName,
                    'phone' => trim($this->suggestedLeaderPhone) !== '' ? trim($this->suggestedLeaderPhone) : null,
                ],
                [
                    'role_title' => trim($this->suggestedLeaderRole) !== '' ? trim($this->suggestedLeaderRole) : 'Village Leader',
                    'suggested_by' => $userModel->getKey(),
                    'is_hq_confirmed' => false,
                ]
            );

            $wardVillageIds = Village::query()->where('ward_id', (int) $wardId)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $targetVillageIds = collect($this->suggestedLeaderVillageIds)
                ->map(fn ($id) => (int) $id)
                ->filter(fn (int $id): bool => in_array($id, $wardVillageIds, true))
                ->push((int) $village->getKey())
                ->unique()
                ->values()
                ->all();

            if (Schema::hasTable('village_village_leader')) {
                $syncData = [];
                foreach ($targetVillageIds as $vId) {
                    $syncData[$vId] = ['is_primary' => $vId === (int) $village->getKey()];
                }
                $leader->villages()->syncWithoutDetaching($syncData);
            }
        }

        DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $this->newVillageName = '';
        $this->newVillagePollingStation = '';
        $this->newVillagePollingStationId = null;
        $this->suggestedLeaderName = '';
        $this->suggestedLeaderPhone = '';
        $this->suggestedLeaderRole = 'Village Leader';
        $this->suggestedLeaderVillageIds = [];
        $this->villageTab = 'registered';

        Notification::make()
            ->title('Village saved & leader suggestion sent to HQ for confirmation.')
            ->success()
            ->send();
    }

    public function registerSocialGroupLeader(): void
    {
        $user = Filament::auth()->user();
        $userModel = $user instanceof User ? $user : null;

        if (! $userModel || ! CampaignRoleScope::isChiefWardCampaigner($userModel)) {
            Notification::make()
                ->title('Only the Chief Ward Campaigner can register social group leaders.')
                ->danger()
                ->send();

            return;
        }

        $summary = CampaignRoleScope::campaignerAreaSummary($userModel);
        $wardId = $summary['ward_id'] ?? null;

        if (! $wardId || ! Schema::hasTable('ward_social_group_leaders')) {
            return;
        }

        if (trim($this->groupName) === '' || trim($this->groupLeaderName) === '') {
            Notification::make()
                ->title('Please provide both the social group name and leader name.')
                ->warning()
                ->send();

            return;
        }

        if ($this->inputIsInvalid(
            [
                'category' => $this->groupCategory ?: 'other',
                'group' => trim($this->groupName),
                'leader' => trim($this->groupLeaderName),
                'phone' => trim($this->groupLeaderPhone),
                'role' => trim($this->groupLeaderRole),
                'members' => $this->groupMembersCount,
            ],
            [
                'category' => ['required', 'string', 'max:60'],
                'group' => ['required', 'string', 'max:150'],
                'leader' => ['required', 'string', 'max:150'],
                'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\\s.-]*$/'],
                'role' => ['nullable', 'string', 'max:80'],
                'members' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            ]
        )) {
            return;
        }

        if ($this->groupPollingStationId
            && ! PollingStation::query()->whereKey((int) $this->groupPollingStationId)->where('ward_id', (int) $wardId)->exists()) {
            Notification::make()->title('That polling station is not in your ward.')->danger()->send();

            return;
        }

        if (WardSocialGroupLeader::query()
            ->where('ward_id', (int) $wardId)
            ->where('group_name', trim($this->groupName))
            ->where('leader_name', trim($this->groupLeaderName))
            ->exists()) {
            Notification::make()->title('This group and leader are already recorded.')->warning()->send();

            return;
        }

        $stationName = $this->groupPollingStationId
            ? PollingStation::query()->whereKey((int) $this->groupPollingStationId)->value('name')
            : null;

        $payload = [
            'ward_id' => (int) $wardId,
            'group_category' => $this->groupCategory ?: 'other',
            'group_name' => trim($this->groupName),
            'leader_name' => trim($this->groupLeaderName),
            'leader_phone' => trim($this->groupLeaderPhone) !== '' ? trim($this->groupLeaderPhone) : null,
            'leader_role' => trim($this->groupLeaderRole) !== '' ? trim($this->groupLeaderRole) : 'Chairman',
            'registered_by' => $userModel->getKey(),
            'is_hq_confirmed' => false,
        ];

        if (Schema::hasColumn('ward_social_group_leaders', 'scope_level')) {
            $payload['scope_level'] = 'ward';
        }
        if (Schema::hasColumn('ward_social_group_leaders', 'constituency_id')) {
            $payload['constituency_id'] = CampaignRoleScope::resolvedConstituencyId($userModel);
        }
        if (Schema::hasColumn('ward_social_group_leaders', 'members_count')) {
            $payload['members_count'] = $this->groupMembersCount !== null ? max(0, (int) $this->groupMembersCount) : null;
        }
        if ($stationName && Schema::hasColumn('ward_social_group_leaders', 'notes')) {
            $payload['notes'] = "Associated Polling Station: {$stationName}";
        }

        WardSocialGroupLeader::query()->create($payload);

        $this->groupName = '';
        $this->groupLeaderName = '';
        $this->groupLeaderPhone = '';
        $this->groupLeaderRole = 'Chairman';
        $this->groupMembersCount = null;
        $this->groupPollingStationId = null;

        Notification::make()
            ->title('Social group leader registered.')
            ->success()
            ->send();
    }

    public function getTitle(): string
    {
        $user = Filament::auth()->user();
        $userModel = $user instanceof User ? $user : null;

        if (CampaignRoleScope::isElectionAgent($userModel)) {
            return 'Election Agent Dashboard';
        }

        if (CampaignRoleScope::isConstituencyChiefCampaigner($userModel)) {
            return 'Constituency Chief Campaigner Dashboard';
        }

        if (CampaignRoleScope::isCampaigner($userModel)) {
            return 'Campaigner Dashboard';
        }

        return 'Campaign Dashboard';
    }

    public function getRoleMode(): string
    {
        $user = Filament::auth()->user();
        $userModel = $user instanceof User ? $user : null;

        if (CampaignRoleScope::isElectionAgent($userModel)) {
            return 'agent';
        }

        if (CampaignRoleScope::isConstituencyChiefCampaigner($userModel)) {
            return 'constituency_chief';
        }

        if (CampaignRoleScope::isCampaigner($userModel)) {
            return 'campaigner';
        }

        return 'hq';
    }

    public function getAgentSummary(): array
    {
        $user = Filament::auth()->user();
        $userModel = $user instanceof User ? $user : null;
        $defaults = CampaignRoleScope::agentDefaults($userModel);

        return [
            'agent_name' => $userModel?->name ?? 'Election Agent',
            'agent_level' => $defaults['agent_level'] ?? 'polling_station',
            'tally_level' => $defaults['tally_level'] ?? 'polling_station',
            'polling_station_name' => $defaults['polling_station_name'] ?? 'Assigned Polling Station',
            'polling_station_code' => $defaults['polling_station_code'] ?? '—',
            'create_tally_url' => VoteTallyResource::getUrl('create'),
            'view_tallies_url' => VoteTallyResource::getUrl('index'),
        ];
    }

    public function getCampaignerLinks(): array
    {
        $user = Filament::auth()->user();
        $userModel = $user instanceof User ? $user : null;
        $summary = CampaignRoleScope::campaignerAreaSummary($userModel);
        $counts = $this->getUnsettledCounts(null, $summary['ward_id'] ?? null);

        return [
            'campaigner_name' => $userModel?->name ?? 'Campaigner',
            'cards' => [
                [
                    'title' => 'Citizen Views',
                    'description' => 'Record citizen views and issues in your assigned area.',
                    'url' => CitizenViewResource::getUrl('index'),
                    'create_url' => CitizenViewResource::getUrl('create'),
                    'entry_type' => 'data_entry',
                    'pending_count' => $counts['unsettled_citizen_views'],
                    'pending_label' => 'unsettled',
                ],
                [
                    'title' => 'Social Events',
                    'description' => 'Record and manage social events in your assigned area.',
                    'url' => SocialEventResource::getUrl('index'),
                    'create_url' => SocialEventResource::getUrl('create'),
                    'entry_type' => 'data_entry',
                    'pending_count' => $counts['unsettled_social_events'],
                    'pending_label' => 'unsettled',
                ],
                [
                    'title' => 'Villages',
                    'description' => 'View registered villages and add new villages or suggest leaders.',
                    'url' => '#ch-villages-panel',
                    'create_url' => null,
                    'entry_type' => 'data_entry',
                ],
                [
                    'title' => 'Social Groups',
                    'description' => 'Register BodaBoda, Women, Clan, or Church leaders in your ward.',
                    'url' => '#ch-social-groups-panel',
                    'create_url' => null,
                    'entry_type' => 'data_entry',
                ],
                [
                    'title' => 'Campaign Meetings',
                    'description' => 'View campaign meetings for your assigned area (read-only).',
                    'url' => CampaignMeetingResource::getUrl('index'),
                    'create_url' => null,
                    'entry_type' => 'read_only',
                ],
                [
                    'title' => 'Meeting Action Items',
                    'description' => 'View meeting action items for your assigned area (read-only).',
                    'url' => MeetingActionItemResource::getUrl('index'),
                    'create_url' => null,
                    'entry_type' => 'read_only',
                ],
                [
                    'title' => 'Polling Stations',
                    'description' => 'View polling stations in your ward with IEBC code and voters (read-only).',
                    'url' => '#ch-polling-stations-panel',
                    'create_url' => null,
                    'entry_type' => 'read_only',
                ],
            ],
        ];
    }

    public function getWidgets(): array
    {
        if ($this->getRoleMode() !== 'hq') {
            return [];
        }

        return parent::getWidgets();
    }

    public function getHeaderWidgets(): array
    {
        if ($this->getRoleMode() !== 'hq') {
            return [];
        }

        return parent::getHeaderWidgets();
    }

    public function getFooterWidgets(): array
    {
        if ($this->getRoleMode() !== 'hq') {
            return [];
        }

        return method_exists(parent::class, 'getFooterWidgets') ? parent::getFooterWidgets() : [];
    }

    public function getHqVillageLeaderData(): array
    {
        $actor = Filament::auth()->user();

        // Public Livewire methods can be called from the browser: check the role here.
        if (! $actor instanceof User || ! CampaignRoleScope::isHqOrAdmin($actor)) {
            return ['pending_leaders' => [], 'confirmed_leaders' => []];
        }

        if (! Schema::hasTable('village_leaders')) {
            return [
                'pending_leaders' => [],
                'confirmed_leaders' => [],
            ];
        }

        $withRelations = ['ward'];
        if (Schema::hasTable('village_village_leader') && Schema::hasTable('villages')) {
            $withRelations[] = 'villages';
        }

        $allLeaders = VillageLeader::query()
            ->with($withRelations)
            ->orderByDesc('created_at')
            ->get()
            ->map(function (object $leader): array {
                $villageNames = [];
                if (isset($leader->villages) && is_iterable($leader->villages)) {
                    foreach ($leader->villages as $v) {
                        if (! empty($v->name)) {
                            $villageNames[] = (string) $v->name;
                        }
                    }
                }

                return [
                    'id' => (int) ($leader->id ?? 0),
                    'full_name' => (string) ($leader->full_name ?? ''),
                    'phone' => $leader->phone ?? null,
                    'role_title' => (string) ($leader->role_title ?? 'Village Leader'),
                    'ward_name' => (string) ($leader->ward->name ?? '—'),
                    'village_names' => $villageNames,
                    'is_hq_confirmed' => (bool) ($leader->is_hq_confirmed ?? false),
                ];
            })
            ->all();

        return [
            'pending_leaders' => array_values(array_filter($allLeaders, fn (array $row): bool => ! $row['is_hq_confirmed'])),
            'confirmed_leaders' => array_values(array_filter($allLeaders, fn (array $row): bool => $row['is_hq_confirmed'])),
        ];
    }

    /**
     * Suggestions waiting for HQ: ward campaigners and social group leaders.
     */
    public function getHqPendingSuggestions(): array
    {
        $actor = Filament::auth()->user();
        $empty = ['campaigners' => [], 'groups' => []];

        if (! $actor instanceof User || ! CampaignRoleScope::isHqOrAdmin($actor)) {
            return $empty;
        }

        $campaigners = [];
        if (Schema::hasTable('suggested_ward_campaigners')) {
            $campaigners = \Illuminate\Support\Facades\DB::table('suggested_ward_campaigners')
                ->leftJoin('wards', 'wards.id', '=', 'suggested_ward_campaigners.ward_id')
                ->where('suggested_ward_campaigners.is_hq_confirmed', false)
                ->orderBy('suggested_ward_campaigners.id')
                ->limit(100)
                ->get(['suggested_ward_campaigners.id', 'suggested_ward_campaigners.candidate_name', 'suggested_ward_campaigners.phone', 'wards.name as ward_name'])
                ->map(fn ($r): array => (array) $r)
                ->all();
        }

        $groups = [];
        if (Schema::hasTable('ward_social_group_leaders')) {
            $groups = \App\Models\WardSocialGroupLeader::query()
                ->where('is_hq_confirmed', false)
                ->orderBy('id')
                ->limit(100)
                ->get()
                ->map(fn ($g): array => [
                    'id' => (int) $g->id,
                    'group_name' => (string) $g->group_name,
                    'leader_name' => (string) $g->leader_name,
                    'phone' => $g->leader_phone,
                ])
                ->all();
        }

        return ['campaigners' => $campaigners, 'groups' => $groups];
    }

    public function reviewSuggestion(string $type, int $id, string $decision): void
    {
        $actor = Filament::auth()->user();

        if (! $actor instanceof User || ! CampaignRoleScope::isHqOrAdmin($actor)) {
            Notification::make()->title('Only HQ / Campaign leadership can review suggestions.')->danger()->send();

            return;
        }

        if (! in_array($type, ['campaigner', 'group'], true) || ! in_array($decision, ['confirm', 'reject'], true)) {
            return;
        }

        if ($type === 'campaigner' && Schema::hasTable('suggested_ward_campaigners')) {
            $query = \Illuminate\Support\Facades\DB::table('suggested_ward_campaigners')->where('id', $id)->where('is_hq_confirmed', false);

            if ($decision === 'confirm') {
                $query->update(['is_hq_confirmed' => true, 'confirmed_by' => $actor->getKey(), 'confirmed_at' => now(), 'updated_at' => now()]);
            } else {
                $query->delete();
            }
        }

        if ($type === 'group' && Schema::hasTable('ward_social_group_leaders')) {
            $query = \App\Models\WardSocialGroupLeader::query()->whereKey($id)->where('is_hq_confirmed', false);

            if ($decision === 'confirm') {
                $query->update(['is_hq_confirmed' => true]);
            } else {
                $query->delete();
            }
        }

        Notification::make()
            ->title($decision === 'confirm' ? 'Suggestion confirmed.' : 'Suggestion rejected and removed.')
            ->success()
            ->send();
    }

    public function confirmVillageLeader(int $leaderId): void
    {
        $user = Filament::auth()->user();
        $userModel = $user instanceof User ? $user : null;

        if (! $userModel || ! CampaignRoleScope::isHqOrAdmin($userModel)) {
            Notification::make()
                ->title('Only HQ / Campaign leadership can confirm village leaders.')
                ->danger()
                ->send();

            return;
        }

        if (! Schema::hasTable('village_leaders')) {
            return;
        }

        $leader = VillageLeader::query()->find($leaderId);
        if (! $leader) {
            return;
        }

        $payload = [
            'is_hq_confirmed' => true,
        ];
        if (Schema::hasColumn('village_leaders', 'confirmed_by')) {
            $payload['confirmed_by'] = $userModel->getKey();
        }
        if (Schema::hasColumn('village_leaders', 'confirmed_at')) {
            $payload['confirmed_at'] = now();
        }

        $leader->update($payload);

        Notification::make()
            ->title("Confirmed {$leader->full_name} as HQ-verified village leader.")
            ->success()
            ->send();
    }
}
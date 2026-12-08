<?php

use App\Filament\Resources\CitizenViewResource;
use App\Filament\Resources\CitizenViewResource\Pages\CreateCitizenView;
use App\Filament\Resources\CitizenViewResource\Pages\ListCitizenViews;
use App\Filament\Resources\ElectionAgentAssignmentResource;
use App\Filament\Resources\ElectionAgentAssignmentResource\Pages\CreateElectionAgentAssignment;
use App\Models\CampaignSetting;
use App\Models\CitizenView;
use App\Models\Constituency;
use App\Models\County;
use App\Models\ElectionAgentAssignment;
use App\Models\User;
use App\Models\Village;
use App\Models\Ward;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

function setUiTestUser(?User $user): void
{
    $panel = Filament::getDefaultPanel();
    Filament::setCurrentPanel($panel);
    $guardName = $panel?->getAuthGuard() ?? config('auth.defaults.guard', 'web');

    Auth::shouldUse($guardName);
    $guard = Auth::guard($guardName);

    if ($user) {
        test()->actingAs($user, $guardName);
        $guard->setUser($user);
    } elseif ($guard instanceof StatefulGuard) {
        $guard->logout();
    }
}

it('enforces campaigner ownership on citizen views and computes active navigation badge counts', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $ward = Ward::create([
        'constituency_id' => $constituency->id,
        'name' => 'Kirimukuyu',
        'sort_order' => 1,
    ]);
    $village = Village::create([
        'ward_id' => $ward->id,
        'name' => 'Kiandu',
        'sort_order' => 1,
    ]);

    $hqUser = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $campaignerA = User::factory()->create([
        'role' => 'village_mobilizer',
        'ward_id' => $ward->id,
        'village_id' => $village->id,
        'is_active' => true,
    ]);
    $campaignerB = User::factory()->create([
        'role' => 'village_mobilizer',
        'ward_id' => $ward->id,
        'village_id' => $village->id,
        'is_active' => true,
    ]);
    $agentUser = User::factory()->create([
        'role' => 'village_mobilizer',
        'team_role' => 'agent',
        'ward_id' => $ward->id,
        'is_active' => true,
    ]);

    ElectionAgentAssignment::query()->create([
        'user_id' => $agentUser->id,
        'registered_by' => $hqUser->id,
        'agent_level' => 'polling_station',
        'county_id' => $county->id,
        'constituency_id' => $constituency->id,
        'ward_id' => $ward->id,
        'polling_station_name' => 'Kiandu Primary School',
        'status' => 'assigned',
    ]);

    $ownActiveView = CitizenView::query()->create([
        'ward_id' => $ward->id,
        'village_id' => $village->id,
        'message' => 'Broken water pipe in Kiandu',
        'captured_by' => $campaignerA->id,
        'status' => 'new',
    ]);

    $otherActiveView = CitizenView::query()->create([
        'ward_id' => $ward->id,
        'village_id' => $village->id,
        'message' => 'Road grading request in Kiandu',
        'captured_by' => $campaignerB->id,
        'status' => 'reviewed',
    ]);

    $archivedView = CitizenView::query()->create([
        'ward_id' => $ward->id,
        'village_id' => $village->id,
        'message' => 'Completed borehole repair',
        'captured_by' => $campaignerA->id,
        'status' => 'archived',
    ]);

    setUiTestUser($agentUser);
    expect(CitizenViewResource::canAccess())->toBeFalse()
        ->and(CitizenViewResource::shouldRegisterNavigation())->toBeFalse()
        ->and(CitizenViewResource::getNavigationBadge())->toBeNull();

    setUiTestUser($campaignerA);
    expect(CitizenViewResource::canAccess())->toBeTrue()
        ->and(CitizenViewResource::canCreate())->toBeTrue()
        ->and(CitizenViewResource::canEdit($ownActiveView))->toBeTrue()
        ->and(CitizenViewResource::canEdit($otherActiveView))->toBeFalse()
        ->and(CitizenViewResource::canDelete($ownActiveView))->toBeFalse()
        ->and(CitizenViewResource::getNavigationBadge())->toBe('2');

    Livewire::test(ListCitizenViews::class)
        ->assertCanSeeTableRecords([$ownActiveView, $otherActiveView])
        ->assertCanSeeTableRecords([$archivedView]);

    setUiTestUser($hqUser);
    expect(CitizenViewResource::canEdit($otherActiveView))->toBeTrue()
        ->and(CitizenViewResource::canDelete($ownActiveView))->toBeTrue()
        ->and(CitizenViewResource::getNavigationBadge())->toBe('2');
});

it('pre-fills campaigner territory defaults and resets village when ward changes on citizen view form', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $wardA = Ward::create([
        'constituency_id' => $constituency->id,
        'name' => 'Kirimukuyu',
        'sort_order' => 1,
    ]);
    $wardB = Ward::create([
        'constituency_id' => $constituency->id,
        'name' => 'Aguthi-Gaaki',
        'sort_order' => 2,
    ]);
    $villageA = Village::create([
        'ward_id' => $wardA->id,
        'name' => 'Kiandu',
        'sort_order' => 1,
    ]);

    $campaigner = User::factory()->create([
        'name' => 'Wanjiku Kamau',
        'role' => 'village_mobilizer',
        'ward_id' => $wardA->id,
        'village_id' => $villageA->id,
        'is_active' => true,
    ]);

    setUiTestUser($campaigner);

    Livewire::test(CreateCitizenView::class)
        ->assertSet('data.ward_id', $wardA->id)
        ->assertSet('data.village_id', $villageA->id)
        ->assertSet('data.citizen_name', null)
        ->assertSet('data.consent_given', false);

    $hqUser = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    setUiTestUser($hqUser);

    Livewire::test(CreateCitizenView::class)
        ->fillForm([
            'ward_id' => $wardA->id,
            'village_id' => $villageA->id,
        ])
        ->set('data.ward_id', $wardB->id)
        ->assertSet('data.village_id', null);
});

it('updates agent level fields and statutory form code reactively and clears downstream location on county change', function () {
    $countyA = County::create(['code' => '019', 'name' => 'Nyeri']);
    $countyB = County::create(['code' => '020', 'name' => 'Kirinyaga']);
    $constituencyA = Constituency::create(['county_id' => $countyA->id, 'name' => 'Tetu']);
    $wardA = Ward::create([
        'constituency_id' => $constituencyA->id,
        'name' => 'Kirimukuyu',
        'sort_order' => 1,
    ]);
    $villageA = Village::create([
        'ward_id' => $wardA->id,
        'name' => 'Kiandu',
        'sort_order' => 1,
    ]);

    CampaignSetting::query()->delete();
    CampaignSetting::create([
        'elective_seat' => 'governor',
        'county_id' => $countyA->id,
    ]);

    $hqUser = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    setUiTestUser($hqUser);

    expect(ElectionAgentAssignmentResource::canAccess())->toBeTrue();

    Livewire::test(CreateElectionAgentAssignment::class)
        ->assertSet('data.statutory_form_code', 'Form 37A')
        ->set('data.agent_level', 'constituency')
        ->assertSet('data.statutory_form_code', 'Form 37B')
        ->set('data.agent_level', 'county')
        ->assertSet('data.statutory_form_code', 'Form 37C')
        ->fillForm([
            'county_id' => $countyA->id,
            'constituency_id' => $constituencyA->id,
            'ward_id' => $wardA->id,
            'village_id' => $villageA->id,
        ])
        ->set('data.county_id', $countyB->id)
        ->assertSet('data.constituency_id', null)
        ->assertSet('data.ward_id', null)
        ->assertSet('data.village_id', null);
});
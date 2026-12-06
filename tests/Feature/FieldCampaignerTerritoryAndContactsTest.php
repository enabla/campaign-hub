<?php

use App\Models\CampaignerProfile;
use App\Models\CitizenView;
use App\Models\Constituency;
use App\Models\County;
use App\Models\User;
use App\Models\Village;
use App\Models\Ward;
use App\Support\CampaignRoleScope;
use App\Support\CampaignTeamAccess;
use Illuminate\Support\Facades\Schema;

it('evaluates submitter contact visibility across executive, user flag, profile flag, and restricted campaigner', function () {
    $hqUser = User::factory()->create([
        'role' => 'chief_campaigner',
        'is_active' => true,
    ]);

    $userFlaggedCampaigner = User::factory()->create([
        'role' => 'ward_coordinator',
        'can_view_issue_contacts' => true,
        'is_active' => true,
    ]);

    $profileFlaggedCampaigner = User::factory()->create([
        'role' => 'village_mobilizer',
        'can_view_issue_contacts' => false,
        'is_active' => true,
    ]);

    $restrictedCampaigner = User::factory()->create([
        'role' => 'village_mobilizer',
        'can_view_issue_contacts' => false,
        'is_active' => true,
    ]);

    if (class_exists(CampaignerProfile::class) && Schema::hasTable('campaigner_profiles')) {
        $county = County::create(['code' => '019', 'name' => 'Nyeri']);
        $constituency = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
        $ward = Ward::create([
            'constituency_id' => $constituency->id,
            'name' => 'Kirimukuyu',
            'sort_order' => 1,
        ]);

        CampaignerProfile::create([
            'user_id' => $profileFlaggedCampaigner->id,
            'territory_level' => 'ward',
            'county_id' => $county->id,
            'constituency_id' => $constituency->id,
            'ward_id' => $ward->id,
            'can_view_submitter_contacts' => true,
            'is_active' => true,
        ]);

        CampaignerProfile::create([
            'user_id' => $restrictedCampaigner->id,
            'territory_level' => 'ward',
            'county_id' => $county->id,
            'constituency_id' => $constituency->id,
            'ward_id' => $ward->id,
            'can_view_submitter_contacts' => false,
            'is_active' => true,
        ]);
    }

    expect(CampaignTeamAccess::canViewSubmitterContacts($hqUser))->toBeTrue()
        ->and(CampaignTeamAccess::canViewSubmitterContacts($userFlaggedCampaigner))->toBeTrue()
        ->and(CampaignTeamAccess::canViewSubmitterContacts($restrictedCampaigner))->toBeFalse();

    if (class_exists(CampaignerProfile::class) && Schema::hasTable('campaigner_profiles')) {
        expect(CampaignTeamAccess::canViewSubmitterContacts($profileFlaggedCampaigner))->toBeTrue();
    }
});

it('scopes field campaigner queries across constituency wards and isolates other constituencies', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituencyA = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $constituencyB = Constituency::create(['county_id' => $county->id, 'name' => 'Mathira']);

    $wardA = Ward::create([
        'constituency_id' => $constituencyA->id,
        'name' => 'Kirimukuyu',
        'sort_order' => 1,
    ]);
    $wardB = Ward::create([
        'constituency_id' => $constituencyA->id,
        'name' => 'Aguthi-Gaaki',
        'sort_order' => 2,
    ]);
    $wardC = Ward::create([
        'constituency_id' => $constituencyB->id,
        'name' => 'Konyu',
        'sort_order' => 1,
    ]);

    $villageA1 = Village::create([
        'ward_id' => $wardA->id,
        'name' => 'Kiandu',
        'sort_order' => 1,
    ]);
    $villageB1 = Village::create([
        'ward_id' => $wardB->id,
        'name' => 'Gichira',
        'sort_order' => 1,
    ]);
    $villageC1 = Village::create([
        'ward_id' => $wardC->id,
        'name' => 'Karindundu',
        'sort_order' => 1,
    ]);

    $hqUser = User::factory()->create([
        'role' => 'chief_campaigner',
        'is_active' => true,
    ]);

    $constituencyCampaigner = User::factory()->create([
        'role' => 'regional_coordinator',
        'constituency_id' => $constituencyA->id,
        'is_active' => true,
    ]);

    $villageCampaigner = User::factory()->create([
        'role' => 'village_mobilizer',
        'ward_id' => $wardA->id,
        'village_id' => $villageA1->id,
        'is_active' => true,
    ]);

    $viewA1 = CitizenView::query()->create([
        'ward_id' => $wardA->id,
        'village_id' => $villageA1->id,
        'message' => 'Road repair needed in Kiandu',
        'citizen_name' => 'Kamau Njoroge',
        'phone' => '0712000001',
        'captured_by' => $villageCampaigner->id,
        'status' => 'new',
    ]);

    $viewB1 = CitizenView::query()->create([
        'ward_id' => $wardB->id,
        'village_id' => $villageB1->id,
        'message' => 'Market shade update in Gichira',
        'citizen_name' => 'Wambui Mwangi',
        'phone' => '0712000002',
        'captured_by' => $hqUser->id,
        'status' => 'new',
    ]);

    $viewC1 = CitizenView::query()->create([
        'ward_id' => $wardC->id,
        'village_id' => $villageC1->id,
        'message' => 'Water borehole request in Karindundu',
        'citizen_name' => 'Otieno Peter',
        'phone' => '0712000003',
        'captured_by' => $hqUser->id,
        'status' => 'new',
    ]);

    $constituencyIds = CampaignRoleScope::scopeFieldQueryToCampaigner(CitizenView::query(), $constituencyCampaigner)
        ->pluck('id')
        ->all();

    $villageIds = CampaignRoleScope::scopeFieldQueryToCampaigner(CitizenView::query(), $villageCampaigner)
        ->pluck('id')
        ->all();

    expect($constituencyIds)->toContain($viewA1->id, $viewB1->id)
        ->and($constituencyIds)->not->toContain($viewC1->id)
        ->and($villageIds)->toContain($viewA1->id)
        ->and($villageIds)->not->toContain($viewB1->id, $viewC1->id);
});
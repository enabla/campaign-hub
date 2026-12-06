<?php

use App\Filament\Resources\CampaignerProfileResource;
use App\Filament\Resources\ElectionAgentAssignmentResource;
use App\Models\CampaignerProfile;
use App\Models\Constituency;
use App\Models\County;
use App\Models\ElectionAgentAssignment;
use App\Models\User;
use App\Models\Village;
use App\Models\Ward;
use App\Support\CampaignRoleScope;

it('distinguishes dedicated election agents from field campaigners in role detection and branding', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $ward = Ward::create([
        'constituency_id' => $constituency->id,
        'name' => 'Aguthi-Gaaki',
        'sort_order' => 1,
    ]);

    // Dedicated election agent (non-campaigner role, no CampaignerProfile)
    $dedicatedAgent = User::factory()->create([
        'role' => 'village_mobilizer',
        'team_role' => 'agent',
        'is_active' => true,
    ]);

    ElectionAgentAssignment::create([
        'user_id' => $dedicatedAgent->id,
        'agent_level' => 'polling_station',
        'county_id' => $county->id,
        'constituency_id' => $constituency->id,
        'ward_id' => $ward->id,
        'polling_station_name' => 'Gichira Primary School',
        'polling_station_code' => '019112001',
        'status' => 'assigned',
    ]);

    // Field campaigner (no ElectionAgentAssignment)
    $campaigner = User::factory()->create([
        'role' => 'ward_coordinator',
        'ward_id' => $ward->id,
        'is_active' => true,
    ]);

    expect(CampaignRoleScope::isElectionAgent($dedicatedAgent))->toBeTrue()
        ->and(CampaignRoleScope::isCampaigner($dedicatedAgent))->toBeFalse()
        ->and(CampaignRoleScope::brandLabel($dedicatedAgent))->toBe('Agent Desk · Gichira Primary School')
        ->and(CampaignRoleScope::isCampaigner($campaigner))->toBeTrue()
        ->and(CampaignRoleScope::isElectionAgent($campaigner))->toBeFalse()
        ->and(CampaignRoleScope::brandLabel($campaigner))->toBe('Aguthi-Gaaki Ward');
});

it('gates team registration resources to authorized HQ roles and pre-fills agent assignment URLs', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $ward = Ward::create([
        'constituency_id' => $constituency->id,
        'name' => 'Wamagana',
        'sort_order' => 2,
    ]);
    $village = Village::create([
        'ward_id' => $ward->id,
        'name' => 'Ihwa',
        'sort_order' => 1,
    ]);

    $hqUser = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $fieldUser = User::factory()->create(['role' => 'ward_coordinator', 'ward_id' => $ward->id, 'is_active' => true]);

    $this->actingAs($hqUser);
    expect(CampaignerProfileResource::canAccess())->toBeTrue()
        ->and(ElectionAgentAssignmentResource::canAccess())->toBeTrue();

    $this->actingAs($fieldUser);
    expect(CampaignerProfileResource::canAccess())->toBeFalse()
        ->and(ElectionAgentAssignmentResource::canAccess())->toBeFalse();

    $profile = CampaignerProfile::create([
        'user_id' => $fieldUser->id,
        'territory_level' => 'polling_station',
        'county_id' => $county->id,
        'constituency_id' => $constituency->id,
        'ward_id' => $ward->id,
        'village_id' => $village->id,
        'polling_station_name' => 'Ihwa Coffee Factory',
        'polling_station_code' => '019112008',
        'is_active' => true,
    ]);

    $createUrl = ElectionAgentAssignmentResource::getUrl('create', [
        'user_id' => $profile->user_id,
        'county_id' => $profile->county_id,
        'constituency_id' => $profile->constituency_id,
        'ward_id' => $profile->ward_id,
        'village_id' => $profile->village_id,
        'polling_station_name' => $profile->polling_station_name,
        'polling_station_code' => $profile->polling_station_code,
    ]);

    expect($createUrl)
        ->toContain('user_id=' . $fieldUser->id)
        ->toContain('polling_station_code=019112008');
});
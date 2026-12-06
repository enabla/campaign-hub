<?php

use App\Models\Constituency;
use App\Models\County;
use App\Models\ElectionAgentAssignment;
use App\Models\SpeechBrief;
use App\Models\User;
use App\Models\Village;
use App\Models\VoteTally;
use App\Models\Ward;
use App\Support\CampaignRoleScope;

it('scopes field queries to a campaigner territory and leaves hq unfiltered', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency1 = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $constituency2 = Constituency::create(['county_id' => $county->id, 'name' => 'Othaya']);

    $ward1 = Ward::create([
        'constituency_id' => $constituency1->id,
        'name' => 'Ward One',
        'sort_order' => 1,
    ]);

    $ward2 = Ward::create([
        'constituency_id' => $constituency2->id,
        'name' => 'Ward Two',
        'sort_order' => 2,
    ]);

    $village1 = Village::create([
        'ward_id' => $ward1->id,
        'name' => 'Village One',
        'sort_order' => 1,
    ]);

    $author = User::factory()->create(['role' => 'pa', 'is_active' => true]);
    $hqUser = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);

    $wardCoordinator = User::factory()->create([
        'role' => 'ward_coordinator',
        'ward_id' => $ward1->id,
        'is_active' => true,
    ]);

    $briefInConstituency1 = SpeechBrief::create([
        'ward_id' => $ward1->id,
        'village_id' => $village1->id,
        'generated_speech' => 'Brief for constituency 1 ward 1.',
        'created_by' => $author->id,
    ]);

    $briefInConstituency2 = SpeechBrief::create([
        'ward_id' => $ward2->id,
        'village_id' => null,
        'generated_speech' => 'Brief for constituency 2 ward 2.',
        'created_by' => $author->id,
    ]);

    $hqIds = CampaignRoleScope::scopeFieldQueryToCampaigner(SpeechBrief::query(), $hqUser)->pluck('id');
    expect($hqIds)->toContain($briefInConstituency1->id, $briefInConstituency2->id);

    $coordinatorIds = CampaignRoleScope::scopeFieldQueryToCampaigner(SpeechBrief::query(), $wardCoordinator)->pluck('id');
    expect($coordinatorIds)
        ->toContain($briefInConstituency1->id)
        ->not->toContain($briefInConstituency2->id);
});

it('scopes vote tally queries to an agent polling station and leaves hq unfiltered', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $ward = Ward::create([
        'constituency_id' => $constituency->id,
        'name' => 'Ward One',
        'sort_order' => 1,
    ]);

    $hqUser = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);

    $agent = User::factory()->create([
        'role' => 'village_mobilizer',
        'ward_id' => $ward->id,
        'is_active' => true,
    ]);

    ElectionAgentAssignment::create([
        'user_id' => $agent->id,
        'agent_level' => 'polling_station',
        'county_id' => $county->id,
        'constituency_id' => $constituency->id,
        'ward_id' => $ward->id,
        'polling_station_name' => 'Station Alpha',
        'polling_station_code' => 'ST-001',
        'status' => 'active',
    ]);

    $stationAlphaTally = VoteTally::create([
        'tally_level' => 'polling_station',
        'county_id' => $county->id,
        'constituency_id' => $constituency->id,
        'ward_id' => $ward->id,
        'polling_station_name' => 'Station Alpha',
        'polling_station_code' => 'ST-001',
        'candidate_name' => 'Jane Doe',
        'votes_count' => 210,
        'total_valid_votes' => 400,
    ]);

    $stationBetaTally = VoteTally::create([
        'tally_level' => 'polling_station',
        'county_id' => $county->id,
        'constituency_id' => $constituency->id,
        'ward_id' => $ward->id,
        'polling_station_name' => 'Station Beta',
        'polling_station_code' => 'ST-002',
        'candidate_name' => 'Jane Doe',
        'votes_count' => 150,
        'total_valid_votes' => 350,
    ]);

    expect(CampaignRoleScope::isElectionAgent($agent))->toBeTrue();

    $hqTallyIds = CampaignRoleScope::scopeTallyQueryToAgent(VoteTally::query(), $hqUser)->pluck('id');
    expect($hqTallyIds)->toContain($stationAlphaTally->id, $stationBetaTally->id);

    $agentTallyIds = CampaignRoleScope::scopeTallyQueryToAgent(VoteTally::query(), $agent)->pluck('id');
    expect($agentTallyIds)
        ->toContain($stationAlphaTally->id)
        ->not->toContain($stationBetaTally->id);
});
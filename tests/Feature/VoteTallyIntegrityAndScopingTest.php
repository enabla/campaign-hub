<?php

use App\Filament\Resources\VoteTallyResource;
use App\Models\Constituency;
use App\Models\County;
use App\Models\ElectionAgentAssignment;
use App\Models\User;
use App\Models\VoteTally;
use App\Models\Ward;
use App\Support\CampaignRoleScope;
use Illuminate\Support\Facades\Schema;

it('computes valid and total votes accurately from aspirant, competitor, and spoilt counts', function () {
    $tally = new VoteTally([
        'votes_count' => 420,
        'spoilt_votes' => 15,
        'other_aspirants' => [
            ['aspirant_name' => 'Candidate B', 'party' => 'Party B', 'votes' => 310],
            ['aspirant_name' => 'Candidate C', 'party' => 'Independent', 'votes' => -20],
        ],
    ]);

    expect(VoteTally::sumOtherAspirantsVotes($tally->other_aspirants))->toBe(310)
        ->and($tally->computeTotalsFromAttributes())->toBe([
            'total_valid_votes' => 730,
            'total_votes_cast' => 745,
        ]);
});

it('scopes vote tally queries for an election agent and leaves hq unfiltered', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $ward = Ward::create([
        'constituency_id' => $constituency->id,
        'name' => 'Aguthi-Gaaki',
        'sort_order' => 1,
    ]);

    $hqUser = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $agent = User::factory()->create([
        'role' => 'village_mobilizer',
        'team_role' => 'agent',
        'ward_id' => $ward->id,
        'polling_station_name' => 'Gichira Primary School',
        'is_active' => true,
    ]);

    ElectionAgentAssignment::create([
        'user_id' => $agent->id,
        'agent_level' => 'polling_station',
        'county_id' => $county->id,
        'constituency_id' => $constituency->id,
        'ward_id' => $ward->id,
        'polling_station_name' => 'Gichira Primary School',
        'status' => 'assigned',
    ]);

    $matchingAttributes = [
        'ward_id' => $ward->id,
        'polling_station_name' => 'Gichira Primary School',
        'candidate_name' => 'Test Aspirant',
        'votes_count' => 250,
        'spoilt_votes' => 5,
        'total_valid_votes' => 250,
        'total_votes_cast' => 255,
        'recorded_by' => $agent->id,
    ];
    if (Schema::hasColumn('vote_tallies', 'constituency_id')) {
        $matchingAttributes['constituency_id'] = $constituency->id;
    }
    if (Schema::hasColumn('vote_tallies', 'county_id')) {
        $matchingAttributes['county_id'] = $county->id;
    }

    $otherAttributes = [
        'ward_id' => $ward->id,
        'polling_station_name' => 'Other Primary School',
        'candidate_name' => 'Test Aspirant',
        'votes_count' => 180,
        'spoilt_votes' => 3,
        'total_valid_votes' => 180,
        'total_votes_cast' => 183,
        'recorded_by' => $hqUser->id,
    ];
    if (Schema::hasColumn('vote_tallies', 'constituency_id')) {
        $otherAttributes['constituency_id'] = $constituency->id;
    }
    if (Schema::hasColumn('vote_tallies', 'county_id')) {
        $otherAttributes['county_id'] = $county->id;
    }

    $matchingTally = VoteTally::query()->create($matchingAttributes);
    $otherTally = VoteTally::query()->create($otherAttributes);

    $hqIds = CampaignRoleScope::scopeTallyQueryToAgent(VoteTally::query(), $hqUser)->pluck('id')->all();
    $agentIds = CampaignRoleScope::scopeTallyQueryToAgent(VoteTally::query(), $agent)->pluck('id')->all();

    expect($hqIds)->toContain($matchingTally->id, $otherTally->id)
        ->and($agentIds)->toContain($matchingTally->id)
        ->and($agentIds)->not->toContain($otherTally->id);
});

it('enforces edit rules and builds accurate verification and unverification payloads', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $ward = Ward::create([
        'constituency_id' => $constituency->id,
        'name' => 'Aguthi-Gaaki',
        'sort_order' => 1,
    ]);

    $hqUser = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $agent = User::factory()->create(['role' => 'village_mobilizer', 'team_role' => 'agent', 'is_active' => true]);
    $otherAgent = User::factory()->create(['role' => 'village_mobilizer', 'team_role' => 'agent', 'is_active' => true]);

    ElectionAgentAssignment::create([
        'user_id' => $agent->id,
        'agent_level' => 'polling_station',
        'county_id' => $county->id,
        'constituency_id' => $constituency->id,
        'ward_id' => $ward->id,
        'polling_station_name' => 'Gichira Primary School',
        'status' => 'assigned',
    ]);

    ElectionAgentAssignment::create([
        'user_id' => $otherAgent->id,
        'agent_level' => 'polling_station',
        'county_id' => $county->id,
        'constituency_id' => $constituency->id,
        'ward_id' => $ward->id,
        'polling_station_name' => 'Other Primary School',
        'status' => 'assigned',
    ]);

    $tally = new VoteTally([
        'polling_station_name' => 'Gichira Primary School',
        'candidate_name' => 'Test Aspirant',
        'votes_count' => 200,
    ]);
    if (Schema::hasColumn('vote_tallies', 'recorded_by')) {
        $tally->setAttribute('recorded_by', $agent->id);
    }
    if (Schema::hasColumn('vote_tallies', 'is_verified')) {
        $tally->setAttribute('is_verified', false);
    }

    $this->actingAs($agent);
    expect(VoteTallyResource::canEdit($tally))->toBeTrue();

    $this->actingAs($otherAgent);
    if (Schema::hasColumn('vote_tallies', 'recorded_by')) {
        expect(VoteTallyResource::canEdit($tally))->toBeFalse();
    }

    $this->actingAs($hqUser);
    expect(VoteTallyResource::canEdit($tally))->toBeTrue();

    if (Schema::hasColumn('vote_tallies', 'is_verified')) {
        $tally->setAttribute('is_verified', true);
        $this->actingAs($agent);
        expect(VoteTallyResource::canEdit($tally))->toBeFalse();
    }

    $verifiedPayload = VoteTallyResource::verificationPayload(true, $hqUser);
    if (Schema::hasColumn('vote_tallies', 'is_verified')) {
        expect($verifiedPayload['is_verified'])->toBeTrue();
    }
    if (Schema::hasColumn('vote_tallies', 'verified_by')) {
        expect($verifiedPayload['verified_by'])->toBe($hqUser->id);
    }
    if (Schema::hasColumn('vote_tallies', 'verified_at')) {
        expect($verifiedPayload['verified_at'])->not->toBeNull();
    }

    $unverifiedPayload = VoteTallyResource::verificationPayload(false, $hqUser);
    if (Schema::hasColumn('vote_tallies', 'is_verified')) {
        expect($unverifiedPayload['is_verified'])->toBeFalse();
    }
    if (Schema::hasColumn('vote_tallies', 'verified_by')) {
        expect($unverifiedPayload['verified_by'])->toBeNull();
    }
    if (Schema::hasColumn('vote_tallies', 'verified_at')) {
        expect($unverifiedPayload['verified_at'])->toBeNull();
    }
});
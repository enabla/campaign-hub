<?php

use App\Models\CampaignerProfile;
use App\Models\CampaignSetting;
use App\Models\Constituency;
use App\Models\County;
use App\Models\PollingStation;
use App\Models\User;
use App\Models\Ward;
use App\Filament\Pages\HqVoteTallyBreakdownPage;
use App\Models\VoteTally;

it('creates default campaign settings with candidate_name attribute on public home', function () {
    $this->get('/')
        ->assertOk();

    $this->assertDatabaseHas('campaign_settings', [
        'elective_seat' => 'governor',
        'candidate_name' => '',
    ]);
});

it('persists chief_campaigner_id and registered_voters across constituency, ward, and polling station', function () {
    $chiefUser = User::factory()->create([
        'role' => 'regional_coordinator',
        'is_active' => true,
    ]);

    $chiefProfile = CampaignerProfile::create([
        'user_id' => $chiefUser->id,
        'territory_level' => 'constituency',
        'is_active' => true,
    ]);

    $county = County::create([
        'code' => '019',
        'name' => 'Nyeri',
    ]);

    $constituency = Constituency::create([
        'county_id' => $county->id,
        'name' => 'Tetu',
        'registered_voters' => 65000,
        'chief_campaigner_id' => $chiefProfile->id,
    ]);

    $ward = Ward::create([
        'constituency_id' => $constituency->id,
        'name' => 'Aguthi-Gaaki',
        'registered_voters' => 18000,
        'chief_campaigner_id' => $chiefProfile->id,
        'sort_order' => 1,
    ]);

    $station = PollingStation::create([
        'ward_id' => $ward->id,
        'name' => 'Gathugu Primary School',
        'iebc_code' => '019112001',
        'registered_voters' => 1200,
        'chief_campaigner_id' => $chiefProfile->id,
    ]);

    expect($constituency->chiefCampaigner->is($chiefProfile))->toBeTrue()
        ->and($constituency->registered_voters)->toBe(65000)
        ->and($ward->chiefCampaigner->is($chiefProfile))->toBeTrue()
        ->and($ward->registered_voters)->toBe(18000)
        ->and($ward->slug)->toBe('aguthi-gaaki')
        ->and($station->chiefCampaigner->is($chiefProfile))->toBeTrue()
        ->and($station->registered_voters)->toBe(1200);
});

it('isolates chief_campaigner_id assignments and scopes users by ward territory', function () {
    $userA = User::factory()->create(['is_active' => true]);
    $userB = User::factory()->create(['is_active' => true]);

    $chiefA = CampaignerProfile::create([
        'user_id' => $userA->id,
        'territory_level' => 'ward',
        'is_active' => true,
    ]);

    $chiefB = CampaignerProfile::create([
        'user_id' => $userB->id,
        'territory_level' => 'ward',
        'is_active' => true,
    ]);

    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);

    $wardA = Ward::create([
        'constituency_id' => $constituency->id,
        'name' => 'Ward Alpha',
        'chief_campaigner_id' => $chiefA->id,
    ]);

    $wardB = Ward::create([
        'constituency_id' => $constituency->id,
        'name' => 'Ward Beta',
        'chief_campaigner_id' => $chiefB->id,
    ]);

    $stationA = PollingStation::create([
        'ward_id' => $wardA->id,
        'name' => 'Station A',
        'chief_campaigner_id' => $chiefA->id,
    ]);

    $stationB = PollingStation::create([
        'ward_id' => $wardB->id,
        'name' => 'Station B',
        'chief_campaigner_id' => $chiefB->id,
    ]);

    expect(Ward::where('chief_campaigner_id', $chiefA->id)->pluck('id'))
        ->toContain($wardA->id)
        ->not->toContain($wardB->id);

    expect(PollingStation::where('chief_campaigner_id', $chiefA->id)->pluck('id'))
        ->toContain($stationA->id)
        ->not->toContain($stationB->id);

    $coordinatorA = User::factory()->create([
        'role' => 'ward_coordinator',
        'ward_id' => $wardA->id,
        'is_active' => true,
    ]);

    $mobilizerA = User::factory()->create([
        'role' => 'village_mobilizer',
        'ward_id' => $wardA->id,
        'is_active' => true,
    ]);

    $mobilizerB = User::factory()->create([
        'role' => 'village_mobilizer',
        'ward_id' => $wardB->id,
        'is_active' => true,
    ]);

    $scopedUserIds = User::query()->forTerritory($coordinatorA)->pluck('id');

    expect($scopedUserIds)
        ->toContain($mobilizerA->id)
        ->not->toContain($mobilizerB->id);
});

it('hides constituency breakdown rows for non-county seats and shows them for county seats', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create([
        'county_id' => $county->id,
        'name' => 'Tetu',
    ]);

    VoteTally::create([
        'tally_level' => 'polling_station',
        'constituency_id' => $constituency->id,
        'polling_station_name' => 'Gathugu Primary',
        'polling_station_code' => '019112001',
        'candidate_name' => 'Jane Doe',
        'votes_count' => 450,
    ]);

    VoteTally::create([
        'tally_level' => 'constituency',
        'constituency_id' => $constituency->id,
        'polling_station_name' => 'Tetu Constituency Tally',
        'polling_station_code' => '019112',
        'candidate_name' => 'Jane Doe',
        'votes_count' => 12500,
    ]);

    // Non-county seat (e.g., MP): constituency rows should be empty
    CampaignSetting::current()->update([
        'elective_seat' => 'mp',
        'seat_title_en' => 'Member of Parliament (M.P.)',
        'seat_title_sw' => 'Mbunge',
    ]);

    expect(HqVoteTallyBreakdownPage::isCountyLevelSeatStatic())->toBeFalse()
        ->and(HqVoteTallyBreakdownPage::stationRowsStatic())->toHaveCount(1)
        ->and(HqVoteTallyBreakdownPage::constituencyRowsStatic())->toBe([]);

    // County seat (e.g., Governor): constituency rows should be returned
    CampaignSetting::current()->update([
        'elective_seat' => 'governor',
        'seat_title_en' => 'Governor',
        'seat_title_sw' => 'Gavana',
    ]);

    $constituencyRows = HqVoteTallyBreakdownPage::constituencyRowsStatic();

    expect(HqVoteTallyBreakdownPage::isCountyLevelSeatStatic())->toBeTrue()
        ->and($constituencyRows)->toHaveCount(1)
        ->and($constituencyRows[0]['constituency'])->toBe('Tetu')
        ->and($constituencyRows[0]['our_aspirant_votes'])->toBe(12500);
});

it('formats vote tally rows with constituency name and valid vote totals', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create([
        'county_id' => $county->id,
        'name' => 'Othaya',
    ]);

    VoteTally::create([
        'tally_level' => 'polling_station',
        'constituency_id' => $constituency->id,
        'polling_station_name' => 'Othaya Approved School',
        'polling_station_code' => '019113004',
        'candidate_name' => 'John Kamau',
        'votes_count' => 320,
        'other_aspirants' => [
            ['name' => 'Opponent One', 'votes' => 180],
        ],
        'total_valid_votes' => 500,
        'form_photo_path' => 'tally-forms/station-004.jpg',
    ]);

    $rows = HqVoteTallyBreakdownPage::stationRowsStatic();

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['station_name'])->toBe('Othaya Approved School')
        ->and($rows[0]['constituency'])->toBe('Othaya')
        ->and($rows[0]['our_aspirant_votes'])->toBe(320)
        ->and($rows[0]['total_valid_votes'])->toBe(500)
        ->and($rows[0]['form_file_name'])->toBe('station-004.jpg')
        ->and($rows[0]['form_file_url'])->toContain('/storage/tally-forms/station-004.jpg');
});
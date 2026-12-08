<?php

use App\Filament\Resources\VoteTallyResource\Pages\EditVoteTally;
use App\Models\CampaignSetting;
use App\Models\CompetitorAspirant;
use App\Models\SocialEvent;
use App\Models\User;
use App\Models\VoteTally;
use App\Models\Ward;
use App\Support\PreparesTallyData;
use Filament\Facades\Filament;
use Livewire\Livewire;

it('9h: the edit form shows saved rivals that are not in HQ\'s competitor list', function () {
    CampaignSetting::query()->delete();
    CampaignSetting::create(['elective_seat' => 'governor', 'candidate_name' => 'Our Candidate']);
    CompetitorAspirant::create(['name' => 'Listed Rival', 'party_or_independent' => 'ODM', 'elective_seat' => 'governor', 'is_active' => true]);
    $ward = Ward::create(['name' => 'E1', 'sort_order' => 1]);
    $t = VoteTally::forceCreate([
        'ward_id' => $ward->id, 'polling_station_name' => 'ACK Kiuu', 'polling_station_code' => '001', 'candidate_name' => 'Our Candidate',
        'is_our_candidate' => true, 'votes_count' => 10, 'tally_level' => 'polling_station',
        'other_aspirants' => [
            ['aspirant_name' => 'listed rival', 'party' => 'Other label', 'votes' => 25],
            ['aspirant_name' => 'Unlisted Rival', 'party' => 'XYZ', 'votes' => 1265],
        ],
    ]);

    $hq = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $this->actingAs($hq);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    $data = Livewire::test(EditVoteTally::class, ['record' => $t->getKey()])->assertSuccessful()->get('data');

    expect($data['competitor_votes_map']['c_0'])->toBe(25)
        ->and(collect($data['unlisted_aspirants'])->pluck('aspirant_name')->values()->all())->toBe(['Unlisted Rival'])
        ->and(collect($data['unlisted_aspirants'])->pluck('votes')->values()->all())->toBe([1265]);
});

it('9h: saving keeps listed and unlisted rivals together and totals them', function () {
    CampaignSetting::query()->delete();
    CampaignSetting::create(['elective_seat' => 'governor', 'candidate_name' => 'Our Candidate']);
    CompetitorAspirant::create(['name' => 'Listed Rival', 'party_or_independent' => 'ODM', 'elective_seat' => 'governor', 'is_active' => true]);
    $hq = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $this->actingAs($hq);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    $harness = new class {
        use PreparesTallyData;

        public function run(array $data): array
        {
            return $this->applyServerRules($data);
        }
    };

    $out = $harness->run([
        'votes_count' => 10, 'spoilt_votes' => 2,
        'competitor_votes_map' => ['c_0' => 25],
        'unlisted_aspirants' => [['aspirant_name' => 'Unlisted Rival', 'party' => 'XYZ', 'votes' => 100]],
    ]);

    expect(collect($out['other_aspirants'])->pluck('votes')->all())->toBe([25, 100])
        ->and($out['total_valid_votes'])->toBe(135)
        ->and($out['total_votes_cast'])->toBe(137)
        ->and(array_key_exists('unlisted_aspirants', $out))->toBeFalse();
});

it('9h: the urgent envelope on the public site is for HQ only and links to the events', function () {
    $ward = Ward::create(['name' => 'U1', 'sort_order' => 1]);
    SocialEvent::forceCreate([
        'ward_id' => $ward->id, 'event_type' => 'burial', 'title' => 'Burial of Mzee Test', 'event_date' => now()->addDay(),
        'urgency' => 'critical', 'expected_attendance' => 'high', 'candidate_action' => 'attend',
    ]);

    $this->get('/')->assertOk()->assertDontSee('Urgent social events');

    $campaigner = User::factory()->create(['role' => 'village_mobilizer', 'is_active' => true]);
    $this->actingAs($campaigner)->get('/')->assertOk()->assertDontSee('Burial of Mzee Test');

    $hq = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $this->actingAs($hq)->get('/')->assertOk()
        ->assertSee('Burial of Mzee Test')
        ->assertSee('tableFilters', false);
});

<?php

use App\Filament\Resources\ElectionAgentAssignmentResource\Pages\CreateElectionAgentAssignment;
use App\Filament\Resources\VoteTallyResource;
use App\Models\CampaignSetting;
use App\Models\Constituency;
use App\Models\County;
use App\Models\ElectionAgentAssignment;
use App\Models\User;
use App\Models\Ward;
use Filament\Facades\Filament;
use Livewire\Livewire;

it('V12: every seat uses the official IEBC form series', function () {
    $expected = [
        'president' => ['34', 'Form 34A', 'Form 34B', 'Form 34C'],
        'mp' => ['35', 'Form 35A', 'Form 35B', 'Form 35B'],
        'mca' => ['36', 'Form 36A', 'Form 36B', 'Form 36B'],
        'governor' => ['37', 'Form 37A', 'Form 37B', 'Form 37C'],
        'senator' => ['38', 'Form 38A', 'Form 38B', 'Form 38C'],
        'women_rep' => ['39', 'Form 39A', 'Form 39B', 'Form 39C'],
    ];

    foreach ($expected as $seat => [$prefix, $a, $b, $c]) {
        expect(VoteTallyResource::formPrefixForSeat($seat))->toBe($prefix)
            ->and(VoteTallyResource::formCodeForSeatAndLevel($seat, 'polling_station'))->toBe($a)
            ->and(VoteTallyResource::formCodeForSeatAndLevel($seat, 'constituency'))->toBe($b)
            ->and(VoteTallyResource::formCodeForSeatAndLevel($seat, 'county'))->toBe($c);
    }
});

it('V10: picking an existing user pre-fills the area from their last assignment and stays editable', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $oldWard = Ward::create(['constituency_id' => $constituency->id, 'name' => 'Old Ward', 'sort_order' => 1]);
    $newWard = Ward::create(['constituency_id' => $constituency->id, 'name' => 'New Ward', 'sort_order' => 2]);

    CampaignSetting::query()->delete();
    CampaignSetting::create(['elective_seat' => 'mp', 'county_id' => $county->id, 'constituency_id' => $constituency->id]);

    $registrar = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $agent = User::factory()->create(['role' => 'village_mobilizer', 'ward_id' => $oldWard->id, 'is_active' => true]);

    ElectionAgentAssignment::create([
        'user_id' => $agent->id,
        'agent_level' => 'polling_station',
        'status' => 'assigned',
        'county_id' => $county->id,
        'constituency_id' => $constituency->id,
        'ward_id' => $oldWard->id,
        'polling_station_name' => 'Old School',
        'polling_station_code' => '019112001',
        'statutory_form_code' => 'Form 35A',
    ]);

    $this->actingAs($registrar);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    Livewire::test(CreateElectionAgentAssignment::class)
        ->fillForm(['create_new_agent_user' => false])
        ->set('data.user_id', $agent->id)
        ->assertSet('data.ward_id', $oldWard->id)
        ->assertSet('data.polling_station_name', 'Old School')
        ->assertSet('data.polling_station_code', '019112001')
        ->fillForm(['ward_id' => $newWard->id, 'polling_station_name' => 'New School'])
        ->assertSet('data.ward_id', $newWard->id)
        ->assertSet('data.polling_station_name', 'New School');
});

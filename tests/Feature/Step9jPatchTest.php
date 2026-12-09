<?php

use App\Filament\Resources\ElectionAgentAssignmentResource\Pages\CreateElectionAgentAssignment;
use App\Models\CampaignSetting;
use App\Models\Constituency;
use App\Models\County;
use App\Models\PollingStation;
use App\Models\User;
use App\Models\Ward;
use App\Support\StationCodes;
use Filament\Facades\Filament;
use Livewire\Livewire;

it('9j: the agent form lists the ward\'s stations in a dropdown and fills the code', function () {
    $county = County::query()->create(['code' => 1, 'name' => 'T County']);
    $con = Constituency::query()->create(['county_id' => $county->id, 'name' => 'T Const']);
    $ward = Ward::create(['constituency_id' => $con->id, 'name' => 'T Ward', 'sort_order' => 1]);
    $empty = Ward::create(['constituency_id' => $con->id, 'name' => 'Empty Ward', 'sort_order' => 2]);
    PollingStation::query()->create(['ward_id' => $ward->id, 'name' => 'X School - Stream 1', 'iebc_code' => '001001000100101']);
    PollingStation::query()->create(['ward_id' => $ward->id, 'name' => 'X School - Stream 2', 'iebc_code' => '001001000100102']);

    CampaignSetting::query()->delete();
    CampaignSetting::create(['elective_seat' => 'mp', 'county_id' => $county->id, 'constituency_id' => $con->id]);
    $this->actingAs(User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]));
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    expect(StationCodes::namesForWard($ward->id))->toHaveKeys(['X School - Stream 1', 'X School - Stream 2'])
        ->and(StationCodes::namesForWard($empty->id))->toBe([]);

    Livewire::test(CreateElectionAgentAssignment::class)
        ->fillForm(['create_new_agent_user' => true, 'agent_level' => 'polling_station', 'constituency_id' => $con->id, 'ward_id' => $ward->id])
        ->fillForm(['polling_station_name' => 'X School - Stream 2'])
        ->assertSet('data.polling_station_code', '001001000100102');
});

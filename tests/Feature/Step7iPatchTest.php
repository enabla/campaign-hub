<?php

use App\Models\PollingStation;
use App\Models\User;
use App\Models\VoteTally;
use App\Models\Ward;
use App\Support\PreparesTallyData;
use App\Support\StationCodes;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;

function step7iLogin(User $user): void
{
    $panel = Filament::getDefaultPanel();
    Filament::setCurrentPanel($panel);
    $guard = $panel?->getAuthGuard() ?? config('auth.defaults.guard', 'web');
    Auth::shouldUse($guard);
    Auth::guard($guard)->setUser($user);
    test()->actingAs($user, $guard);
}

it('V12: the HQ-recorded station code is found, ignoring case and spaces', function () {
    $ward = Ward::create(['name' => 'Code Ward', 'sort_order' => 1]);
    PollingStation::create(['ward_id' => $ward->id, 'name' => 'Central Primary', 'iebc_code' => '019-001']);
    PollingStation::create(['ward_id' => $ward->id, 'name' => 'Blank Station']);

    expect(StationCodes::official($ward->id, '  central primary '))->toBe('019-001')
        ->and(StationCodes::official($ward->id, 'Blank Station'))->toBeNull()
        ->and(StationCodes::official($ward->id, 'Unknown'))->toBeNull();
});

it('V12: an agent-entered code is saved on the station only when HQ has none', function () {
    $ward = Ward::create(['name' => 'Remember Ward', 'sort_order' => 1]);
    $blank = PollingStation::create(['ward_id' => $ward->id, 'name' => 'Blank Station']);
    $set = PollingStation::create(['ward_id' => $ward->id, 'name' => 'Set Station', 'iebc_code' => 'HQ-1']);

    StationCodes::remember($ward->id, 'Blank Station', 'AG-9');
    StationCodes::remember($ward->id, 'Set Station', 'AG-10');
    StationCodes::remember($ward->id, 'Blank Station', 'HQ-1'); // already used by another station

    expect($blank->fresh()->iebc_code)->toBe('AG-9')
        ->and($set->fresh()->iebc_code)->toBe('HQ-1');
});

it('V12: saving a tally with a typed code fills the blank station', function () {
    $ward = Ward::create(['name' => 'Tally Ward', 'sort_order' => 1]);
    $station = PollingStation::create(['ward_id' => $ward->id, 'name' => 'Tally Station']);

    VoteTally::forceCreate([
        'ward_id' => $ward->id, 'polling_station_name' => 'Tally Station', 'polling_station_code' => 'T-77',
        'candidate_name' => 'Our Candidate', 'is_our_candidate' => true, 'votes_count' => 1, 'tally_level' => 'polling_station',
    ]);

    expect($station->fresh()->iebc_code)->toBe('T-77');
});

it('V12: the server puts back the HQ code if a non-HQ user changes it', function () {
    $ward = Ward::create(['name' => 'Rule Ward', 'sort_order' => 1]);
    PollingStation::create(['ward_id' => $ward->id, 'name' => 'Rule Station', 'iebc_code' => 'HQ-5']);
    step7iLogin(User::factory()->create(['role' => 'village_mobilizer', 'is_active' => true]));

    $harness = new class {
        use PreparesTallyData;

        public function run(array $data): array
        {
            return $this->applyServerRules($data);
        }
    };

    $out = $harness->run([
        'ward_id' => $ward->id, 'polling_station_name' => 'Rule Station', 'polling_station_code' => 'TAMPERED',
        'candidate_name' => 'Our Candidate', 'votes_count' => 1,
    ]);

    expect($out['polling_station_code'])->toBe('HQ-5');
});

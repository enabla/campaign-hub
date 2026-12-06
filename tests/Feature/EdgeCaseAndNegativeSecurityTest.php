<?php

use App\Filament\Pages\HqVoteTallyBreakdownPage;
use App\Filament\Resources\VoteTallyResource;
use App\Models\CampaignSetting;
use App\Models\Constituency;
use App\Models\County;
use App\Models\User;
use App\Models\VoteTally;
use App\Models\Ward;
use App\Support\CampaignRoleScope;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Schema;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Support\Facades\Auth;

function setFilamentUser(?User $user): void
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

it('blocks campaigners and unauthenticated users from vote tally access and scopes query to none', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $ward = Ward::create([
        'constituency_id' => $constituency->id,
        'name' => 'Kirimukuyu',
        'sort_order' => 1,
    ]);

    $tally = VoteTally::query()->create([
        'ward_id' => $ward->id,
        'polling_station_name' => 'Kirimukuyu Primary School',
        'candidate_name' => 'Test Aspirant',
        'votes_count' => 120,
        'spoilt_votes' => 2,
        'total_valid_votes' => 120,
        'total_votes_cast' => 122,
    ]);

    $campaigner = User::factory()->create([
        'role' => 'village_mobilizer',
        'ward_id' => $ward->id,
        'is_active' => true,
    ]);

    setFilamentUser(null);

    expect(VoteTallyResource::canAccess())->toBeFalse()
        ->and(VoteTallyResource::canViewAny())->toBeFalse()
        ->and(VoteTallyResource::canCreate())->toBeFalse()
        ->and(VoteTallyResource::shouldRegisterNavigation())->toBeFalse()
        ->and(VoteTallyResource::canEdit($tally))->toBeFalse()
        ->and(VoteTallyResource::canDelete($tally))->toBeFalse()
        ->and(HqVoteTallyBreakdownPage::canAccess())->toBeFalse()
        ->and(VoteTallyResource::getEloquentQuery()->pluck('id')->all())->toBe([]);

    setFilamentUser($campaigner);

    expect(VoteTallyResource::canAccess())->toBeFalse()
        ->and(VoteTallyResource::canViewAny())->toBeFalse()
        ->and(VoteTallyResource::canCreate())->toBeFalse()
        ->and(VoteTallyResource::shouldRegisterNavigation())->toBeFalse()
        ->and(VoteTallyResource::canEdit($tally))->toBeFalse()
        ->and(VoteTallyResource::canDelete($tally))->toBeFalse()
        ->and(HqVoteTallyBreakdownPage::canAccess())->toBeFalse()
        ->and(VoteTallyResource::getEloquentQuery()->pluck('id')->all())->toBe([]);
});

it('denies edit without assignment and blocks non-hq deletion or editing of others or verified tallies', function () {
    $hqUser = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $unassignedUser = User::factory()->create([
        'role' => 'village_mobilizer',
        'team_role' => null,
        'is_active' => true,
    ]);
    $otherUser = User::factory()->create([
        'role' => 'village_mobilizer',
        'team_role' => null,
        'is_active' => true,
    ]);

    $ownTally = VoteTally::query()->create([
        'polling_station_name' => 'Station Alpha',
        'candidate_name' => 'Test Aspirant',
        'votes_count' => 150,
        'spoilt_votes' => 4,
        'total_valid_votes' => 150,
        'total_votes_cast' => 154,
        'recorded_by' => $unassignedUser->id,
    ]);

    $otherTally = VoteTally::query()->create([
        'polling_station_name' => 'Station Beta',
        'candidate_name' => 'Test Aspirant',
        'votes_count' => 190,
        'spoilt_votes' => 1,
        'total_valid_votes' => 190,
        'total_votes_cast' => 191,
        'recorded_by' => $otherUser->id,
    ]);

    $fallbackIds = CampaignRoleScope::scopeTallyQueryToAgent(VoteTally::query(), $unassignedUser)
        ->pluck('id')
        ->all();

    expect($fallbackIds)->toContain($ownTally->id)
        ->and($fallbackIds)->not->toContain($otherTally->id);

    setFilamentUser($unassignedUser);
    expect(VoteTallyResource::canEdit($ownTally))->toBeFalse()
        ->and(VoteTallyResource::canEdit($otherTally))->toBeFalse()
        ->and(VoteTallyResource::canDelete($ownTally))->toBeFalse();

    if (Schema::hasColumn('vote_tallies', 'is_verified')) {
        $ownTally->forceFill(['is_verified' => true])->save();
        $ownTally->refresh();
        expect(VoteTallyResource::canEdit($ownTally))->toBeFalse();
    }

    setFilamentUser($hqUser);
    expect(VoteTallyResource::canEdit($ownTally))->toBeTrue()
        ->and(VoteTallyResource::canDelete($ownTally))->toBeTrue();
});

it('separates polling station rows from constituency rows and suppresses constituency rows for non-county seats', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);

    CampaignSetting::query()->delete();
    CampaignSetting::create([
        'elective_seat' => 'mp',
        'county_id' => $county->id,
        'constituency_id' => $constituency->id,
    ]);

    $stationAttributes = [
        'polling_station_name' => 'Station Alpha',
        'polling_station_code' => '019112099',
        'candidate_name' => 'Test Aspirant',
        'votes_count' => 88,
        'spoilt_votes' => 0,
        'total_valid_votes' => 88,
        'total_votes_cast' => 88,
    ];
    if (Schema::hasColumn('vote_tallies', 'tally_level')) {
        $stationAttributes['tally_level'] = 'polling_station';
    }
    if (Schema::hasColumn('vote_tallies', 'constituency_id')) {
        $stationAttributes['constituency_id'] = $constituency->id;
    }

    $constituencyLevelAttributes = [
        'polling_station_name' => 'Tetu Tallying Centre',
        'polling_station_code' => 'TC-01',
        'candidate_name' => 'Test Aspirant',
        'votes_count' => 500,
        'spoilt_votes' => 10,
        'total_valid_votes' => 500,
        'total_votes_cast' => 510,
    ];
    if (Schema::hasColumn('vote_tallies', 'tally_level')) {
        $constituencyLevelAttributes['tally_level'] = 'constituency';
    }
    if (Schema::hasColumn('vote_tallies', 'constituency_id')) {
        $constituencyLevelAttributes['constituency_id'] = $constituency->id;
    }

    VoteTally::query()->create($stationAttributes);
    VoteTally::query()->create($constituencyLevelAttributes);

    $stationNames = collect(HqVoteTallyBreakdownPage::stationRowsStatic())
        ->pluck('station_name')
        ->all();

    expect($stationNames)->toContain('Station Alpha')
        ->and($stationNames)->not->toContain('Tetu Tallying Centre')
        ->and(HqVoteTallyBreakdownPage::constituencyRowsStatic())->toBe([]);
});
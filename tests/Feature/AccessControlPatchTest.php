<?php

use App\Filament\Resources\CitizenViewResource;
use App\Filament\Resources\UserResource;
use App\Filament\Resources\VoteTallyResource;
use App\Models\CampaignerProfile;
use App\Models\Constituency;
use App\Models\County;
use App\Models\User;
use App\Models\Ward;
use App\Support\CampaignRoleScope;
use App\Support\CampaignTeamAccess;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;

function actAsPanelUser(User $user): void
{
    $panel = Filament::getDefaultPanel();
    Filament::setCurrentPanel($panel);
    $guard = $panel?->getAuthGuard() ?? config('auth.defaults.guard', 'web');
    Auth::shouldUse($guard);
    test()->actingAs($user, $guard);
}

it('B1: chief campaigners and PAs are not aspirants, the aspirant is', function () {
    $chief = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $pa = User::factory()->create(['role' => 'pa', 'is_active' => true]);
    $aspirant = User::factory()->create(['role' => 'chief_campaigner', 'team_role' => 'aspirant', 'is_active' => true]);

    expect(CampaignTeamAccess::isAspirant($chief))->toBeFalse()
        ->and(CampaignTeamAccess::isAspirant($pa))->toBeFalse()
        ->and(CampaignTeamAccess::isAspirant($aspirant))->toBeTrue();
});

it('B1: a chief campaigner cannot edit an aspirant account', function () {
    $chief = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $aspirant = User::factory()->create(['role' => 'chief_campaigner', 'team_role' => 'aspirant', 'is_active' => true]);

    actAsPanelUser($chief);

    expect(UserResource::canEdit($aspirant))->toBeFalse();
});

it('B2: delete authorization follows canDelete()', function () {
    $chief = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $other = User::factory()->create(['role' => 'pa', 'team_role' => 'personal_assistant', 'is_active' => true]);

    actAsPanelUser($chief);

    // A chief campaigner is not an aspirant, so UserResource::canDelete() is false.
    expect(UserResource::canDelete($other))->toBeFalse()
        ->and(UserResource::getDeleteAuthorizationResponse($other)->allowed())->toBeFalse();
});

it('B4: a deactivated profile grants no access', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $ward = Ward::create(['constituency_id' => $constituency->id, 'name' => 'Kirimukuyu', 'sort_order' => 1]);
    $user = User::factory()->create(['role' => 'village_mobilizer', 'is_active' => true]);

    CampaignerProfile::create([
        'user_id' => $user->id,
        'territory_level' => 'ward',
        'county_id' => $county->id,
        'constituency_id' => $constituency->id,
        'ward_id' => $ward->id,
        'is_active' => false,
    ]);

    expect(CampaignRoleScope::campaignerProfiles($user))->toBeEmpty();
});

it('F2: a default campaigner profile is not a chief ward campaigner', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $ward = Ward::create(['constituency_id' => $constituency->id, 'name' => 'Kirimukuyu', 'sort_order' => 1]);
    $user = User::factory()->create(['role' => 'village_mobilizer', 'is_active' => true]);

    CampaignerProfile::create([
        'user_id' => $user->id,
        'territory_level' => 'ward',
        'county_id' => $county->id,
        'constituency_id' => $constituency->id,
        'ward_id' => $ward->id,
        'can_manage_ward_villages' => true,
        'is_active' => true,
    ]);

    expect(CampaignRoleScope::isChiefWardCampaigner($user))->toBeFalse();
});

it('B9: a deactivated user is signed out of the campaign desk', function () {
    $user = User::factory()->create(['role' => 'village_mobilizer', 'is_active' => false]);

    $this->actingAs($user)
        ->get('/campaign-desk')
        ->assertRedirect();

    $this->assertGuest();
});

it('B8: a guest on the campaign desk is redirected to sign in', function () {
    $this->get('/campaign-desk')->assertRedirect();
});

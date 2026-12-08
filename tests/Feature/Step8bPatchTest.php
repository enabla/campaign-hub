<?php

use App\Filament\Resources\CampaignMeetingResource\Pages\CreateCampaignMeeting;
use App\Models\CampaignerProfile;
use App\Models\Constituency;
use App\Models\County;
use App\Models\User;
use App\Models\Village;
use App\Models\Ward;
use App\Support\DelegateOptions;
use Filament\Facades\Filament;
use Livewire\Livewire;

function delegateUser(string $name, array $over = []): User
{
    return User::factory()->create(array_merge(['name' => $name, 'role' => 'village_mobilizer', 'is_active' => true], $over));
}

function delegateProfile(User $u, string $level, array $over): void
{
    CampaignerProfile::create(array_merge(['user_id' => $u->id, 'territory_level' => $level, 'is_active' => true], $over));
}

it('item 4: delegate list is HQ staff plus campaigners of the constituency, ward and village only', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $con = Constituency::create(['county_id' => $county->id, 'name' => 'Mukurweini']);
    $otherCon = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $ward = Ward::create(['constituency_id' => $con->id, 'name' => 'Mukurwe-ini Central', 'sort_order' => 1]);
    $otherWard = Ward::create(['constituency_id' => $con->id, 'name' => 'Rugi', 'sort_order' => 2]);
    $village = Village::create(['ward_id' => $ward->id, 'name' => 'Gitumbi', 'sort_order' => 1]);
    $otherVillage = Village::create(['ward_id' => $ward->id, 'name' => 'Other', 'sort_order' => 2]);

    $chief = delegateUser('Chief HQ', ['role' => 'chief_campaigner']);
    $aspirant = delegateUser('Aspirant HQ', ['role' => 'chief_campaigner', 'team_role' => 'aspirant']);
    delegateUser('Gone HQ', ['role' => 'pa', 'is_active' => false]);

    $conC = delegateUser('Con Campaigner');
    delegateProfile($conC, 'constituency', ['constituency_id' => $con->id]);
    $wardC = delegateUser('Ward Campaigner');
    delegateProfile($wardC, 'ward', ['ward_id' => $ward->id]);
    $villC = delegateUser('Village Campaigner');
    delegateProfile($villC, 'village', ['ward_id' => $ward->id, 'village_id' => $village->id]);

    $outCon = delegateUser('Other Constituency');
    delegateProfile($outCon, 'constituency', ['constituency_id' => $otherCon->id]);
    $outWard = delegateUser('Other Ward');
    delegateProfile($outWard, 'ward', ['ward_id' => $otherWard->id]);
    $outVill = delegateUser('Other Village');
    delegateProfile($outVill, 'village', ['ward_id' => $ward->id, 'village_id' => $otherVillage->id]);

    $ids = array_keys(DelegateOptions::forArea($ward->id, $village->id));

    expect($ids)->toEqualCanonicalizing([$chief->id, $aspirant->id, $conC->id, $wardC->id, $villC->id])
        ->and($ids)->not->toContain($outCon->id, $outWard->id, $outVill->id);

    // No area chosen yet: HQ staff only.
    expect(array_keys(DelegateOptions::forArea(null)))->toEqualCanonicalizing([$chief->id, $aspirant->id]);

    // An assignee that is already saved is kept so old records still open.
    expect(array_keys(DelegateOptions::forArea($ward->id, $village->id, $outWard->id)))->toContain($outWard->id);
});

it('item 5: the meeting form has the follow-up question', function () {
    $hq = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $this->actingAs($hq);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    Livewire::test(CreateCampaignMeeting::class)->assertFormFieldExists('has_follow_up');
});

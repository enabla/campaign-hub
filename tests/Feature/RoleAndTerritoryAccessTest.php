<?php

use App\Filament\Pages\HqVoteTallyBreakdownPage;
use App\Models\Constituency;
use App\Models\County;
use App\Models\SpeechBrief;
use App\Models\User;
use App\Models\Village;
use App\Models\Ward;
use Filament\Facades\Filament;

it('allows executive users and blocks non-hq roles on HqVoteTallyBreakdownPage', function () {
    $hqUser = User::factory()->create([
        'role' => 'chief_campaigner',
        'is_active' => true,
    ]);

    $wardCoordinator = User::factory()->create([
        'role' => 'ward_coordinator',
        'is_active' => true,
    ]);

    $this->actingAs($hqUser);
    Filament::setCurrentPanel(Filament::getDefaultPanel());
    expect(HqVoteTallyBreakdownPage::canAccess())->toBeTrue();

    $this->actingAs($wardCoordinator);
    Filament::setCurrentPanel(Filament::getDefaultPanel());
    expect(HqVoteTallyBreakdownPage::canAccess())->toBeFalse();
});

it('enforces village, ward, and regional access rules on speech briefs', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);

    $ward1 = Ward::create([
        'constituency_id' => $constituency->id,
        'name' => 'Ward One',
        'sort_order' => 1,
    ]);

    $ward2 = Ward::create([
        'constituency_id' => $constituency->id,
        'name' => 'Ward Two',
        'sort_order' => 2,
    ]);

    $village1 = Village::create([
        'ward_id' => $ward1->id,
        'name' => 'Village One',
        'sort_order' => 1,
    ]);

    $village2 = Village::create([
        'ward_id' => $ward1->id,
        'name' => 'Village Two',
        'sort_order' => 2,
    ]);

    $author = User::factory()->create([
        'role' => 'pa',
        'is_active' => true,
    ]);

    $execUser = User::factory()->create([
        'role' => 'pa',
        'is_active' => true,
    ]);

    $regionalUser = User::factory()->create([
        'role' => 'regional_coordinator',
        'assigned_ward_ids' => [$ward1->id],
        'is_active' => true,
    ]);

    $wardWideMobilizer = User::factory()->create([
        'role' => 'village_mobilizer',
        'ward_id' => $ward1->id,
        'village_id' => null,
        'is_active' => true,
    ]);

    $villageScopedMobilizer = User::factory()->create([
        'role' => 'village_mobilizer',
        'ward_id' => $ward1->id,
        'village_id' => $village1->id,
        'is_active' => true,
    ]);

    $briefWard1General = SpeechBrief::create([
        'ward_id' => $ward1->id,
        'village_id' => null,
        'generated_speech' => 'Ward one general talking points.',
        'created_by' => $author->id,
    ]);

    $briefVillage1 = SpeechBrief::create([
        'ward_id' => $ward1->id,
        'village_id' => $village1->id,
        'generated_speech' => 'Village one specific talking points.',
        'created_by' => $author->id,
    ]);

    $briefVillage2 = SpeechBrief::create([
        'ward_id' => $ward1->id,
        'village_id' => $village2->id,
        'generated_speech' => 'Village two specific talking points.',
        'created_by' => $author->id,
    ]);

    $briefWard2 = SpeechBrief::create([
        'ward_id' => $ward2->id,
        'village_id' => null,
        'generated_speech' => 'Ward two general talking points.',
        'created_by' => $author->id,
    ]);

    expect($execUser->canAccessSpeechBrief($briefWard2))->toBeTrue()
        ->and($regionalUser->canAccessSpeechBrief($briefWard1General))->toBeTrue()
        ->and($regionalUser->canAccessSpeechBrief($briefWard2))->toBeFalse()
        ->and($wardWideMobilizer->canAccessSpeechBrief($briefWard1General))->toBeTrue()
        ->and($wardWideMobilizer->canAccessSpeechBrief($briefWard2))->toBeFalse()
        ->and($villageScopedMobilizer->canAccessSpeechBrief($briefVillage1))->toBeTrue()
        ->and($villageScopedMobilizer->canAccessSpeechBrief($briefVillage2))->toBeFalse();
});
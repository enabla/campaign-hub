<?php

use App\Models\CampaignSetting;
use App\Models\Constituency;
use App\Models\County;
use App\Models\User;
use App\Models\Ward;
use App\Support\PreparesTallyData;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;

it('9g: a non-HQ user cannot change our aspirant name or party on a tally', function () {
    CampaignSetting::query()->delete();
    CampaignSetting::create(['elective_seat' => 'governor', 'candidate_name' => 'Real Candidate', 'party_name' => 'REAL']);
    $user = User::factory()->create(['role' => 'village_mobilizer', 'is_active' => true]);

    $panel = Filament::getDefaultPanel();
    Filament::setCurrentPanel($panel);
    $guard = $panel?->getAuthGuard() ?? config('auth.defaults.guard', 'web');
    Auth::shouldUse($guard);
    Auth::guard($guard)->setUser($user);
    test()->actingAs($user, $guard);

    $harness = new class {
        use PreparesTallyData;

        public function run(array $data): array
        {
            return $this->applyServerRules($data);
        }
    };

    $out = $harness->run(['candidate_name' => 'Tampered', 'party_or_label' => 'FAKE', 'votes_count' => 1]);

    expect($out['candidate_name'])->toBe('Real Candidate')
        ->and($out['party_or_label'])->toBe('REAL');
});

it('9g: the public share-your-views page offers a constituency step that is not submitted', function () {
    $county = County::query()->create(['code' => 1, 'name' => 'Test County']);
    $c1 = Constituency::query()->create(['county_id' => $county->id, 'name' => 'Alpha Const']);
    $c2 = Constituency::query()->create(['county_id' => $county->id, 'name' => 'Beta Const']);
    Ward::create(['constituency_id' => $c1->id, 'name' => 'Alpha Ward', 'sort_order' => 1]);
    Ward::create(['constituency_id' => $c2->id, 'name' => 'Beta Ward', 'sort_order' => 2]);

    $response = $this->get(route('share-views.create'))->assertOk();

    $response->assertSee('constituency_pick', false)
        ->assertSee('Alpha Const')
        ->assertSee('Beta Const');
    // the picker has no name attribute, so it is never sent to the server
    expect($response->getContent())->not->toContain('name="constituency');
});

<?php

use App\Models\CampaignerProfile;
use App\Models\InterestGroup;
use App\Models\User;
use App\Models\Ward;
use App\Services\AI\LlmClient;
use App\Services\AI\SpeechBriefGeneratorService;

function step7gProfile(User $user, Ward $ward, array $over = []): CampaignerProfile
{
    return CampaignerProfile::create(array_merge([
        'user_id' => $user->id, 'territory_level' => 'ward', 'ward_id' => $ward->id, 'is_active' => true,
    ], $over));
}

it('B13: deleting the profile removes the contact permission, and a new plain profile does not reset existing access', function () {
    $ward = Ward::create(['name' => 'G Ward', 'sort_order' => 1]);

    // A profile that grants the permission switches the user's copy on; deleting it switches it off.
    $user = User::factory()->create(['role' => 'village_mobilizer', 'is_active' => true, 'can_view_issue_contacts' => false]);
    $granting = step7gProfile($user, $ward, ['can_view_submitter_contacts' => true]);
    expect((bool) $user->fresh()->can_view_issue_contacts)->toBeTrue();

    $granting->delete();
    expect((bool) $user->fresh()->can_view_issue_contacts)->toBeFalse();

    // A new profile without the permission must not take away access the user already has.
    $other = User::factory()->create(['role' => 'village_mobilizer', 'is_active' => true, 'can_view_issue_contacts' => true]);
    step7gProfile($other, $ward, ['can_view_submitter_contacts' => false]);
    expect((bool) $other->fresh()->can_view_issue_contacts)->toBeTrue();
});

it('D10: core_needs can be saved on a group', function () {
    $group = InterestGroup::create(['name' => 'Coffee Farmers', 'name_en' => 'Coffee Farmers', 'core_needs' => 'Better prices']);
    expect($group->fresh()->core_needs)->toBe('Better prices');
});

it('D8/D10: campaign-wide groups reach a ward speech brief', function () {
    $ward = Ward::create(['name' => 'Speech Ward', 'sort_order' => 1]);
    InterestGroup::create(['name' => 'General Teachers', 'name_en' => 'General Teachers', 'core_needs' => 'Housing allowance', 'ward_id' => null]);
    InterestGroup::create(['name' => 'Local Boda', 'name_en' => 'Local Boda', 'core_needs' => 'Safe stages', 'ward_id' => $ward->id]);
    $other = Ward::create(['name' => 'Other Ward', 'sort_order' => 2]);
    InterestGroup::create(['name' => 'Elsewhere Group', 'name_en' => 'Elsewhere Group', 'core_needs' => 'Far needs', 'ward_id' => $other->id]);

    $fake = new class extends LlmClient {
        public string $prompt = '';
        public function chat(array $messages, float $temperature = 0.3): string
        {
            $this->prompt = $messages[1]['content'];

            return 'Speech';
        }
    };

    (new SpeechBriefGeneratorService($fake))->generate(['ward_id' => $ward->id, 'language' => 'en'], User::factory()->create());

    expect($fake->prompt)->toContain('Housing allowance')->toContain('Safe stages')->not->toContain('Far needs');
});

it('D9: the interest group seeder leaves general groups without a ward', function () {
    Ward::create(['name' => 'First Ward', 'sort_order' => 1]);
    (new \Database\Seeders\InterestGroupSeeder())->run();

    expect(InterestGroup::query()->whereNotNull('ward_id')->count())->toBe(0)
        ->and(InterestGroup::query()->count())->toBeGreaterThan(0);
});

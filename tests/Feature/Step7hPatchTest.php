<?php

use App\Models\CampaignerProfile;
use App\Models\Constituency;
use App\Models\County;
use App\Models\User;
use App\Models\Ward;

it('D6: the electoral units seeder loads all 47 counties even with the small sample file', function () {
    (new \Database\Seeders\KenyaElectoralUnitsSeeder())->run();

    expect(County::query()->count())->toBe(47)
        ->and(Constituency::query()->count())->toBeGreaterThan(200);
});

it('F11: naming a ward chief switches the profile flag, and the flag names the chief', function () {
    $ward = Ward::create(['name' => 'Chief Ward', 'sort_order' => 1]);
    $a = CampaignerProfile::create(['user_id' => User::factory()->create()->id, 'territory_level' => 'ward', 'ward_id' => $ward->id, 'is_active' => true]);
    $b = CampaignerProfile::create(['user_id' => User::factory()->create()->id, 'territory_level' => 'ward', 'ward_id' => $ward->id, 'is_active' => true]);

    // Naming a chief on the ward sets that profile's flag and clears the other.
    $ward->update(['chief_campaigner_id' => $a->id]);
    expect((bool) $a->fresh()->is_chief_ward_campaigner)->toBeTrue()
        ->and((bool) $b->fresh()->is_chief_ward_campaigner)->toBeFalse();

    $ward->update(['chief_campaigner_id' => $b->id]);
    expect((bool) $a->fresh()->is_chief_ward_campaigner)->toBeFalse()
        ->and((bool) $b->fresh()->is_chief_ward_campaigner)->toBeTrue();

    // Switching the flag off on the profile clears the ward's named chief.
    $b->update(['is_chief_ward_campaigner' => false]);
    expect($ward->fresh()->chief_campaigner_id)->toBeNull();

    // Switching it on names the profile as the ward's chief.
    $a->update(['is_chief_ward_campaigner' => true]);
    expect((int) $ward->fresh()->chief_campaigner_id)->toBe($a->id);
});

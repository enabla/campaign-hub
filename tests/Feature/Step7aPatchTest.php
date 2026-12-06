<?php

use App\Models\CampaignSetting;
use App\Models\User;
use App\Models\Ward;
use App\Support\DeletionGuard;

it('B10: allow_pa_register_team is saved as a boolean', function () {
    $s = CampaignSetting::current();
    $s->update(['allow_pa_register_team' => true]);
    expect($s->fresh()->allow_pa_register_team)->toBeTrue();
});

it('D2: a ward with villages cannot be deleted through the guard', function () {
    $ward = Ward::create(['name' => 'Guard Ward', 'sort_order' => 1]);
    expect(DeletionGuard::hasDependents('ward_id', $ward->id, DeletionGuard::WARD_TABLES))->toBeFalse();

    $ward->villages()->create(['name' => 'V1', 'sort_order' => 1]);
    expect(DeletionGuard::dependents('ward_id', $ward->id, DeletionGuard::WARD_TABLES))->toHaveKey('villages');
});

it('D4: the seeder refuses to run in production', function () {
    $this->app['env'] = 'production';
    $before = User::count();
    (new \Database\Seeders\PhaseOneSeeder())->run();
    expect(User::count())->toBe($before);
});

it('D4: the seeder keeps existing settings and uses a valid role', function () {
    CampaignSetting::current()->update(['candidate_name' => 'Real Name']);
    (new \Database\Seeders\PhaseOneSeeder())->run();
    expect(CampaignSetting::current()->candidate_name)->toBe('Real Name')
        ->and(User::where('email', 'leader@campaign.co.ke')->value('role'))->toBe('chief_campaigner');
});

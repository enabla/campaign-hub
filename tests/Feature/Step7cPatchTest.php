<?php

use App\Filament\Pages\Dashboard;
use App\Models\CampaignSetting;
use App\Models\Constituency;
use App\Models\County;
use App\Models\User;
use App\Models\Village;
use App\Models\Ward;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

function step7cLogin(User $user): void
{
    $panel = Filament::getDefaultPanel();
    Filament::setCurrentPanel($panel);
    $guard = $panel?->getAuthGuard() ?? config('auth.defaults.guard', 'web');
    Auth::shouldUse($guard);
    Auth::guard($guard)->setUser($user);
    test()->actingAs($user, $guard);
}

function step7cSetup(): array
{
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $mine = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $other = Constituency::create(['county_id' => $county->id, 'name' => 'Othaya']);
    $myWard = Ward::create(['name' => 'My Ward', 'sort_order' => 1, 'constituency_id' => $mine->id]);
    $otherWard = Ward::create(['name' => 'Other Ward', 'sort_order' => 2, 'constituency_id' => $other->id]);
    $otherVillage = Village::create(['ward_id' => $otherWard->id, 'name' => 'Far Village', 'slug' => 'far-village', 'sort_order' => 1]);
    CampaignSetting::current()->update(['elective_seat' => 'mp', 'constituency_id' => $mine->id]);

    $chief = User::factory()->create([
        'role' => 'regional_coordinator', 'is_active' => true,
        'constituency_id' => $mine->id,
    ]);

    return compact('chief', 'myWard', 'otherWard', 'otherVillage');
}

it('F6: a chief cannot open a ward or village outside the constituency', function () {
    ['chief' => $chief, 'myWard' => $myWard, 'otherWard' => $otherWard, 'otherVillage' => $otherVillage] = step7cSetup();
    step7cLogin($chief);

    Livewire::test(Dashboard::class)
        ->call('inspectWard', $otherWard->id)
        ->assertSet('inspectedWardId', null)
        ->call('inspectVillage', $otherVillage->id)
        ->assertSet('inspectedVillageId', null)
        ->call('inspectWard', $myWard->id)
        ->assertSet('inspectedWardId', $myWard->id);
});

it('F5: a ward suggestion outside the constituency is refused', function () {
    ['chief' => $chief, 'otherWard' => $otherWard] = step7cSetup();
    step7cLogin($chief);

    Livewire::test(Dashboard::class)
        ->set('suggestedCampaignerWardId', $otherWard->id)
        ->set('suggestedCampaignerName', 'Jane Doe')
        ->call('suggestWardCampaigner');

    expect(\Illuminate\Support\Facades\DB::table('suggested_ward_campaigners')->count())->toBe(0);
});

it('F7: an over-long phone number is refused instead of crashing', function () {
    ['chief' => $chief, 'myWard' => $myWard] = step7cSetup();
    step7cLogin($chief);

    Livewire::test(Dashboard::class)
        ->set('suggestedCampaignerWardId', $myWard->id)
        ->set('suggestedCampaignerName', 'Jane Doe')
        ->set('suggestedCampaignerPhone', str_repeat('7', 60))
        ->call('suggestWardCampaigner');

    expect(\Illuminate\Support\Facades\DB::table('suggested_ward_campaigners')->count())->toBe(0);
});

it('F5/F7: a valid suggestion inside the constituency is saved', function () {
    ['chief' => $chief, 'myWard' => $myWard] = step7cSetup();
    step7cLogin($chief);

    Livewire::test(Dashboard::class)
        ->set('suggestedCampaignerWardId', $myWard->id)
        ->set('suggestedCampaignerName', 'Jane Doe')
        ->set('suggestedCampaignerPhone', '0712345678')
        ->call('suggestWardCampaigner');

    expect(\Illuminate\Support\Facades\DB::table('suggested_ward_campaigners')->count())->toBe(1);
});

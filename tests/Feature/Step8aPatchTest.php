<?php

use App\Models\CampaignSetting;
use App\Models\Constituency;
use App\Models\County;
use App\Models\User;
use App\Models\Ward;
use App\Support\WardPicker;

function wardPickerSetup(string $seat): array
{
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $c1 = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $c2 = Constituency::create(['county_id' => $county->id, 'name' => 'Mukurweini']);
    $other = County::create(['code' => '020', 'name' => 'Kiambu']);
    $c3 = Constituency::create(['county_id' => $other->id, 'name' => 'Limuru']);
    $w1 = Ward::create(['constituency_id' => $c1->id, 'name' => 'Dedan Kimathi', 'sort_order' => 1]);
    $w2 = Ward::create(['constituency_id' => $c2->id, 'name' => 'Mukurwe-ini Central', 'sort_order' => 2]);
    $w3 = Ward::create(['constituency_id' => $c3->id, 'name' => 'Limuru Central', 'sort_order' => 3]);

    CampaignSetting::query()->delete();
    CampaignSetting::create([
        'elective_seat' => $seat,
        'county_id' => $county->id,
        'constituency_id' => $seat === 'mp' ? $c1->id : null,
    ]);

    return compact('county', 'c1', 'c2', 'c3', 'w1', 'w2', 'w3');
}

it('W-picker: a county seat lists only its own constituencies and no wards until one is chosen', function () {
    $d = wardPickerSetup('governor');
    $hq = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $this->actingAs($hq);

    expect(WardPicker::needsConstituency())->toBeTrue()
        ->and(array_keys(WardPicker::constituencyOptions()))->toEqualCanonicalizing([$d['c1']->id, $d['c2']->id])
        ->and(WardPicker::wardOptions(null))->toBe([])
        ->and(array_keys(WardPicker::wardOptions($d['c2']->id)))->toBe([$d['w2']->id]);
});

it('W-picker: an already saved ward still shows while no constituency is chosen', function () {
    $d = wardPickerSetup('governor');
    $hq = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $this->actingAs($hq);

    expect(array_keys(WardPicker::wardOptions(null, $d['w1']->id)))->toBe([$d['w1']->id])
        ->and(WardPicker::constituencyFor($d['w1']->id))->toBe($d['c1']->id);
});

it('W-picker: an MP seat skips the constituency step and uses its own constituency wards', function () {
    $d = wardPickerSetup('mp');
    $hq = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $this->actingAs($hq);

    expect(WardPicker::needsConstituency())->toBeFalse()
        ->and(array_keys(WardPicker::wardOptions(null)))->toBe([$d['w1']->id]);
});

it('W-picker: a field campaigner only sees their own ward', function () {
    $d = wardPickerSetup('governor');
    $campaigner = User::factory()->create(['role' => 'village_mobilizer', 'ward_id' => $d['w2']->id, 'is_active' => true]);
    $this->actingAs($campaigner);

    expect(array_keys(WardPicker::wardOptions($d['c2']->id)))->toBe([$d['w2']->id])
        ->and(WardPicker::wardOptions($d['c1']->id))->toBe([]);
});

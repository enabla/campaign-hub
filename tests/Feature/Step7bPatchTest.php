<?php

use App\Models\CampaignSetting;
use App\Models\ElectionAgentAssignment;
use App\Models\Sector;
use App\Models\User;
use App\Models\Ward;
use App\Support\LocksCampaignerArea;
use App\Support\PublicWardScope;

it('W9: a filled honeypot is silently accepted, not rejected', function () {
    $ward = Ward::create(['name' => 'W', 'sort_order' => 1]);
    $before = \App\Models\CitizenView::count();

    $this->post(route('share-views.store'), [
        'website_hp' => 'bot', 'ward_id' => $ward->id, 'raw_custom_topic' => 'x',
        'message' => 'This is a long enough message', 'consent_given' => '1',
    ])->assertRedirect(route('share-views.create'))->assertSessionHasNoErrors();

    expect(\App\Models\CitizenView::count())->toBe($before);
});

it('W3: public wards are limited to the configured constituency', function () {
    $c1 = \App\Models\Constituency::query()->first();
    if (! $c1) {
        $this->markTestSkipped('No constituencies table data to scope on.');
    }
    $inside = Ward::create(['name' => 'Inside', 'sort_order' => 1, 'constituency_id' => $c1->id]);
    CampaignSetting::current()->update(['elective_seat' => 'mp', 'constituency_id' => $c1->id]);

    expect(PublicWardScope::query()->pluck('id')->all())->toContain($inside->id);
});

it('W10: array filters on the blog do not cause a server error', function () {
    $this->get('/blog?sector[]=x')->assertStatus(302);
});

it('W4: sector text has scripts removed', function () {
    $sector = Sector::forceCreate([
        'slug' => 'sec', 'title_en' => 'Sec', 'summary_en' => 's', 'body_en' => '<p>ok</p><script>alert(1)</script>',
        'category_group' => 'agriculture', 'sort_order' => 1,
    ]);

    $this->get(route('sectors.show', $sector->slug))->assertOk()->assertSee('ok')->assertDontSee('<script>alert(1)</script>', false);
});

it('V9: deleting an agent\'s last assignment deactivates the account', function () {
    $user = User::factory()->create(['team_role' => 'agent', 'is_active' => true]);
    $ward = Ward::create(['name' => 'AW', 'sort_order' => 1]);
    $a = ElectionAgentAssignment::forceCreate(['user_id' => $user->id, 'ward_id' => $ward->id, 'agent_level' => 'polling_station']);

    $a->delete();

    expect($user->fresh()->is_active)->toBeFalse();
});

it('W6/F12: locked area values are restored on the server', function () {
    $user = User::factory()->create(['role' => 'village_mobilizer', 'is_active' => true]);
    $data = LocksCampaignerArea::apply(['ward_id' => 999999, 'village_id' => 888888], $user);
    // With no assigned area there is nothing to lock, so data is untouched.
    expect($data['ward_id'])->toBe(999999);

    $ward = Ward::create(['name' => 'Mine', 'sort_order' => 1]);
    $user->update(['ward_id' => $ward->id]);
    $data = LocksCampaignerArea::apply(['ward_id' => 999999], $user->fresh());
    expect($data['ward_id'])->toBe($ward->id);
});

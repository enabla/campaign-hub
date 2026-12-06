<?php

use App\Models\Post;
use App\Models\Sector;
use App\Models\User;
use App\Models\Village;
use App\Models\Ward;

it('K7: the app time zone is Kenyan time', function () {
    expect(config('app.timezone'))->toBe('Africa/Nairobi')
        ->and(now()->format('P'))->toBe('+03:00');
});

it('D7: wards and villages with the same name get unique slugs', function () {
    $a = Ward::create(['name' => 'Township', 'sort_order' => 1]);
    $b = Ward::create(['name' => 'Township', 'sort_order' => 2]);
    expect($a->slug)->toBe('township')->and($b->slug)->toBe('township-2');

    $v1 = Village::create(['ward_id' => $a->id, 'name' => 'Kiambu Road', 'sort_order' => 1]);
    $v2 = Village::create(['ward_id' => $a->id, 'name' => 'Kiambu Road', 'sort_order' => 2]);
    $v3 = Village::create(['ward_id' => $b->id, 'name' => 'Kiambu Road', 'sort_order' => 1]);
    expect($v1->slug)->toBe('kiambu-road')->and($v2->slug)->toBe('kiambu-road-2')->and($v3->slug)->toBe('kiambu-road');
});

it('W11: approving the Kiswahili text records the reviewer', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $post = Post::create(['slug' => 'sw-post', 'title_en' => 'T', 'excerpt_en' => 'E', 'content_blocks_en' => [], 'sw_status' => 'needs_review']);
    expect($post->fresh()->sw_reviewed_by)->toBeNull();

    $post->update(['sw_status' => 'approved']);
    expect($post->fresh()->sw_reviewed_by)->toBe($user->id)->and($post->fresh()->sw_reviewed_at)->not->toBeNull();

    $sector = Sector::forceCreate(['slug' => 'sw-sec', 'title_en' => 'S', 'summary_en' => 's', 'body_en' => 'b', 'category_group' => 'agriculture', 'sort_order' => 1, 'sw_status' => 'needs_review']);
    $sector->update(['sw_status' => 'approved']);
    expect($sector->fresh()->sw_reviewed_by)->toBe($user->id);
});

<?php

use App\Models\Sector;

it('W12: the sector page shows gallery photos and safe video embeds', function () {
    $sector = Sector::forceCreate([
        'slug' => 'gal', 'title_en' => 'Gal', 'summary_en' => 's', 'body_en' => '<p>b</p>',
        'category_group' => 'agriculture', 'sort_order' => 1,
        'media_gallery' => [
            ['type' => 'image', 'path' => 'sectors/gallery/a.jpg', 'caption' => 'Maize field'],
            ['type' => 'video_embed', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'caption' => 'Visit'],
            ['type' => 'video_embed', 'video_url' => 'https://evil.example/x', 'caption' => 'Bad'],
        ],
    ]);

    $this->get(route('sectors.show', $sector->slug))
        ->assertOk()
        ->assertSee('uploads/sectors/gallery/a.jpg', false)
        ->assertSee('Maize field')
        ->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
        ->assertDontSee('evil.example', false);
});

it('W12: a sector without a gallery shows no gallery heading', function () {
    $sector = Sector::forceCreate([
        'slug' => 'nogal', 'title_en' => 'NoGal', 'summary_en' => 's', 'body_en' => '<p>b</p>',
        'category_group' => 'agriculture', 'sort_order' => 1,
    ]);

    $this->get(route('sectors.show', $sector->slug))->assertOk()->assertDontSee('Photos & Videos', false);
});

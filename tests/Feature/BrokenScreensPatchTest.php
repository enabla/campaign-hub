<?php

use App\Models\HeroSlide;
use App\Models\Post;

it('W1: a published article page renders', function () {
    $post = Post::create([
        'slug' => 'test-article',
        'title_en' => 'Test Article',
        'excerpt_en' => 'Short summary',
        'content_blocks_en' => [
            ['type' => 'text', 'data' => ['body' => '<p>Hello</p><script>alert(1)</script>']],
            ['type' => 'quote', 'data' => ['quote' => 'A quote', 'attribution' => 'Someone']],
        ],
        'published_at' => now()->subDay(),
    ]);

    $this->get(route('blog.show', $post->slug))
        ->assertOk()
        ->assertSee('Test Article')
        ->assertSee('Hello')
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('W1: only YouTube and Vimeo links become embeds', function () {
    expect(Post::embedUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ'))->toContain('youtube-nocookie.com/embed/dQw4w9WgXcQ')
        ->and(Post::embedUrl('https://example.com/video'))->toBeNull();
});

it('W2: the homepage renders with an active hero slide', function () {
    HeroSlide::create([
        'placement' => 'home',
        'headline_en' => 'Together for Progress',
        'subheadline_en' => 'Our plan',
        'media_type' => 'image',
        'cta_primary_text_en' => 'Read more',
        'cta_primary_url' => 'https://example.com',
        'is_active' => true,
    ]);

    $this->get('/')->assertOk()->assertSee('Together for Progress');
});

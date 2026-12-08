<?php

use App\Filament\Resources\HeroSlideResource\Pages\CreateHeroSlide;
use App\Filament\Resources\HeroSlideResource\Pages\ListHeroSlides;
use App\Models\CampaignSetting;
use App\Models\HeroSlide;
use App\Models\Sector;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

it('8e: HQ can add a hero slide from the admin screen', function () {
    $hq = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $this->actingAs($hq);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    Livewire::test(ListHeroSlides::class)->assertSuccessful();

    Livewire::test(CreateHeroSlide::class)
        ->fillForm([
            'media_type' => 'video_embed',
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'headline_en' => 'Together for Progress',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(HeroSlide::where('headline_en', 'Together for Progress')->exists())->toBeTrue();
});

it('8e: a field campaigner cannot manage hero slides', function () {
    $field = User::factory()->create(['role' => 'village_mobilizer', 'is_active' => true]);
    $this->actingAs($field);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    expect(\App\Filament\Resources\HeroSlideResource::canViewAny())->toBeFalse();
});

it('8e: the home page shows uploaded hero photos, the portrait and the slogan', function () {
    CampaignSetting::query()->delete();
    CampaignSetting::create([
        'candidate_name' => 'Hon. Test Candidate', 'slogan_en' => 'Service and Progress',
        'candidate_portrait' => 'portraits/p.jpg',
    ]);
    HeroSlide::create(['placement' => 'home', 'headline_en' => 'First Slide', 'media_type' => 'image', 'media_path' => 'hero/a.jpg', 'is_active' => true, 'sort_order' => 1]);
    HeroSlide::create(['placement' => 'home', 'headline_en' => 'Second Slide', 'media_type' => 'image', 'media_path' => 'hero/b.jpg', 'is_active' => true, 'sort_order' => 2]);
    HeroSlide::create(['placement' => 'home', 'headline_en' => 'Hidden Slide', 'media_type' => 'image', 'media_path' => 'hero/c.jpg', 'is_active' => false]);

    $this->get('/')->assertOk()
        ->assertSee('uploads/hero/a.jpg', false)
        ->assertSee('uploads/hero/b.jpg', false)
        ->assertDontSee('uploads/hero/c.jpg', false)
        ->assertSee('uploads/portraits/p.jpg', false)
        ->assertSee('Service and Progress')
        ->assertSee('First Slide')
        ->assertSee('Second Slide')
        ->assertDontSee('Hidden Slide');
});

it('8e: the home page still works with no photos, no portrait and shows "Learn more" on sector cards', function () {
    CampaignSetting::query()->delete();
    CampaignSetting::create(['candidate_name' => 'Hon. Plain']);
    Sector::forceCreate([
        'slug' => 'coffee', 'title_en' => 'Coffee Farmers', 'summary_en' => 'Better prices', 'body_en' => '<p>b</p>',
        'category_group' => 'agriculture', 'sort_order' => 1, 'is_featured' => true,
    ]);

    $this->get('/')->assertOk()
        ->assertSee('Hon. Plain')
        ->assertSee('Coffee Farmers')
        ->assertSee('Learn more')
        ->assertSee('Be part of the change');
});

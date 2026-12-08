<?php

use App\Filament\Resources\CitizenViewResource\Pages\EditCitizenView;
use App\Models\CitizenView;
use App\Models\User;
use App\Models\Ward;
use Filament\Facades\Filament;
use Livewire\Livewire;

it('8h: HQ can tag a citizen view with a topic, and the tag is optional', function () {
    $ward = Ward::create(['name' => 'T Ward', 'sort_order' => 1]);
    $hq = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $view = CitizenView::query()->create(['ward_id' => $ward->id, 'message' => 'Coffee payments are late', 'citizen_name' => 'A', 'phone' => '0712000001', 'consent_given' => true, 'status' => 'new']);

    $this->actingAs($hq);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    Livewire::test(EditCitizenView::class, ['record' => $view->getRouteKey()])
        ->fillForm(['ai_suggested_cluster' => 'Coffee payments'])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($view->fresh()->ai_suggested_cluster)->toBe('Coffee payments');

    Livewire::test(EditCitizenView::class, ['record' => $view->getRouteKey()])
        ->fillForm(['ai_suggested_cluster' => null])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($view->fresh()->ai_suggested_cluster)->toBeNull();
});

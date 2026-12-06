<?php

use App\Filament\Resources\ElectionAgentAssignmentResource\Pages\EditElectionAgentAssignment;
use App\Models\CampaignSetting;
use App\Models\Constituency;
use App\Models\County;
use App\Models\ElectionAgentAssignment;
use App\Models\User;
use App\Models\Ward;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('preserves registered_by and sets submitted_at when a form upload is added during edit', function () {
    Storage::fake(config('filament.default_filesystem_disk', 'public'));

    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $ward = Ward::create([
        'constituency_id' => $constituency->id,
        'name' => 'Kirimukuyu',
        'sort_order' => 1,
    ]);

    CampaignSetting::query()->delete();
    CampaignSetting::create([
        'elective_seat' => 'governor',
        'county_id' => $county->id,
    ]);

    $originalRegistrar = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $editingRegistrar = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $agentUser = User::factory()->create([
        'role' => 'village_mobilizer',
        'team_role' => 'agent',
        'ward_id' => $ward->id,
        'is_active' => true,
    ]);

    $assignment = ElectionAgentAssignment::create([
        'user_id' => $agentUser->id,
        'registered_by' => $originalRegistrar->id,
        'agent_level' => 'polling_station',
        'county_id' => $county->id,
        'constituency_id' => $constituency->id,
        'ward_id' => $ward->id,
        'polling_station_name' => 'Kirimukuyu Primary School',
        'polling_station_code' => '019112004',
        'statutory_form_code' => 'Form 38A',
        'status' => 'assigned',
        'submitted_at' => null,
    ]);

    $this->actingAs($editingRegistrar);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    Livewire::test(EditElectionAgentAssignment::class, ['record' => $assignment->getRouteKey()])
        ->fillForm([
            'status' => 'submitted',
            'oath_or_badge_number' => 'IEBC-BADGE-882',
            'statutory_form_upload_path' => [UploadedFile::fake()->image('signed-form-38a.jpg')],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $assignment->refresh();

    expect((int) $assignment->registered_by)->toBe((int) $originalRegistrar->id)
        ->and($assignment->status)->toBe('submitted')
        ->and($assignment->oath_or_badge_number)->toBe('IEBC-BADGE-882')
        ->and($assignment->submitted_at)->not->toBeNull()
        ->and($assignment->statutory_form_upload_path)->not->toBeNull();
});

it('keeps existing submitted_at timestamp intact on later edits and updates statutory_form_code reactively', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $ward = Ward::create([
        'constituency_id' => $constituency->id,
        'name' => 'Aguthi-Gaaki',
        'sort_order' => 1,
    ]);

    CampaignSetting::query()->delete();
    CampaignSetting::create([
        'elective_seat' => 'mp',
        'county_id' => $county->id,
        'constituency_id' => $constituency->id,
    ]);

    $registrar = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $agentUser = User::factory()->create([
        'role' => 'village_mobilizer',
        'team_role' => 'agent',
        'ward_id' => $ward->id,
        'is_active' => true,
    ]);

    $initialSubmittedAt = now()->subHours(3)->startOfSecond();

    $assignment = ElectionAgentAssignment::create([
        'user_id' => $agentUser->id,
        'registered_by' => $registrar->id,
        'agent_level' => 'polling_station',
        'county_id' => $county->id,
        'constituency_id' => $constituency->id,
        'ward_id' => $ward->id,
        'polling_station_name' => 'Gichira Primary School',
        'statutory_form_code' => 'Form 35A',
        'statutory_form_upload_path' => 'agent-statutory-forms/existing-form.jpg',
        'status' => 'submitted',
        'submitted_at' => $initialSubmittedAt,
    ]);

    $this->actingAs($registrar);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    Livewire::test(EditElectionAgentAssignment::class, ['record' => $assignment->getRouteKey()])
        ->fillForm([
            'agent_level' => 'constituency',
            'tallying_centre_name' => 'Tetu Tallying Centre',
            'status' => 'verified',
        ])
        ->assertSet('data.statutory_form_code', 'Form 35B')
        ->call('save')
        ->assertHasNoFormErrors();

    $assignment->refresh();

    expect($assignment->agent_level)->toBe('constituency')
        ->and($assignment->tallying_centre_name)->toBe('Tetu Tallying Centre')
        ->and($assignment->statutory_form_code)->toBe('Form 35B')
        ->and($assignment->status)->toBe('verified')
        ->and($assignment->submitted_at?->timestamp)->toBe($initialSubmittedAt->timestamp);
});
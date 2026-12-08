<?php

use App\Filament\Resources\ElectionAgentAssignmentResource\Pages\CreateElectionAgentAssignment;
use App\Filament\Resources\VoteTallyResource;
use App\Models\CampaignSetting;
use App\Models\Constituency;
use App\Models\County;
use App\Models\ElectionAgentAssignment;
use App\Models\User;
use App\Models\Ward;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('maps elective seats and agent levels to accurate statutory IEBC form codes', function () {
    expect(VoteTallyResource::formPrefixForSeat('president'))->toBe('34')
        ->and(VoteTallyResource::formPrefixForSeat('mp'))->toBe('35')
        ->and(VoteTallyResource::formPrefixForSeat('senator'))->toBe('38')
        ->and(VoteTallyResource::formPrefixForSeat('women_rep'))->toBe('39')
        ->and(VoteTallyResource::formPrefixForSeat('woman_rep'))->toBe('39')
        ->and(VoteTallyResource::formPrefixForSeat('governor'))->toBe('37')
        ->and(VoteTallyResource::formPrefixForSeat('mca'))->toBe('36')
        ->and(VoteTallyResource::formPrefixForSeat('unknown'))->toBe('34')
        ->and(VoteTallyResource::formCodeForSeatAndLevel('governor', 'polling_station'))->toBe('Form 37A')
        ->and(VoteTallyResource::formCodeForSeatAndLevel('governor', 'constituency'))->toBe('Form 37B')
        ->and(VoteTallyResource::formCodeForSeatAndLevel('mp', 'polling_station'))->toBe('Form 35A')
        ->and(VoteTallyResource::formCodeForSeatAndLevel('mp', 'constituency'))->toBe('Form 35B')
        ->and(VoteTallyResource::formCodeForSeatAndLevel('governor', 'county'))->toBe('Form 37C')
        ->and(VoteTallyResource::formCodeForSeatAndLevel('senator', 'polling_station'))->toBe('Form 38A')
        ->and(VoteTallyResource::formCodeForSeatAndLevel('women_rep', 'constituency'))->toBe('Form 39B')
        ->and(VoteTallyResource::formCodeForSeatAndLevel('mca', 'polling_station'))->toBe('Form 36A')
        ->and(VoteTallyResource::formCodeForSeatAndLevel('president', 'county'))->toBe('Form 34C');
});

it('creates a new user account, records registrar, and sets submitted_at when form upload exists', function () {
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

    $registrar = User::factory()->create([
        'role' => 'chief_campaigner',
        'is_active' => true,
    ]);

    $this->actingAs($registrar);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    Livewire::test(CreateElectionAgentAssignment::class)
        ->fillForm([
            'create_new_agent_user' => true,
            'new_agent_name' => 'Wanjiku Kamau',
            'new_agent_email' => 'wanjiku.agent@example.test',
            'new_agent_password' => 'SecretPass123!',
            'agent_level' => 'polling_station',
            'status' => 'submitted',
            'county_id' => $county->id,
            'constituency_id' => $constituency->id,
            'ward_id' => $ward->id,
            'polling_station_name' => 'Kirimukuyu Primary School',
            'polling_station_code' => '019112004',
            'statutory_form_code' => 'Form 38A',
            'statutory_form_upload_path' => [UploadedFile::fake()->image('form-38a-sample.jpg')],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $createdUser = User::query()->where('email', 'wanjiku.agent@example.test')->first();
    expect($createdUser)->not->toBeNull()
        ->and($createdUser->name)->toBe('Wanjiku Kamau')
        ->and(Hash::check('SecretPass123!', $createdUser->password))->toBeTrue();

    if (Schema::hasColumn('users', 'team_role')) {
        expect($createdUser->team_role)->toBe('agent');
    }

    $assignment = ElectionAgentAssignment::query()
        ->where('user_id', $createdUser->id)
        ->first();

    expect($assignment)->not->toBeNull()
        ->and((int) $assignment->registered_by)->toBe((int) $registrar->id)
        ->and($assignment->submitted_at)->not->toBeNull()
        ->and($assignment->statutory_form_upload_path)->not->toBeNull()
        ->and($assignment->polling_station_name)->toBe('Kirimukuyu Primary School')
        ->and($assignment->polling_station_code)->toBe('019112004');
});

it('assigns an existing user, syncs ward_id, and leaves submitted_at null without form upload', function () {
    $county = County::create(['code' => '019', 'name' => 'Nyeri']);
    $constituency = Constituency::create(['county_id' => $county->id, 'name' => 'Tetu']);
    $initialWard = Ward::create([
        'constituency_id' => $constituency->id,
        'name' => 'Initial Ward',
        'sort_order' => 1,
    ]);
    $assignedWard = Ward::create([
        'constituency_id' => $constituency->id,
        'name' => 'Assigned Ward',
        'sort_order' => 2,
    ]);

    CampaignSetting::query()->delete();
    CampaignSetting::create([
        'elective_seat' => 'mp',
        'county_id' => $county->id,
        'constituency_id' => $constituency->id,
    ]);

    $registrar = User::factory()->create([
        'role' => 'chief_campaigner',
        'is_active' => true,
    ]);

    $existingUser = User::factory()->create([
        'role' => 'village_mobilizer',
        'ward_id' => $initialWard->id,
        'is_active' => true,
    ]);

    $this->actingAs($registrar);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    Livewire::test(CreateElectionAgentAssignment::class)
        ->fillForm([
            'create_new_agent_user' => false,
            'user_id' => $existingUser->id,
            'agent_level' => 'polling_station',
            'status' => 'assigned',
            'county_id' => $county->id,
            'constituency_id' => $constituency->id,
            'ward_id' => $assignedWard->id,
            'polling_station_name' => 'Assigned Station',
            'polling_station_code' => '019112009',
            'statutory_form_code' => 'Form 35A',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $existingUser->refresh();
    expect((int) $existingUser->ward_id)->toBe((int) $assignedWard->id);

    $assignment = ElectionAgentAssignment::query()
        ->where('user_id', $existingUser->id)
        ->first();

    expect($assignment)->not->toBeNull()
        ->and((int) $assignment->registered_by)->toBe((int) $registrar->id)
        ->and($assignment->submitted_at)->toBeNull();
});

it('updates statutory_form_code reactively when agent_level changes for the active seat', function () {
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

    $registrar = User::factory()->create([
        'role' => 'chief_campaigner',
        'is_active' => true,
    ]);

    $this->actingAs($registrar);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    Livewire::test(CreateElectionAgentAssignment::class)
        ->fillForm([
            'county_id' => $county->id,
            'constituency_id' => $constituency->id,
            'ward_id' => $ward->id,
            'agent_level' => 'polling_station',
        ])
        ->assertSet('data.statutory_form_code', 'Form 35A')
        ->fillForm(['agent_level' => 'constituency'])
        ->assertSet('data.statutory_form_code', 'Form 35B')
        ->fillForm(['agent_level' => 'county'])
        ->assertSet('data.statutory_form_code', 'Form 35B');
});
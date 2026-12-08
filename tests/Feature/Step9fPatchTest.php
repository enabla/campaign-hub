<?php

use App\Filament\Resources\CampaignMeetingResource\Pages\ListCampaignMeetings;
use App\Filament\Resources\VoteTallyResource\Pages\ListVoteTallies;
use App\Models\User;
use App\Models\VoteTally;
use App\Models\Ward;
use Filament\Facades\Filament;
use Livewire\Livewire;

function step9fTally(array $overrides = []): VoteTally
{
    $ward = Ward::query()->first() ?? Ward::create(['name' => 'F Ward', 'sort_order' => 1]);
    $rivals = [];
    foreach (range(1, 12) as $i) {
        $rivals[] = ['aspirant_name' => "Rival {$i}", 'party' => 'P'.$i, 'votes' => $i * 10];
    }

    return VoteTally::forceCreate($overrides + [
        'ward_id' => $ward->id, 'polling_station_name' => 'F School - Stream 1', 'polling_station_code' => '001001000100101',
        'candidate_name' => 'Our Candidate', 'party_or_label' => 'UDA', 'is_our_candidate' => true,
        'votes_count' => 50, 'tally_level' => 'polling_station', 'other_aspirants' => $rivals,
    ]);
}

it('9f: rivals are sorted by votes, totalled and flagged when the form is missing or turnout is impossible', function () {
    $t = step9fTally(['registered_voters' => 100]);

    expect($t->othersRows())->toHaveCount(12)
        ->and($t->othersRows()[0]['aspirant_name'])->toBe('Rival 12')
        ->and($t->othersTotal())->toBe(780)
        ->and(implode(' ', $t->checkFlags()))->toContain('No statutory form uploaded')
        ->and(implode(' ', $t->checkFlags()))->toContain('more than registered voters');

    $ok = step9fTally(['polling_station_code' => '001001000100102', 'registered_voters' => 5000, 'form_photo_path' => 'tally-forms/x.jpg']);
    expect($ok->checkFlags())->toBe([]);
});

it('9f: the tally list shows the review action, and bulk verify skips tallies with a warning', function () {
    $hq = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $flagged = step9fTally();
    $clean = step9fTally(['polling_station_code' => '001001000100102', 'registered_voters' => 5000, 'form_photo_path' => 'tally-forms/x.jpg']);

    $this->actingAs($hq);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    Livewire::test(ListVoteTallies::class)
        ->assertSuccessful()
        ->assertTableColumnExists('ward.name')
        ->assertTableActionExists('review')
        ->callTableBulkAction('verifySelected', [$flagged, $clean]);

    expect((bool) $clean->fresh()->is_verified)->toBeTrue()
        ->and((bool) $flagged->fresh()->is_verified)->toBeFalse();
});

it('9f: meetings can be searched and sorted by ward and village', function () {
    $hq = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $this->actingAs($hq);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    Livewire::test(ListCampaignMeetings::class)
        ->assertSuccessful()
        ->assertTableColumnExists('ward.name', fn ($column) => $column->isSearchable() && $column->isSortable())
        ->assertTableColumnExists('village.name', fn ($column) => $column->isSearchable() && $column->isSortable());
});

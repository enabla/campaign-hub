<?php

use App\Filament\Pages\HqTallyDetailPage;
use App\Filament\Pages\HqVoteTallyBreakdownPage;
use App\Filament\Pages\VotesReport;
use App\Filament\Widgets\VotesSummaryWidget;
use App\Models\CampaignSetting;
use App\Models\CompetitorAspirant;
use App\Models\User;
use App\Models\VoteTally;
use App\Models\Ward;
use App\Support\AspirantStandings;
use Filament\Facades\Filament;
use Livewire\Livewire;

function step8dTallies(): array
{
    CampaignSetting::query()->delete();
    CampaignSetting::create(['elective_seat' => 'governor', 'candidate_name' => 'Our Candidate']);
    CompetitorAspirant::create(['name' => 'Silent Sam', 'party_or_independent' => 'XYZ', 'elective_seat' => 'governor', 'is_active' => true]);

    $w1 = Ward::create(['name' => 'D1', 'sort_order' => 1]);
    $w2 = Ward::create(['name' => 'D2', 'sort_order' => 2]);

    $a = VoteTally::forceCreate([
        'ward_id' => $w1->id, 'polling_station_name' => 'Alpha School', 'polling_station_code' => '001', 'candidate_name' => 'Our Candidate',
        'party_or_label' => 'UDA', 'is_our_candidate' => true, 'votes_count' => 60, 'tally_level' => 'polling_station',
        'other_aspirants' => [
            ['aspirant_name' => 'Rival One', 'party' => 'ODM', 'votes' => 30],
            ['aspirant_name' => 'Rival Two', 'party' => 'JP', 'votes' => 10],
        ],
    ]);
    $b = VoteTally::forceCreate([
        'ward_id' => $w2->id, 'polling_station_name' => 'Beta School', 'polling_station_code' => '002', 'candidate_name' => 'Our Candidate',
        'party_or_label' => 'UDA', 'is_our_candidate' => true, 'votes_count' => 40, 'tally_level' => 'polling_station',
        'other_aspirants' => [['aspirant_name' => 'Rival One', 'party' => 'ODM', 'votes' => 70]],
    ]);

    return compact('a', 'b');
}

it('item 2: standings add up every aspirant across stations and list registered aspirants with no votes', function () {
    step8dTallies();
    $s = AspirantStandings::fromTallies(VoteTally::all());

    $byName = collect($s['rows'])->keyBy('name');
    expect($s['total'])->toBe(210)
        ->and($byName['Our Candidate']['votes'])->toBe(100)
        ->and($byName['Our Candidate']['is_ours'])->toBeTrue()
        ->and($byName['Rival One']['votes'])->toBe(100)
        ->and($byName['Rival Two']['votes'])->toBe(10)
        ->and($byName['Silent Sam']['votes'])->toBe(0)
        ->and($byName['Rival One']['percent'])->toBe(47.6)
        ->and(collect($s['rows'])->pluck('color')->unique()->count())->toBe(4)
        ->and(collect($s['rows'])->last()['name'])->toBe('Silent Sam');
});

it('item 2: the dashboard widget and the votes report show the bars', function () {
    step8dTallies();
    $hq = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $this->actingAs($hq);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    Livewire::test(VotesSummaryWidget::class)->assertSee('Rival Two')->assertSee('Our candidate');
    Livewire::test(VotesReport::class)->assertSee('Live Votes by Aspirant')->assertSee('Rival Two');
});

it('item 6: the breakdown rows link to a detail page that lists every aspirant', function () {
    $t = step8dTallies();
    $hq = User::factory()->create(['role' => 'chief_campaigner', 'is_active' => true]);
    $this->actingAs($hq);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    $rows = HqVoteTallyBreakdownPage::stationRowsStatic();
    expect($rows)->toHaveCount(2)
        ->and($rows[0])->toHaveKey('detail_url')
        ->and(collect($rows)->pluck('detail_url')->all())->toContain(HqTallyDetailPage::getUrl(['tally' => $t['a']->id]));

    $this->get(HqVoteTallyBreakdownPage::getUrl())
        ->assertOk()
        ->assertSee('Rival One')            // shown in the hover popover
        ->assertSee('Total Valid Votes')
        ->assertDontSee('Other Aspirants'); // the old wide column is gone

    $this->get(HqTallyDetailPage::getUrl(['tally' => $t['a']->id]))
        ->assertOk()
        ->assertSee('Alpha School')
        ->assertSee('Rival Two')
        ->assertSee('Silent Sam');
});

it('item 6: a non-HQ user cannot open the detail page', function () {
    $t = step8dTallies();
    $field = User::factory()->create(['role' => 'village_mobilizer', 'is_active' => true]);
    $this->actingAs($field);
    Filament::setCurrentPanel(Filament::getDefaultPanel());

    $this->get(HqTallyDetailPage::getUrl(['tally' => $t['a']->id]))->assertForbidden();
});

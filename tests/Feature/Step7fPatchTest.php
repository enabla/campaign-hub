<?php

use App\Filament\Pages\VotesReport;
use App\Filament\Widgets\VotesSummaryWidget;
use App\Models\VoteTally;
use App\Models\Ward;

function step7fTallies(): void
{
    $w1 = Ward::create(['name' => 'F1', 'sort_order' => 1]);
    $w2 = Ward::create(['name' => 'F2', 'sort_order' => 2]);

    foreach ([$w1, $w2] as $ward) {
        VoteTally::forceCreate([
            'ward_id' => $ward->id, 'polling_station_name' => 'Central Primary', 'candidate_name' => 'Our Candidate',
            'is_our_candidate' => true, 'votes_count' => 50, 'spoilt_votes' => 5, 'tally_level' => 'polling_station',
        ]);
    }

    // A constituency-level tally must not be added to station totals.
    VoteTally::forceCreate([
        'ward_id' => $w1->id, 'polling_station_name' => 'Constituency total', 'candidate_name' => 'Our Candidate',
        'is_our_candidate' => true, 'votes_count' => 1000, 'tally_level' => 'constituency',
    ]);
}

it('V7: same-named stations in different wards are counted separately', function () {
    step7fTallies();

    expect((new VotesSummaryWidget)->getMetrics()['stations'])->toBe(2);
    expect((new VotesReport)->getReportData()['stations'])->toBe(2)
        ->and((new VotesReport)->getReportData()['total_spoilt_votes'])->toBe(10);
});

it('V6: the report and the widget agree and ignore higher-level rows', function () {
    step7fTallies();

    $widget = (new VotesSummaryWidget)->getMetrics();
    $report = (new VotesReport)->getReportData();

    expect($widget['total_votes'])->toBe(100)
        ->and($report['total_votes'])->toBe(100)
        ->and($report['our_votes'])->toBe($widget['our_votes']);
});

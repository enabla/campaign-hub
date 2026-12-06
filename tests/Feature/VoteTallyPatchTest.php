<?php

use App\Filament\Widgets\VotesSummaryWidget;
use App\Models\VoteTally;
use Illuminate\Support\Facades\Schema;

it('V2: the is_verified column exists and verification fields are fillable', function () {
    expect(Schema::hasColumn('vote_tallies', 'is_verified'))->toBeTrue()
        ->and(Schema::hasColumn('vote_tallies', 'verified_by'))->toBeTrue();

    $tally = VoteTally::create([
        'polling_station_name' => 'Test Station',
        'candidate_name' => 'Our Candidate',
        'is_our_candidate' => true,
        'votes_count' => 10,
        'is_verified' => true,
    ]);

    expect($tally->fresh()->is_verified)->toBeTrue();
});

it('V1: the summary widget includes competitors votes in totals', function () {
    VoteTally::create([
        'polling_station_name' => 'Station A',
        'candidate_name' => 'Our Candidate',
        'is_our_candidate' => true,
        'votes_count' => 100,
        'other_aspirants' => [
            ['aspirant_name' => 'Rival One', 'party' => 'Party A', 'votes' => 60],
            ['aspirant_name' => 'Rival Two', 'party' => 'Independent', 'votes' => 40],
        ],
    ]);

    $metrics = (new VotesSummaryWidget)->getMetrics();

    expect($metrics['our_votes'])->toBe(100)
        ->and($metrics['total_votes'])->toBe(200)
        ->and((float) $metrics['share_percent'])->toBe(50.0);
});

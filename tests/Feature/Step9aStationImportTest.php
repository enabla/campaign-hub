<?php

use App\Models\Constituency;
use App\Models\County;
use App\Models\PollingStation;
use App\Models\Ward;
use App\Support\StationCodes;

function stationCsv(): string
{
    $path = tempnam(sys_get_temp_dir(), 'ps').'.csv';
    $lines = [
        'polling_station_code,name,reg_centre_code,reg_centre_name,registered_voters_2022,county_code,constituency_code,ward_code',
        '"001001000100101","BOMU PRIMARY SCHOOL - STREAM 1","001","BOMU PRIMARY SCHOOL","300","1","001","0001"',
        '"001001000100102","BOMU PRIMARY SCHOOL - STREAM 2","001","BOMU PRIMARY SCHOOL","250","1","001","0001"',
        '"001001000100201","NEW SCHOOL","002","NEW SCHOOL","100","1","001","0001"',
        '"001001000200101","UMOJA PRIMARY SCHOOL","001","UMOJA PRIMARY SCHOOL","400","1","001","0002"',
    ];
    file_put_contents($path, implode("\n", $lines)."\n");

    return $path;
}

function seedMombasaBits(): array
{
    $county = County::query()->create(['code' => 1, 'name' => 'Mombasa']);
    $con = Constituency::query()->create(['county_id' => $county->id, 'name' => 'Changamwe']);
    $w1 = Ward::query()->create(['constituency_id' => $con->id, 'name' => 'Port Reitz', 'slug' => 'port-reitz', 'sort_order' => 1]);
    $w2 = Ward::query()->create(['constituency_id' => $con->id, 'name' => 'Kipevu', 'slug' => 'kipevu', 'sort_order' => 2]);

    return [$con, $w1, $w2];
}

it('9b: every stream becomes its own station with its own 15-digit code', function () {
    [$con, $w1, $w2] = seedMombasaBits();
    $old = PollingStation::query()->create(['ward_id' => $w1->id, 'name' => 'Bomu Primary School']);
    $umoja = PollingStation::query()->create(['ward_id' => $w2->id, 'name' => 'Umoja Primary School', 'iebc_code' => 'HQ-CODE', 'registered_voters' => 999]);

    $this->artisan('stations:import', ['file' => stationCsv()])->assertExitCode(0);

    expect($con->fresh()->code)->toBe('001')
        ->and($w1->fresh()->code)->toBe('0001')
        ->and($w2->fresh()->code)->toBe('0002')
        // the older single-name station becomes Stream 1, so nothing is duplicated
        ->and($old->fresh()->iebc_code)->toBe('001001000100101')
        ->and($old->fresh()->name)->toBe('BOMU PRIMARY SCHOOL - Stream 1')
        ->and($old->fresh()->stream_number)->toBe(1)
        ->and($old->fresh()->registered_voters)->toBe(300)
        ->and(PollingStation::query()->where('iebc_code', '001001000100102')->value('name'))->toBe('BOMU PRIMARY SCHOOL - Stream 2')
        ->and(PollingStation::query()->where('iebc_code', '001001000100201')->value('name'))->toBe('NEW SCHOOL')
        // an HQ-entered code and voter count are never overwritten
        ->and($umoja->fresh()->iebc_code)->toBe('HQ-CODE')
        ->and($umoja->fresh()->registered_voters)->toBe(999)
        ->and(PollingStation::query()->where('ward_id', $w1->id)->count())->toBe(3)
        // a station with a different code on file is not duplicated
        ->and(PollingStation::query()->where('ward_id', $w2->id)->count())->toBe(1);

    // running it again changes nothing
    $this->artisan('stations:import', ['file' => stationCsv()])->assertExitCode(0);
    expect(PollingStation::query()->count())->toBe(4);
});

it('9b: a dry run writes nothing', function () {
    [$con, $w1] = seedMombasaBits();

    $this->artisan('stations:import', ['file' => stationCsv(), '--dry-run' => true])->assertExitCode(0);

    expect($con->fresh()->code)->toBeNull()
        ->and($w1->fresh()->code)->toBeNull()
        ->and(PollingStation::query()->count())->toBe(0);
});

it('9b: the data-entry pick-list offers each stream with its code and fills name and code', function () {
    [, $w1] = seedMombasaBits();
    $a = PollingStation::query()->create(['ward_id' => $w1->id, 'name' => 'X School - Stream 1', 'iebc_code' => '001001000100101']);
    PollingStation::query()->create(['ward_id' => $w1->id, 'name' => 'X School - Stream 2', 'iebc_code' => '001001000100102']);

    $options = StationCodes::optionsForWard($w1->id);

    expect($options)->toHaveCount(2)
        ->and($options[$a->id])->toBe('X School - Stream 1 (001001000100101)')
        ->and(StationCodes::details($a->id))->toBe(['name' => 'X School - Stream 1', 'code' => '001001000100101'])
        ->and(StationCodes::official($w1->id, 'x school - stream 2'))->toBe('001001000100102');
});

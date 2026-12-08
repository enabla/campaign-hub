<?php

namespace App\Console\Commands;

use App\Models\Constituency;
use App\Models\County;
use App\Models\PollingStation;
use App\Models\Ward;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Fills IEBC codes from the CitizenGuide.KE open-data CSV (IEBC 2022 snapshot).
 * Only blanks are filled; nothing already entered is overwritten.
 * Every stream is its own station (own IEBC code, own Form 34A-39A, own tally).
 */
class ImportIebcStations extends Command
{
    protected $signature = 'stations:import {file : Path to the CSV} {--dry-run : Show what would change and write nothing} {--no-create : Do not add stations that are missing}';

    protected $description = 'Fill county, constituency, ward and polling station IEBC codes from the open-data CSV';

    /** @var array<string,int> */
    private array $stats = [];

    /** @var list<array<string,string>> */
    private array $report = [];

    public function handle(): int
    {
        @ini_set('memory_limit', '1024M');
        @set_time_limit(0);

        $file = (string) $this->argument('file');
        if (! is_file($file)) {
            $this->error("File not found: {$file}");

            return self::FAILURE;
        }

        $dry = (bool) $this->option('dry-run');
        $rows = $this->readCsv($file);
        if ($rows === null) {
            return self::FAILURE;
        }

        $this->info(($dry ? 'DRY RUN - nothing will be written. ' : '').count($rows).' CSV rows read.');

        $run = function () use ($rows, $dry): void {
            $wardIdByCode = $this->assignAreaCodes($rows, $dry);
            $this->importStations($rows, $wardIdByCode, $dry);
        };

        if ($dry) {
            DB::beginTransaction();
            try {
                $run();
            } finally {
                DB::rollBack();
            }
        } else {
            DB::transaction($run);
        }

        $path = storage_path('app/station-import-report.csv');
        File::ensureDirectoryExists(dirname($path));
        $h = fopen($path, 'w');
        fputcsv($h, ['issue', 'detail', 'ward_code', 'reg_centre_code', 'name']);
        foreach ($this->report as $r) {
            fputcsv($h, [$r['issue'], $r['detail'] ?? '', $r['ward_code'] ?? '', $r['reg_centre_code'] ?? '', $r['name'] ?? '']);
        }
        fclose($h);

        ksort($this->stats);
        foreach ($this->stats as $k => $v) {
            $this->line(sprintf('  %-45s %s', $k, number_format($v)));
        }
        $this->info('Items needing a look: '.count($this->report)." (see {$path})");

        return self::SUCCESS;
    }

    /** @return list<array<string,string>>|null */
    private function readCsv(string $file): ?array
    {
        $h = fopen($file, 'r');
        $head = fgetcsv($h);
        if (! $head) {
            return null;
        }
        $head[0] = ltrim((string) $head[0], "\xEF\xBB\xBF");
        $need = ['polling_station_code', 'name', 'reg_centre_code', 'reg_centre_name', 'registered_voters_2022', 'county_code', 'constituency_code', 'ward_code'];
        if (array_diff($need, $head)) {
            $this->error('CSV columns missing: '.implode(', ', array_diff($need, $head)));

            return null;
        }
        $rows = [];
        while (($r = fgetcsv($h)) !== false) {
            if (count($r) === count($head)) {
                $rows[] = array_map('trim', array_combine($head, $r));
            }
        }
        fclose($h);

        return $rows;
    }

    private function norm(string $s): string
    {
        return preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower($s)) ? trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower($s))) : '';
    }

    private function bump(string $k, int $n = 1): void
    {
        $this->stats[$k] = ($this->stats[$k] ?? 0) + $n;
    }

    /**
     * County codes already exist. Constituency and ward codes follow IEBC order in database/data/data.json
     * (constituencies 001-290, wards 0001-1450); each is checked against the CSV before it is used.
     *
     * @return array<string,int> ward code => ward id
     */
    private function assignAreaCodes(array $rows, bool $dry): array
    {
        $json = json_decode((string) File::get(database_path('data/data.json')), true, 512, JSON_THROW_ON_ERROR);

        $csvWards = [];
        $csvCounty = [];
        $csvWardNames = [];
        foreach ($rows as $r) {
            $con = (int) $r['constituency_code'];
            $csvWards[$con][(int) $r['ward_code']] = true;
            $csvCounty[$con] = (int) $r['county_code'];
            $csvWardNames[(int) $r['ward_code']][$this->norm($r['reg_centre_name'])] = true;
        }

        $wardIdByCode = [];
        $conNo = 0;
        $wardNo = 0;

        foreach ($json as $i => $countyJson) {
            $countyCode = $i + 1;
            $county = County::query()->where('code', $countyCode)->first();

            foreach ($countyJson['constituencies'] ?? [] as $conJson) {
                $conNo++;
                $expected = range($wardNo + 1, $wardNo + count($conJson['wards'] ?? []));
                $wardStart = $wardNo;
                $wardNo += count($conJson['wards'] ?? []);

                $constituency = $county
                    ? Constituency::query()->where('county_id', $county->id)->get()->first(fn ($c) => $this->norm($c->name) === $this->norm($conJson['name']))
                    : null;

                if (! $constituency) {
                    $this->bump('constituencies not found in your database');
                    $this->report[] = ['issue' => 'constituency not in database', 'detail' => $conJson['name']];

                    continue;
                }

                $conCode = str_pad((string) $conNo, 3, '0', STR_PAD_LEFT);
                if (blank($constituency->code)) {
                    $this->bump('constituency codes filled');
                    $constituency->forceFill(['code' => $conCode])->save();
                } elseif ($constituency->code !== $conCode) {
                    $this->report[] = ['issue' => 'constituency has a different code already', 'detail' => "{$constituency->name}: has {$constituency->code}, IEBC {$conCode}"];
                }

                $present = isset($csvWards[$conNo]) ? array_keys($csvWards[$conNo]) : [];
                $ok = ($csvCounty[$conNo] ?? $countyCode) === $countyCode && array_diff($present, $expected) === [];
                $explicit = null;
                if (! $ok) {
                    // The CSV numbers this constituency's wards differently from the bundled order:
                    // match each ward to a CSV ward by the names of its polling centres, and only if every ward matches clearly.
                    $explicit = $this->matchWardsByCentreNames($conJson['wards'] ?? [], $present, $csvWardNames);
                    if ($explicit === null) {
                        $this->bump('constituencies skipped for ward codes (order differs)');
                        $this->report[] = ['issue' => 'ward codes not assigned: CSV ward numbering differs from the bundled order', 'detail' => $conJson['name']];

                        continue;
                    }
                    $this->bump('constituencies matched by centre names');
                }

                $dbWards = Ward::query()->where('constituency_id', $constituency->id)->get();
                foreach ($conJson['wards'] as $k => $wardJson) {
                    $wCode = str_pad((string) ($explicit[$k] ?? ($wardStart + $k + 1)), 4, '0', STR_PAD_LEFT);
                    $ward = $dbWards->first(fn ($w) => $this->norm($w->name) === $this->norm($wardJson['name']));
                    if (! $ward) {
                        $this->bump('wards not found in your database');
                        $this->report[] = ['issue' => 'ward not in database', 'detail' => "{$conJson['name']} / {$wardJson['name']}", 'ward_code' => $wCode];

                        continue;
                    }
                    if (blank($ward->code)) {
                        $this->bump('ward codes filled');
                        $ward->forceFill(['code' => $wCode])->save();
                    } elseif ($ward->code !== $wCode) {
                        $this->report[] = ['issue' => 'ward has a different code already', 'detail' => "{$ward->name}: has {$ward->code}, IEBC {$wCode}", 'ward_code' => $wCode];

                        continue;
                    }
                    $wardIdByCode[$wCode] = $ward->id;
                }
            }
        }

        return $wardIdByCode;
    }

    /**
     * @param  list<array<string,mixed>>  $wards  bundled wards of one constituency, with their polling stations
     * @param  list<int>  $csvWardCodes  ward codes the CSV lists for this constituency
     * @param  array<int,array<string,bool>>  $csvWardNames  CSV ward code => set of normalised centre names
     * @return array<int,int>|null  bundled ward index => CSV ward code, or null unless every ward matches clearly
     */
    private function matchWardsByCentreNames(array $wards, array $csvWardCodes, array $csvWardNames): ?array
    {
        if (count($wards) === 0 || count($csvWardCodes) < count($wards)) {
            return null;
        }

        $result = [];
        $used = [];
        foreach ($wards as $k => $w) {
            $names = [];
            foreach ($w['pollingStations'] ?? [] as $st) {
                $names[$this->norm((string) ($st['name'] ?? ''))] = true;
            }
            if (count($names) < 5) {
                return null;
            }

            $best = null;
            $bestScore = 0.0;
            $second = 0.0;
            foreach ($csvWardCodes as $code) {
                $score = count(array_intersect_key($names, $csvWardNames[$code] ?? [])) / count($names);
                if ($score > $bestScore) {
                    $second = $bestScore;
                    $bestScore = $score;
                    $best = $code;
                } elseif ($score > $second) {
                    $second = $score;
                }
            }

            if ($best === null || $bestScore < 0.8 || $second > 0.3 || isset($used[$best])) {
                return null;
            }
            $used[$best] = true;
            $result[$k] = $best;
        }

        return $result;
    }

    private function importStations(array $rows, array $wardIdByCode, bool $dry): void
    {
        // Plain arrays and batch inserts keep memory low: there are about 46,000 streams.
        $centres = [];
        foreach ($rows as $r) {
            $centres[$r['ward_code'].'|'.$r['reg_centre_code']][] = $r;
        }

        $stations = [];
        $byCode = [];
        $namesTaken = [];
        foreach (DB::table('polling_stations')->select(['id', 'ward_id', 'name', 'iebc_code', 'reg_centre_code', 'reg_centre_name', 'stream_number', 'registered_voters'])->cursor() as $s) {
            $stations[$s->id] = (array) $s;
            $namesTaken[$s->ward_id][$this->norm((string) $s->name)] = $s->id;
            if (filled($s->iebc_code)) {
                $byCode[$s->iebc_code] = $s->id;
            }
        }

        $tallied = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('vote_tallies')) {
            foreach (DB::table('vote_tallies')->whereNotNull('polling_station_name')->distinct()->select(['ward_id', 'polling_station_name'])->cursor() as $t) {
                $tallied[$t->ward_id.'|'.$t->polling_station_name] = true;
            }
        }

        $newRows = [];
        $nextTempId = -1;
        $now = now();
        $flush = function () use (&$newRows, $dry): void {
            if ($newRows) {
                foreach (array_chunk($newRows, 500) as $chunk) {
                    DB::table('polling_stations')->insert($chunk);
                }
                $newRows = [];
            }
        };

        foreach ($centres as $streams) {
            usort($streams, fn ($a, $b) => strcmp($a['polling_station_code'], $b['polling_station_code']));
            $first = $streams[0];
            $wardCode = str_pad($first['ward_code'], 4, '0', STR_PAD_LEFT);
            $wardId = $wardIdByCode[$wardCode] ?? null;
            $centreName = trim($first['reg_centre_name']) !== '' ? trim($first['reg_centre_name']) : trim($first['name']);
            $multi = count($streams) > 1;

            if (! $wardId) {
                $this->bump('streams skipped: ward not matched', count($streams));
                $this->report[] = ['issue' => 'centre skipped, ward not matched', 'ward_code' => $wardCode, 'reg_centre_code' => $first['reg_centre_code'], 'name' => $centreName];

                continue;
            }

            foreach ($streams as $row) {
                $code = $row['polling_station_code'];
                $streamNo = (int) substr($code, -2);
                $name = $multi ? $centreName.' - Stream '.$streamNo : $centreName;
                $voters = (int) $row['registered_voters_2022'];
                $fill = ['reg_centre_code' => $row['reg_centre_code'], 'reg_centre_name' => $centreName, 'stream_number' => $streamNo];

                // 1. Already recorded with this code.
                $existingId = $byCode[$code] ?? null;

                // 2. Recorded earlier without a code: under the stream name, or (first stream) the plain centre name.
                if ($existingId === null) {
                    $candidate = $namesTaken[$wardId][$this->norm($name)] ?? (($streamNo === 1 || ! $multi) ? ($namesTaken[$wardId][$this->norm($centreName)] ?? null) : null);
                    if ($candidate !== null && isset($stations[$candidate])) {
                        if (blank($stations[$candidate]['iebc_code']) || $stations[$candidate]['iebc_code'] === $code) {
                            $existingId = $candidate;
                        } else {
                            // Same name but a different code already entered: leave it alone and flag it, never duplicate it.
                            $this->bump('left alone: same name, different code on file');
                            $this->report[] = ['issue' => 'station kept as is: name matches but code differs', 'detail' => 'on file '.$stations[$candidate]['iebc_code'].' / IEBC '.$code, 'ward_code' => $wardCode, 'reg_centre_code' => $first['reg_centre_code'], 'name' => $stations[$candidate]['name']];

                            continue;
                        }
                    }
                }

                if ($existingId !== null && isset($stations[$existingId])) {
                    $ex = $stations[$existingId];
                    $update = [];
                    foreach ($fill as $k => $v) {
                        if (blank($ex[$k])) {
                            $update[$k] = $v;
                        }
                    }
                    if (blank($ex['iebc_code'])) {
                        $update['iebc_code'] = $code;
                        $byCode[$code] = $existingId;
                        $this->bump('station codes filled');
                    }
                    if (blank($ex['registered_voters']) && $voters > 0) {
                        $update['registered_voters'] = $voters;
                    }
                    // An older single-name station becomes the stream-named one, unless votes were recorded under the old name.
                    if ($multi && $this->norm((string) $ex['name']) === $this->norm($centreName)) {
                        if (isset($tallied[$wardId.'|'.$ex['name']])) {
                            $this->report[] = ['issue' => 'kept old name: tallies already recorded under it', 'ward_code' => $wardCode, 'reg_centre_code' => $first['reg_centre_code'], 'name' => $ex['name']];
                        } elseif (! isset($namesTaken[$wardId][$this->norm($name)])) {
                            $update['name'] = $name;
                            $namesTaken[$wardId][$this->norm($name)] = $existingId;
                        }
                    }
                    if ($update) {
                        $this->bump('existing stations updated');
                        DB::table('polling_stations')->where('id', $existingId)->update($update + ['updated_at' => $now]);
                        $stations[$existingId] = $update + $ex;
                    } else {
                        $this->bump('existing stations already complete');
                    }

                    continue;
                }

                if ($this->option('no-create')) {
                    $this->bump('missing streams (not added, --no-create)');

                    continue;
                }

                // Two different centres in one ward can share a name: tell them apart by centre code.
                if (isset($namesTaken[$wardId][$this->norm($name)])) {
                    $name .= ' (centre '.$row['reg_centre_code'].')';
                }

                $newRows[] = $fill + [
                    'ward_id' => $wardId,
                    'name' => $name,
                    'iebc_code' => $code,
                    'registered_voters' => $voters > 0 ? $voters : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $byCode[$code] = $nextTempId;
                $namesTaken[$wardId][$this->norm($name)] = $nextTempId--;
                $this->bump('stations (streams) added');
            }
        }

        $flush();
    }
}

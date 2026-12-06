<?php

namespace Database\Seeders;

use App\Models\Constituency;
use App\Models\County;
use App\Models\PollingStation;
use App\Models\Ward;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PollingStationSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/data.json');
        abort_unless(File::exists($path), 404, "Missing {$path}");

        /** @var list<array{name: string, constituencies: list<array{name: string, wards: list<array{name: string, pollingStations?: list<array{name: string}>}>}>}> $counties */
        $counties = json_decode((string) File::get($path), true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($counties): void {
            foreach ($counties as $countyIndex => $countyItem) {
                $countyName = $this->cleanName((string) ($countyItem['name'] ?? ''));
                if ($countyName === '') {
                    continue;
                }

                $county = County::query()->firstOrCreate(
                    ['name' => $countyName],
                    ['code' => $countyIndex + 1]
                );

                foreach ($countyItem['constituencies'] ?? [] as $constituencyItem) {
                    $constituencyName = $this->cleanName((string) ($constituencyItem['name'] ?? ''));
                    if ($constituencyName === '') {
                        continue;
                    }

                    $constituency = Constituency::query()->firstOrCreate([
                        'county_id' => $county->id,
                        'name' => $constituencyName,
                    ]);

                    foreach ($constituencyItem['wards'] ?? [] as $wardItem) {
                        $wardName = $this->cleanName((string) ($wardItem['name'] ?? ''));
                        if ($wardName === '') {
                            continue;
                        }

                        $ward = Ward::query()
                            ->where('constituency_id', $constituency->id)
                            ->where('name', $wardName)
                            ->first();

                        if (! $ward) {
                            $ward = Ward::query()->create([
                                'constituency_id' => $constituency->id,
                                'name' => $wardName,
                                'slug' => $this->uniqueWardSlug($wardName, $constituency->name),
                            ]);
                        } elseif (empty($ward->slug)) {
                            $ward->update([
                                'slug' => $this->uniqueWardSlug($wardName, $constituency->name, $ward->id),
                            ]);
                        }

                        foreach ($wardItem['pollingStations'] ?? [] as $stationItem) {
                            $stationName = $this->cleanName((string) ($stationItem['name'] ?? ''));
                            if ($stationName === '') {
                                continue;
                            }

                            PollingStation::query()->firstOrCreate(
                                [
                                    'ward_id' => $ward->id,
                                    'name' => $stationName,
                                ],
                                [
                                    'aspirant_votes' => null,
                                    'total_votes_cast' => null,
                                    'total_votes_spoilt' => null,
                                    'agent_name' => null,
                                    'agent_phone' => null,
                                ]
                            );
                        }
                    }
                }
            }
        });
    }

    private function uniqueWardSlug(string $wardName, string $constituencyName, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($wardName) ?: 'ward';

        $isTaken = fn (string $candidate): bool => Ward::query()
            ->where('slug', $candidate)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();

        if (! $isTaken($baseSlug)) {
            return $baseSlug;
        }

        $scopedSlug = Str::slug("{$wardName}-{$constituencyName}") ?: "{$baseSlug}-ward";
        if (! $isTaken($scopedSlug)) {
            return $scopedSlug;
        }

        $counter = 2;
        while ($isTaken("{$scopedSlug}-{$counter}")) {
            $counter++;
        }

        return "{$scopedSlug}-{$counter}";
    }

    private function cleanName(string $value): string
    {
        $cleaned = trim($value);
        $cleaned = trim($cleaned, "'\"");
        $cleaned = str_replace("''", "'", $cleaned);
        $cleaned = preg_replace('/\s+/', ' ', $cleaned) ?? $cleaned;
        $cleaned = rtrim($cleaned, '.');

        return Str::title($cleaned);
    }
}
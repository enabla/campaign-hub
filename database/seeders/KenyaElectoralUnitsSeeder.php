<?php

namespace Database\Seeders;

use App\Models\Constituency;
use App\Models\County;
use App\Models\Ward;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class KenyaElectoralUnitsSeeder extends Seeder
{
    public function run(): void
    {
        $jsonPath = database_path('data/kenya_electoral_units.json');

        // A data file replaces the built-in list only if it is complete (all 47 counties);
        // the small sample file would otherwise silently leave almost every area out.
        $fromFile = File::exists($jsonPath)
            ? json_decode((string) File::get($jsonPath), true, 512, JSON_THROW_ON_ERROR)
            : null;

        $structure = (is_array($fromFile) && count($fromFile) >= 47)
            ? $fromFile
            : $this->defaultCountiesAndConstituencies();

        DB::transaction(function () use ($structure): void {
            foreach ($structure as $countyData) {
                $county = County::query()->updateOrCreate(
                    ['code' => (int) $countyData['code']],
                    ['name' => trim((string) $countyData['name'])]
                );

                foreach ($countyData['constituencies'] ?? [] as $constituencyData) {
                    $constituencyName = is_string($constituencyData)
                        ? trim($constituencyData)
                        : trim((string) ($constituencyData['name'] ?? ''));

                    if ($constituencyName === '') {
                        continue;
                    }

                    $constituency = Constituency::query()->updateOrCreate(
                        [
                            'county_id' => $county->id,
                            'name' => $constituencyName,
                        ],
                        []
                    );

                    $wards = is_array($constituencyData) ? ($constituencyData['wards'] ?? []) : [];

                    foreach ($wards as $wardEntry) {
                        $wardName = is_string($wardEntry)
                            ? trim($wardEntry)
                            : trim((string) ($wardEntry['name'] ?? ''));

                        if ($wardName === '') {
                            continue;
                        }

                        Ward::query()->updateOrCreate(
                            [
                                'constituency_id' => $constituency->id,
                                'name' => $wardName,
                            ],
                            []
                        );
                    }
                }
            }
        });

        $this->command?->info(sprintf(
            'Seeded: %d counties, %d constituencies, %d wards (wards come from PollingStationSeeder / data.json).',
            County::query()->count(),
            Constituency::query()->count(),
            Ward::query()->count()
        ));
    }

    /**
     * All 47 Kenyan counties and 290 constituencies ordered by IEBC county code.
     *
     * @return list<array{code: int, name: string, constituencies: list<string>}>
     */
    private function defaultCountiesAndConstituencies(): array
    {
        return [
            ['code' => 1, 'name' => 'Mombasa', 'constituencies' => ['Changamwe', 'Jomvu', 'Kisauni', 'Nyali', 'Likoni', 'Mvita']],
            ['code' => 2, 'name' => 'Kwale', 'constituencies' => ['Msambweni', 'Lungalunga', 'Matuga', 'Kinango']],
            ['code' => 3, 'name' => 'Kilifi', 'constituencies' => ['Kilifi North', 'Kilifi South', 'Kaloleni', 'Rabai', 'Ganze', 'Malindi', 'Magarini']],
            ['code' => 4, 'name' => 'Tana River', 'constituencies' => ['Garsen', 'Galole', 'Bura']],
            ['code' => 5, 'name' => 'Lamu', 'constituencies' => ['Lamu East', 'Lamu West']],
            ['code' => 6, 'name' => 'Taita Taveta', 'constituencies' => ['Taveta', 'Wundanyi', 'Mwatate', 'Voi']],
            ['code' => 7, 'name' => 'Garissa', 'constituencies' => ['Garissa Township', 'Balambala', 'Lagdera', 'Dadaab', 'Fafi', 'Ijara']],
            ['code' => 8, 'name' => 'Wajir', 'constituencies' => ['Wajir North', 'Wajir East', 'Wajir Tarbaj', 'Wajir West', 'Eldas', 'Wajir South']],
            ['code' => 9, 'name' => 'Mandera', 'constituencies' => ['Mandera West', 'Banisa', 'Mandera North', 'Mandera South', 'Mandera East', 'Lafey']],
            ['code' => 10, 'name' => 'Marsabit', 'constituencies' => ['Moyale', 'North Horr', 'Saku', 'Laisamis']],
            ['code' => 11, 'name' => 'Isiolo', 'constituencies' => ['Isiolo North', 'Isiolo South']],
            ['code' => 12, 'name' => 'Meru', 'constituencies' => ['Igembe South', 'Igembe Central', 'Igembe North', 'Tigania West', 'Tigania East', 'North Imenti', 'Buuri', 'Central Imenti', 'South Imenti']],
            ['code' => 13, 'name' => 'Tharaka-Nithi', 'constituencies' => ['Maara', 'Chuka/Igambang\'ombe', 'Tharaka']],
            ['code' => 14, 'name' => 'Embu', 'constituencies' => ['Manyatta', 'Runyenjes', 'Mbeere South', 'Mbeere North']],
            ['code' => 15, 'name' => 'Kitui', 'constituencies' => ['Mwingi North', 'Mwingi Central', 'Mwingi South', 'Kitui West', 'Kitui Central', 'Kitui Rural', 'Kitui South', 'Kitui East']],
            ['code' => 16, 'name' => 'Machakos', 'constituencies' => ['Masinga', 'Yatta', 'Kangundo', 'Matungulu', 'Kathiani', 'Mavoko', 'Machakos Town', 'Mwala']],
            ['code' => 17, 'name' => 'Makueni', 'constituencies' => ['Mbooni', 'Kilome', 'Kaiti', 'Makueni', 'Kibwezi West', 'Kibwezi East']],
            ['code' => 18, 'name' => 'Nyandarua', 'constituencies' => ['Kinangop', 'Kipipiri', 'Ol Kalou', 'Ol Jorok', 'Ndaragwa']],
            ['code' => 19, 'name' => 'Nyeri', 'constituencies' => ['Tetu', 'Kieni', 'Mathira', 'Othaya', 'Mukurweini', 'Nyeri Town']],
            ['code' => 20, 'name' => 'Kirinyaga', 'constituencies' => ['Mwea', 'Gichugu', 'Ndia', 'Kirinyaga Central']],
            ['code' => 21, 'name' => 'Murang\'a', 'constituencies' => ['Kangema', 'Mathioya', 'Kiharu', 'Kigumo', 'Maragwa', 'Kandara', 'Gatanga']],
            ['code' => 22, 'name' => 'Kiambu', 'constituencies' => ['Gatundu South', 'Gatundu North', 'Juja', 'Thika Town', 'Ruiru', 'Githunguri', 'Kiambu', 'Kiambaa', 'Kabete', 'Kikuyu', 'Limuru', 'Lari']],
            ['code' => 23, 'name' => 'Turkana', 'constituencies' => ['Turkana North', 'Turkana West', 'Turkana Central', 'Loima', 'Turkana South', 'Turkana East']],
            ['code' => 24, 'name' => 'West Pokot', 'constituencies' => ['Kapenguria', 'Sigor', 'Kacheliba', 'Pokot South']],
            ['code' => 25, 'name' => 'Samburu', 'constituencies' => ['Samburu West', 'Samburu North', 'Samburu East']],
            ['code' => 26, 'name' => 'Trans Nzoia', 'constituencies' => ['Kwanza', 'Endebess', 'Saboti', 'Kiminini', 'Cherangany']],
            ['code' => 27, 'name' => 'Uasin Gishu', 'constituencies' => ['Soy', 'Turbo', 'Moiben', 'Ainabkoi', 'Kapseret', 'Kesses']],
            ['code' => 28, 'name' => 'Elgeyo/Marakwet', 'constituencies' => ['Marakwet East', 'Marakwet West', 'Keiyo North', 'Keiyo South']],
            ['code' => 29, 'name' => 'Nandi', 'constituencies' => ['Tinderet', 'Aldai', 'Nandi Hills', 'Chesumei', 'Emgwen', 'Mosop']],
            ['code' => 30, 'name' => 'Baringo', 'constituencies' => ['Tiaty', 'Baringo North', 'Baringo Central', 'Baringo South', 'Mogotio', 'Eldama Ravine']],
            ['code' => 31, 'name' => 'Laikipia', 'constituencies' => ['Laikipia West', 'Laikipia East', 'Laikipia North']],
            ['code' => 32, 'name' => 'Nakuru', 'constituencies' => ['Molo', 'Njoro', 'Naivasha', 'Gilgil', 'Kuresoi South', 'Kuresoi North', 'Subukia', 'Rongai', 'Bahati', 'Nakuru Town West', 'Nakuru Town East']],
            ['code' => 33, 'name' => 'Narok', 'constituencies' => ['Kilgoris', 'Emurua Dikirr', 'Narok North', 'Narok East', 'Narok South', 'Narok West']],
            ['code' => 34, 'name' => 'Kajiado', 'constituencies' => ['Kajiado North', 'Kajiado Central', 'Kajiado East', 'Kajiado West', 'Kajiado South']],
            ['code' => 35, 'name' => 'Kericho', 'constituencies' => ['Kipkelion East', 'Kipkelion West', 'Ainamoi', 'Bureti', 'Belgut', 'Sigowet/Soin']],
            ['code' => 36, 'name' => 'Bomet', 'constituencies' => ['Sotik', 'Chepalungu', 'Bomet East', 'Bomet Central', 'Konoin']],
            ['code' => 37, 'name' => 'Kakamega', 'constituencies' => ['Lugari', 'Likuyani', 'Malava', 'Lurambi', 'Navakholo', 'Mumias West', 'Mumias East', 'Matungu', 'Butere', 'Khwisero', 'Shinyalu', 'Ikolomani']],
            ['code' => 38, 'name' => 'Vihiga', 'constituencies' => ['Vihiga', 'Sabatia', 'Hamisi', 'Luanda', 'Emuhaya']],
            ['code' => 39, 'name' => 'Bungoma', 'constituencies' => ['Mt. Elgon', 'Sirisia', 'Kabuchai', 'Bumula', 'Kanduyi', 'Webuye East', 'Webuye West', 'Kimilili', 'Tongaren']],
            ['code' => 40, 'name' => 'Busia', 'constituencies' => ['Teso North', 'Teso South', 'Nambale', 'Matayos', 'Butula', 'Funyula', 'Budalangi']],
            ['code' => 41, 'name' => 'Siaya', 'constituencies' => ['Ugenya', 'Ugunja', 'Alego Usonga', 'Gem', 'Bondo', 'Rarieda']],
            ['code' => 42, 'name' => 'Kisumu', 'constituencies' => ['Kisumu East', 'Kisumu West', 'Kisumu Central', 'Seme', 'Nyando', 'Muhoroni', 'Nyakach']],
            ['code' => 43, 'name' => 'Homa Bay', 'constituencies' => ['Kasipul', 'Kabondo Kasipul', 'Karachuonyo', 'Rangwe', 'Homa Bay Town', 'Ndhiwa', 'Suba North', 'Suba South']],
            ['code' => 44, 'name' => 'Migori', 'constituencies' => ['Rongo', 'Awendo', 'Suna East', 'Suna West', 'Uriri', 'Nyatike', 'Kuria West', 'Kuria East']],
            ['code' => 45, 'name' => 'Kisii', 'constituencies' => ['Bonchari', 'South Mugirango', 'Bomachoge Borabu', 'Bomachoge Chache', 'Bobasi', 'Nyamarambe', 'Nyaribari Masaba', 'Nyaribari Chache', 'Kitutu Chache North', 'Kitutu Chache South']],
            ['code' => 46, 'name' => 'Nyamira', 'constituencies' => ['Kitutu Masaba', 'West Mugirango', 'North Mugirango', 'Borabu']],
            ['code' => 47, 'name' => 'Nairobi City', 'constituencies' => ['Westlands', 'Dagoretti North', 'Dagoretti South', 'Lang\'ata', 'Kibra', 'Roysambu', 'Kasarani', 'Ruaraka', 'Embakasi South', 'Embakasi North', 'Embakasi Central', 'Embakasi East', 'Embakasi West', 'Makadara', 'Kamukunji', 'Starehe', 'Mathare']],
        ];
    }
}
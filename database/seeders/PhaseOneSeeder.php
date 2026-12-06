<?php

namespace Database\Seeders;

use App\Models\CampaignSetting;
use App\Models\Sector;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PhaseOneSeeder extends Seeder
{
    public function run(): void
    {
        // Demo data only: it must never run against a real campaign.
        if (app()->isProduction()) {
            $this->command?->error('PhaseOneSeeder is demo data and refuses to run in production.');

            return;
        }

        // Fill only settings that are still empty, so real settings are never overwritten.
        $setting = CampaignSetting::current();
        $defaults = [
            'candidate_name' => 'Hon. Candidate Name',
            'seat_title_en' => 'Member of Parliament',
            'seat_title_sw' => 'Mbunge',
            'candidate_mode' => 'incumbent',
            'slogan_en' => 'Service, Accountability, Progress',
            'slogan_sw' => 'Huduma, Uwajibikaji, Maendeleo',
        ];
        $setting->update(array_filter($defaults, fn ($value, $key) => blank($setting->{$key}), ARRAY_FILTER_USE_BOTH));

        // A random password, never printed. Use "Forgot password" to sign in.
        User::firstOrCreate(
            ['email' => 'leader@campaign.co.ke'],
            [
                'name' => 'Campaign Leader',
                'phone' => '254700000001',
                'password' => Hash::make(\Illuminate\Support\Str::random(32)),
                'role' => 'chief_campaigner',
                'team_role' => 'aspirant',
                'is_active' => true,
            ]
        );

        $wards = [
            'Central Ward' => ['Town Center', 'Kiamutugu', 'Githakwa'],
            'North Ward' => ['Kiganjo', 'Gatitu', 'Kiandu'],
            'South Ward' => ['Aguthi', 'Gaaki', 'Mukurwe'],
        ];

        $wardOrder = 1;
        foreach ($wards as $wardName => $villages) {
            $ward = Ward::firstOrCreate(['name' => $wardName], ['sort_order' => $wardOrder++]);
            foreach ($villages as $idx => $villageName) {
                $ward->villages()->firstOrCreate(
                    ['name' => $villageName],
                    ['sort_order' => $idx + 1]
                );
            }
        }

        $sectors = [
            ['agriculture', 'Coffee Farmers', 'Wakulima wa Kahawa', 'Better factory governance, subsidized inputs, and direct market access.', true],
            ['agriculture', 'Milk & Dairy Farmers', 'Wakulima wa Maziwa', 'Cold-chain cooling plants, AI breeding subsidies, and cooperative support.', true],
            ['agriculture', 'Avocado & Macadamia', 'Parachichi na Macadamia', 'Certified seedlings, extension officers, and fair export aggregation.', false],
            ['infrastructure', 'Roads & Bridges', 'Barabara na Madaraja', 'All-weather rural access roads connecting farms to local markets.', true],
            ['infrastructure', 'Clean Drinking Water', 'Maji Safi ya Kunywa', 'Last-mile piped water connections, boreholes, and irrigation schemes.', true],
            ['social', 'School Fees & Bursaries', 'Karo za Shule na Basari', 'Transparent, needs-based bursary disbursement for needy students.', true],
            ['social', 'Hospitals & Dispensaries', 'Hospitali na Zahanati', 'Stocked local clinics, maternity wings, and ambulance readiness.', false],
            ['social', 'The Elderly & Widows', 'Wazee na Wajane', 'Social protection enrollment, healthcare cover, and dignity support.', false],
            ['economy', 'Youth Employment & Skills', 'Ajira na Ujuzi wa Vijana', 'TVET scholarships, digital hubs, and micro-enterprise seed grants.', true],
        ];

        foreach ($sectors as $i => [$group, $en, $sw, $summary, $featured]) {
            Sector::firstOrCreate(
                ['title_en' => $en],
                [
                    'category_group' => $group,
                    'title_sw' => $sw,
                    'summary_en' => $summary,
                    'body_en' => "<p>{$summary}</p>",
                    'is_featured' => $featured,
                    'sw_status' => 'approved',
                    'sort_order' => $i + 1,
                ]
            );
        }
    }
}
<?php

namespace Database\Seeders;

use App\Models\InterestGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InterestGroupSeeder extends Seeder
{
    public function run(): void
    {
        if (! class_exists(InterestGroup::class) || ! Schema::hasTable('interest_groups')) {
            return;
        }

        $hasSlug = Schema::hasColumn('interest_groups', 'slug');
        $hasName = Schema::hasColumn('interest_groups', 'name');
        $hasNameEn = Schema::hasColumn('interest_groups', 'name_en');
        $hasNameSw = Schema::hasColumn('interest_groups', 'name_sw');
        $hasCategory = Schema::hasColumn('interest_groups', 'category');
        $hasGroupType = Schema::hasColumn('interest_groups', 'group_type');
        $hasSortOrder = Schema::hasColumn('interest_groups', 'sort_order');
        $hasIsActive = Schema::hasColumn('interest_groups', 'is_active');
        $hasWardId = Schema::hasColumn('interest_groups', 'ward_id');

        $fallbackWardId = null;
        if ($hasWardId && Schema::hasTable('wards')) {
            $fallbackWardId = DB::table('wards')->orderBy('id')->value('id');
        }

        $groups = [
            ['name' => 'Teachers', 'name_en' => 'Teachers', 'name_sw' => 'Walimu', 'slug' => 'teachers', 'category' => 'education', 'group_type' => 'education', 'sort_order' => 10],
            ['name' => 'Bodaboda Operators', 'name_en' => 'Bodaboda Operators', 'name_sw' => 'Waendeshaji Bodaboda', 'slug' => 'bodaboda-operators', 'category' => 'transport', 'group_type' => 'transport', 'sort_order' => 20],
            ['name' => 'Coffee Farmers', 'name_en' => 'Coffee Farmers', 'name_sw' => 'Wakulima wa Kahawa', 'slug' => 'coffee-farmers', 'category' => 'agriculture', 'group_type' => 'agriculture', 'sort_order' => 30],
            ['name' => 'Milk / Dairy Farmers', 'name_en' => 'Milk / Dairy Farmers', 'name_sw' => 'Wakulima wa Maziwa', 'slug' => 'milk-dairy-farmers', 'category' => 'agriculture', 'group_type' => 'agriculture', 'sort_order' => 40],
            ['name' => 'Tea Farmers', 'name_en' => 'Tea Farmers', 'name_sw' => 'Wakulima wa Majani Chai', 'slug' => 'tea-farmers', 'category' => 'agriculture', 'group_type' => 'agriculture', 'sort_order' => 50],
            ['name' => 'Youths', 'name_en' => 'Youths', 'name_sw' => 'Vijana', 'slug' => 'youths', 'category' => 'demographic', 'group_type' => 'demographic', 'sort_order' => 60],
            ['name' => 'Women Groups', 'name_en' => 'Women Groups', 'name_sw' => 'Vikundi vya Wanawake', 'slug' => 'women-groups', 'category' => 'demographic', 'group_type' => 'demographic', 'sort_order' => 70],
            ['name' => 'Persons with Disabilities (PWD)', 'name_en' => 'Persons with Disabilities (PWD)', 'name_sw' => 'Watu Wenye Ulemavu', 'slug' => 'persons-with-disabilities', 'category' => 'demographic', 'group_type' => 'demographic', 'sort_order' => 80],
            ['name' => 'Churches & Faith Leaders', 'name_en' => 'Churches & Faith Leaders', 'name_sw' => 'Makanisa na Viongozi wa Dini', 'slug' => 'churches-faith-leaders', 'category' => 'faith', 'group_type' => 'faith', 'sort_order' => 90],
            ['name' => 'Traders, SMEs & Jua Kali', 'name_en' => 'Traders, SMEs & Jua Kali', 'name_sw' => 'Wafanyabiashara na Jua Kali', 'slug' => 'traders-smes-jua-kali', 'category' => 'business', 'group_type' => 'business', 'sort_order' => 100],
        ];

        foreach ($groups as $group) {
            $payload = [];
            if ($hasName) {
                $payload['name'] = $group['name'];
            }
            if ($hasNameEn) {
                $payload['name_en'] = $group['name_en'];
            }
            if ($hasNameSw) {
                $payload['name_sw'] = $group['name_sw'];
            }
            if ($hasCategory) {
                $payload['category'] = $group['category'];
            }
            if ($hasGroupType) {
                $payload['group_type'] = $group['group_type'];
            }
            if ($hasSortOrder) {
                $payload['sort_order'] = $group['sort_order'];
            }
            if ($hasIsActive) {
                $payload['is_active'] = true;
            }
            if ($hasSlug) {
                $payload['slug'] = $group['slug'];
            }
            if ($hasWardId && $fallbackWardId !== null) {
                $payload['ward_id'] = $fallbackWardId;
            }

            if ($hasSlug) {
                InterestGroup::query()->updateOrCreate(['slug' => $group['slug']], $payload);
            } elseif ($hasNameEn) {
                InterestGroup::query()->updateOrCreate(['name_en' => $group['name_en']], $payload);
            } elseif ($hasName) {
                InterestGroup::query()->updateOrCreate(['name' => $group['name']], $payload);
            } else {
                InterestGroup::query()->firstOrCreate($payload);
            }
        }
    }
}

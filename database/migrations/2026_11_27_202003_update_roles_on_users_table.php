<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add 'chief_campaigner' while keeping 'leader' and all existing enum options
        DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` ENUM(
            'leader',
            'chief_campaigner',
            'pa',
            'regional_coordinator',
            'ward_coordinator',
            'village_mobilizer',
            'agent'
        ) NOT NULL DEFAULT 'village_mobilizer'");

        // 2. Migrate existing 'leader' users to 'chief_campaigner'
        DB::table('users')
            ->where('role', 'leader')
            ->update(['role' => 'chief_campaigner']);

        // 3. Remove legacy 'leader' from the ENUM options
        DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` ENUM(
            'chief_campaigner',
            'pa',
            'regional_coordinator',
            'ward_coordinator',
            'village_mobilizer',
            'agent'
        ) NOT NULL DEFAULT 'village_mobilizer'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` ENUM(
            'leader',
            'chief_campaigner',
            'pa',
            'regional_coordinator',
            'ward_coordinator',
            'village_mobilizer',
            'agent'
        ) NOT NULL DEFAULT 'village_mobilizer'");

        DB::table('users')
            ->where('role', 'chief_campaigner')
            ->update(['role' => 'leader']);

        DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` ENUM(
            'leader',
            'pa',
            'regional_coordinator',
            'ward_coordinator',
            'village_mobilizer',
            'agent'
        ) NOT NULL DEFAULT 'village_mobilizer'");
    }
};
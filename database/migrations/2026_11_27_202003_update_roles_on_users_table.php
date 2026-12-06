<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function isMysqlFamily(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }

    public function up(): void
    {
        // ENUM ... MODIFY is MySQL/MariaDB-only. On other databases (e.g. SQLite) the column
        // becomes a plain string, validated by the application.
        if (! $this->isMysqlFamily()) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('role', 40)->default('village_mobilizer')->change();
            });
            DB::table('users')->where('role', 'leader')->update(['role' => 'chief_campaigner']);

            return;
        }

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
        if (! $this->isMysqlFamily()) {
            DB::table('users')->where('role', 'chief_campaigner')->update(['role' => 'leader']);

            return;
        }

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
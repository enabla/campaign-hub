<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('interest_groups')) {
            return;
        }

        $driver = DB::getDriverName();

        foreach (['group_type', 'ward_id', 'county_id', 'constituency_id', 'village_id'] as $col) {
            if (! Schema::hasColumn('interest_groups', $col)) {
                continue;
            }

            if ($col === 'group_type') {
                if (in_array($driver, ['mysql', 'mariadb'], true)) {
                    try {
                        DB::statement("ALTER TABLE `interest_groups` MODIFY `group_type` VARCHAR(100) NULL DEFAULT 'sector'");
                    } catch (\Throwable) {
                        // Ignore if column type differs or already nullable
                    }
                } else {
                    try {
                        Schema::table('interest_groups', function (Blueprint $table): void {
                            $table->string('group_type', 100)->nullable()->change();
                        });
                    } catch (\Throwable) {
                        // Ignore
                    }
                }
                continue;
            }

            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                try {
                    DB::statement("ALTER TABLE `interest_groups` MODIFY `{$col}` BIGINT UNSIGNED NULL DEFAULT NULL");
                } catch (\Throwable) {
                    // Ignore
                }
            }
        }
    }

    public function down(): void
    {
        // Non-destructive guard migration
    }
};

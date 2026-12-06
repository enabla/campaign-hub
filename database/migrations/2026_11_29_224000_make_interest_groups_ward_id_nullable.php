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

        if (Schema::hasColumn('interest_groups', 'ward_id')) {
            $nullable = false;
            try {
                $col = DB::selectOne("SHOW COLUMNS FROM `interest_groups` LIKE 'ward_id'");
                if ($col && isset($col->Null) && strtoupper((string) $col->Null) === 'YES') {
                    $nullable = true;
                }
            } catch (\Throwable) {
                $nullable = false;
            }

            if (! $nullable) {
                $driver = DB::getDriverName();
                if (in_array($driver, ['mysql', 'mariadb'], true)) {
                    DB::statement('ALTER TABLE `interest_groups` MODIFY `ward_id` BIGINT UNSIGNED NULL DEFAULT NULL');
                } else {
                    Schema::table('interest_groups', function (Blueprint $table): void {
                        $table->unsignedBigInteger('ward_id')->nullable()->change();
                    });
                }
            }
        }

        foreach (['county_id', 'constituency_id', 'village_id'] as $geoCol) {
            if (Schema::hasColumn('interest_groups', $geoCol)) {
                $driver = DB::getDriverName();
                if (in_array($driver, ['mysql', 'mariadb'], true)) {
                    try {
                        DB::statement("ALTER TABLE `interest_groups` MODIFY `{$geoCol}` BIGINT UNSIGNED NULL DEFAULT NULL");
                    } catch (\Throwable) {
                        // Ignore if already nullable or different type
                    }
                }
            }
        }
    }

    public function down(): void
    {
        // Non-destructive guard migration
    }
};

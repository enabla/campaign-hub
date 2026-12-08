<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('constituencies') && ! Schema::hasColumn('constituencies', 'code')) {
            Schema::table('constituencies', function (Blueprint $table): void {
                $table->string('code', 3)->nullable()->index();
            });
        }

        if (Schema::hasTable('wards') && ! Schema::hasColumn('wards', 'code')) {
            Schema::table('wards', function (Blueprint $table): void {
                $table->string('code', 4)->nullable()->index();
            });
        }

        if (Schema::hasTable('polling_stations')) {
            Schema::table('polling_stations', function (Blueprint $table): void {
                if (! Schema::hasColumn('polling_stations', 'reg_centre_code')) {
                    $table->string('reg_centre_code', 3)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach ([['constituencies', ['code']], ['wards', ['code']], ['polling_stations', ['reg_centre_code']]] as [$table, $cols]) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $t) use ($table, $cols): void {
                    foreach ($cols as $c) {
                        if (Schema::hasColumn($table, $c)) {
                            $t->dropColumn($c);
                        }
                    }
                });
            }
        }
    }
};

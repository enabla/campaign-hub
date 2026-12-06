<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vote_tallies')) {
            return;
        }

        Schema::table('vote_tallies', function (Blueprint $table): void {
            if (! Schema::hasColumn('vote_tallies', 'county_id')) {
                $table->unsignedBigInteger('county_id')->nullable()->after('id');
            }
            if (! Schema::hasColumn('vote_tallies', 'constituency_id')) {
                $table->unsignedBigInteger('constituency_id')->nullable()->after('county_id');
            }
            if (! Schema::hasColumn('vote_tallies', 'tally_level')) {
                // polling_station (Form *A) | constituency (Form *B) | county (County summary)
                $table->string('tally_level', 32)->default('polling_station')->after('ward_id');
            }
            if (! Schema::hasColumn('vote_tallies', 'form_type')) {
                // e.g. 38A, 38B, 34A, 34B, 35A, 35B
                $table->string('form_type', 20)->nullable()->after('tally_level');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('vote_tallies')) {
            return;
        }

        Schema::table('vote_tallies', function (Blueprint $table): void {
            foreach (['county_id', 'constituency_id', 'tally_level', 'form_type'] as $col) {
                if (Schema::hasColumn('vote_tallies', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

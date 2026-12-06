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

        if (
            Schema::hasColumn('vote_tallies', 'ward_id')
            && Schema::hasColumn('vote_tallies', 'polling_station')
            && Schema::hasColumn('vote_tallies', 'candidate_name')
        ) {
            Schema::table('vote_tallies', function (Blueprint $table) {
                $table->unique(
                    ['ward_id', 'polling_station', 'candidate_name'],
                    'vote_tallies_ward_station_candidate_unique'
                );
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('vote_tallies')) {
            return;
        }

        Schema::table('vote_tallies', function (Blueprint $table) {
            $table->dropUnique('vote_tallies_ward_station_candidate_unique');
        });
    }
};
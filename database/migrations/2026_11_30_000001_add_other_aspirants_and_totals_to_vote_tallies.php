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
            if (! Schema::hasColumn('vote_tallies', 'other_aspirants')) {
                $table->json('other_aspirants')->nullable()->after('votes_count');
            }
            if (! Schema::hasColumn('vote_tallies', 'total_valid_votes')) {
                $table->unsignedBigInteger('total_valid_votes')->default(0)->after('spoilt_votes');
            }
            if (! Schema::hasColumn('vote_tallies', 'total_votes_cast')) {
                $table->unsignedBigInteger('total_votes_cast')->default(0)->after('total_valid_votes');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('vote_tallies')) {
            return;
        }

        Schema::table('vote_tallies', function (Blueprint $table): void {
            foreach (['other_aspirants', 'total_valid_votes', 'total_votes_cast'] as $col) {
                if (Schema::hasColumn('vote_tallies', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

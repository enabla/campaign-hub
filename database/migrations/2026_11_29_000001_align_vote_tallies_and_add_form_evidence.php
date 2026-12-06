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
            if (! Schema::hasColumn('vote_tallies', 'polling_station_name')) {
                $table->string('polling_station_name')->nullable()->after('ward_id');
            }
            if (! Schema::hasColumn('vote_tallies', 'polling_station_code')) {
                $table->string('polling_station_code', 60)->nullable()->after('polling_station_name');
            }
            if (! Schema::hasColumn('vote_tallies', 'party_or_label')) {
                $table->string('party_or_label', 120)->nullable()->after('candidate_name');
            }
            if (! Schema::hasColumn('vote_tallies', 'votes_count')) {
                $table->unsignedInteger('votes_count')->default(0)->after('is_our_candidate');
            }
            if (! Schema::hasColumn('vote_tallies', 'registered_voters')) {
                $table->unsignedInteger('registered_voters')->nullable()->after('votes_count');
            }
            if (! Schema::hasColumn('vote_tallies', 'spoilt_votes')) {
                $table->unsignedInteger('spoilt_votes')->nullable()->after('registered_voters');
            }
            if (! Schema::hasColumn('vote_tallies', 'form_serial_number')) {
                $table->string('form_serial_number', 100)->nullable()->after('spoilt_votes');
            }
            if (! Schema::hasColumn('vote_tallies', 'form_photo_path')) {
                $table->string('form_photo_path')->nullable()->after('form_serial_number');
            }
            if (! Schema::hasColumn('vote_tallies', 'status')) {
                $table->string('status', 40)->default('submitted')->after('form_photo_path');
            }
            if (! Schema::hasColumn('vote_tallies', 'notes')) {
                $table->text('notes')->nullable()->after('status');
            }
            if (! Schema::hasColumn('vote_tallies', 'tallied_at')) {
                $table->timestamp('tallied_at')->nullable()->after('verified_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('vote_tallies')) {
            return;
        }

        // Rolling back drops the vote and evidence columns. Refuse if tallies exist.
        if (\Illuminate\Support\Facades\DB::table('vote_tallies')->exists()) {
            throw new \RuntimeException('Refusing to roll back: vote_tallies contains data. Back it up and empty it first.');
        }

        Schema::table('vote_tallies', function (Blueprint $table): void {
            $cols = [
                'polling_station_name',
                'polling_station_code',
                'party_or_label',
                'votes_count',
                'registered_voters',
                'spoilt_votes',
                'form_serial_number',
                'form_photo_path',
                'status',
                'notes',
                'tallied_at',
            ];

            foreach ($cols as $col) {
                if (Schema::hasColumn('vote_tallies', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

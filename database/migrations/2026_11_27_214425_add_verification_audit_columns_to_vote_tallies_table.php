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

        Schema::table('vote_tallies', function (Blueprint $table) {
            if (! Schema::hasColumn('vote_tallies', 'verified_by')) {
                $table->foreignId('verified_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('vote_tallies', 'verified_at')) {
                $table->timestamp('verified_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('vote_tallies')) {
            return;
        }

        Schema::table('vote_tallies', function (Blueprint $table) {
            if (Schema::hasColumn('vote_tallies', 'verified_by')) {
                $table->dropConstrainedForeignId('verified_by');
            }

            if (Schema::hasColumn('vote_tallies', 'verified_at')) {
                $table->dropColumn('verified_at');
            }
        });
    }
};
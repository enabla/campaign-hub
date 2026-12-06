<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vote_tallies') || Schema::hasColumn('vote_tallies', 'is_verified')) {
            return;
        }

        Schema::table('vote_tallies', function (Blueprint $table): void {
            $table->boolean('is_verified')->default(false)->index();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('vote_tallies') && Schema::hasColumn('vote_tallies', 'is_verified')) {
            Schema::table('vote_tallies', function (Blueprint $table): void {
                $table->dropColumn('is_verified');
            });
        }
    }
};

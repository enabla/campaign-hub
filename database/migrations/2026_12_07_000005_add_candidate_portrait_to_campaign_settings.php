<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('campaign_settings') && ! Schema::hasColumn('campaign_settings', 'candidate_portrait')) {
            Schema::table('campaign_settings', function (Blueprint $table): void {
                $table->string('candidate_portrait')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('campaign_settings') && Schema::hasColumn('campaign_settings', 'candidate_portrait')) {
            Schema::table('campaign_settings', fn (Blueprint $table) => $table->dropColumn('candidate_portrait'));
        }
    }
};

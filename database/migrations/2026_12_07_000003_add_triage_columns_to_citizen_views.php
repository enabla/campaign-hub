<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('citizen_views')) {
            return;
        }

        Schema::table('citizen_views', function (Blueprint $table): void {
            if (! Schema::hasColumn('citizen_views', 'triage_flag')) {
                $table->string('triage_flag', 20)->nullable()->index();
            }
            if (! Schema::hasColumn('citizen_views', 'flagged_by_user_id')) {
                $table->foreignId('flagged_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('citizen_views', 'flagged_at')) {
                $table->timestamp('flagged_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('citizen_views')) {
            return;
        }

        Schema::table('citizen_views', function (Blueprint $table): void {
            if (Schema::hasColumn('citizen_views', 'flagged_by_user_id')) {
                $table->dropConstrainedForeignId('flagged_by_user_id');
            }
            foreach (['triage_flag', 'flagged_at'] as $col) {
                if (Schema::hasColumn('citizen_views', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

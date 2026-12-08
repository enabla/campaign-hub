<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('meeting_action_items')) {
            return;
        }

        Schema::table('meeting_action_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('meeting_action_items', 'action_taken')) {
                $table->text('action_taken')->nullable();
            }
            if (! Schema::hasColumn('meeting_action_items', 'issues_raised')) {
                $table->text('issues_raised')->nullable();
            }
            if (! Schema::hasColumn('meeting_action_items', 'reported_at')) {
                $table->timestamp('reported_at')->nullable();
            }
            if (! Schema::hasColumn('meeting_action_items', 'reported_by')) {
                $table->unsignedBigInteger('reported_by')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('meeting_action_items')) {
            return;
        }

        foreach (['action_taken', 'issues_raised', 'reported_at', 'reported_by'] as $column) {
            if (Schema::hasColumn('meeting_action_items', $column)) {
                Schema::table('meeting_action_items', fn (Blueprint $t) => $t->dropColumn($column));
            }
        }
    }
};

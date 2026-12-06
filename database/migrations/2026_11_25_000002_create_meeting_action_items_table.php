<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('meeting_action_items')) {
            Schema::create('meeting_action_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('campaign_meeting_id')->constrained('campaign_meetings')->cascadeOnDelete();
                $table->foreignId('ward_id')->constrained('wards')->cascadeOnDelete();
                $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
                $table->foreignId('interest_group_id')->nullable()->constrained('interest_groups')->nullOnDelete();
                $table->string('task_title');
                $table->text('details')->nullable();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->date('due_date')->nullable();
                $table->string('priority', 20)->default('medium');
                $table->string('status', 20)->default('pending');
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->index(['ward_id', 'status']);
                $table->index(['assigned_to', 'status']);
                $table->index('due_date');
            });

            return;
        }

        Schema::table('meeting_action_items', function (Blueprint $table) {
            $table->string('priority', 20)->default('medium')->change();
            $table->string('status', 20)->default('pending')->change();
            $table->index(['ward_id', 'status'], 'mai_ward_status_idx');
            $table->index(['assigned_to', 'status'], 'mai_assigned_status_idx');
            $table->index('due_date', 'mai_due_date_idx');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('meeting_action_items')) {
            Schema::table('meeting_action_items', function (Blueprint $table) {
                $table->dropIndex('mai_ward_status_idx');
                $table->dropIndex('mai_assigned_status_idx');
                $table->dropIndex('mai_due_date_idx');
            });
        }
    }
};
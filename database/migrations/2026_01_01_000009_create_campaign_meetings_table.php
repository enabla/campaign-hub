<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_meetings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ward_id')->constrained('wards')->cascadeOnDelete();
            $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
            $table->foreignId('sector_id')->nullable()->constrained('sectors')->nullOnDelete();
            $table->foreignId('interest_group_id')->nullable()->constrained('interest_groups')->nullOnDelete();
            $table->string('meeting_type'); // 'rally', 'baraza', 'group_delegation', 'church_visit', 'school_visit', 'door_to_door', 'strategist_meeting'
            $table->string('title');
            $table->string('venue')->nullable();
            $table->dateTime('meeting_date');
            $table->string('status')->default('planned'); // 'planned', 'completed', 'postponed'
            $table->integer('estimated_attendance')->nullable();
            $table->longText('key_discussions')->nullable();
            $table->longText('commitments_made')->nullable();
            $table->text('next_visit_notes')->nullable();
            $table->json('photos')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_meetings');
    }
};
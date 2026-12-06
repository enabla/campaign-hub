<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ward_id')->constrained('wards')->cascadeOnDelete();
            $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
            $table->foreignId('interest_group_id')->nullable()->constrained('interest_groups')->nullOnDelete();
            $table->string('event_type', 32); // burial, harambee, wedding, church_service, tournament, school_event, other
            $table->string('title');
            $table->string('venue')->nullable();
            $table->dateTime('event_date');
            $table->string('family_or_host_contact')->nullable();
            $table->string('urgency', 24)->default('moderate'); // critical, high, moderate, low
            $table->string('expected_attendance', 24)->default('moderate'); // very_high, high, moderate, low
            $table->boolean('is_vip_or_high_impact')->default(false);
            $table->string('candidate_action', 32)->default('monitor'); // must_attend, send_representative, send_contribution, condolence_message, monitor
            $table->string('pledge_or_contribution')->nullable();
            $table->boolean('is_resolved')->default(false);
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['is_resolved', 'urgency']);
            $table->index(['ward_id', 'village_id']);
            $table->index('event_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_events');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vote_tallies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ward_id')->nullable()->constrained()->nullOnDelete();
            $table->string('polling_station_name');
            $table->string('polling_station_code')->nullable();
            $table->string('candidate_name');
            $table->string('party_or_label')->nullable();
            $table->boolean('is_our_candidate')->default(false);
            $table->unsignedInteger('votes_count')->default(0);
            $table->unsignedInteger('registered_voters')->nullable();
            $table->unsignedInteger('spoilt_votes')->default(0);
            $table->string('status')->default('provisional');
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('tallied_at')->nullable();
            $table->timestamps();

            $table->index(['polling_station_name', 'candidate_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vote_tallies');
    }
};
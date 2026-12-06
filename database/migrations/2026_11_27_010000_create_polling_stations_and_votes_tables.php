<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('polling_stations')) {
            Schema::create('polling_stations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ward_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->unsignedInteger('aspirant_votes')->nullable();
                $table->unsignedInteger('total_votes_cast')->nullable();
                $table->unsignedInteger('total_votes_spoilt')->nullable();
                $table->string('agent_name')->nullable();
                $table->string('agent_phone', 30)->nullable();
                $table->timestamps();

                $table->unique(['ward_id', 'name']);
            });
        }

        if (! Schema::hasTable('competitors')) {
            Schema::create('competitors', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('party')->nullable();
                $table->unsignedInteger('total_votes')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('polling_station_competitor_votes')) {
            Schema::create('polling_station_competitor_votes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('station_id')
                    ->constrained('polling_stations')
                    ->cascadeOnDelete();
                $table->foreignId('competitor_id')
                    ->constrained('competitors')
                    ->cascadeOnDelete();
                $table->unsignedInteger('votes')->default(0);
                $table->timestamps();

                $table->unique(['station_id', 'competitor_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('polling_station_competitor_votes');
        Schema::dropIfExists('competitors');
        Schema::dropIfExists('polling_stations');
    }
};
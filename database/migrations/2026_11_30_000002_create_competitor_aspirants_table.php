<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('competitor_aspirants')) {
            Schema::create('competitor_aspirants', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('party_or_independent', 160)->nullable();
                $table->string('elective_seat', 60)->nullable();
                $table->unsignedBigInteger('county_id')->nullable();
                $table->unsignedBigInteger('constituency_id')->nullable();
                $table->unsignedBigInteger('ward_id')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('competitor_aspirants');
    }
};

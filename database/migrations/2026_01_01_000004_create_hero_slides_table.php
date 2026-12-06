<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_slides', function (Blueprint $table) {
            $table->id();
            $table->string('placement')->default('home');
            $table->string('badge_en')->nullable();
            $table->string('badge_sw')->nullable();
            $table->string('headline_en');
            $table->string('headline_sw')->nullable();
            $table->text('subheadline_en')->nullable();
            $table->text('subheadline_sw')->nullable();
            $table->string('media_type')->default('image');
            $table->string('media_path')->nullable();
            $table->string('video_url')->nullable();
            $table->string('poster_image')->nullable();
            $table->string('cta_primary_text_en')->nullable();
            $table->string('cta_primary_text_sw')->nullable();
            $table->string('cta_primary_url')->nullable();
            $table->string('cta_secondary_text_en')->nullable();
            $table->string('cta_secondary_text_sw')->nullable();
            $table->string('cta_secondary_url')->nullable();
            $table->string('sw_status')->default('none');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_slides');
    }
};
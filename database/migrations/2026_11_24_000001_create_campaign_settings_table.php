<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('campaign_settings', function (Blueprint $table) {
            $table->id();
            $table->string('candidate_name');
            $table->string('seat_title_en');
            $table->string('seat_title_sw')->nullable();
            $table->enum('candidate_mode', ['incumbent', 'aspirant'])->default('aspirant');
            $table->string('party_name')->nullable();
            $table->string('slogan_en')->nullable();
            $table->string('slogan_sw')->nullable();
            $table->string('primary_color')->default('#047857');
            $table->string('secondary_color')->default('#B45309');
            $table->string('whatsapp_number')->nullable();
            $table->string('contact_email')->nullable();
            $table->text('privacy_notice_en')->nullable();
            $table->text('privacy_notice_sw')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_settings');
    }
};
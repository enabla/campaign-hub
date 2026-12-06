<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('translation_glossaries')) {
            Schema::create('translation_glossaries', function (Blueprint $table) {
                $table->id();
                $table->string('term_en');
                $table->string('preferred_sw');
                $table->text('context_note')->nullable();
                $table->timestamps();

                $table->index('term_en');
            });
        }

        if (! Schema::hasTable('speech_briefs')) {
            Schema::create('speech_briefs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ward_id')->nullable()->constrained('wards')->nullOnDelete();
                $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
                $table->foreignId('sector_id')->nullable()->constrained('sectors')->nullOnDelete();
                $table->string('target_group')->nullable();
                $table->string('language', 20)->default('bilingual'); // en, sw, bilingual
                $table->json('top_issues_json')->nullable();
                $table->longText('generated_speech');
                $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
                $table->timestamps();

                $table->index(['ward_id', 'village_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('speech_briefs');
        Schema::dropIfExists('translation_glossaries');
    }
};
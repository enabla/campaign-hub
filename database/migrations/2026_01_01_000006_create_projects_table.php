<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sector_id')->constrained('sectors')->cascadeOnDelete();
            $table->foreignId('ward_id')->constrained('wards')->cascadeOnDelete();
            $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
            $table->string('title_en');
            $table->string('title_sw')->nullable();
            $table->string('before_image');
            $table->string('before_caption_en')->nullable();
            $table->string('before_caption_sw')->nullable();
            $table->string('after_image');
            $table->string('after_caption_en')->nullable();
            $table->string('after_caption_sw')->nullable();
            $table->text('summary_en');
            $table->text('summary_sw')->nullable();
            $table->string('impact_metric_en')->nullable();
            $table->string('impact_metric_sw')->nullable();
            $table->string('status')->default('completed'); // 'completed', 'ongoing'
            $table->date('completed_at')->nullable();
            $table->string('sw_status')->default('none'); // 'none', 'pending_ai', 'needs_review', 'approved'
            $table->boolean('is_published')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
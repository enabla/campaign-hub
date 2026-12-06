<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sector_id')->nullable()->constrained('sectors')->nullOnDelete();
            $table->foreignId('ward_id')->nullable()->constrained('wards')->nullOnDelete();
            $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
            $table->string('slug')->unique();
            $table->string('title_en');
            $table->string('title_sw')->nullable();
            $table->text('excerpt_en')->nullable();
            $table->text('excerpt_sw')->nullable();
            $table->string('card_media_type')->default('image'); // 'image', 'video_file', 'video_embed'
            $table->string('featured_image')->nullable();
            $table->string('featured_video')->nullable();
            $table->json('content_blocks_en')->nullable();
            $table->json('content_blocks_sw')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedBigInteger('views_count')->default(0);
            $table->string('sw_status')->default('none'); // 'none', 'pending_ai', 'needs_review', 'approved'
            $table->foreignId('sw_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sw_reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
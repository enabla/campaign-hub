<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sectors', function (Blueprint $table) {
            $table->id();
            $table->enum('category_group', ['agriculture', 'infrastructure', 'social', 'economy']);
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->string('title_en');
            $table->string('title_sw')->nullable();
            $table->text('summary_en');
            $table->text('summary_sw')->nullable();
            $table->longText('body_en');
            $table->longText('body_sw')->nullable();
            $table->string('cover_image')->nullable();
            $table->json('media_gallery')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedBigInteger('views_count')->default(0);
            $table->enum('sw_status', ['none', 'pending_ai', 'needs_review', 'approved'])->default('none');
            $table->foreignId('sw_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sw_reviewed_at')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sectors');
    }
};
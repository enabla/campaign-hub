<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('citizen_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ward_id')->constrained('wards')->cascadeOnDelete();
            $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
            $table->string('custom_village_name')->nullable();
            $table->foreignId('sector_id')->nullable()->constrained('sectors')->nullOnDelete();
            $table->string('raw_custom_topic')->nullable();
            $table->foreignId('ai_assigned_sector_id')->nullable()->constrained('sectors')->nullOnDelete();
            $table->string('ai_suggested_cluster')->nullable();
            $table->string('sentiment')->nullable(); // 'urgent', 'concern', 'suggestion', 'appreciation'
            $table->text('message');
            $table->string('citizen_name')->nullable();
            $table->string('phone')->nullable();
            $table->boolean('consent_given')->default(false);
            $table->foreignId('captured_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('new'); // 'new', 'reviewed', 'actioned', 'archived'
            $table->text('internal_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('citizen_views');
    }
};
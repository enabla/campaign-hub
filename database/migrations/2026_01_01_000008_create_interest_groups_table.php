<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interest_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ward_id')->constrained('wards')->cascadeOnDelete();
            $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
            $table->foreignId('sector_id')->nullable()->constrained('sectors')->nullOnDelete();
            $table->string('group_type'); // 'church', 'school', 'women_group', 'youth_group', 'men_group', 'widows_group', 'farmers_coop', 'boda_sacco', 'sports_club', 'other'
            $table->string('name');
            $table->integer('estimated_members')->nullable();
            $table->string('leader_name')->nullable();
            $table->string('leader_role')->nullable();
            $table->string('leader_phone')->nullable();
            $table->string('support_level')->default('undecided'); // 'strong', 'lean', 'undecided', 'needs_outreach'
            $table->text('core_needs')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interest_groups');
    }
};
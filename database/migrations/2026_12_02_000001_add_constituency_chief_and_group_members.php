<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ward_social_group_leaders')) {
            Schema::table('ward_social_group_leaders', function (Blueprint $table): void {
                if (! Schema::hasColumn('ward_social_group_leaders', 'scope_level')) {
                    $table->string('scope_level', 30)->default('ward')->index();
                }
                if (! Schema::hasColumn('ward_social_group_leaders', 'constituency_id')) {
                    $table->foreignId('constituency_id')->nullable()->constrained('constituencies')->nullOnDelete();
                }
                if (! Schema::hasColumn('ward_social_group_leaders', 'members_count')) {
                    $table->unsignedInteger('members_count')->nullable();
                }
            });

            if (Schema::hasColumn('ward_social_group_leaders', 'ward_id')) {
                Schema::table('ward_social_group_leaders', function (Blueprint $table): void {
                    $table->foreignId('ward_id')->nullable()->change();
                });
            }
        }

        if (! Schema::hasTable('suggested_ward_campaigners')) {
            Schema::create('suggested_ward_campaigners', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('constituency_id')->nullable()->constrained('constituencies')->nullOnDelete();
                $table->foreignId('ward_id')->constrained('wards')->cascadeOnDelete();
                $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
                $table->string('candidate_name');
                $table->string('phone', 40)->nullable();
                $table->string('role_title')->default('Ward Campaigner');
                $table->foreignId('suggested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('is_hq_confirmed')->default(false)->index();
                $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('confirmed_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('suggested_ward_campaigners');

        if (Schema::hasTable('ward_social_group_leaders')) {
            Schema::table('ward_social_group_leaders', function (Blueprint $table): void {
                foreach (['members_count', 'scope_level'] as $col) {
                    if (Schema::hasColumn('ward_social_group_leaders', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
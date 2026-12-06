<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('polling_stations')) {
            Schema::table('polling_stations', function (Blueprint $table): void {
                if (! Schema::hasColumn('polling_stations', 'ward_id')) {
                    $table->foreignId('ward_id')->nullable()->constrained('wards')->nullOnDelete();
                }
                if (! Schema::hasColumn('polling_stations', 'iebc_code')) {
                    $table->string('iebc_code', 60)->nullable()->index();
                }
                if (! Schema::hasColumn('polling_stations', 'registered_voters')) {
                    $table->unsignedInteger('registered_voters')->nullable();
                }
            });
        }

        if (Schema::hasTable('campaigner_profiles')) {
            Schema::table('campaigner_profiles', function (Blueprint $table): void {
                if (! Schema::hasColumn('campaigner_profiles', 'is_chief_ward_campaigner')) {
                    $table->boolean('is_chief_ward_campaigner')->default(false)->index();
                }
            });
        }

        if (! Schema::hasTable('village_leaders')) {
            Schema::create('village_leaders', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ward_id')->constrained('wards')->cascadeOnDelete();
                $table->string('full_name');
                $table->string('phone', 40)->nullable();
                $table->string('role_title')->default('Village Leader');
                $table->foreignId('suggested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('is_hq_confirmed')->default(false)->index();
                $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('confirmed_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('villages') && ! Schema::hasTable('village_village_leader')) {
            Schema::create('village_village_leader', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('village_id')->constrained('villages')->cascadeOnDelete();
                $table->foreignId('village_leader_id')->constrained('village_leaders')->cascadeOnDelete();
                $table->boolean('is_primary')->default(true);
                $table->timestamps();

                $table->unique(['village_id', 'village_leader_id']);
            });
        }

        if (! Schema::hasTable('ward_social_group_leaders')) {
            Schema::create('ward_social_group_leaders', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ward_id')->constrained('wards')->cascadeOnDelete();
                $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
                $table->foreignId('interest_group_id')->nullable()->constrained('interest_groups')->nullOnDelete();
                $table->string('group_category', 60)->default('other');
                $table->string('group_name');
                $table->string('leader_name');
                $table->string('leader_phone', 40)->nullable();
                $table->string('leader_role', 80)->default('Chairman');
                $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('is_hq_confirmed')->default(false)->index();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ward_social_group_leaders');
        Schema::dropIfExists('village_village_leader');
        Schema::dropIfExists('village_leaders');

        if (Schema::hasTable('campaigner_profiles') && Schema::hasColumn('campaigner_profiles', 'is_chief_ward_campaigner')) {
            Schema::table('campaigner_profiles', function (Blueprint $table): void {
                $table->dropColumn('is_chief_ward_campaigner');
            });
        }

        if (Schema::hasTable('polling_stations')) {
            Schema::table('polling_stations', function (Blueprint $table): void {
                foreach (['iebc_code', 'registered_voters'] as $col) {
                    if (Schema::hasColumn('polling_stations', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
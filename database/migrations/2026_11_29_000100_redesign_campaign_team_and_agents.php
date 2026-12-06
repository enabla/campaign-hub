<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('campaign_settings')) {
            Schema::table('campaign_settings', function (Blueprint $table): void {
                if (! Schema::hasColumn('campaign_settings', 'allow_pa_register_team')) {
                    $table->boolean('allow_pa_register_team')->default(false);
                }
                if (! Schema::hasColumn('campaign_settings', 'default_campaigner_can_view_contacts')) {
                    $table->boolean('default_campaigner_can_view_contacts')->default(false);
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (! Schema::hasColumn('users', 'team_role')) {
                    $table->string('team_role', 40)->nullable()->index();
                }
                if (! Schema::hasColumn('users', 'county_id')) {
                    $table->foreignId('county_id')->nullable()->constrained('counties')->nullOnDelete();
                }
                if (! Schema::hasColumn('users', 'constituency_id')) {
                    $table->foreignId('constituency_id')->nullable()->constrained('constituencies')->nullOnDelete();
                }
                if (! Schema::hasColumn('users', 'ward_id')) {
                    $table->foreignId('ward_id')->nullable()->constrained('wards')->nullOnDelete();
                }
                if (! Schema::hasColumn('users', 'village_id')) {
                    $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
                }
                if (! Schema::hasColumn('users', 'polling_station_name')) {
                    $table->string('polling_station_name')->nullable();
                }
                if (! Schema::hasColumn('users', 'can_view_issue_contacts')) {
                    $table->boolean('can_view_issue_contacts')->default(false);
                }
                if (! Schema::hasColumn('users', 'can_register_team')) {
                    $table->boolean('can_register_team')->default(false);
                }
            });
        }

        if (! Schema::hasTable('interest_groups')) {
            Schema::create('interest_groups', function (Blueprint $table): void {
                $table->id();
                $table->string('name_en');
                $table->string('name_sw')->nullable();
                $table->string('slug')->unique();
                $table->string('category')->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('campaigner_profiles')) {
            Schema::create('campaigner_profiles', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('territory_level', 30)->index();
                $table->foreignId('county_id')->nullable()->constrained('counties')->nullOnDelete();
                $table->foreignId('constituency_id')->nullable()->constrained('constituencies')->nullOnDelete();
                $table->foreignId('ward_id')->nullable()->constrained('wards')->nullOnDelete();
                $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
                $table->string('polling_station_name')->nullable();
                $table->string('polling_station_code')->nullable();
                $table->string('group_scope_label')->nullable();
                $table->boolean('can_view_submitter_contacts')->default(false);
                $table->boolean('can_manage_ward_villages')->default(true);
                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique('user_id');
            });
        }

        if (! Schema::hasTable('campaigner_interest_group')) {
            Schema::create('campaigner_interest_group', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('campaigner_profile_id')->constrained('campaigner_profiles')->cascadeOnDelete();
                $table->foreignId('interest_group_id')->constrained('interest_groups')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['campaigner_profile_id', 'interest_group_id'], 'cig_profile_group_unique');
            });
        }

        if (! Schema::hasTable('election_agent_assignments')) {
            Schema::create('election_agent_assignments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('agent_level', 30)->index();
                $table->foreignId('county_id')->nullable()->constrained('counties')->nullOnDelete();
                $table->foreignId('constituency_id')->nullable()->constrained('constituencies')->nullOnDelete();
                $table->foreignId('ward_id')->nullable()->constrained('wards')->nullOnDelete();
                $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
                $table->string('polling_station_name')->nullable();
                $table->string('polling_station_code')->nullable();
                $table->string('tallying_centre_name')->nullable();
                $table->string('iebc_stream_or_code')->nullable();
                $table->string('oath_or_badge_number')->nullable();
                $table->string('statutory_form_code', 30)->nullable();
                $table->string('statutory_form_serial')->nullable();
                $table->string('statutory_form_upload_path')->nullable();
                $table->string('credential_doc_path')->nullable();
                $table->string('status', 30)->default('assigned');
                $table->text('notes')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('campaigner_ward_villages')) {
            Schema::create('campaigner_ward_villages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ward_id')->constrained('wards')->cascadeOnDelete();
                $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('village_name');
                $table->string('sub_location')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['ward_id', 'village_name'], 'cwv_ward_village_unique');
            });
        }

        if (Schema::hasTable('citizen_view_submissions')) {
            Schema::table('citizen_view_submissions', function (Blueprint $table): void {
                if (! Schema::hasColumn('citizen_view_submissions', 'county_id')) {
                    $table->foreignId('county_id')->nullable()->constrained('counties')->nullOnDelete();
                }
                if (! Schema::hasColumn('citizen_view_submissions', 'constituency_id')) {
                    $table->foreignId('constituency_id')->nullable()->constrained('constituencies')->nullOnDelete();
                }
                if (! Schema::hasColumn('citizen_view_submissions', 'ward_id')) {
                    $table->foreignId('ward_id')->nullable()->constrained('wards')->nullOnDelete();
                }
                if (! Schema::hasColumn('citizen_view_submissions', 'village_id')) {
                    $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
                }
                if (! Schema::hasColumn('citizen_view_submissions', 'polling_station_name')) {
                    $table->string('polling_station_name')->nullable();
                }
                if (! Schema::hasColumn('citizen_view_submissions', 'interest_group_id')) {
                    $table->foreignId('interest_group_id')->nullable()->constrained('interest_groups')->nullOnDelete();
                }
                if (! Schema::hasColumn('citizen_view_submissions', 'submitted_by_user_id')) {
                    $table->foreignId('submitted_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('citizen_view_submissions', 'triage_flag')) {
                    $table->string('triage_flag', 20)->nullable()->index();
                }
                if (! Schema::hasColumn('citizen_view_submissions', 'flagged_by_user_id')) {
                    $table->foreignId('flagged_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('citizen_view_submissions', 'flagged_at')) {
                    $table->timestamp('flagged_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        // Rolling back would permanently delete team and agent data. Refuse if any exists.
        foreach (['campaigner_profiles', 'election_agent_assignments', 'campaigner_ward_villages', 'interest_groups'] as $guarded) {
            if (Schema::hasTable($guarded) && \Illuminate\Support\Facades\DB::table($guarded)->exists()) {
                throw new \RuntimeException("Refusing to roll back: table {$guarded} contains data. Back it up and empty it first.");
            }
        }

        if (Schema::hasTable('citizen_view_submissions')) {
            Schema::table('citizen_view_submissions', function (Blueprint $table): void {
                foreach ([
                    'flagged_at',
                    'flagged_by_user_id',
                    'triage_flag',
                    'submitted_by_user_id',
                    'interest_group_id',
                    'polling_station_name',
                    'village_id',
                    'ward_id',
                    'constituency_id',
                    'county_id',
                ] as $col) {
                    if (Schema::hasColumn('citizen_view_submissions', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('campaigner_ward_villages');
        Schema::dropIfExists('election_agent_assignments');
        Schema::dropIfExists('campaigner_interest_group');
        Schema::dropIfExists('campaigner_profiles');
        Schema::dropIfExists('interest_groups');

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                foreach ([
                    'can_register_team',
                    'can_view_issue_contacts',
                    'polling_station_name',
                    'village_id',
                    'ward_id',
                    'constituency_id',
                    'county_id',
                    'team_role',
                ] as $col) {
                    if (Schema::hasColumn('users', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('campaign_settings')) {
            Schema::table('campaign_settings', function (Blueprint $table): void {
                foreach (['allow_pa_register_team', 'default_campaigner_can_view_contacts'] as $col) {
                    if (Schema::hasColumn('campaign_settings', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};

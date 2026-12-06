<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('counties')) {
            Schema::create('counties', function (Blueprint $table): void {
                $table->id();
                $table->unsignedSmallInteger('code')->unique();
                $table->string('name')->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('constituencies')) {
            Schema::create('constituencies', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('county_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->timestamps();

                $table->unique(['county_id', 'name']);
            });
        }

        if (Schema::hasTable('wards') && ! Schema::hasColumn('wards', 'constituency_id')) {
            Schema::table('wards', function (Blueprint $table): void {
                $table->foreignId('constituency_id')->nullable()->after('id')->constrained()->nullOnDelete();
            });
        }

        Schema::table('campaign_settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('campaign_settings', 'elective_seat')) {
                $table->string('elective_seat')->default('mp')->after('candidate_name');
            }
            if (! Schema::hasColumn('campaign_settings', 'county_id')) {
                $table->foreignId('county_id')->nullable()->after('elective_seat')->constrained()->nullOnDelete();
            }
            if (! Schema::hasColumn('campaign_settings', 'constituency_id')) {
                $table->foreignId('constituency_id')->nullable()->after('county_id')->constrained()->nullOnDelete();
            }
            if (! Schema::hasColumn('campaign_settings', 'ward_id')) {
                $table->foreignId('ward_id')->nullable()->after('constituency_id')->constrained()->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('campaign_settings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('ward_id');
            $table->dropConstrainedForeignId('constituency_id');
            $table->dropConstrainedForeignId('county_id');
            $table->dropColumn('elective_seat');
        });
    }
};
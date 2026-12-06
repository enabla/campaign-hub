<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('constituencies')) {
            Schema::table('constituencies', function (Blueprint $table): void {
                if (! Schema::hasColumn('constituencies', 'registered_voters')) {
                    $table->unsignedInteger('registered_voters')->nullable()->after('name');
                }

                if (! Schema::hasColumn('constituencies', 'chief_campaigner_id')) {
                    $table->foreignId('chief_campaigner_id')
                        ->nullable()
                        ->after('registered_voters')
                        ->constrained('campaigner_profiles')
                        ->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('wards')) {
            Schema::table('wards', function (Blueprint $table): void {
                if (! Schema::hasColumn('wards', 'registered_voters')) {
                    $table->unsignedInteger('registered_voters')->nullable()->after('name');
                }

                if (! Schema::hasColumn('wards', 'chief_campaigner_id')) {
                    $table->foreignId('chief_campaigner_id')
                        ->nullable()
                        ->after('registered_voters')
                        ->constrained('campaigner_profiles')
                        ->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('polling_stations')) {
            Schema::table('polling_stations', function (Blueprint $table): void {
                if (! Schema::hasColumn('polling_stations', 'chief_campaigner_id')) {
                    $table->foreignId('chief_campaigner_id')
                        ->nullable()
                        ->after('registered_voters')
                        ->constrained('campaigner_profiles')
                        ->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('villages')) {
            Schema::table('villages', function (Blueprint $table): void {
                if (! Schema::hasColumn('villages', 'chief_campaigner_id')) {
                    $table->foreignId('chief_campaigner_id')
                        ->nullable()
                        ->after('polling_station')
                        ->constrained('campaigner_profiles')
                        ->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('villages') && Schema::hasColumn('villages', 'chief_campaigner_id')) {
            Schema::table('villages', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('chief_campaigner_id');
            });
        }

        if (Schema::hasTable('polling_stations') && Schema::hasColumn('polling_stations', 'chief_campaigner_id')) {
            Schema::table('polling_stations', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('chief_campaigner_id');
            });
        }

        if (Schema::hasTable('wards')) {
            Schema::table('wards', function (Blueprint $table): void {
                if (Schema::hasColumn('wards', 'chief_campaigner_id')) {
                    $table->dropConstrainedForeignId('chief_campaigner_id');
                }
                if (Schema::hasColumn('wards', 'registered_voters')) {
                    $table->dropColumn('registered_voters');
                }
            });
        }

        if (Schema::hasTable('constituencies')) {
            Schema::table('constituencies', function (Blueprint $table): void {
                if (Schema::hasColumn('constituencies', 'chief_campaigner_id')) {
                    $table->dropConstrainedForeignId('chief_campaigner_id');
                }
                if (Schema::hasColumn('constituencies', 'registered_voters')) {
                    $table->dropColumn('registered_voters');
                }
            });
        }
    }
};
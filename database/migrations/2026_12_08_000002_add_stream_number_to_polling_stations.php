<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('polling_stations')) {
            return;
        }

        Schema::table('polling_stations', function (Blueprint $table): void {
            if (! Schema::hasColumn('polling_stations', 'stream_number')) {
                $table->unsignedSmallInteger('stream_number')->nullable();
            }
            if (! Schema::hasColumn('polling_stations', 'reg_centre_name')) {
                $table->string('reg_centre_name')->nullable();
            }
        });

        // Each stream is now its own station, so a per-centre stream count no longer applies.
        if (Schema::hasColumn('polling_stations', 'stream_count')) {
            Schema::table('polling_stations', function (Blueprint $table): void {
                $table->dropColumn('stream_count');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('polling_stations')) {
            Schema::table('polling_stations', function (Blueprint $table): void {
                foreach (['stream_number', 'reg_centre_name'] as $c) {
                    if (Schema::hasColumn('polling_stations', $c)) {
                        $table->dropColumn($c);
                    }
                }
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('campaigner_profiles') && Schema::hasColumn('campaigner_profiles', 'can_manage_ward_villages')) {
            Schema::table('campaigner_profiles', function (Blueprint $table): void {
                $table->boolean('can_manage_ward_villages')->default(false)->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('campaigner_profiles') && Schema::hasColumn('campaigner_profiles', 'can_manage_ward_villages')) {
            Schema::table('campaigner_profiles', function (Blueprint $table): void {
                $table->boolean('can_manage_ward_villages')->default(true)->change();
            });
        }
    }
};

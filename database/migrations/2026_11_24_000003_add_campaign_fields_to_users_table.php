<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->enum('role', [
                'leader',
                'pa',
                'regional_coordinator',
                'ward_coordinator',
                'village_mobilizer',
            ])->default('village_mobilizer')->after('password');
            $table->foreignId('ward_id')->nullable()->after('role')->constrained('wards')->nullOnDelete();
            $table->foreignId('village_id')->nullable()->after('ward_id')->constrained('villages')->nullOnDelete();
            $table->json('assigned_ward_ids')->nullable()->after('village_id');
            $table->foreignId('registered_by')->nullable()->after('assigned_ward_ids')->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true)->after('registered_by');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('registered_by');
            $table->dropConstrainedForeignId('village_id');
            $table->dropConstrainedForeignId('ward_id');
            $table->dropColumn(['phone', 'role', 'assigned_ward_ids', 'is_active']);
        });
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('speech_briefs', function (Blueprint $table): void {
            $table->longText('generated_speech_sw')->nullable()->after('generated_speech');
        });
    }

    public function down(): void
    {
        Schema::table('speech_briefs', function (Blueprint $table): void {
            $table->dropColumn('generated_speech_sw');
        });
    }
};
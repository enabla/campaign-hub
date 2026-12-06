<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('interest_groups')) {
            Schema::create('interest_groups', function (Blueprint $table): void {
                $table->id();
                $table->string('name_en');
                $table->string('name_sw')->nullable();
                $table->string('slug')->nullable()->unique();
                $table->string('category')->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });

            return;
        }

        Schema::table('interest_groups', function (Blueprint $table): void {
            if (! Schema::hasColumn('interest_groups', 'name_en')) {
                $table->string('name_en')->nullable();
            }
            if (! Schema::hasColumn('interest_groups', 'name_sw')) {
                $table->string('name_sw')->nullable();
            }
            if (! Schema::hasColumn('interest_groups', 'slug')) {
                $table->string('slug')->nullable();
            }
            if (! Schema::hasColumn('interest_groups', 'category')) {
                $table->string('category')->nullable();
            }
            if (! Schema::hasColumn('interest_groups', 'description')) {
                $table->text('description')->nullable();
            }
            if (! Schema::hasColumn('interest_groups', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
            if (! Schema::hasColumn('interest_groups', 'sort_order')) {
                $table->integer('sort_order')->default(0);
            }
        });
    }

    public function down(): void
    {
        // Non-destructive guard migration
    }
};

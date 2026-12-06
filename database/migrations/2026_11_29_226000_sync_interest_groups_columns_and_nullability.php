<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('interest_groups')) {
            Schema::create('interest_groups', function (Blueprint $table): void {
                $table->id();
                $table->string('name')->nullable();
                $table->string('name_en')->nullable();
                $table->string('name_sw')->nullable();
                $table->string('slug')->nullable();
                $table->string('category')->nullable();
                $table->string('group_type', 100)->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->unsignedBigInteger('county_id')->nullable();
                $table->unsignedBigInteger('constituency_id')->nullable();
                $table->unsignedBigInteger('ward_id')->nullable();
                $table->unsignedBigInteger('village_id')->nullable();
                $table->timestamps();
            });

            return;
        }

        Schema::table('interest_groups', function (Blueprint $table): void {
            foreach (['name', 'name_en', 'name_sw', 'slug', 'category'] as $strCol) {
                if (! Schema::hasColumn('interest_groups', $strCol)) {
                    $table->string($strCol)->nullable();
                }
            }
            if (! Schema::hasColumn('interest_groups', 'group_type')) {
                $table->string('group_type', 100)->nullable();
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
            foreach (['county_id', 'constituency_id', 'ward_id', 'village_id'] as $fkCol) {
                if (! Schema::hasColumn('interest_groups', $fkCol)) {
                    $table->unsignedBigInteger($fkCol)->nullable();
                }
            }
        });

        if (Schema::hasColumn('interest_groups', 'name') && Schema::hasColumn('interest_groups', 'name_en')) {
            DB::statement("UPDATE `interest_groups` SET `name` = `name_en` WHERE (`name` IS NULL OR `name` = '') AND `name_en` IS NOT NULL AND `name_en` != ''");
            DB::statement("UPDATE `interest_groups` SET `name_en` = `name` WHERE (`name_en` IS NULL OR `name_en` = '') AND `name` IS NOT NULL AND `name` != ''");
        }

        $driver = DB::getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $columns = DB::select('SHOW COLUMNS FROM `interest_groups`');
            foreach ($columns as $col) {
                $field = $col->Field ?? '';
                $isNullable = strtoupper((string) ($col->Null ?? '')) === 'YES';
                $key = strtoupper((string) ($col->Key ?? ''));
                $extra = strtolower((string) ($col->Extra ?? ''));
                $type = (string) ($col->Type ?? '');

                if ($field === '' || $field === 'id' || str_contains($extra, 'auto_increment')) {
                    continue;
                }

                if ($key === 'PRI') {
                    continue;
                }

                if (! $isNullable) {
                    try {
                        DB::statement("ALTER TABLE `interest_groups` MODIFY `{$field}` {$type} NULL DEFAULT NULL");
                    } catch (\Throwable) {
                        // Ignore columns that cannot be altered directly
                    }
                }
            }
        }
    }

    public function down(): void
    {
        // Non-destructive schema sync
    }
};

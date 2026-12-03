<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vehicles') && Schema::hasColumn('vehicles', 'category_id')) {
            $driver = Schema::getConnection()->getDriverName();

            if ($driver === 'sqlite') {
                $this->dropVehicleCategoryOnSqlite();
            } else {
                Schema::table('vehicles', function (Blueprint $table) {
                    $table->dropConstrainedForeignId('category_id');
                });
            }
        }

        Schema::dropIfExists('categories');

        if (Schema::hasTable('permissions')) {
            DB::table('permissions')
                ->whereIn('name', ['manage categories', 'manage stock'])
                ->delete();
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('categories')) {
            Schema::create('categories', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    private function dropVehicleCategoryOnSqlite(): void
    {
        DB::statement('PRAGMA foreign_keys = OFF');

        Schema::create('vehicles_temp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->string('name');
            $table->string('code')->nullable();
            $table->string('model')->nullable();
            $table->string('registration_number')->nullable();
            $table->string('engine_number')->nullable();
            $table->string('chassis_number')->nullable();
            $table->string('color')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        DB::statement('INSERT INTO vehicles_temp (id, brand_id, name, code, model, registration_number, engine_number, chassis_number, color, year, notes, created_at, updated_at) SELECT id, brand_id, name, code, model, registration_number, engine_number, chassis_number, color, year, notes, created_at, updated_at FROM vehicles');

        Schema::drop('vehicles');
        Schema::rename('vehicles_temp', 'vehicles');

        DB::statement('PRAGMA foreign_keys = ON');
    }
};

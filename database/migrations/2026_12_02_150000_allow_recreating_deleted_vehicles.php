<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropUnique(['license_plate']);
        });

        DB::statement('CREATE UNIQUE INDEX vehicles_license_plate_unique ON vehicles (license_plate) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS vehicles_license_plate_unique');

        Schema::table('vehicles', function (Blueprint $table) {
            $table->unique('license_plate');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropUnique(['rut']);
        });

        DB::statement('CREATE UNIQUE INDEX drivers_rut_unique ON drivers (rut) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS drivers_rut_unique');

        Schema::table('drivers', function (Blueprint $table) {
            $table->unique('rut');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_work_logs', function (Blueprint $table) {
            $table->time('started_at')->nullable()->after('hours');
            $table->time('ended_at')->nullable()->after('started_at');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_work_logs', function (Blueprint $table) {
            $table->dropColumn(['started_at', 'ended_at']);
        });
    }
};

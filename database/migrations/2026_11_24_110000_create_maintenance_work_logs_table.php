<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_work_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_id')->constrained('maintenances')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('situation', 32);
            $table->text('body');
            $table->foreignId('spare_part_id')->nullable()->constrained('spare_parts')->nullOnDelete();
            $table->string('part_note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['maintenance_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_work_logs');
    }
};

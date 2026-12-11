<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenances', function (Blueprint $table) {
            $table->text('decision_reason')->nullable();
            $table->unsignedBigInteger('estimated_repair_cost')->nullable();
            $table->timestamp('decision_requested_at')->nullable();
            $table->foreignId('decision_requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 16)->nullable();
            $table->text('decision_notes')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('maintenances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('decision_requested_by');
            $table->dropConstrainedForeignId('decided_by');
            $table->dropColumn(['decision_reason', 'estimated_repair_cost', 'decision_requested_at', 'decision', 'decision_notes', 'decided_at']);
        });
    }
};

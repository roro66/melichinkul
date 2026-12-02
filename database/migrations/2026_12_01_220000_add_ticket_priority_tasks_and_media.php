<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenances', function (Blueprint $table) {
            $table->string('priority', 16)->default('media')->after('type');
            $table->timestamp('closed_at')->nullable()->after('approved_at');
            $table->foreignId('closed_by')->nullable()->after('closed_at')->constrained('users')->nullOnDelete();
            $table->timestamp('reopened_at')->nullable()->after('closed_by');
            $table->text('reopen_reason')->nullable()->after('reopened_at');
        });

        DB::table('maintenances')->where('status', 'scheduled')->update(['status' => 'recien_ingresado']);
        DB::table('maintenances')->where('status', 'in_progress')->update(['status' => 'en_reparacion']);
        DB::table('maintenances')->where('status', 'completed')->update(['status' => 'terminado']);
        DB::table('maintenances')->where('status', 'pending_approval')->update(['status' => 'en_reparacion']);

        DB::statement('ALTER TABLE maintenance_work_logs ALTER COLUMN situation DROP NOT NULL');

        Schema::table('maintenance_work_logs', function (Blueprint $table) {
            $table->decimal('hours', 8, 2)->default(0)->after('body');
            $table->unsignedInteger('hourly_rate')->default(0)->after('hours');
            $table->string('external_part')->nullable()->after('part_note');
            $table->unsignedInteger('external_cost')->default(0)->after('external_part');
            $table->string('external_document_path')->nullable()->after('external_cost');
            $table->string('kind', 16)->default('tarea')->after('external_document_path');
        });

        Schema::create('maintenance_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_id')->constrained('maintenances')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('mime', 127)->nullable();
            $table->string('kind', 16);
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('workshop_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workshop_settings');
        Schema::dropIfExists('maintenance_attachments');

        Schema::table('maintenance_work_logs', function (Blueprint $table) {
            $table->dropColumn(['hours', 'hourly_rate', 'external_part', 'external_cost', 'external_document_path', 'kind']);
        });

        Schema::table('maintenances', function (Blueprint $table) {
            $table->dropConstrainedForeignId('closed_by');
            $table->dropColumn(['priority', 'closed_at', 'reopened_at', 'reopen_reason']);
        });
    }
};

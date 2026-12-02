<?php

namespace Tests\Feature;

use App\Models\Maintenance;
use App\Models\MaintenanceAttachment;
use App\Models\User;
use App\Services\ExternalWorkService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExternalWorkServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('full_name')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('maintenances', function (Blueprint $table) {
            $table->id();
            $table->string('type')->default('corrective');
            $table->string('status', 32)->default('en_reparacion');
            $table->unsignedBigInteger('parts_cost')->default(0);
            $table->unsignedBigInteger('labor_cost')->default(0);
            $table->unsignedBigInteger('total_cost')->default(0);
            $table->decimal('hours_worked', 8, 2)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('maintenance_work_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('maintenance_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('situation', 32)->nullable();
            $table->text('body');
            $table->decimal('hours', 8, 2)->default(0);
            $table->unsignedInteger('hourly_rate')->default(0);
            $table->string('external_part')->nullable();
            $table->unsignedInteger('external_cost')->default(0);
            $table->string('external_document_path')->nullable();
            $table->string('kind', 16)->default('tarea');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('maintenance_work_log_files', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('maintenance_work_log_id');
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('mime', 127)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('maintenance_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('maintenance_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->string('mime', 127)->nullable();
            $table->string('kind', 16);
            $table->timestamp('created_at')->nullable();
        });
    }

    public function test_una_linea_externa_suma_el_costo_y_guarda_varias_imagenes(): void
    {
        $maintenance = Maintenance::create(['type' => 'corrective', 'status' => 'en_reparacion']);
        $user = User::create([
            'name' => 'Mecánico',
            'email' => 'mecanico@test.local',
            'password' => 'secreta',
        ]);
        $service = app(ExternalWorkService::class);

        $log = $service->add($maintenance, $user, 'Rectificar discos de freno', 45990, [
            UploadedFile::fake()->image('frente.jpg'),
            UploadedFile::fake()->image('detalle.png'),
        ]);

        $maintenance->refresh();
        $this->assertSame('externo', $log->kind);
        $this->assertSame(0, $log->laborAmount());
        $this->assertSame(45990, (int) $maintenance->parts_cost);
        $this->assertSame(0, (int) $maintenance->labor_cost);
        $this->assertCount(2, $log->files()->get());
        Storage::disk('public')->assertExists($log->files()->first()->path);
    }

    public function test_el_supervisor_puede_borrar_la_linea_y_una_foto_del_problema(): void
    {
        $maintenance = Maintenance::create(['type' => 'corrective', 'status' => 'en_reparacion']);
        $user = User::create([
            'name' => 'Mecánico',
            'email' => 'mecanico@test.local',
            'password' => 'secreta',
        ]);
        $service = app(ExternalWorkService::class);
        $log = $service->add($maintenance, $user, 'Técnico especialista', 80000, [
            UploadedFile::fake()->image('boleta.jpg'),
        ]);
        $path = $log->files()->first()->path;

        $service->delete($log);

        $this->assertSame(0, (int) $maintenance->fresh()->parts_cost);
        Storage::disk('public')->assertMissing($path);

        $photo = UploadedFile::fake()->image('problema.jpg');
        $stored = $photo->store('maintenances/'.$maintenance->id, 'public');
        $attachment = MaintenanceAttachment::create([
            'maintenance_id' => $maintenance->id,
            'user_id' => $user->id,
            'path' => $stored,
            'original_name' => 'problema.jpg',
            'mime' => 'image/jpeg',
            'kind' => 'imagen',
            'created_at' => now(),
        ]);

        $service->deleteAttachment($attachment);

        $this->assertNull($attachment->fresh());
        Storage::disk('public')->assertMissing($stored);
    }
}

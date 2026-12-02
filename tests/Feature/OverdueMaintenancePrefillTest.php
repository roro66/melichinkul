<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Driver;
use App\Models\Maintenance;
use App\Models\User;
use App\Support\OverdueMaintenancePrefill;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OverdueMaintenancePrefillTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('license_plate');
            $table->unsignedBigInteger('current_driver_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('maintenances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vehicle_id')->nullable();
            $table->string('type')->default('preventive');
            $table->string('priority')->nullable();
            $table->string('status', 32)->default('scheduled');
            $table->date('scheduled_date')->nullable();
            $table->text('entry_reason')->nullable();
            $table->text('work_description')->nullable();
            $table->string('workshop_supplier')->nullable();
            $table->unsignedBigInteger('responsible_technician_id')->nullable();
            $table->unsignedBigInteger('assigned_driver_id')->nullable();
            $table->text('observations')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('maintenance_support_technicians', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('maintenance_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('added_by')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vehicle_id')->nullable();
            $table->unsignedBigInteger('maintenance_id')->nullable();
            $table->string('type', 64);
            $table->string('severity', 32)->default('critica');
            $table->string('title');
            $table->text('message')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->date('due_date')->nullable();
            $table->string('status', 32)->default('pending');
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function test_un_mantenimiento_vencido_llena_el_nuevo_con_los_datos_del_anterior(): void
    {
        $tecnico = User::create([
            'name' => 'Francisco',
            'email' => 'francisco@example.test',
            'password' => 'secret',
            'active' => true,
        ]);
        $apoyo = User::create([
            'name' => 'Apoyo',
            'email' => 'apoyo@example.test',
            'password' => 'secret',
            'active' => true,
        ]);
        $inactivo = User::create([
            'name' => 'Inactivo',
            'email' => 'inactivo@example.test',
            'password' => 'secret',
            'active' => false,
        ]);
        $conductor = Driver::create(['full_name' => 'Conductor', 'active' => true]);

        $vehicleId = \DB::table('vehicles')->insertGetId([
            'license_plate' => 'BCDF12',
            'current_driver_id' => $conductor->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $maintenance = Maintenance::create([
            'vehicle_id' => $vehicleId,
            'type' => 'preventive',
            'priority' => 'media',
            'status' => 'scheduled',
            'scheduled_date' => '2026-11-01',
            'entry_reason' => 'Cambio de aceite de los 10.000 km',
            'work_description' => 'Aceite y filtro según pauta.',
            'workshop_supplier' => 'Taller central',
            'responsible_technician_id' => $tecnico->id,
            'assigned_driver_id' => $conductor->id,
            'observations' => 'Revisar fugas.',
        ]);
        $maintenance->supportTechnicians()->sync([
            $apoyo->id => ['added_by' => $tecnico->id],
            $inactivo->id => ['added_by' => $tecnico->id],
        ]);

        $alert = Alert::create([
            'vehicle_id' => $vehicleId,
            'maintenance_id' => $maintenance->id,
            'type' => 'mantenimiento_vencido',
            'severity' => 'critica',
            'title' => 'Mantenimiento vencido',
            'message' => 'Mantenimiento programado para el 01/11/2026 no realizado.',
            'generated_at' => now(),
            'due_date' => '2026-11-01',
            'status' => 'pending',
            'metadata' => ['key' => 'maintenance_'.$maintenance->id, 'maintenance_id' => $maintenance->id],
        ]);

        $draft = OverdueMaintenancePrefill::forAlert($alert->id);

        $this->assertSame((string) $vehicleId, $draft['vehicle_id']);
        $this->assertSame('preventive', $draft['type']);
        $this->assertSame('media', $draft['priority']);
        $this->assertSame('Cambio de aceite de los 10.000 km', $draft['entry_reason']);
        $this->assertSame('Aceite y filtro según pauta.', $draft['work_description']);
        $this->assertSame('Taller central', $draft['workshop_supplier']);
        $this->assertSame((string) $tecnico->id, $draft['responsible_technician_id']);
        $this->assertSame([], $draft['support_technician_ids']);
        $this->assertSame((string) $conductor->id, $draft['assigned_driver_id']);
        $this->assertSame('', $draft['observations']);
        $this->assertSame('2026-11-01', $draft['scheduled_date']);
        $this->assertStringContainsString('#'.$maintenance->id, $draft['notice']);
    }

    public function test_usa_el_alta_original_y_no_lo_anotado_al_cerrar(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action');
            $table->string('model');
            $table->unsignedBigInteger('model_id')->nullable();
            $table->text('description');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        $originalTech = User::create([
            'name' => 'Francisco',
            'email' => 'francisco@example.test',
            'password' => 'secret',
            'active' => true,
        ]);
        $addedLater = User::create([
            'name' => 'Agregado después',
            'email' => 'despues@example.test',
            'password' => 'secret',
            'active' => true,
        ]);
        $vehicleId = \DB::table('vehicles')->insertGetId([
            'license_plate' => 'BCDF12',
            'current_driver_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $maintenance = Maintenance::create([
            'vehicle_id' => $vehicleId,
            'type' => 'corrective',
            'priority' => 'media',
            'status' => 'terminado',
            'scheduled_date' => '2026-11-23',
            'entry_reason' => 'Texto cambiado después',
            'work_description' => 'Trabajo anotado al cerrar',
            'responsible_technician_id' => $addedLater->id,
            'observations' => 'finalizado',
        ]);
        $maintenance->supportTechnicians()->sync([
            $addedLater->id => ['added_by' => $addedLater->id],
        ]);
        \App\Models\AuditLog::create([
            'action' => 'create_maintenance',
            'model' => 'Maintenance',
            'model_id' => $maintenance->id,
            'description' => 'Alta',
            'new_values' => [
                'vehicle_id' => $vehicleId,
                'type' => 'corrective',
                'scheduled_date' => '2026-11-23',
                'entry_reason' => 'Fuga de aceite en botellas de pluma',
                'work_description' => 'Reparar soporte de alternador',
                'responsible_technician_id' => $originalTech->id,
                'assigned_driver_id' => null,
                'observations' => null,
            ],
        ]);
        $alert = Alert::create([
            'vehicle_id' => $vehicleId,
            'maintenance_id' => $maintenance->id,
            'type' => 'mantenimiento_vencido',
            'title' => 'Mantenimiento vencido',
            'message' => 'Mantenimiento programado para el 23/11/2026 no realizado.',
            'generated_at' => now(),
            'due_date' => '2026-11-23',
            'status' => 'pending',
        ]);

        $draft = OverdueMaintenancePrefill::forAlert($alert->id);

        $this->assertSame('Fuga de aceite en botellas de pluma', $draft['entry_reason']);
        $this->assertSame('Reparar soporte de alternador', $draft['work_description']);
        $this->assertSame((string) $originalTech->id, $draft['responsible_technician_id']);
        $this->assertSame([], $draft['support_technician_ids']);
        $this->assertSame('', $draft['assigned_driver_id']);
        $this->assertSame('', $draft['observations']);
        $this->assertSame('2026-11-23', $draft['scheduled_date']);
    }

    public function test_otra_alerta_no_arma_el_borrador(): void
    {
        $vehicleId = \DB::table('vehicles')->insertGetId([
            'license_plate' => 'BCDF12',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $alert = Alert::create([
            'vehicle_id' => $vehicleId,
            'type' => 'documento_circulacion_vencido',
            'title' => 'Documento vencido',
            'status' => 'pending',
            'generated_at' => now(),
        ]);

        $this->assertNull(OverdueMaintenancePrefill::forAlert($alert->id));
    }

    public function test_sin_descripcion_usa_el_texto_de_la_alerta_y_omite_un_conductor_eliminado(): void
    {
        $conductor = Driver::create(['full_name' => 'Borrado', 'active' => true]);
        $conductor->delete();
        $vehicleId = \DB::table('vehicles')->insertGetId([
            'license_plate' => 'BCDF12',
            'current_driver_id' => $conductor->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $maintenance = Maintenance::create([
            'vehicle_id' => $vehicleId,
            'type' => 'corrective',
            'status' => 'scheduled',
            'scheduled_date' => '2026-10-02',
        ]);
        $alert = Alert::create([
            'vehicle_id' => $vehicleId,
            'maintenance_id' => $maintenance->id,
            'type' => 'mantenimiento_vencido',
            'title' => 'Mantenimiento vencido',
            'message' => 'Mantenimiento programado para el 02/10/2026 no realizado.',
            'generated_at' => now(),
            'due_date' => '2026-10-02',
            'status' => 'pending',
        ]);

        $draft = OverdueMaintenancePrefill::forAlert($alert->id);

        $this->assertSame('Mantenimiento programado para el 02/10/2026 no realizado.', $draft['entry_reason']);
        $this->assertSame('Mantenimiento programado para el 02/10/2026 no realizado.', $draft['work_description']);
        $this->assertSame('alta', $draft['priority']);
        $this->assertSame('', $draft['assigned_driver_id']);
        $this->assertSame('', $draft['responsible_technician_id']);
    }
}

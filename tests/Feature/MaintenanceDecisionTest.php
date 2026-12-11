<?php

namespace Tests\Feature;

use App\Models\Maintenance;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\MaintenanceDecisionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Tests\TestCase;

class MaintenanceDecisionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('license_plate');
            $table->string('status')->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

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
            $table->unsignedBigInteger('vehicle_id')->nullable();
            $table->string('type')->default('corrective');
            $table->string('status', 32)->default('recien_ingresado');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('closed_by')->nullable();
            $table->text('decision_reason')->nullable();
            $table->unsignedBigInteger('estimated_repair_cost')->nullable();
            $table->timestamp('decision_requested_at')->nullable();
            $table->unsignedBigInteger('decision_requested_by')->nullable();
            $table->string('decision', 16)->nullable();
            $table->text('decision_notes')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('maintenance_work_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('maintenance_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('situation', 32)->nullable();
            $table->decimal('hours', 8, 2)->default(0);
            $table->unsignedInteger('hourly_rate')->default(0);
            $table->string('kind', 16)->default('tarea');
            $table->text('body');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function test_queda_pendiente_y_al_reparar_sigue_abierto(): void
    {
        [$maintenance, $mechanic, $boss] = $this->scenario();
        $service = app(MaintenanceDecisionService::class);

        $service->request($maintenance, $mechanic, '  Hay que cambiar la caja de cambios.  ', 2500000);
        $maintenance->refresh();

        $this->assertTrue($maintenance->isPendingDecision());
        $this->assertFalse($maintenance->isClosed());
        $this->assertSame('Hay que cambiar la caja de cambios.', $maintenance->decision_reason);
        $this->assertSame(2500000, $maintenance->estimated_repair_cost);
        $this->assertSame($mechanic->id, (int) $maintenance->decision_requested_by);

        $service->decide($maintenance, $boss, 'reparar', 'pendiente_repuestos', 'Se compra caja nueva.');
        $maintenance->refresh();

        $this->assertSame('pendiente_repuestos', $maintenance->status);
        $this->assertSame('reparar', $maintenance->decision);
        $this->assertSame($boss->id, (int) $maintenance->decided_by);
        $this->assertSame('active', $maintenance->vehicle->status);

        $logs = $maintenance->workLogs()->get();
        $this->assertSame(['decision', 'decision'], $logs->pluck('kind')->all());
        $this->assertStringContainsString('$2.500.000', $logs->first()->body);
        $this->assertStringContainsString('Se compra caja nueva.', $logs->last()->body);
        $this->assertTrue($logs->last()->isDecision());
    }

    public function test_dar_de_baja_cierra_el_mantenimiento_y_el_vehiculo(): void
    {
        [$maintenance, $mechanic, $boss] = $this->scenario();
        $service = app(MaintenanceDecisionService::class);

        $service->request($maintenance, $mechanic, 'Caja de cambios dañada.', null);
        $service->decide($maintenance->refresh(), $boss, 'baja', null, null);
        $maintenance->refresh();

        $this->assertSame('dado_de_baja', $maintenance->status);
        $this->assertTrue($maintenance->isClosed());
        $this->assertNotNull($maintenance->closed_at);
        $this->assertSame($boss->id, (int) $maintenance->closed_by);
        $this->assertNull($maintenance->estimated_repair_cost);
        $this->assertSame('decommissioned', $maintenance->vehicle->status);
        $this->assertNotContains('dado_de_baja', Maintenance::FINISHED_STATUSES);
    }

    public function test_no_se_puede_decidir_dos_veces_ni_pedir_sobre_uno_cerrado(): void
    {
        [$maintenance, $mechanic, $boss] = $this->scenario();
        $service = app(MaintenanceDecisionService::class);

        $service->request($maintenance, $mechanic, 'Motor fundido.', null);
        $service->decide($maintenance->refresh(), $boss, 'baja', null, null);

        $this->expectException(InvalidArgumentException::class);
        $service->request($maintenance->refresh(), $mechanic, 'Otra vez.', null);
    }

    public function test_reparar_exige_un_estado_valido(): void
    {
        [$maintenance, $mechanic, $boss] = $this->scenario();
        $service = app(MaintenanceDecisionService::class);
        $service->request($maintenance, $mechanic, 'Caja de cambios.', null);

        $this->expectException(InvalidArgumentException::class);
        $service->decide($maintenance->refresh(), $boss, 'reparar', 'terminado', null);
    }

    /** @return array{Maintenance, User, User} */
    private function scenario(): array
    {
        $vehicle = Vehicle::create(['license_plate' => 'ABCD-11', 'status' => 'active']);
        $maintenance = Maintenance::create([
            'vehicle_id' => $vehicle->id,
            'type' => 'corrective',
            'status' => 'en_reparacion',
        ]);

        return [$maintenance, $this->user('Mecánico'), $this->user('Jefe')];
    }

    private function user(string $name): User
    {
        return User::create([
            'name' => $name,
            'email' => str($name)->slug().'@example.test',
            'password' => 'secret',
            'active' => true,
        ]);
    }
}

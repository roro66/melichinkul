<?php

namespace Tests\Feature;

use App\Models\Maintenance;
use App\Models\MaintenanceWorkLog;
use App\Models\SparePart;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MaintenanceWorkLogTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('maintenances', function (Blueprint $table) {
            $table->id();
            $table->string('type')->default('corrective');
            $table->string('status', 32)->default('scheduled');
            $table->text('work_description')->nullable();
            $table->unsignedBigInteger('responsible_technician_id')->nullable();
            $table->unsignedBigInteger('parts_cost')->default(0);
            $table->unsignedBigInteger('labor_cost')->default(0);
            $table->unsignedBigInteger('total_cost')->default(0);
            $table->decimal('hours_worked', 8, 2)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('spare_parts', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('description');
            $table->boolean('active')->default(true);
            $table->timestamps();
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

        Schema::create('maintenance_support_technicians', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('maintenance_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('added_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unique(['maintenance_id', 'user_id']);
        });

        Schema::create('maintenance_work_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('maintenance_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('situation', 32)->nullable();
            $table->decimal('hours', 8, 2)->default(0);
            $table->unsignedInteger('hourly_rate')->default(0);
            $table->unsignedInteger('external_cost')->default(0);
            $table->string('kind', 16)->default('tarea');
            $table->text('body');
            $table->unsignedBigInteger('spare_part_id')->nullable();
            $table->string('part_note')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function test_una_linea_nueva_no_cambia_la_anterior_y_la_espera_sale_de_la_ultima(): void
    {
        $maintenance = Maintenance::create([
            'type' => 'corrective',
            'status' => 'in_progress',
            'work_description' => 'Falla de bomba',
        ]);

        $first = $this->line($maintenance, 'en_trabajo', 'Desarmé la bomba.', now()->subHour());
        $this->line($maintenance, 'pieza_encargada', 'Encargué la bomba nueva.', now());

        $this->assertSame('Desarmé la bomba.', $first->fresh()->body);
        $this->assertSame('Pieza encargada', $maintenance->fresh()->waitingLabel());

        $this->line($maintenance, 'pieza_recibida', 'Llegó la bomba.', now()->addMinute());

        $this->assertNull($maintenance->fresh()->waitingLabel());
        $this->assertCount(3, $maintenance->workLogs()->get());
    }

    public function test_la_pieza_puede_venir_del_catalogo_o_escribirse(): void
    {
        $maintenance = Maintenance::create([
            'type' => 'corrective',
            'status' => 'scheduled',
        ]);
        $part = SparePart::create([
            'code' => 'BOM-1',
            'description' => 'Bomba de agua',
            'active' => true,
        ]);

        $fromCatalog = MaintenanceWorkLog::create([
            'maintenance_id' => $maintenance->id,
            'situation' => 'esperando_pieza',
            'body' => 'Falta la bomba del catálogo.',
            'spare_part_id' => $part->id,
            'created_at' => now(),
        ]);
        $written = MaintenanceWorkLog::create([
            'maintenance_id' => $maintenance->id,
            'situation' => 'enviada_a_reparar',
            'body' => 'El eje se fue a rectificar.',
            'part_note' => 'Eje de la bomba',
            'created_at' => now(),
        ]);

        $this->assertSame('BOM-1 — Bomba de agua', $fromCatalog->fresh()->partLabel());
        $this->assertSame('Eje de la bomba', $written->fresh()->partLabel());
        $this->assertSame('Pieza enviada a reparar', $maintenance->fresh()->waitingLabel());
    }

    public function test_otro_mecanico_puede_anotar_y_queda_identificado(): void
    {
        $responsable = $this->user('Francisco');
        $apoyo = $this->user('Mecánico de apoyo');
        $ajeno = $this->user('Ajeno');
        $maintenance = Maintenance::create([
            'type' => 'corrective',
            'status' => 'in_progress',
            'responsible_technician_id' => $responsable->id,
        ]);

        $changes = $maintenance->syncSupportTechnicians([$responsable->id, $apoyo->id], $responsable->id);

        $this->assertSame([$apoyo->id], $changes['added']);
        $this->assertTrue($maintenance->allowsTechnician($responsable));
        $this->assertTrue($maintenance->allowsTechnician($apoyo));
        $this->assertFalse($maintenance->allowsTechnician($ajeno));

        $line = MaintenanceWorkLog::create([
            'maintenance_id' => $maintenance->id,
            'user_id' => $apoyo->id,
            'situation' => 'en_trabajo',
            'body' => 'Seguí el trabajo de Francisco.',
            'created_at' => now(),
        ]);

        $this->assertSame('Mecánico de apoyo', $line->fresh()->authorName());
    }

    public function test_la_mano_de_obra_sale_de_las_horas_por_la_tarifa_de_cada_tarea(): void
    {
        $maintenance = Maintenance::create([
            'type' => 'corrective',
            'status' => 'en_reparacion',
        ]);

        $this->line($maintenance, null, 'Cambié la bomba.', now(), 2, 10000, 5000);
        $this->line($maintenance, null, 'Ajusté el soporte.', now(), 1.5, 12000, 0);

        $maintenance->syncCalculatedCosts();
        $maintenance->refresh();

        $this->assertSame(38000, (int) $maintenance->labor_cost);
        $this->assertSame(5000, (int) $maintenance->parts_cost);
        $this->assertSame(43000, (int) $maintenance->total_cost);
        $this->assertEquals(3.5, (float) $maintenance->hours_worked);
    }

    public function test_las_horas_salen_de_la_hora_inicial_y_la_final(): void
    {
        $this->assertSame(1.75, MaintenanceWorkLog::hoursBetween('08:30', '10:15'));
        $this->assertSame(0.33, MaintenanceWorkLog::hoursBetween('14:00', '14:20'));
        $this->assertSame(8.0, MaintenanceWorkLog::hoursBetween('09:00:00', '17:00:00'));
        $this->assertNull(MaintenanceWorkLog::hoursBetween('10:00', '10:00'));
        $this->assertNull(MaintenanceWorkLog::hoursBetween('18:00', '08:00'));
        $this->assertNull(MaintenanceWorkLog::hoursBetween('25:00', '26:00'));

        $log = new MaintenanceWorkLog(['started_at' => '08:30:00', 'ended_at' => '10:15:00']);
        $this->assertSame('08:30 a 10:15', $log->timeRangeLabel());
        $this->assertNull((new MaintenanceWorkLog(['hours' => 2]))->timeRangeLabel());
    }

    private function user(string $name): User
    {
        return User::create([
            'name' => $name,
            'full_name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).'@test.local',
            'password' => 'secreta',
            'active' => true,
        ]);
    }

    private function line(Maintenance $maintenance, ?string $situation, string $body, $at, float $hours = 0, int $rate = 0, int $external = 0): MaintenanceWorkLog
    {
        return MaintenanceWorkLog::create([
            'maintenance_id' => $maintenance->id,
            'situation' => $situation,
            'body' => $body,
            'hours' => $hours,
            'hourly_rate' => $rate,
            'external_cost' => $external,
            'kind' => 'tarea',
            'created_at' => $at,
        ]);
    }
}

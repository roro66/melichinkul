<?php

namespace Tests\Feature;

use App\Models\Maintenance;
use App\Models\MaintenanceWorkLog;
use App\Models\SparePart;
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

        Schema::create('maintenance_work_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('maintenance_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('situation', 32);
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

    private function line(Maintenance $maintenance, string $situation, string $body, $at): MaintenanceWorkLog
    {
        return MaintenanceWorkLog::create([
            'maintenance_id' => $maintenance->id,
            'situation' => $situation,
            'body' => $body,
            'created_at' => $at,
        ]);
    }
}

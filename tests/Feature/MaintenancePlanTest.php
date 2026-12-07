<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\MaintenancePlanItem;
use App\Models\MaintenancePlanVehicleSetting;
use App\Models\Vehicle;
use App\Services\MaintenancePlanService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MaintenancePlanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('license_plate');
            $table->string('brand')->nullable();
            $table->string('model')->nullable();
            $table->string('status')->default('active');
            $table->decimal('current_mileage', 12, 2)->default(0);
            $table->date('mileage_updated_at')->nullable();
            $table->unsignedBigInteger('current_driver_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('maintenance_plan_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vehicle_id')->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('interval_km')->nullable();
            $table->unsignedSmallInteger('interval_months')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('maintenance_plan_vehicle_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vehicle_id');
            $table->unsignedBigInteger('plan_item_id');
            $table->unsignedInteger('interval_km')->nullable();
            $table->unsignedSmallInteger('interval_months')->nullable();
            $table->boolean('disabled')->default(false);
            $table->timestamps();
        });

        Schema::create('maintenance_plan_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vehicle_id');
            $table->unsignedBigInteger('plan_item_id');
            $table->date('done_on');
            $table->decimal('mileage', 12, 2);
            $table->unsignedBigInteger('maintenance_id')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vehicle_id')->nullable();
            $table->unsignedBigInteger('spare_part_id')->nullable();
            $table->unsignedBigInteger('maintenance_id')->nullable();
            $table->string('type');
            $table->string('severity');
            $table->string('title');
            $table->text('message')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->date('due_date')->nullable();
            $table->string('status')->default('pending');
            $table->unsignedBigInteger('closed_by_id')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('snoozed_until')->nullable();
            $table->unsignedBigInteger('snoozed_by_id')->nullable();
            $table->string('snoozed_reason')->nullable();
            $table->timestamps();
        });
    }

    public function test_toca_por_km_o_por_tiempo_lo_que_ocurra_primero(): void
    {
        $today = Carbon::parse('2026-12-07');
        $last = Carbon::parse('2026-06-01');

        $alDia = MaintenancePlanService::evaluate(50000, $last, 10000, 12, 55000, $today);
        $this->assertSame('al_dia', $alDia['status']);
        $this->assertSame(60000.0, $alDia['next_km']);
        $this->assertSame('2027-06-01', $alDia['next_date']->toDateString());

        $this->assertSame('proximo', MaintenancePlanService::evaluate(50000, $last, 10000, 12, 59200, $today)['status']);
        $this->assertSame('vencido', MaintenancePlanService::evaluate(50000, $last, 10000, 12, 60000, $today)['status']);

        $porTiempo = MaintenancePlanService::evaluate(50000, $last, 10000, 6, 51000, $today);
        $this->assertSame('vencido', $porTiempo['status']);
        $this->assertSame(-6, $porTiempo['remaining_days']);

        $this->assertSame('proximo', MaintenancePlanService::evaluate(50000, $last, null, 6, 51000, Carbon::parse('2026-11-20'))['status']);
        $this->assertSame('sin_registro', MaintenancePlanService::evaluate(null, null, 10000, null, 51000, $today)['status']);
    }

    public function test_el_vehiculo_usa_su_ajuste_y_sus_items_propios(): void
    {
        $vehicle = $this->vehicle('ABCD-11', 95000);
        $otro = $this->vehicle('ZZZZ-99', 10000);
        $aceite = MaintenancePlanItem::create(['name' => 'Cambio de aceite', 'interval_km' => 10000]);
        $neumaticos = MaintenancePlanItem::create(['name' => 'Neumáticos', 'interval_km' => 50000]);
        $propio = MaintenancePlanItem::create(['name' => 'Grúa', 'interval_months' => 6, 'vehicle_id' => $vehicle->id]);
        MaintenancePlanItem::create(['name' => 'De otro', 'interval_km' => 5000, 'vehicle_id' => $otro->id]);

        MaintenancePlanVehicleSetting::create(['vehicle_id' => $vehicle->id, 'plan_item_id' => $aceite->id, 'interval_km' => 20000]);
        MaintenancePlanVehicleSetting::create(['vehicle_id' => $vehicle->id, 'plan_item_id' => $neumaticos->id, 'disabled' => true]);

        $service = app(MaintenancePlanService::class);
        $service->recordDone($vehicle, $aceite, Carbon::parse('2026-10-01'), 80000);

        $rows = $service->forVehicle($vehicle, Carbon::parse('2026-12-07'))->keyBy(fn ($row) => $row['item']->name);

        $this->assertSame(['Cambio de aceite', 'Neumáticos', 'Grúa'], $rows->keys()->all());
        $this->assertSame(20000, $rows['Cambio de aceite']['interval_km']);
        $this->assertSame(100000.0, $rows['Cambio de aceite']['next_km']);
        $this->assertSame('al_dia', $rows['Cambio de aceite']['status']);
        $this->assertSame('desactivado', $rows['Neumáticos']['status']);
        $this->assertSame('sin_registro', $rows['Grúa']['status']);

        $this->assertSame(['Cambio de aceite', 'Grúa'], $service->applicableItems($vehicle)->map(fn ($row) => $row['item']->name)->all());
        $this->assertSame($propio->id, $rows['Grúa']['item']->id);
    }

    public function test_las_alertas_se_crean_una_vez_suben_a_vencida_y_se_cierran_al_hacerlo(): void
    {
        $vehicle = $this->vehicle('ABCD-11', 59500);
        $this->vehicle('BAJA-00', 59500, 'decommissioned');
        $aceite = MaintenancePlanItem::create(['name' => 'Cambio de aceite', 'interval_km' => 10000]);
        MaintenancePlanItem::create(['name' => 'Sin registro', 'interval_km' => 10000]);
        $service = app(MaintenancePlanService::class);
        $service->recordDone($vehicle, $aceite, Carbon::parse('2026-10-01'), 50000);

        [$created, $critical] = $service->syncAlerts(Carbon::parse('2026-12-07'));
        $this->assertSame(1, $created);
        $this->assertSame([], $critical);
        $this->assertSame([0, []], $service->syncAlerts(Carbon::parse('2026-12-07')));

        $vehicle->update(['current_mileage' => 60100]);
        [$created, $critical] = $service->syncAlerts(Carbon::parse('2026-12-08'));
        $this->assertSame(1, $created);
        $this->assertCount(1, $critical);

        $open = Alert::query()->where('status', '!=', 'closed')->get();
        $this->assertSame(['mantencion_vencida'], $open->pluck('type')->all());
        $this->assertSame('critica', $open->first()->severity);
        $this->assertTrue($open->first()->prefillsMaintenance());

        $service->recordDone($vehicle, $aceite, Carbon::parse('2026-12-08'), 60100);
        $this->assertSame(0, Alert::query()->where('status', '!=', 'closed')->count());
        $this->assertSame([0, []], $service->syncAlerts(Carbon::parse('2026-12-08')));
    }

    private function vehicle(string $plate, float $km, string $status = 'active'): Vehicle
    {
        return Vehicle::create([
            'license_plate' => $plate,
            'brand' => 'Toyota',
            'model' => 'Hilux',
            'status' => $status,
            'current_mileage' => $km,
        ]);
    }
}

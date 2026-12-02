<?php

namespace Tests\Feature;

use App\Models\Vehicle;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class CreateVehicleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('vehicle_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('rut')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('license_plate');
            $table->string('brand');
            $table->string('model');
            $table->unsignedSmallInteger('year');
            $table->string('engine_number')->nullable();
            $table->string('chassis_number')->nullable();
            $table->string('rut_tramites')->nullable();
            $table->string('rut_propietario')->nullable();
            $table->boolean('tarjeta_combustible')->default(false);
            $table->boolean('gps')->default(false);
            $table->string('tire_size')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('fuel_type', 32)->default('gasoline');
            $table->string('status', 32)->default('active');
            $table->decimal('current_mileage', 12, 2)->default(0);
            $table->decimal('current_hours', 12, 2)->default(0);
            $table->date('mileage_updated_at')->nullable();
            $table->unsignedBigInteger('current_driver_id')->nullable();
            $table->date('incorporation_date');
            $table->unsignedBigInteger('purchase_value')->nullable();
            $table->text('observations')->nullable();
            $table->string('safety_gata')->nullable();
            $table->string('safety_llave_rueda')->nullable();
            $table->string('safety_triangulo')->nullable();
            $table->string('safety_botiquin')->nullable();
            $table->string('safety_gancho_arrastre')->nullable();
            $table->date('safety_last_inspection_date')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement('CREATE UNIQUE INDEX vehicles_license_plate_unique ON vehicles (license_plate) WHERE deleted_at IS NULL');
    }

    public function test_a_new_vehicle_with_gas_saves_and_the_date_starts_as_today(): void
    {
        Livewire::test('vehiculos.vehicle-form')
            ->assertSet('incorporation_date', now()->toDateString())
            ->set('license_plate', 'bcdf12')
            ->set('brand', 'Partner')
            ->set('model', 'Partner')
            ->set('year', 2024)
            ->set('fuel_type', 'gas')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('vehiculos.index'));

        $vehicle = Vehicle::query()->where('license_plate', 'BCDF12')->first();
        $this->assertNotNull($vehicle);
        $this->assertSame('gas', $vehicle->fuel_type);
        $this->assertSame(now()->toDateString(), $vehicle->incorporation_date->toDateString());
    }

    public function test_a_deleted_vehicle_plate_can_be_used_again(): void
    {
        $deleted = Vehicle::create([
            'license_plate' => 'BCDF12',
            'brand' => 'Viejo',
            'model' => 'Viejo',
            'year' => 2010,
            'incorporation_date' => '2020-01-01',
        ]);
        $deleted->delete();

        Livewire::test('vehiculos.vehicle-form')
            ->set('license_plate', 'BCDF12')
            ->set('brand', 'Nuevo')
            ->set('model', 'Nuevo')
            ->set('year', 2024)
            ->set('fuel_type', 'diesel')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1, Vehicle::query()->where('license_plate', 'BCDF12')->count());
    }

    public function test_missing_year_shows_an_error_instead_of_saving(): void
    {
        Livewire::test('vehiculos.vehicle-form')
            ->set('license_plate', 'BCDF12')
            ->set('brand', 'Partner')
            ->set('model', 'Partner')
            ->set('year', '')
            ->call('save')
            ->assertHasErrors(['year']);

        $this->assertSame(0, Vehicle::query()->count());
    }
}

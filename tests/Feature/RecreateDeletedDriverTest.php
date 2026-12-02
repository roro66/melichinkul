<?php

namespace Tests\Feature;

use App\Livewire\Conductores\DriverForm;
use App\Models\Driver;
use App\Services\LicenseAlertService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class RecreateDeletedDriverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('rut');
            $table->string('full_name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('license_number')->nullable();
            $table->string('license_class')->nullable();
            $table->date('license_issue_date')->nullable();
            $table->date('license_expiration_date')->nullable();
            $table->string('license_file')->nullable();
            $table->boolean('active')->default(true);
            $table->text('observations')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement('CREATE UNIQUE INDEX drivers_rut_unique ON drivers (rut) WHERE deleted_at IS NULL');

        $this->mock(LicenseAlertService::class, function ($mock) {
            $mock->shouldReceive('refreshDriver')->andReturn([
                'created' => 0,
                'closed' => 0,
                'state' => 'clear',
            ]);
        });
    }

    public function test_a_deleted_driver_can_be_created_again_with_the_same_rut(): void
    {
        $deleted = Driver::create([
            'rut' => '12345678-5',
            'full_name' => 'Jaime Vega',
        ]);
        $deleted->delete();

        Livewire::test(DriverForm::class)
            ->set('rut', '12.345.678-5')
            ->set('full_name', 'Jaime Vega')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('conductores.index'));

        $this->assertSame(1, Driver::query()->where('rut', '12345678-5')->count());
        $this->assertSame(2, Driver::withTrashed()->where('rut', '12345678-5')->count());
    }

    public function test_an_active_driver_still_blocks_the_same_rut(): void
    {
        Driver::create([
            'rut' => '12345678-5',
            'full_name' => 'Jaime Vega',
        ]);

        Livewire::test(DriverForm::class)
            ->set('rut', '12345678-5')
            ->set('full_name', 'Otro nombre')
            ->call('save')
            ->assertHasErrors(['rut']);

        $this->assertSame(1, Driver::withTrashed()->where('rut', '12345678-5')->count());
    }
}

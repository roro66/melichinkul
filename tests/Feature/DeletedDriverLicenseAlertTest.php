<?php

namespace Tests\Feature;

use App\Models\Alert;
use App\Models\Driver;
use App\Services\LicenseAlertService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DeletedDriverLicenseAlertTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('email')->nullable();
            $table->date('license_expiration_date')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vehicle_id')->nullable();
            $table->string('type', 64);
            $table->string('severity', 32)->default('advertencia');
            $table->string('title');
            $table->text('message')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->date('due_date')->nullable();
            $table->string('status', 32)->default('pending');
            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('closed_by_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('snoozed_until')->nullable();
            $table->timestamps();
        });
    }

    public function test_a_deleted_driver_stops_the_license_reminder(): void
    {
        $deleted = Driver::create([
            'full_name' => 'Jaime Vega',
            'email' => 'jaime@example.test',
            'license_expiration_date' => '2026-12-01',
            'active' => true,
        ]);
        $deleted->delete();
        $alert = $this->licenseAlert($deleted->id, 'Licencia por vencer: Jaime Vega');

        $active = Driver::create([
            'full_name' => 'Conductor vigente',
            'license_expiration_date' => '2026-12-20',
            'active' => true,
        ]);
        $kept = $this->licenseAlert($active->id, 'Licencia por vencer: Conductor vigente');

        $licenses = app(LicenseAlertService::class);

        $this->assertSame(1, $licenses->closeOrphaned());
        $this->assertSame('closed', $alert->fresh()->status);
        $this->assertSame('pending', $kept->fresh()->status);
        $this->assertCount(1, $licenses->pendingReminders());
        $this->assertSame($kept->id, $licenses->pendingReminders()->first()->id);
    }

    public function test_refreshing_a_deleted_driver_closes_his_alert(): void
    {
        $driver = Driver::create([
            'full_name' => 'Jaime Vega',
            'license_expiration_date' => '2026-12-01',
            'active' => true,
        ]);
        $alert = $this->licenseAlert($driver->id, 'Licencia por vencer: Jaime Vega');
        $driver->delete();

        $result = app(LicenseAlertService::class)->refreshDriver($driver);

        $this->assertSame('clear', $result['state']);
        $this->assertSame(1, $result['closed']);
        $this->assertSame('closed', $alert->fresh()->status);
    }

    private function licenseAlert(int $driverId, string $title): Alert
    {
        return Alert::create([
            'type' => 'licencia_por_vencer',
            'severity' => 'advertencia',
            'title' => $title,
            'message' => $title,
            'generated_at' => now(),
            'due_date' => '2026-12-01',
            'status' => 'pending',
            'metadata' => [
                'key' => 'driver_'.$driverId,
                'driver_id' => $driverId,
                'driver_name' => $title,
            ],
        ]);
    }
}

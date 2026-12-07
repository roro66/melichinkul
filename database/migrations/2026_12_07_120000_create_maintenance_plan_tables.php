<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->nullable()->constrained()->cascadeOnDelete()
                ->comment('Null: ítem general para todos los vehículos');
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('interval_km')->nullable();
            $table->unsignedSmallInteger('interval_months')->nullable();
            $table->boolean('active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('maintenance_plan_vehicle_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_item_id')->constrained('maintenance_plan_items')->cascadeOnDelete();
            $table->unsignedInteger('interval_km')->nullable();
            $table->unsignedSmallInteger('interval_months')->nullable();
            $table->boolean('disabled')->default(false);
            $table->timestamps();
            $table->unique(['vehicle_id', 'plan_item_id']);
        });

        Schema::create('maintenance_plan_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_item_id')->constrained('maintenance_plan_items')->cascadeOnDelete();
            $table->date('done_on');
            $table->decimal('mileage', 12, 2);
            $table->foreignId('maintenance_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes', 500)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['vehicle_id', 'plan_item_id', 'done_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_plan_records');
        Schema::dropIfExists('maintenance_plan_vehicle_settings');
        Schema::dropIfExists('maintenance_plan_items');
    }
};

<?php

use App\Models\Driver;
use App\Models\DriverAssignment;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use App\Services\AssignmentService;
use App\Support\ChileanValidationHelper;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

new class extends Component
{
    public $vehicleId = null;
    public $license_plate = "";
    public $brand = "";
    public $model = "";
    public $year = "";
    public $engine_number = "";
    public $chassis_number = "";
    public $rut_tramites = "";
    public $rut_propietario = "";
    public $tarjeta_combustible = false;
    public $gps = false;
    public $tire_size = "";
    public $category_id = "";
    public $fuel_type = "gasoline";
    public $status = "active";
    public $current_mileage = 0;
    public $current_hours = 0;
    public $mileage_updated_at = "";
    public $current_driver_id = "";
    public $incorporation_date = "";
    public $purchase_value = "";
    public $observations = "";
    public $safety_gata = "";
    public $safety_llave_rueda = "";
    public $safety_triangulo = "";
    public $safety_botiquin = "";
    public $safety_gancho_arrastre = "";
    public $safety_last_inspection_date = "";

    protected $rules = [
        "license_plate" => ["required", "string", "max:255"],
        "brand" => ["required", "string", "max:255"],
        "model" => ["required", "string", "max:255"],
        "year" => ["required", "integer", "min:1900", "max:2100"],
        "engine_number" => ["nullable", "string", "max:255"],
        "chassis_number" => ["nullable", "string", "max:255"],
        "category_id" => ["nullable", "exists:vehicle_categories,id"],
        "fuel_type" => ["required", "string", "in:gasoline,diesel,gas,electric,hybrid,gnv"],
        "status" => ["required", "string", "in:active,inactive,maintenance,decommissioned"],
        "current_mileage" => ["nullable", "numeric", "min:0"],
        "current_hours" => ["nullable", "numeric", "min:0"],
        "current_driver_id" => ["nullable", "exists:drivers,id"],
        "incorporation_date" => ["required", "date"],
        "purchase_value" => ["nullable", "integer", "min:0"],
        "observations" => ["nullable", "string"],
        "rut_tramites" => ["nullable", "string", "max:32"],
        "rut_propietario" => ["nullable", "string", "max:32"],
        "tarjeta_combustible" => ["nullable", "boolean"],
        "gps" => ["nullable", "boolean"],
        "tire_size" => ["nullable", "string", "max:64"],
        "mileage_updated_at" => ["nullable", "date"],
        "safety_gata" => ["nullable", "string", "max:128"],
        "safety_llave_rueda" => ["nullable", "string", "max:128"],
        "safety_triangulo" => ["nullable", "string", "max:128"],
        "safety_botiquin" => ["nullable", "string", "max:128"],
        "safety_gancho_arrastre" => ["nullable", "string", "max:128"],
        "safety_last_inspection_date" => ["nullable", "date"],
    ];

    protected $messages = [
        "license_plate.required" => "La patente es obligatoria.",
        "license_plate.unique" => "Esta patente ya está registrada.",
        "brand.required" => "La marca es obligatoria.",
        "model.required" => "El modelo es obligatorio.",
        "year.required" => "El año es obligatorio.",
        "incorporation_date.required" => "La fecha de incorporación es obligatoria.",
        "fuel_type.in" => "El tipo de combustible no es válido.",
        "year.integer" => "El año debe ser un número. Ejemplo: 2024.",
        "purchase_value.integer" => "El valor de compra debe ser un número entero.",
    ];

    public function mount($id = null)
    {
        if ($id) {
            $vehicle = Vehicle::findOrFail($id);
            $this->vehicleId = $vehicle->id;
            $this->license_plate = $vehicle->license_plate;
            $this->brand = $vehicle->brand;
            $this->model = $vehicle->model;
            $this->year = $vehicle->year;
            $this->engine_number = $vehicle->engine_number;
            $this->chassis_number = $vehicle->chassis_number;
            $this->rut_tramites = $vehicle->rut_tramites ?? "";
            $this->rut_propietario = $vehicle->rut_propietario ?? "";
            $this->tarjeta_combustible = (bool) $vehicle->tarjeta_combustible;
            $this->gps = (bool) $vehicle->gps;
            $this->tire_size = $vehicle->tire_size ?? "";
            $this->category_id = $vehicle->category_id;
            $this->fuel_type = $vehicle->fuel_type;
            $this->status = $vehicle->status;
            $this->current_mileage = $vehicle->current_mileage;
            $this->current_hours = $vehicle->current_hours;
            $this->mileage_updated_at = $vehicle->mileage_updated_at?->format("Y-m-d") ?? "";
            $this->current_driver_id = $vehicle->current_driver_id;
            $this->incorporation_date = $vehicle->incorporation_date?->format("Y-m-d");
            $this->purchase_value = $vehicle->purchase_value;
            $this->observations = $vehicle->observations ?? "";
            $this->safety_gata = $vehicle->safety_gata ?? "";
            $this->safety_llave_rueda = $vehicle->safety_llave_rueda ?? "";
            $this->safety_triangulo = $vehicle->safety_triangulo ?? "";
            $this->safety_botiquin = $vehicle->safety_botiquin ?? "";
            $this->safety_gancho_arrastre = $vehicle->safety_gancho_arrastre ?? "";
            $this->safety_last_inspection_date = $vehicle->safety_last_inspection_date?->format("Y-m-d") ?? "";
        } else {
            $this->incorporation_date = now()->toDateString();
        }
    }

    public function updatedLicensePlate($value)
    {
        $this->license_plate = strtoupper($value);
    }

    public function save()
    {
        // Validar patente chilena
        $this->rules["license_plate"][] = function ($attribute, $value, $fail) {
            if (!ChileanValidationHelper::validarPatente($value)) {
                $fail(__("chile.patente", ["attribute" => "license_plate"]));
            }
        };

        $this->license_plate = strtoupper(trim($this->license_plate));
        if ($this->category_id === "") {
            $this->category_id = null;
        }
        if ($this->current_driver_id === "") {
            $this->current_driver_id = null;
        }
        if ($this->purchase_value === "") {
            $this->purchase_value = null;
        }
        if ($this->current_mileage === "" || $this->current_mileage === null) {
            $this->current_mileage = 0;
        }
        if ($this->current_hours === "" || $this->current_hours === null) {
            $this->current_hours = 0;
        }

        // Un vehículo eliminado no ocupa la patente. Sin id, no se envía un valor vacío.
        $uniqueRule = Rule::unique("vehicles", "license_plate")->whereNull("deleted_at");
        if ($this->vehicleId) {
            $uniqueRule->ignore($this->vehicleId);
        }
        $this->rules["license_plate"][] = $uniqueRule;

        try {
            $this->validate();
        } catch (ValidationException $e) {
            $message = $e->validator->errors()->first() ?: "No se guardó el vehículo. Revisa los datos.";
            $encoded = json_encode($message, JSON_UNESCAPED_UNICODE);
            $this->js("document.querySelector('main.main-content')?.scrollTo({top:0,behavior:'smooth'}); if (typeof swalError === 'function') { swalError({$encoded}); }");
            throw $e;
        }

        $driverId = $this->current_driver_id ? (int) $this->current_driver_id : null;
        $data = [
            "license_plate" => strtoupper($this->license_plate),
            "brand" => $this->brand,
            "model" => $this->model,
            "year" => $this->year,
            "engine_number" => $this->engine_number ?: null,
            "chassis_number" => $this->chassis_number ?: null,
            "rut_tramites" => $this->rut_tramites ?: null,
            "rut_propietario" => $this->rut_propietario ?: null,
            "tarjeta_combustible" => (bool) $this->tarjeta_combustible,
            "gps" => (bool) $this->gps,
            "tire_size" => $this->tire_size ?: null,
            "category_id" => $this->category_id ?: null,
            "fuel_type" => $this->fuel_type,
            "status" => $this->status,
            "current_mileage" => $this->current_mileage ?: 0,
            "current_hours" => $this->current_hours ?: 0,
            "mileage_updated_at" => $this->mileage_updated_at ?: null,
            "incorporation_date" => $this->incorporation_date,
            "purchase_value" => $this->purchase_value ?: null,
            "observations" => $this->observations ?: null,
            "safety_gata" => $this->safety_gata ?: null,
            "safety_llave_rueda" => $this->safety_llave_rueda ?: null,
            "safety_triangulo" => $this->safety_triangulo ?: null,
            "safety_botiquin" => $this->safety_botiquin ?: null,
            "safety_gancho_arrastre" => $this->safety_gancho_arrastre ?: null,
            "safety_last_inspection_date" => $this->safety_last_inspection_date ?: null,
        ];

        $assignmentService = app(AssignmentService::class);

        if ($this->vehicleId) {
            $vehicle = Vehicle::findOrFail($this->vehicleId);
            $previousDriverId = $vehicle->current_driver_id;

            if ($driverId && $driverId !== $previousDriverId) {
                $assignmentService->assign(
                    Driver::findOrFail($driverId),
                    $vehicle,
                    auth()->user()
                );
            } elseif (! $driverId && $previousDriverId) {
                $active = DriverAssignment::where('vehicle_id', $vehicle->id)
                    ->whereNull('end_date')
                    ->first();
                if ($active) {
                    $active->update(['end_date' => now()->toDateString(), 'end_reason' => 'driver_change']);
                }
                $vehicle->update(['current_driver_id' => null]);
            }

            $vehicle->update($data);
            session()->flash("success", "Vehículo actualizado correctamente.");
        } else {
            $vehicle = Vehicle::create(array_merge($data, ['current_driver_id' => null]));
            if ($driverId) {
                $assignmentService->assign(
                    Driver::findOrFail($driverId),
                    $vehicle,
                    auth()->user()
                );
            }
            session()->flash("success", "Vehículo creado correctamente.");
        }

        return redirect()->route("vehiculos.index");
    }

    public function render()
    {
        $categories = VehicleCategory::where("active", true)->orderBy("name")->get();
        $drivers = Driver::where("active", true)->orderBy("full_name")->get();

        return view("livewire.vehiculos.vehicle-form", [
            "categories" => $categories,
            "drivers" => $drivers,
        ]);
    }
};
?>

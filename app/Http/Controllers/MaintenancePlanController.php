<?php

namespace App\Http\Controllers;

use App\Models\MaintenancePlanItem;
use App\Models\MaintenancePlanVehicleSetting;
use App\Models\Vehicle;
use App\Services\AuditService;
use App\Services\MaintenancePlanService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MaintenancePlanController extends Controller
{
    public function __construct(
        protected AuditService $audit,
        protected MaintenancePlanService $plan
    ) {}

    public function index()
    {
        $items = MaintenancePlanItem::query()
            ->general()
            ->withCount(['settings as disabled_count' => fn ($query) => $query->where('disabled', true)])
            ->orderByDesc('active')
            ->orderBy('name')
            ->get();

        $fleet = Vehicle::query()
            ->where('status', '!=', 'decommissioned')
            ->orderBy('license_plate')
            ->get()
            ->map(function (Vehicle $vehicle) {
                $counts = $this->plan->forVehicle($vehicle)->countBy('status');

                return [
                    'vehicle' => $vehicle,
                    'vencido' => $counts->get('vencido', 0),
                    'proximo' => $counts->get('proximo', 0),
                    'al_dia' => $counts->get('al_dia', 0),
                    'sin_registro' => $counts->get('sin_registro', 0),
                ];
            })
            ->filter(fn (array $row) => $row['vencido'] + $row['proximo'] + $row['al_dia'] + $row['sin_registro'] > 0)
            ->sortBy([['vencido', 'desc'], ['proximo', 'desc'], ['sin_registro', 'desc']])
            ->values();

        return view('plan-mantencion.index', compact('items', 'fleet'));
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $data = $this->validatedItem($request);
        $vehicleId = $request->integer('vehicle_id') ?: null;
        if ($vehicleId) {
            Vehicle::query()->findOrFail($vehicleId);
        }

        $item = MaintenancePlanItem::create($data + [
            'vehicle_id' => $vehicleId,
            'active' => true,
            'created_by' => $request->user()->id,
        ]);

        $this->audit->log(
            'create_maintenance_plan_item',
            'MaintenancePlanItem',
            $item->id,
            'Ítem del plan de mantención creado: '.$item->name,
            null,
            $item->only(['vehicle_id', 'name', 'interval_km', 'interval_months'])
        );

        return $this->back($vehicleId, $item->name.': agregado al plan.');
    }

    public function updateItem(Request $request, MaintenancePlanItem $item): RedirectResponse
    {
        $old = $item->only(['name', 'description', 'interval_km', 'interval_months']);
        $item->update($this->validatedItem($request));

        $this->audit->log(
            'update_maintenance_plan_item',
            'MaintenancePlanItem',
            $item->id,
            'Ítem del plan de mantención modificado: '.$item->name,
            $old,
            $item->only(['name', 'description', 'interval_km', 'interval_months'])
        );

        return $this->back($item->vehicle_id, $item->name.': actualizado.');
    }

    public function toggleItem(MaintenancePlanItem $item): RedirectResponse
    {
        $item->update(['active' => ! $item->active]);

        $this->audit->log(
            $item->active ? 'activate_maintenance_plan_item' : 'deactivate_maintenance_plan_item',
            'MaintenancePlanItem',
            $item->id,
            'Ítem del plan de mantención '.($item->active ? 'activado' : 'desactivado').': '.$item->name,
            null,
            ['active' => $item->active]
        );

        return $this->back($item->vehicle_id, $item->name.': '.($item->active ? 'activado.' : 'desactivado.'));
    }

    /** Ajuste de un ítem general para un vehículo: otro intervalo o no aplica. */
    public function saveSetting(Request $request, Vehicle $vehicle, MaintenancePlanItem $item): RedirectResponse
    {
        if (! $item->isGeneral()) {
            abort(404);
        }

        $request->validate([
            'interval_km' => ['nullable', 'string', 'max:20'],
            'interval_months' => ['nullable', 'integer', 'min:1', 'max:120'],
        ]);
        $intervalKm = $this->parseKm($request->input('interval_km'), 'interval_km');
        $intervalMonths = $request->integer('interval_months') ?: null;
        $disabled = $request->boolean('disabled');

        if (! $disabled && ! $intervalKm && ! $intervalMonths) {
            MaintenancePlanVehicleSetting::query()
                ->where('vehicle_id', $vehicle->id)
                ->where('plan_item_id', $item->id)
                ->delete();
            $message = $item->name.': vuelve al intervalo general.';
        } else {
            MaintenancePlanVehicleSetting::updateOrCreate(
                ['vehicle_id' => $vehicle->id, 'plan_item_id' => $item->id],
                ['interval_km' => $intervalKm, 'interval_months' => $intervalMonths, 'disabled' => $disabled]
            );
            $message = $disabled
                ? $item->name.': no aplica a este vehículo.'
                : $item->name.': intervalo propio guardado para este vehículo.';
        }

        if ($disabled) {
            $this->plan->closeAlerts($vehicle->id, $item->id);
        }

        $this->audit->log(
            'update_maintenance_plan_setting',
            'Vehicle',
            $vehicle->id,
            'Plan de mantención de '.$vehicle->license_plate.': '.$message,
            null,
            ['plan_item_id' => $item->id, 'interval_km' => $intervalKm, 'interval_months' => $intervalMonths, 'disabled' => $disabled]
        );

        return $this->back($vehicle->id, $message);
    }

    /** Registra cuándo se hizo un ítem (por ejemplo, el último cambio de aceite antes de usar el plan). */
    public function storeRecord(Request $request, Vehicle $vehicle, MaintenancePlanItem $item): RedirectResponse
    {
        if ($item->vehicle_id !== null && (int) $item->vehicle_id !== (int) $vehicle->id) {
            abort(404);
        }

        $request->validate([
            'done_on' => ['required', 'date', 'before_or_equal:today'],
            'mileage' => ['required', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'done_on.required' => 'Indique la fecha en que se hizo.',
            'done_on.before_or_equal' => 'La fecha no puede ser futura.',
            'mileage.required' => 'Indique el kilometraje en que se hizo.',
        ]);
        $mileage = $this->parseKm($request->input('mileage'), 'mileage');
        if (! $mileage) {
            throw ValidationException::withMessages(['mileage' => 'Indique el kilometraje en que se hizo.']);
        }

        $record = $this->plan->recordDone(
            $vehicle,
            $item,
            Carbon::parse($request->input('done_on')),
            (float) $mileage,
            null,
            $request->user()->id,
            trim((string) $request->input('notes')) ?: null
        );

        $this->audit->log(
            'create_maintenance_plan_record',
            'Vehicle',
            $vehicle->id,
            'Plan de mantención de '.$vehicle->license_plate.': '.$item->name.' realizado',
            null,
            ['plan_item_id' => $item->id, 'done_on' => $record->done_on->toDateString(), 'mileage' => $mileage]
        );

        return $this->back($vehicle->id, $item->name.' registrado el '.$record->done_on->format('d/m/Y').' a los '.number_format($mileage, 0, ',', '.').' km.');
    }

    /** @return array<string, mixed> */
    private function validatedItem(Request $request): array
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'interval_km' => ['nullable', 'string', 'max:20'],
            'interval_months' => ['nullable', 'integer', 'min:1', 'max:120'],
        ], [
            'name.required' => 'Indique qué se hace (por ejemplo, Cambio de aceite).',
        ]);

        $intervalKm = $this->parseKm($request->input('interval_km'), 'interval_km');
        $intervalMonths = $request->integer('interval_months') ?: null;
        if (! $intervalKm && ! $intervalMonths) {
            throw ValidationException::withMessages([
                'interval_km' => 'Indique cada cuántos km o cada cuántos meses se hace.',
            ]);
        }

        return [
            'name' => trim($request->input('name')),
            'description' => trim((string) $request->input('description')) ?: null,
            'interval_km' => $intervalKm,
            'interval_months' => $intervalMonths,
        ];
    }

    /** Acepta 10.000, 10000 o "10.000 km". */
    private function parseKm(mixed $raw, string $field): ?int
    {
        $value = trim((string) $raw);
        if ($value === '') {
            return null;
        }
        $digits = preg_replace('/\D/', '', preg_replace('/,\d{1,2}$/', '', $value) ?? '') ?? '';
        if ($digits === '' || strlen($digits) > 9) {
            throw ValidationException::withMessages([$field => 'Ingrese los kilómetros solo con números (por ejemplo, 10.000).']);
        }

        return (int) $digits;
    }

    private function back(?int $vehicleId, string $message): RedirectResponse
    {
        if ($vehicleId) {
            return redirect()
                ->route('vehiculos.show', $vehicleId)
                ->with('success', $message)
                ->with('vehicle_tab', 'plan');
        }

        return redirect()->back()->with('success', $message);
    }
}

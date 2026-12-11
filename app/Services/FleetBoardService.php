<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Maintenance;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Support\Collection;

class FleetBoardService
{
    public const COLUMNS = [
        'recien_ingresado' => 'Recién ingresado',
        'en_reparacion' => 'En reparación',
        'pendiente_repuestos' => 'Pendiente Repuestos',
        'pendiente_decision' => 'Pendiente de decisión',
    ];

    /** Estados antiguos que se muestran en la columna equivalente. */
    private const COLUMN_OF_STATUS = [
        'recien_ingresado' => 'recien_ingresado',
        'scheduled' => 'recien_ingresado',
        'en_reparacion' => 'en_reparacion',
        'in_progress' => 'en_reparacion',
        'pending_approval' => 'en_reparacion',
        'pendiente_repuestos' => 'pendiente_repuestos',
        'pendiente_decision' => 'pendiente_decision',
    ];

    /** Columnas en que el vehículo está fuera de servicio. */
    public const OUT_OF_SERVICE_COLUMNS = ['en_reparacion', 'pendiente_repuestos', 'pendiente_decision'];

    private const HIDDEN_VEHICLE_STATUSES = ['inactive', 'decommissioned'];

    /**
     * @return Collection<int, array{
     *     id: int, plate: string, label: string, type: string, color: string, zone: string, column: ?string,
     *     maintenance: ?array{id: int, status: string, technician: ?string, days: int, priority: string, open_count: int},
     *     reasons: list<string>
     * }>
     */
    public function cards(): Collection
    {
        $vehicles = Vehicle::query()
            ->with('category')
            ->whereNotIn('status', self::HIDDEN_VEHICLE_STATUSES)
            ->orderBy('license_plate')
            ->get();
        if ($vehicles->isEmpty()) {
            return collect();
        }

        $ids = $vehicles->pluck('id');
        $maintenances = Maintenance::query()
            ->with('responsibleTechnician')
            ->whereIn('vehicle_id', $ids)
            ->whereIn('status', Maintenance::OPEN_STATUSES)
            ->orderBy('id')
            ->get()
            ->groupBy('vehicle_id');
        $alerts = Alert::query()
            ->active()
            ->whereIn('vehicle_id', $ids)
            ->whereIn('type', [...VehicleCirculationAlertService::TYPES, ...MaintenancePlanService::ALERT_TYPES])
            ->orderBy('due_date')
            ->get()
            ->groupBy('vehicle_id');

        return $vehicles->map(fn (Vehicle $vehicle) => $this->card(
            $vehicle,
            $maintenances->get($vehicle->id, collect()),
            $alerts->get($vehicle->id, collect())
        ))->values();
    }

    /**
     * @param  Collection<int, Maintenance>  $open
     * @param  Collection<int, Alert>  $alerts
     */
    public function card(Vehicle $vehicle, Collection $open, Collection $alerts): array
    {
        $red = [];
        $yellow = [];

        $current = $open->sortByDesc(fn (Maintenance $m) => array_search(
            self::COLUMN_OF_STATUS[$m->status] ?? 'recien_ingresado',
            array_keys(self::COLUMNS),
            true
        ))->first();
        $column = $current ? (self::COLUMN_OF_STATUS[$current->status] ?? 'recien_ingresado') : null;

        if ($column !== null) {
            $line = 'Mantenimiento #'.$current->id.': '.self::COLUMNS[$column];
            if (in_array($column, self::OUT_OF_SERVICE_COLUMNS, true)) {
                $red[] = $line;
            } else {
                $yellow[] = $line.' (ingreso solicitado)';
            }
        }

        foreach ($alerts as $alert) {
            if ($alert->type === 'documento_circulacion_vencido') {
                $red[] = $alert->title;
            } else {
                $yellow[] = $alert->title;
            }
        }

        $color = $red !== [] ? 'rojo' : ($yellow !== [] ? 'amarillo' : 'verde');

        return [
            'id' => $vehicle->id,
            'plate' => (string) $vehicle->license_plate,
            'label' => $this->brandModel($vehicle),
            'type' => $vehicle->category?->boardType()
                ?? VehicleCategory::guessBoardType(trim($vehicle->brand.' '.$vehicle->model)),
            'color' => $color,
            'zone' => $column !== null ? 'taller' : 'operacion',
            'column' => $column,
            'maintenance' => $current ? [
                'id' => $current->id,
                'status' => __('mantenimiento.statuses.'.$current->status, [], 'es'),
                'technician' => $current->responsibleTechnician?->displayName(),
                'days' => (int) $current->created_at?->copy()->startOfDay()->diffInDays(now()->startOfDay()),
                'priority' => $current->priorityLabel(),
                'open_count' => $open->count(),
            ] : null,
            'reasons' => [...$red, ...$yellow],
        ];
    }

    private function brandModel(Vehicle $vehicle): string
    {
        $brand = trim((string) $vehicle->brand);
        $model = trim((string) $vehicle->model);
        if ($brand !== '' && mb_strtolower($brand) === mb_strtolower($model)) {
            return $brand;
        }

        return trim($brand.' '.$model);
    }
}

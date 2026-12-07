<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\MaintenancePlanItem;
use App\Models\MaintenancePlanRecord;
use App\Models\MaintenancePlanVehicleSetting;
use App\Models\Vehicle;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class MaintenancePlanService
{
    public const ALERT_TYPES = ['mantencion_proxima', 'mantencion_vencida'];

    /** Antes de esto se avisa como próxima. */
    public const WARN_KM = 1000;

    public const WARN_DAYS = 15;

    public const STATUS_LABELS = [
        'vencido' => 'Vencido',
        'proximo' => 'Próximo',
        'al_dia' => 'Al día',
        'sin_registro' => 'Sin registro',
        'desactivado' => 'No aplica',
    ];

    public const STATUS_CLASSES = [
        'vencido' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
        'proximo' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400',
        'al_dia' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
        'sin_registro' => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
        'desactivado' => 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400',
    ];

    /**
     * Texto de cuándo toca, por km y por fecha.
     *
     * @param  array<string, mixed>  $row
     * @return list<string>
     */
    public static function nextLabels(array $row): array
    {
        $labels = [];
        if ($row['next_km'] !== null) {
            $remaining = (float) $row['remaining_km'];
            $labels[] = number_format((float) $row['next_km'], 0, ',', '.').' km'
                .($remaining > 0
                    ? ' (faltan '.number_format($remaining, 0, ',', '.').')'
                    : ' (pasado por '.number_format(abs($remaining), 0, ',', '.').')');
        }
        if ($row['next_date'] !== null) {
            $days = (int) $row['remaining_days'];
            $labels[] = $row['next_date']->format('d/m/Y')
                .($days > 0 ? ' (en '.$days.' días)' : ($days === 0 ? ' (hoy)' : ' (hace '.abs($days).' días)'));
        }

        return $labels;
    }

    /**
     * Estado de un ítem a partir de la última vez que se hizo.
     *
     * @return array{status: string, next_km: float|null, next_date: Carbon|null, remaining_km: float|null, remaining_days: int|null}
     */
    public static function evaluate(
        ?float $lastKm,
        ?CarbonInterface $lastDate,
        ?int $intervalKm,
        ?int $intervalMonths,
        float $currentKm,
        CarbonInterface $today
    ): array {
        $result = [
            'status' => 'sin_registro',
            'next_km' => null,
            'next_date' => null,
            'remaining_km' => null,
            'remaining_days' => null,
        ];
        if ($lastKm === null || $lastDate === null) {
            return $result;
        }

        $overdue = false;
        $soon = false;

        if ($intervalKm) {
            $result['next_km'] = $lastKm + $intervalKm;
            $result['remaining_km'] = $result['next_km'] - $currentKm;
            $overdue = $result['remaining_km'] <= 0;
            $soon = $result['remaining_km'] <= self::WARN_KM;
        }

        if ($intervalMonths) {
            $result['next_date'] = Carbon::parse($lastDate)->startOfDay()->addMonthsNoOverflow($intervalMonths);
            $result['remaining_days'] = (int) Carbon::parse($today)->startOfDay()->diffInDays($result['next_date'], false);
            $overdue = $overdue || $result['remaining_days'] < 0;
            $soon = $soon || $result['remaining_days'] <= self::WARN_DAYS;
        }

        $result['status'] = $overdue ? 'vencido' : ($soon ? 'proximo' : 'al_dia');

        return $result;
    }

    /**
     * Plan completo de un vehículo: ítems generales (con su ajuste) e ítems propios.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function forVehicle(Vehicle $vehicle, ?CarbonInterface $today = null, bool $includeInactive = false): Collection
    {
        $today = $today ?: Carbon::today();

        $items = MaintenancePlanItem::query()
            ->where(fn ($query) => $query->whereNull('vehicle_id')->orWhere('vehicle_id', $vehicle->id))
            ->when(! $includeInactive, fn ($query) => $query->where('active', true))
            ->orderByRaw('vehicle_id IS NOT NULL')
            ->orderBy('name')
            ->get();

        $settings = MaintenancePlanVehicleSetting::query()
            ->where('vehicle_id', $vehicle->id)
            ->get()
            ->keyBy('plan_item_id');

        $lastRecords = MaintenancePlanRecord::query()
            ->where('vehicle_id', $vehicle->id)
            ->orderBy('done_on')
            ->orderBy('id')
            ->get()
            ->keyBy('plan_item_id');

        $currentKm = (float) ($vehicle->current_mileage ?? 0);

        return $items->map(function (MaintenancePlanItem $item) use ($settings, $lastRecords, $currentKm, $today) {
            $setting = $item->isGeneral() ? $settings->get($item->id) : null;
            $intervalKm = $setting?->interval_km ?: $item->interval_km;
            $intervalMonths = $setting?->interval_months ?: $item->interval_months;
            $last = $lastRecords->get($item->id);

            $state = self::evaluate(
                $last ? (float) $last->mileage : null,
                $last?->done_on,
                $intervalKm,
                $intervalMonths,
                $currentKm,
                $today
            );

            if (! $item->active || ($setting && $setting->disabled)) {
                $state['status'] = 'desactivado';
            }

            return array_merge($state, [
                'item' => $item,
                'setting' => $setting,
                'interval_km' => $intervalKm,
                'interval_months' => $intervalMonths,
                'customized' => $setting && ($setting->interval_km || $setting->interval_months),
                'last' => $last,
            ]);
        })->values();
    }

    /** Ítems que se pueden marcar como hechos en un mantenimiento de este vehículo. */
    public function applicableItems(Vehicle $vehicle): Collection
    {
        return $this->forVehicle($vehicle)
            ->reject(fn (array $row) => $row['status'] === 'desactivado')
            ->values();
    }

    public function recordDone(
        Vehicle $vehicle,
        MaintenancePlanItem $item,
        CarbonInterface $doneOn,
        float $mileage,
        ?int $maintenanceId = null,
        ?int $userId = null,
        ?string $notes = null
    ): MaintenancePlanRecord {
        $record = MaintenancePlanRecord::create([
            'vehicle_id' => $vehicle->id,
            'plan_item_id' => $item->id,
            'done_on' => $doneOn->toDateString(),
            'mileage' => $mileage,
            'maintenance_id' => $maintenanceId,
            'recorded_by' => $userId,
            'notes' => $notes,
            'created_at' => now(),
        ]);

        $this->closeAlerts($vehicle->id, $item->id);

        return $record;
    }

    /**
     * Genera las alertas de mantención próxima y vencida, y cierra las que ya no corresponden.
     *
     * @return array{0: int, 1: list<int>} [alertas nuevas, ids de las críticas nuevas]
     */
    public function syncAlerts(?CarbonInterface $today = null): array
    {
        $today = $today ?: Carbon::today();
        $created = 0;
        $critical = [];

        $vehicles = Vehicle::query()->where('status', '!=', 'decommissioned')->get();
        foreach ($vehicles as $vehicle) {
            foreach ($this->forVehicle($vehicle, $today, true) as $row) {
                $item = $row['item'];
                $type = match ($row['status']) {
                    'vencido' => 'mantencion_vencida',
                    'proximo' => 'mantencion_proxima',
                    default => null,
                };

                if ($type === null) {
                    $this->closeAlerts($vehicle->id, $item->id);

                    continue;
                }

                $this->closeAlerts($vehicle->id, $item->id, $type);
                $key = self::alertKey($vehicle->id, $item->id);
                $exists = Alert::query()
                    ->where('vehicle_id', $vehicle->id)
                    ->where('type', $type)
                    ->where('status', '!=', 'closed')
                    ->where('metadata->key', $key)
                    ->exists();
                if ($exists) {
                    continue;
                }

                $alert = Alert::create([
                    'vehicle_id' => $vehicle->id,
                    'type' => $type,
                    'severity' => $type === 'mantencion_vencida' ? 'critica' : 'advertencia',
                    'title' => ($type === 'mantencion_vencida' ? 'Mantención vencida: ' : 'Mantención próxima: ').$item->name,
                    'message' => self::dueMessage($item->name, $row, (float) $vehicle->current_mileage),
                    'generated_at' => now(),
                    'due_date' => $row['next_date'] ?: $today,
                    'status' => 'pending',
                    'metadata' => [
                        'key' => $key,
                        'plan_item_id' => $item->id,
                        'next_km' => $row['next_km'],
                        'next_date' => $row['next_date']?->toDateString(),
                    ],
                ]);
                $created++;
                if ($alert->severity === 'critica') {
                    $critical[] = $alert->id;
                }
            }
        }

        return [$created, $critical];
    }

    public static function alertKey(int $vehicleId, int $itemId): string
    {
        return 'plan_'.$vehicleId.'_'.$itemId;
    }

    /** Cierra las alertas abiertas del ítem, salvo las del tipo indicado. */
    public function closeAlerts(int $vehicleId, int $itemId, ?string $exceptType = null): void
    {
        Alert::query()
            ->where('vehicle_id', $vehicleId)
            ->whereIn('type', self::ALERT_TYPES)
            ->when($exceptType, fn ($query) => $query->where('type', '!=', $exceptType))
            ->where('status', '!=', 'closed')
            ->where('metadata->key', self::alertKey($vehicleId, $itemId))
            ->update([
                'status' => 'closed',
                'closed_at' => now(),
            ]);
    }

    /** @param array<string, mixed> $row */
    public static function dueMessage(string $name, array $row, float $currentKm): string
    {
        $parts = [];
        if ($row['next_km'] !== null) {
            $parts[] = 'a los '.number_format((float) $row['next_km'], 0, ',', '.').' km (ahora tiene '.number_format($currentKm, 0, ',', '.').' km)';
        }
        if ($row['next_date'] !== null) {
            $parts[] = 'el '.$row['next_date']->format('d/m/Y');
        }

        $verb = $row['status'] === 'vencido' ? 'Tocaba' : 'Toca';

        return $name.'. '.$verb.' '.implode(' o ', $parts).(count($parts) > 1 ? ', lo que ocurra primero.' : '.');
    }
}

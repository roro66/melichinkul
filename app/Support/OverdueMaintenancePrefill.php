<?php

namespace App\Support;

use App\Models\Alert;
use App\Models\AuditLog;
use App\Models\Driver;
use App\Models\Maintenance;
use App\Models\MaintenancePlanItem;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Schema;

class OverdueMaintenancePrefill
{
    /**
     * Datos para un mantenimiento nuevo a partir de una alerta de mantenimiento vencido.
     *
     * @return array{
     *     vehicle_id: string,
     *     type: string,
     *     priority: string,
     *     scheduled_date: string,
     *     entry_reason: string,
     *     work_description: string,
     *     workshop_supplier: string,
     *     responsible_technician_id: string,
     *     support_technician_ids: list<int>,
     *     assigned_driver_id: string,
     *     observations: string,
     *     notice: string
     * }|null
     */
    public static function forAlert(int $alertId): ?array
    {
        $alert = Alert::query()->find($alertId);
        if ($alert && $alert->isPlanMaintenance()) {
            return self::forPlanAlert($alert);
        }
        if (! $alert || ! $alert->isOverdueMaintenance()) {
            return null;
        }

        $maintenanceId = $alert->maintenance_id ?: ($alert->metadata['maintenance_id'] ?? null);
        $maintenance = $maintenanceId ? Maintenance::query()->find($maintenanceId) : null;

        $vehicleId = $maintenance?->vehicle_id ?: $alert->vehicle_id;
        if (! $vehicleId) {
            return null;
        }

        $original = self::creationSnapshot($maintenance) ?? [];
        $due = $alert->due_date ?: $maintenance?->scheduled_date;
        $dueLabel = $due ? $due->format('d/m/Y') : null;
        $scheduledDate = $due?->toDateString() ?: now()->toDateString();
        $number = $maintenance?->id;
        $fallback = 'Mantenimiento vencido'
            .($number ? ' #'.$number : '')
            .($dueLabel ? ' del '.$dueLabel : '')
            .'.';

        $entry = self::originalText($original, 'entry_reason', $maintenance?->entry_reason);
        $description = self::originalText($original, 'work_description', $maintenance?->work_description);
        if ($description === '') {
            $description = trim((string) ($alert->message ?? '')) ?: $fallback;
        }
        if ($entry === '') {
            $entry = trim((string) ($alert->message ?? '')) ?: $fallback;
        }

        $priority = $original['priority'] ?? $maintenance?->priority;
        if (! in_array($priority, ['alta', 'media', 'baja'], true)) {
            $priority = 'alta';
        }

        $type = $original['type'] ?? $maintenance?->type;
        if (! in_array($type, ['preventive', 'corrective', 'inspection'], true)) {
            $type = 'preventive';
        }

        $driverId = array_key_exists('assigned_driver_id', $original)
            ? $original['assigned_driver_id']
            : $maintenance?->assigned_driver_id;
        $technicianId = array_key_exists('responsible_technician_id', $original)
            ? $original['responsible_technician_id']
            : $maintenance?->responsible_technician_id;
        $workshop = array_key_exists('workshop_supplier', $original)
            ? $original['workshop_supplier']
            : $maintenance?->workshop_supplier;

        $notice = $number
            ? 'Datos con los que se creó el mantenimiento #'.$number.($dueLabel ? ', programado para el '.$dueLabel : '').'.'
            : 'Datos de la alerta de mantenimiento vencido'.($dueLabel ? ', programado para el '.$dueLabel : '').'.';

        return [
            'vehicle_id' => (string) $vehicleId,
            'type' => $type,
            'priority' => $priority,
            'scheduled_date' => $scheduledDate,
            'entry_reason' => $entry,
            'work_description' => $description,
            'workshop_supplier' => trim((string) ($workshop ?? '')),
            'responsible_technician_id' => self::activeTechnicianId($technicianId),
            'support_technician_ids' => [],
            'assigned_driver_id' => self::activeDriverId($driverId),
            'observations' => '',
            'notice' => $notice,
        ];
    }

    /**
     * Preventivo a partir de una alerta del plan de mantención (próxima o vencida).
     *
     * @return array<string, mixed>|null
     */
    private static function forPlanAlert(Alert $alert): ?array
    {
        $item = MaintenancePlanItem::query()->find($alert->metadata['plan_item_id'] ?? null);
        $vehicle = $alert->vehicle_id ? Vehicle::query()->find($alert->vehicle_id) : null;
        if (! $item || ! $vehicle) {
            return null;
        }

        $description = $item->name.($item->description ? "\n".$item->description : '');
        $entry = trim((string) $alert->message) ?: 'Mantención del plan: '.$item->name.'.';

        return [
            'vehicle_id' => (string) $vehicle->id,
            'type' => 'preventive',
            'priority' => $alert->type === 'mantencion_vencida' ? 'alta' : 'media',
            'scheduled_date' => now()->toDateString(),
            'entry_reason' => $entry,
            'work_description' => $description,
            'workshop_supplier' => '',
            'responsible_technician_id' => '',
            'support_technician_ids' => [],
            'assigned_driver_id' => self::activeDriverId($vehicle->current_driver_id),
            'observations' => '',
            'notice' => 'Datos del plan de mantención: '.$item->name.'. Al cerrar el trabajo, marque el ítem como realizado.',
        ];
    }

    /**
     * Texto del alta original. Lo anotado después, al cerrar el trabajo, no generó la alerta.
     *
     * @param  array<string, mixed>|null  $original
     */
    private static function originalText(?array $original, string $key, mixed $current): string
    {
        if (is_array($original) && array_key_exists($key, $original)) {
            return trim((string) ($original[$key] ?? ''));
        }

        return trim((string) ($current ?? ''));
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function creationSnapshot(?Maintenance $maintenance): ?array
    {
        if (! $maintenance || ! Schema::hasTable('audit_logs')) {
            return null;
        }

        $log = AuditLog::query()
            ->where('model', 'Maintenance')
            ->where('model_id', $maintenance->id)
            ->where('action', 'create_maintenance')
            ->orderBy('id')
            ->first();

        $values = $log?->new_values;

        return is_array($values) ? $values : null;
    }

    private static function activeTechnicianId(mixed $id): string
    {
        if (! $id) {
            return '';
        }

        $query = User::query()->whereKey($id)->where('active', true);
        if (Schema::hasTable('model_has_roles')) {
            $query->role('technician');
        }

        return $query->exists() ? (string) $id : '';
    }

    private static function activeDriverId(mixed $id): string
    {
        if (! $id || ! Schema::hasTable('drivers')) {
            return '';
        }

        return Driver::query()->whereKey($id)->where('active', true)->exists()
            ? (string) $id
            : '';
    }
}

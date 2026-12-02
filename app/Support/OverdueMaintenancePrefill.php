<?php

namespace App\Support;

use App\Models\Alert;
use App\Models\Driver;
use App\Models\Maintenance;
use App\Models\User;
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
        if (! $alert || ! $alert->isOverdueMaintenance()) {
            return null;
        }

        $maintenanceId = $alert->maintenance_id ?: ($alert->metadata['maintenance_id'] ?? null);
        $maintenance = $maintenanceId ? Maintenance::query()->find($maintenanceId) : null;

        $vehicleId = $maintenance?->vehicle_id ?: $alert->vehicle_id;
        if (! $vehicleId) {
            return null;
        }

        $due = $maintenance?->scheduled_date ?: $alert->due_date;
        $dueLabel = $due ? $due->format('d/m/Y') : null;
        $number = $maintenance?->id;
        $fallback = 'Mantenimiento vencido'
            .($number ? ' #'.$number : '')
            .($dueLabel ? ' del '.$dueLabel : '')
            .'.';

        $entry = trim((string) ($maintenance?->entry_reason ?? ''));
        $description = trim((string) ($maintenance?->work_description ?? ''));
        if ($description === '') {
            $description = trim((string) ($alert->message ?? '')) ?: $fallback;
        }
        if ($entry === '') {
            $entry = $fallback;
        }

        $priority = $maintenance?->priority;
        if (! in_array($priority, ['alta', 'media', 'baja'], true)) {
            $priority = 'alta';
        }

        $type = $maintenance?->type;
        if (! in_array($type, ['preventive', 'corrective', 'inspection'], true)) {
            $type = 'preventive';
        }

        $driverId = $maintenance?->assigned_driver_id;
        if (! $driverId) {
            $vehicle = $maintenance?->vehicle ?: $alert->vehicle;
            $driverId = $vehicle?->current_driver_id;
        }

        $responsible = self::activeTechnicianId($maintenance?->responsible_technician_id);
        $support = [];
        if ($maintenance && Schema::hasTable('maintenance_support_technicians')) {
            $support = $maintenance->supportTechnicians()
                ->pluck('users.id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => self::activeTechnicianId($id) !== '' && (string) $id !== $responsible)
                ->values()
                ->all();
        }

        $notice = $number
            ? 'Datos del mantenimiento vencido #'.$number.'. La fecha queda en hoy.'
            : 'Datos de la alerta de mantenimiento vencido. La fecha queda en hoy.';

        return [
            'vehicle_id' => (string) $vehicleId,
            'type' => $type,
            'priority' => $priority,
            'entry_reason' => $entry,
            'work_description' => $description,
            'workshop_supplier' => (string) ($maintenance?->workshop_supplier ?? ''),
            'responsible_technician_id' => $responsible,
            'support_technician_ids' => $support,
            'assigned_driver_id' => self::activeDriverId($driverId),
            'observations' => (string) ($maintenance?->observations ?? ''),
            'notice' => $notice,
        ];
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

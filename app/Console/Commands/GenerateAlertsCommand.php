<?php

namespace App\Console\Commands;

use App\Models\Alert;
use App\Models\Certification;
use App\Models\Maintenance;
use App\Models\Stock;
use App\Models\User;
use App\Notifications\CriticalAlertsDigestNotification;
use App\Services\LicenseAlertService;
use App\Services\MaintenancePlanService;
use App\Services\VehicleCirculationAlertService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateAlertsCommand extends Command
{
    protected $signature = 'alerts:generate';

    protected $description = 'Generate alerts for expiring certifications, driver licenses, and overdue maintenances.';

    public function handle(): int
    {
        $today = Carbon::today();
        $count = 0;
        $criticalAlertIds = [];

        // Certifications expiring or expired (required + active only)
        $certifications = Certification::where('required', true)
            ->where('active', true)
            ->with('vehicle')
            ->get();

        foreach ($certifications as $cert) {
            $due = $cert->expiration_date;
            if (! $due) {
                continue;
            }
            if (isset(VehicleCirculationAlertService::DOCUMENT_TYPES[$cert->type])) {
                continue;
            }
            $daysUntil = $today->diffInDays($due, false);
            $vehicleId = $cert->vehicle_id;
            $name = $cert->name ?: $cert->type;

            $key = 'certification_' . $cert->id;
            if ($daysUntil < 0) {
                [$n, $id] = $this->createAlertOnce($vehicleId, 'certificado_vencido', 'critica',
                    "Documento vencido: {$name}",
                    "El documento {$name} venció el " . $due->format('d/m/Y') . ".",
                    $due, ['key' => $key, 'certification_id' => $cert->id], null);
                $count += $n;
                if ($id !== null) {
                    $criticalAlertIds[] = $id;
                }
            } elseif ($daysUntil <= 15) {
                [$n, $id] = $this->createAlertOnce($vehicleId, 'certificado_por_vencer', 'critica',
                    "Documento por vencer: {$name}",
                    "El documento {$name} vence el " . $due->format('d/m/Y') . " (" . $daysUntil . " días).",
                    $due, ['key' => $key, 'certification_id' => $cert->id], null);
                $count += $n;
                if ($id !== null) {
                    $criticalAlertIds[] = $id;
                }
            } elseif ($daysUntil <= 60) {
                $count += $this->createAlertOnce($vehicleId, 'certificado_por_vencer', 'advertencia',
                    "Documento por vencer: {$name}",
                    "El documento {$name} vence el " . $due->format('d/m/Y') . " (" . $daysUntil . " días).",
                    $due, ['key' => $key, 'certification_id' => $cert->id], null)[0];
            }
        }

        $count += app(LicenseAlertService::class)->generate($today);
        $count += app(VehicleCirculationAlertService::class)->generate($today);

        // Overdue maintenances (scheduled in the past, not completed)
        $overdue = Maintenance::with('vehicle')
            ->whereIn('status', Maintenance::OPEN_STATUSES)
            ->where('scheduled_date', '<', $today)
            ->get();

        foreach ($overdue as $m) {
            [$n, $id] = $this->createAlertOnce(
                $m->vehicle_id,
                'mantenimiento_vencido',
                'critica',
                'Mantenimiento vencido',
                'Mantenimiento programado para el ' . $m->scheduled_date->format('d/m/Y') . ' no realizado.',
                $m->scheduled_date,
                ['key' => 'maintenance_' . $m->id, 'maintenance_id' => $m->id],
                $m->id
            );
            $count += $n;
            if ($id !== null) {
                $criticalAlertIds[] = $id;
            }
        }

        [$n, $planCriticalIds] = app(MaintenancePlanService::class)->syncAlerts($today);
        $count += $n;
        $criticalAlertIds = array_merge($criticalAlertIds, $planCriticalIds);

        // Stock: below minimum or empty
        $stocks = Stock::with('sparePart')->get();
        foreach ($stocks as $stock) {
            $sparePart = $stock->sparePart;
            if (! $sparePart) {
                continue;
            }
            $key = 'stock_' . $stock->spare_part_id;
            $qty = $stock->quantity;
            $min = $stock->min_stock;
            $code = $sparePart->code;
            $desc = $sparePart->description;

            if ($qty <= 0) {
                [$n, $id] = $this->createStockAlertOnce(
                    $sparePart->id,
                    'stock_empty',
                    'critica',
                    'Stock agotado: ' . $code,
                    "El repuesto {$code} - {$desc} está agotado. Comprar con urgencia.",
                    ['key' => $key]
                );
                $count += $n;
                if ($id !== null) {
                    $criticalAlertIds[] = $id;
                }
            } elseif ($min !== null && $qty < $min) {
                $count += $this->createStockAlertOnce(
                    $sparePart->id,
                    'stock_below_min',
                    'advertencia',
                    'Stock bajo: ' . $code,
                    "El repuesto {$code} - {$desc} tiene {$qty} unidades (mínimo: {$min}).",
                    ['key' => $key]
                )[0];
            } else {
                $this->closeStockAlertsIfOk($sparePart->id, $key);
            }
        }

        if (! empty($criticalAlertIds)) {
            $alerts = Alert::with(['vehicle', 'sparePart'])->whereIn('id', $criticalAlertIds)->orderBy('due_date')->get();
            $recipients = User::criticalAlertDigestRecipients();
            foreach ($recipients as $user) {
                $user->notify(new CriticalAlertsDigestNotification($alerts->all()));
            }
        }

        $this->info("Generated {$count} alert(s).");

        return self::SUCCESS;
    }

    /**
     * @return array{0: int, 1: int|null} [count 0|1, created alert id or null]
     */
    private function createAlertOnce(
        int $vehicleId,
        string $type,
        string $severity,
        string $title,
        string $message,
        $dueDate,
        array $metadata,
        ?int $maintenanceId
    ): array {
        $refKey = $metadata['key'] ?? null;
        if ($refKey !== null) {
            $exists = Alert::where('vehicle_id', $vehicleId)
                ->where('type', $type)
                ->where('status', '!=', 'closed')
                ->whereRaw("metadata->>'key' = ?", [$refKey])
                ->exists();
            if ($exists) {
                return [0, null];
            }
        }

        $alert = Alert::create([
            'vehicle_id' => $vehicleId,
            'maintenance_id' => $maintenanceId,
            'type' => $type,
            'severity' => $severity,
            'title' => $title,
            'message' => $message,
            'generated_at' => now(),
            'due_date' => $dueDate,
            'status' => 'pending',
            'metadata' => $metadata,
        ]);

        return [1, $alert->id];
    }

    /**
     * @return array{0: int, 1: int|null}
     */
    private function createStockAlertOnce(int $sparePartId, string $type, string $severity, string $title, string $message, array $metadata): array
    {
        $refKey = $metadata['key'] ?? null;
        if ($refKey !== null) {
            $exists = Alert::where('spare_part_id', $sparePartId)
                ->where('type', $type)
                ->where('status', '!=', 'closed')
                ->whereRaw("metadata->>'key' = ?", [$refKey])
                ->exists();
            if ($exists) {
                return [0, null];
            }
        }

        $alert = Alert::create([
            'vehicle_id' => null,
            'spare_part_id' => $sparePartId,
            'maintenance_id' => null,
            'type' => $type,
            'severity' => $severity,
            'title' => $title,
            'message' => $message,
            'generated_at' => now(),
            'due_date' => null,
            'status' => 'pending',
            'metadata' => $metadata,
        ]);

        return [1, $alert->id];
    }

    private function closeStockAlertsIfOk(int $sparePartId, string $refKey): void
    {
        Alert::where('spare_part_id', $sparePartId)
            ->whereIn('type', ['stock_empty', 'stock_below_min'])
            ->where('status', '!=', 'closed')
            ->whereRaw("metadata->>'key' = ?", [$refKey])
            ->update([
                'status' => 'closed',
                'closed_at' => now(),
            ]);
    }
}

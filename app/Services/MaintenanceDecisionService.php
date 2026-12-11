<?php

namespace App\Services;

use App\Models\Maintenance;
use App\Models\MaintenanceWorkLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MaintenanceDecisionService
{
    public const DECISIONS = [
        'reparar' => 'Reparar',
        'baja' => 'Dar de baja',
    ];

    public function request(Maintenance $maintenance, User $user, string $reason, ?int $estimatedCost): void
    {
        if ($maintenance->isClosed() || $maintenance->isPendingDecision()) {
            throw new InvalidArgumentException('El mantenimiento no puede quedar pendiente de decisión.');
        }

        $reason = trim($reason);
        $estimatedCost = $estimatedCost !== null && $estimatedCost > 0 ? $estimatedCost : null;

        DB::transaction(function () use ($maintenance, $user, $reason, $estimatedCost) {
            $maintenance->update([
                'status' => 'pendiente_decision',
                'decision_reason' => $reason,
                'estimated_repair_cost' => $estimatedCost,
                'decision_requested_at' => now(),
                'decision_requested_by' => $user->id,
                'decision' => null,
                'decision_notes' => null,
                'decided_at' => null,
                'decided_by' => null,
            ]);

            $body = 'Pendiente de decisión: '.$reason;
            if ($estimatedCost !== null) {
                $body .= "\nCosto estimado de la reparación: $".number_format($estimatedCost, 0, ',', '.');
            }
            $this->log($maintenance, $user, $body);
        });
    }

    public function decide(Maintenance $maintenance, User $user, string $decision, ?string $repairStatus, ?string $notes): void
    {
        if (! $maintenance->isPendingDecision()) {
            throw new InvalidArgumentException('El mantenimiento no está pendiente de decisión.');
        }
        if (! array_key_exists($decision, self::DECISIONS)) {
            throw new InvalidArgumentException('Decisión no válida.');
        }
        if ($decision === 'reparar' && ! array_key_exists((string) $repairStatus, Maintenance::REPAIR_STATUSES)) {
            throw new InvalidArgumentException('Estado de reparación no válido.');
        }

        $notes = trim((string) $notes);
        $notes = $notes !== '' ? $notes : null;

        DB::transaction(function () use ($maintenance, $user, $decision, $repairStatus, $notes) {
            $data = [
                'decision' => $decision,
                'decision_notes' => $notes,
                'decided_at' => now(),
                'decided_by' => $user->id,
            ];

            if ($decision === 'reparar') {
                $data['status'] = $repairStatus;
                if ($repairStatus === 'en_reparacion' && $maintenance->start_date === null) {
                    $data['start_date'] = now()->toDateString();
                }
                $body = 'Decisión: reparar. Sigue en '.Maintenance::REPAIR_STATUSES[$repairStatus].'.';
            } else {
                $data['status'] = 'dado_de_baja';
                $data['end_date'] = now()->toDateString();
                $data['closed_at'] = now();
                $data['closed_by'] = $user->id;
                $maintenance->vehicle?->update(['status' => 'decommissioned']);
                $body = 'Decisión: dar de baja el vehículo. Se cierra el mantenimiento.';
            }

            $maintenance->update($data);

            if ($notes !== null) {
                $body .= "\n".$notes;
            }
            $this->log($maintenance, $user, $body);
        });
    }

    private function log(Maintenance $maintenance, User $user, string $body): void
    {
        MaintenanceWorkLog::create([
            'maintenance_id' => $maintenance->id,
            'user_id' => $user->id,
            'body' => $body,
            'hours' => 0,
            'hourly_rate' => 0,
            'kind' => 'decision',
            'created_at' => now(),
        ]);
    }
}

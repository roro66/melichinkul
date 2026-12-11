<?php

namespace App\Notifications;

use App\Models\Maintenance;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MaintenancePendingDecisionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Maintenance $maintenance
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database', 'broadcast'];
        if ($notifiable->email_notifications ?? true) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $requestedBy = $this->maintenance->decisionRequestedBy?->displayName() ?: '—';
        $cost = $this->maintenance->estimated_repair_cost;

        $mail = (new MailMessage)
            ->subject('Mantenimiento #'.$this->maintenance->id.' pendiente de decisión - '.config('app.name'))
            ->line('Hay que decidir si se repara o se da de baja el vehículo.')
            ->line('Vehículo: '.$this->vehicleContext())
            ->line('Motivo: '.($this->maintenance->decision_reason ?: '—'));
        if ($cost) {
            $mail->line('Costo estimado de la reparación: $'.number_format($cost, 0, ',', '.'));
        }

        return $mail
            ->line('Lo pidió: '.$requestedBy)
            ->action('Ver mantenimiento', route('mantenimientos.show', $this->maintenance->id));
    }

    public function toArray(object $notifiable): array
    {
        $context = $this->vehicleContext();

        return [
            'type' => 'maintenance_pending_decision',
            'maintenance_id' => $this->maintenance->id,
            'vehicle_context' => $context,
            'message' => 'Pendiente de decisión: '.$context.' · '.($this->maintenance->decision_reason ?: ''),
            'url' => route('mantenimientos.show', $this->maintenance->id),
        ];
    }

    private function vehicleContext(): string
    {
        $vehicle = $this->maintenance->vehicle;

        return $vehicle ? trim($vehicle->license_plate.' - '.($vehicle->brand ?? '').' '.($vehicle->model ?? '')) : '—';
    }
}

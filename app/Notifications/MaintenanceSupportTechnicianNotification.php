<?php

namespace App\Notifications;

use App\Models\Maintenance;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MaintenanceSupportTechnicianNotification extends Notification implements ShouldQueue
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
        $vehicle = $this->maintenance->vehicle;
        $context = $vehicle ? $vehicle->license_plate.' - '.($vehicle->brand ?? '').' '.($vehicle->model ?? '') : '—';
        $fecha = $this->maintenance->scheduled_date?->format('d/m/Y') ?? 'Sin fecha';
        $responsable = $this->maintenance->responsibleTechnician?->displayName() ?: 'otro mecánico';

        return (new MailMessage)
            ->subject('Puedes anotar en un mantenimiento - '.config('app.name'))
            ->line('Te agregaron a un mantenimiento que ya tiene mecánico responsable ('.$responsable.').')
            ->line('Vehículo: '.$context)
            ->line('Fecha programada: '.$fecha)
            ->line('Descripción: '.($this->maintenance->work_description ?: '—'))
            ->line('Lo que anotes queda a tu nombre.')
            ->action('Registrar el trabajo', route('mantenimientos.registrar-trabajo', $this->maintenance));
    }

    public function toArray(object $notifiable): array
    {
        $vehicle = $this->maintenance->vehicle;
        $context = $vehicle ? $vehicle->license_plate.' - '.$vehicle->brand.' '.$vehicle->model : '—';
        $fecha = $this->maintenance->scheduled_date?->format('d/m/Y') ?? 'Sin fecha';

        return [
            'type' => 'maintenance_support_technician',
            'maintenance_id' => $this->maintenance->id,
            'vehicle_context' => $context,
            'scheduled_date' => $this->maintenance->scheduled_date?->toDateString(),
            'message' => 'Puedes anotar en el mantenimiento de '.$context.' ('.$fecha.').',
            'url' => route('mantenimientos.registrar-trabajo', $this->maintenance),
        ];
    }
}

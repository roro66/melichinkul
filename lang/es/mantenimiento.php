<?php

return [
    'cierre_sin_evidencia' => 'No se puede cerrar un mantenimiento correctivo sin subir al menos una factura (PDF) o foto del repuesto instalado (JPG/PNG).',

    'types' => [
        'preventive' => 'Preventivo',
        'corrective' => 'Correctivo',
        'inspection' => 'Inspección',
    ],

    'statuses' => [
        'recien_ingresado' => 'Recién ingresado',
        'en_reparacion' => 'En reparación',
        'pendiente_repuestos' => 'Pendiente Repuestos',
        'pendiente_decision' => 'Pendiente de decisión',
        'terminado' => 'Terminado',
        'dado_de_baja' => 'Vehículo dado de baja',
        'scheduled' => 'Recién ingresado',
        'in_progress' => 'En reparación',
        'completed' => 'Terminado',
        'pending_approval' => 'En reparación',
        'cancelled' => 'Cancelado',
    ],

    'mechanic_statuses' => [
        'recien_ingresado' => 'Pendiente',
        'en_reparacion' => 'En reparación',
        'pendiente_repuestos' => 'Pendiente Repuestos',
        'pendiente_decision' => 'Pendiente de decisión',
        'terminado' => 'Terminado',
        'dado_de_baja' => 'Vehículo dado de baja',
        'scheduled' => 'Pendiente',
        'in_progress' => 'En reparación',
        'completed' => 'Terminado',
        'pending_approval' => 'En reparación',
        'cancelled' => 'Cancelado',
    ],

    'priorities' => [
        'alta' => 'Alta',
        'media' => 'Media',
        'baja' => 'Baja',
    ],
];

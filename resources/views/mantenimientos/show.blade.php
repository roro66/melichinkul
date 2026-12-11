@extends('layouts.app')

@section('title', 'Detalle de Mantenimiento')

@section('content')
<div class="space-y-6">
    @php
        $hasPurchaseItemsTable = \Illuminate\Support\Facades\Schema::hasTable('maintenance_purchase_items');
        $with = ['vehicle', 'responsibleTechnician', 'assignedDriver', 'approvedBy', 'createdBy', 'maintenanceSpareParts.sparePart', 'checklistCompletions.completedBy'];
        $hasWorkLogs = \Illuminate\Support\Facades\Schema::hasTable('maintenance_work_logs');
        if ($hasWorkLogs) {
            $with[] = 'workLogs.user';
            $with[] = 'workLogs.sparePart';
            if (\Illuminate\Support\Facades\Schema::hasTable('maintenance_work_log_files')) {
                $with[] = 'workLogs.files';
            }
            $with[] = 'latestWorkLog';
        }
        $hasSupportTechnicians = \Illuminate\Support\Facades\Schema::hasTable('maintenance_support_technicians');
        if ($hasSupportTechnicians) {
            $with[] = 'supportTechnicians';
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('maintenance_attachments')) {
            $with[] = 'attachments';
        }
        if ($hasPurchaseItemsTable) {
            $with[] = 'purchaseItems.sparePart';
        }
        $maintenance = \App\Models\Maintenance::with($with)->findOrFail($id);
        $hasInitialDiagnosis = \Illuminate\Support\Facades\Schema::hasColumn('maintenances', 'initial_diagnosis');
        $createdByName = \Illuminate\Support\Facades\Schema::hasColumn('maintenances', 'created_by')
            ? ($maintenance->createdBy?->displayName() ?: 'No registrado')
            : 'No registrado';
        $purchaseItems = $hasPurchaseItemsTable ? $maintenance->purchaseItems : collect();
        $spareParts = \App\Models\SparePart::where('active', true)->orderBy('code')->get();
        $checklistItems = $maintenance->getChecklistItemsForMaintenance();
        $completedItemIds = $maintenance->checklistCompletions->pluck('maintenance_checklist_item_id')->all();
        $completionsByItem = $maintenance->checklistCompletions->keyBy('maintenance_checklist_item_id');
    @endphp

    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Mantenimiento #{{ $maintenance->id }}</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ $maintenance->vehicle->license_plate }} - {{ __('mantenimiento.types.' . $maintenance->type, [], 'es') }}
            </p>
            <p class="mt-2 flex flex-wrap gap-2">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $maintenance->priorityColorClasses() }}">{{ $maintenance->priorityLabel() }}</span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $maintenance->statusColorClasses() }}">{{ __('mantenimiento.statuses.' . $maintenance->status, [], 'es') }}</span>
            </p>
            @if($maintenance->waitingLabel())
            <p class="mt-2">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300">{{ $maintenance->waitingLabel() }}</span>
            </p>
            @endif
        </div>
        <div class="flex flex-wrap gap-3">
            @can('maintenances.approve')
            @if($maintenance->status === 'pending_approval')
                <form action="{{ route('mantenimientos.approve', $maintenance->id) }}" method="POST" class="inline" onsubmit="return confirm('¿Aprobar este mantenimiento?');">
                    @csrf
                    <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-green-600 hover:bg-green-700 dark:bg-green-500 dark:hover:bg-green-600 transition-colors duration-150">
                        <i class="fas fa-check mr-2"></i> Aprobar
                    </button>
                </form>
            @endif
            @endcan
            @can('maintenances.edit')
            <a href="{{ route('mantenimientos.edit', $maintenance->id) }}" 
                class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 transition-colors duration-150">
                Editar
            </a>
            @endcan
            @if(auth()->user()->hasAnyRole(['administrator', 'supervisor']) && in_array($maintenance->status, ['terminado', 'completed'], true))
            <form action="{{ route('mantenimientos.reabrir', $maintenance) }}" method="POST" class="flex flex-wrap items-end gap-2">
                @csrf
                <input type="text" name="reopen_reason" required maxlength="2000" placeholder="Por qué se vuelve a abrir" class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm text-gray-900 dark:text-white">
                <button type="submit" class="px-4 py-2 border border-amber-500 text-amber-800 dark:text-amber-200 bg-amber-50 dark:bg-amber-900/30 rounded-lg text-sm font-medium">Volver a abrir</button>
            </form>
            @endif
            @can('maintenances.record_work')
            @if($maintenance->allowsTechnician(auth()->user()) && ! $maintenance->isClosed())
            <a href="{{ route('mantenimientos.registrar-trabajo', $maintenance) }}"
                class="inline-flex items-center px-4 py-2 border border-amber-500 dark:border-amber-600 text-sm font-medium rounded-md text-amber-800 dark:text-amber-200 bg-amber-50 dark:bg-amber-900/30 hover:bg-amber-100 dark:hover:bg-amber-900/50 transition-colors duration-150">
                <i class="fas fa-wrench mr-2"></i> Trabajos realizados
            </a>
            @endif
            @endcan
            <a href="{{ route('mantenimientos.index') }}" 
                class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-sm font-medium rounded-md text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 transition-colors duration-150">
                Volver
            </a>
        </div>
    </div>

    @include('mantenimientos.partials.decision')

    @if(auth()->user()->hasAnyRole(['administrator', 'supervisor']) && ! $maintenance->isClosed() && ! $maintenance->isPendingDecision())
    <details class="rounded-lg border border-purple-300 dark:border-purple-700 bg-white dark:bg-gray-800 px-4 py-3" @if($errors->has('decision_reason') || $errors->has('estimated_repair_cost')) open @endif>
        <summary class="cursor-pointer text-sm font-medium text-purple-800 dark:text-purple-300">Dejar pendiente de decisión (reparar o dar de baja)</summary>
        <form action="{{ route('mantenimientos.pedir-decision', $maintenance) }}" method="POST" class="mt-3 grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
            @csrf
            <div class="md:col-span-2">
                <label for="decision_reason" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Qué hay que decidir y por qué <span class="text-red-600">*</span></label>
                <textarea name="decision_reason" id="decision_reason" rows="2" required maxlength="2000" placeholder="Por ejemplo: hay que cambiar la caja de cambios."
                    class="mt-1 w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">{{ old('decision_reason') }}</textarea>
                @error('decision_reason')
                <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="estimated_repair_cost" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Costo estimado (opcional)</label>
                <input type="text" inputmode="numeric" name="estimated_repair_cost" id="estimated_repair_cost" value="{{ old('estimated_repair_cost') }}" autocomplete="off"
                    class="mt-1 w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                @error('estimated_repair_cost')
                <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <div class="md:col-span-3">
                <button type="submit" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white text-sm font-medium rounded-lg">Dejar pendiente de decisión</button>
            </div>
        </form>
    </details>
    @endif

    <!-- Información General -->
    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">Información General</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Vehículo:</span>
                <p class="text-sm text-gray-900 dark:text-white">{{ $maintenance->vehicle->license_plate }} - {{ $maintenance->vehicle->brand }} {{ $maintenance->vehicle->model }}</p>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Tipo:</span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                    {{ $maintenance->type === 'preventive' ? 'bg-blue-100 dark:bg-blue-900/30 text-blue-800 dark:text-blue-300' : 
                       ($maintenance->type === 'corrective' ? 'bg-orange-100 dark:bg-orange-900/30 text-orange-800 dark:text-orange-300' : 
                       'bg-purple-100 dark:bg-purple-900/30 text-purple-800 dark:text-purple-300') }}">
                    {{ __('mantenimiento.types.' . $maintenance->type, [], 'es') }}
                </span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Estado:</span>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $maintenance->statusColorClasses() }}">
                    {{ __('mantenimiento.statuses.' . $maintenance->status, [], 'es') }}
                </span>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Fecha Programada:</span>
                <p class="text-sm text-gray-900 dark:text-white">{{ $maintenance->scheduled_date?->format('d/m/Y') ?? 'Sin fecha' }}</p>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Fecha de Inicio:</span>
                <p class="text-sm text-gray-900 dark:text-white">{{ $maintenance->start_date?->format('d/m/Y') ?? 'Sin fecha' }}</p>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Fecha de Fin:</span>
                <p class="text-sm text-gray-900 dark:text-white">{{ $maintenance->end_date?->format('d/m/Y') ?? 'Sin fecha' }}</p>
            </div>
        </div>
    </div>

    <!-- Descripción y Trabajos -->
    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">Pedido</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Motivo</span>
                <p class="text-sm text-gray-900 dark:text-white whitespace-pre-wrap">{{ $maintenance->entry_reason ?: '—' }}</p>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Descripción</span>
                <p class="text-sm text-gray-900 dark:text-white whitespace-pre-wrap">{{ $maintenance->work_description }}</p>
            </div>
        </div>
        @if($hasInitialDiagnosis && $maintenance->initial_diagnosis)
            <div class="mt-4">
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Diagnóstico inicial</span>
                <p class="text-sm text-gray-900 dark:text-white whitespace-pre-wrap">{{ $maintenance->initial_diagnosis }}</p>
            </div>
        @endif
        @if($maintenance->relationLoaded('attachments') && $maintenance->attachments->isNotEmpty())
            <div class="mt-4">
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Fotos y videos del problema</span>
                <div class="mt-2">@include('mantenimientos.partials.problem-media', ['attachments' => $maintenance->attachments])</div>
            </div>
        @endif
        
        @if($maintenance->work_performed)
            <div class="mt-4">
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Trabajos Realizados:</span>
                <p class="text-sm text-gray-900 dark:text-white whitespace-pre-wrap">{{ $maintenance->work_performed }}</p>
            </div>
        @endif
    </div>

    @if($hasWorkLogs)
    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-1">Tareas</h2>
        <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">Cada tarea muestra quién la escribió, con fecha y hora. No se edita ni se borra.</p>
        @include('mantenimientos.partials.work-log', ['logs' => $maintenance->workLogs, 'showLabor' => auth()->user()->hasAnyRole(['administrator', 'supervisor'])])
    </div>
    @endif

    <!-- Costos -->
    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">Horas y costos</h2>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Horas utilizadas:</span>
                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $maintenance->hours_worked ?? '0' }}</p>
            </div>
            @if(auth()->user()->hasAnyRole(['administrator', 'supervisor']))
            <div>
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Repuestos y trabajos externos:</span>
                <p class="text-sm font-medium text-gray-900 dark:text-white">${{ number_format($maintenance->parts_cost, 0, ',', '.') }}</p>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Mano de obra calculada:</span>
                <p class="text-sm font-medium text-gray-900 dark:text-white">${{ number_format($maintenance->labor_cost, 0, ',', '.') }}</p>
                @if(\App\Models\WorkshopSetting::hourlyRate() <= 0)
                <p class="text-xs text-amber-600 dark:text-amber-400">Falta el valor de la hora hombre. Las tareas nuevas no calculan mano de obra hasta que se ingrese.</p>
                @endif
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Total:</span>
                <p class="text-lg font-bold text-gray-900 dark:text-white">${{ number_format($maintenance->total_cost, 0, ',', '.') }}</p>
            </div>
            @endif
        </div>
    </div>

    <!-- Repuestos utilizados -->
    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">Repuestos utilizados</h2>
        @if($purchaseItems->isEmpty() && $maintenance->maintenanceSpareParts->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">No hay repuestos registrados. Al completar el mantenimiento se descontará el stock.</p>
        @else
            <div class="overflow-x-auto mb-4">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-600">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-700 dark:text-gray-300 uppercase">Repuesto</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-700 dark:text-gray-300 uppercase">Proveedor</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-700 dark:text-gray-300 uppercase">Documento</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-700 dark:text-gray-300 uppercase">Cantidad</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-700 dark:text-gray-300 uppercase">P. unit.</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-700 dark:text-gray-300 uppercase">Subtotal</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-700 dark:text-gray-300 uppercase">Comprobante</th>
                            @can('maintenances.edit')
                            @if(! $maintenance->isClosed())
                                <th class="px-4 py-2 w-20"></th>
                            @endif
                            @endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-600">
                        @foreach($purchaseItems as $item)
                            <tr>
                                <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">
                                    @if($item->sparePart)
                                        <a href="{{ route('repuestos.show', $item->sparePart->id) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">{{ $item->sparePart->code }}</a> - {{ $item->product_name }}
                                    @else
                                        {{ $item->product_name }}
                                    @endif
                                </td>
                                <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ $item->supplier_name }}</td>
                                <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">{{ $item->document_number }}</td>
                                <td class="px-4 py-2 text-sm text-gray-900 dark:text-white text-right">{{ $item->quantity }}</td>
                                <td class="px-4 py-2 text-sm text-gray-900 dark:text-white text-right">${{ number_format((int) $item->unit_price, 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-sm text-gray-900 dark:text-white text-right">${{ number_format((int) $item->line_total, 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-sm">
                                    @if($item->document_image_path)
                                        <a href="{{ Storage::url($item->document_image_path) }}" target="_blank" class="text-indigo-600 dark:text-indigo-400 hover:underline">Ver</a>
                                    @else
                                        <span class="text-gray-500 dark:text-gray-400">—</span>
                                    @endif
                                </td>
                                @can('maintenances.edit')
                                @if(! $maintenance->isClosed())
                                    <td class="px-4 py-2"></td>
                                @endif
                                @endcan
                            </tr>
                        @endforeach
                        @if($purchaseItems->isEmpty())
                            @foreach($maintenance->maintenanceSpareParts as $pivot)
                                <tr>
                                    <td class="px-4 py-2 text-sm text-gray-900 dark:text-white">
                                        <a href="{{ route('repuestos.show', $pivot->sparePart->id) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">{{ $pivot->sparePart->code }}</a> - {{ $pivot->sparePart->description }}
                                    </td>
                                    <td class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400">—</td>
                                    <td class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400">—</td>
                                    <td class="px-4 py-2 text-sm text-gray-900 dark:text-white text-right">{{ $pivot->quantity }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400 text-right">—</td>
                                    <td class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400 text-right">—</td>
                                    <td class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400">—</td>
                                    @can('maintenances.edit')
                                    @if(! $maintenance->isClosed())
                                        <td class="px-4 py-2">
                                            <form action="{{ route('mantenimientos.repuestos.remove', [$maintenance->id, $pivot->id]) }}" method="POST" class="inline" onsubmit="return confirm('¿Quitar este repuesto del mantenimiento?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 dark:text-red-400 hover:text-red-800 dark:hover:text-red-300 text-sm" title="Quitar"><i class="fas fa-times"></i></button>
                                            </form>
                                        </td>
                                    @endif
                                    @endcan
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
        @endif
        @can('maintenances.edit')
        @if(! $maintenance->isClosed())
            <form action="{{ route('mantenimientos.repuestos.add', $maintenance->id) }}" method="POST" class="flex flex-wrap items-end gap-3">
                @csrf
                <div class="min-w-[200px]">
                    <label for="spare_part_id" class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Repuesto</label>
                    <select id="spare_part_id" name="spare_part_id" required class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                        <option value="">Seleccione repuesto</option>
                        @foreach($spareParts as $sp)
                            <option value="{{ $sp->id }}">{{ $sp->code }} - {{ $sp->description }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-24">
                    <label for="quantity" class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Cantidad</label>
                    <input type="number" id="quantity" name="quantity" value="1" min="1" required class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                </div>
                <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 text-white text-sm rounded-lg">Agregar</button>
            </form>
        @endif
        @endcan
    </div>

    <!-- Checklist -->
    @if($checklistItems->isNotEmpty())
    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">Checklist</h2>
        <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">Ítems que aplican a este tipo de mantenimiento ({{ __('mantenimiento.types.' . $maintenance->type, [], 'es') }}). Marca los completados antes de cerrar el mantenimiento.</p>
        <ul class="space-y-2">
            @foreach($checklistItems as $item)
            <li class="flex items-center justify-between py-2 border-b border-gray-200 dark:border-gray-700 last:border-0">
                <div class="flex items-center gap-3">
                    @php $isCompleted = in_array($item->id, $completedItemIds); $completion = $completionsByItem->get($item->id); @endphp
                    @if(! $maintenance->isClosed() && auth()->user()->can('maintenances.edit'))
                        <form action="{{ route('mantenimientos.checklist.toggle', [$maintenance->id, $item->id]) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-2 p-2 rounded-lg {{ $isCompleted ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400' }}" title="{{ $isCompleted ? 'Desmarcar' : 'Marcar completado' }}">
                                <i class="fas {{ $isCompleted ? 'fa-check-circle' : 'fa-circle' }}"></i>
                                <span class="text-sm">{{ $item->name }}</span>
                                @if($item->is_required)<span class="text-amber-600 dark:text-amber-400 text-xs" title="Obligatorio">*</span>@endif
                            </button>
                        </form>
                    @else
                        <span class="inline-flex items-center gap-2">
                            <i class="fas {{ $isCompleted ? 'fa-check-circle text-green-600 dark:text-green-400' : 'fa-circle text-gray-400 dark:text-gray-500' }}"></i>
                            <span class="text-sm text-gray-900 dark:text-white">{{ $item->name }}</span>
                            @if($item->is_required)<span class="text-amber-600 dark:text-amber-400 text-xs">*</span>@endif
                        </span>
                    @endif
                    @if($item->description)
                        <span class="text-xs text-gray-500 dark:text-gray-400 truncate max-w-xs" title="{{ $item->description }}">{{ $item->description }}</span>
                    @endif
                </div>
                @if($isCompleted && $completion)
                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ $completion->completed_at->format('d/m/Y H:i') }} @if($completion->completedBy) · {{ $completion->completedBy->name }}@endif</span>
                @endif
            </li>
            @endforeach
        </ul>
        @if(!$maintenance->hasRequiredChecklistCompleted() && ($maintenance->status === 'in_progress' || $maintenance->status === 'scheduled'))
            <p class="mt-3 text-sm text-amber-600 dark:text-amber-400"><i class="fas fa-exclamation-triangle mr-1"></i> Faltan ítems obligatorios (*) por marcar antes de completar el mantenimiento.</p>
        @endif
    </div>
    @endif

    <!-- Información Adicional -->
    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">Información Adicional</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Creado por:</span>
                <p class="text-sm text-gray-900 dark:text-white">{{ $createdByName }}</p>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Técnico Responsable:</span>
                <p class="text-sm text-gray-900 dark:text-white">{{ $maintenance->responsibleTechnician->name ?? 'Sin asignar' }}</p>
            </div>
            @if($hasSupportTechnicians)
            <div class="md:col-span-2">
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">También pueden anotar:</span>
                @if($maintenance->supportTechnicians->isEmpty())
                    <p class="text-sm text-gray-900 dark:text-white">Nadie más.</p>
                @else
                    <ul class="mt-1 text-sm text-gray-900 dark:text-white">
                        @foreach($maintenance->supportTechnicians as $support)
                        <li>{{ $support->displayName() }}</li>
                        @endforeach
                    </ul>
                @endif
                @can('maintenances.edit')
                @if(! $maintenance->isClosed())
                <form action="{{ route('mantenimientos.mecanicos-apoyo', $maintenance) }}" method="POST" class="mt-3 space-y-2">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach(\App\Models\User::role('technician')->where('active', true)->orderBy('name')->get() as $technician)
                            @if((int) $technician->id === (int) $maintenance->responsible_technician_id)
                                @continue
                            @endif
                            <label class="flex items-center gap-2 text-sm text-gray-800 dark:text-gray-200">
                                <input type="checkbox" name="support_technician_ids[]" value="{{ $technician->id }}" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600" @checked($maintenance->supportTechnicians->contains('id', $technician->id))>
                                <span>{{ $technician->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    <button type="submit" class="inline-flex items-center px-3 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg">Guardar mecánicos</button>
                </form>
                @endif
                @endcan
            </div>
            @endif
            <div>
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Conductor Asignado:</span>
                <p class="text-sm text-gray-900 dark:text-white">{{ $maintenance->assignedDriver->full_name ?? 'Sin asignar' }}</p>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Taller/Proveedor:</span>
                <p class="text-sm text-gray-900 dark:text-white">{{ $maintenance->workshop_supplier ?? 'N/A' }}</p>
            </div>
            @if($maintenance->approved_by_id && $maintenance->approved_at)
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Aprobado por:</span>
                    <p class="text-sm text-gray-900 dark:text-white">{{ $maintenance->approvedBy->name ?? 'N/A' }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $maintenance->approved_at->format('d/m/Y H:i') }}</p>
                </div>
            @endif
            <div>
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Kilometraje:</span>
                <p class="text-sm text-gray-900 dark:text-white">{{ $maintenance->mileage_at_maintenance ? number_format($maintenance->mileage_at_maintenance, 0, ',', '.') . ' km' : 'N/A' }}</p>
            </div>
            <div>
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Horómetro:</span>
                <p class="text-sm text-gray-900 dark:text-white">{{ $maintenance->hours_at_maintenance ? number_format($maintenance->hours_at_maintenance, 0, ',', '.') . ' hrs' : 'N/A' }}</p>
            </div>
            @if($maintenance->observations)
                <div class="md:col-span-2">
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Observaciones:</span>
                    <p class="text-sm text-gray-900 dark:text-white whitespace-pre-wrap">{{ $maintenance->observations }}</p>
                </div>
            @endif
        </div>
    </div>

    @if($maintenance->evidence_invoice_path || $maintenance->evidence_photo_path)
    <!-- Evidencia -->
    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-4">Evidencia</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @if($maintenance->evidence_invoice_path)
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Factura / Documento:</span>
                    <p class="mt-1">
                        <a href="{{ Storage::url($maintenance->evidence_invoice_path) }}" target="_blank" class="text-indigo-600 dark:text-indigo-400 hover:underline inline-flex items-center">
                            <i class="fas fa-external-link-alt mr-2"></i> Ver archivo
                        </a>
                    </p>
                </div>
            @endif
            @if($maintenance->evidence_photo_path)
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Foto del trabajo:</span>
                    <p class="mt-1">
                        <a href="{{ Storage::url($maintenance->evidence_photo_path) }}" target="_blank" class="text-indigo-600 dark:text-indigo-400 hover:underline inline-flex items-center">
                            <i class="fas fa-external-link-alt mr-2"></i> Ver archivo
                        </a>
                    </p>
                </div>
            @endif
        </div>
    </div>
    @endif
</div>
@endsection

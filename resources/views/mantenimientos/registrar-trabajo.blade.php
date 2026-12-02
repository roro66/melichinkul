@extends('layouts.app')

@section('title', 'Trabajos realizados · Mantenimiento #' . $maintenance->id)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Registrar trabajos realizados</h1>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            Mantenimiento #{{ $maintenance->id }} · {{ $maintenance->vehicle->license_plate ?? '' }} — {{ $maintenance->vehicle->brand ?? '' }} {{ $maintenance->vehicle->model ?? '' }}
        </p>
        <p class="mt-2 text-xs text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg px-3 py-2">
            Estás anotando como <strong>{{ auth()->user()->displayName() }}</strong>. Cada línea queda a ese nombre. Si este computador lo usa otro mecánico, tiene que entrar con su usuario.
        </p>
    </div>

    @if(session('success'))
    <div class="rounded-lg bg-green-50 dark:bg-green-900/20 p-4 text-green-800 dark:text-green-200 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
    <div class="rounded-lg bg-red-50 dark:bg-red-900/20 p-4 text-red-800 dark:text-red-200 text-sm">{{ session('error') }}</div>
    @endif

    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-6 space-y-6">
        <div class="rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/40 p-4 space-y-3">
            <h2 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Pedido, solo lectura</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400">Estos datos los definió quien creó el mantenimiento. Desde aquí no se modifican.</p>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Creado por</dt>
                    <dd class="text-gray-900 dark:text-white">{{ $maintenance->createdBy?->displayName() ?: 'No registrado' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Vehículo</dt>
                    <dd class="text-gray-900 dark:text-white">{{ $maintenance->vehicle->license_plate ?? '—' }} — {{ $maintenance->vehicle->brand ?? '' }} {{ $maintenance->vehicle->model ?? '' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Tipo</dt>
                    <dd class="text-gray-900 dark:text-white">{{ __('mantenimiento.types.' . $maintenance->type, [], 'es') }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Prioridad</dt>
                    <dd class="text-gray-900 dark:text-white">{{ $maintenance->priorityLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Estado</dt>
                    <dd class="text-gray-900 dark:text-white">{{ __('mantenimiento.statuses.' . $maintenance->status, [], 'es') }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Fecha programada</dt>
                    <dd class="text-gray-900 dark:text-white">{{ $maintenance->scheduled_date?->format('d/m/Y') ?? 'Sin fecha' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">Técnico asignado</dt>
                    <dd class="text-gray-900 dark:text-white">{{ $maintenance->responsibleTechnician?->displayName() ?: 'Sin asignar' }}</dd>
                </div>
                @if($maintenance->relationLoaded('supportTechnicians') && $maintenance->supportTechnicians->isNotEmpty())
                <div class="sm:col-span-2">
                    <dt class="text-gray-500 dark:text-gray-400">También pueden anotar</dt>
                    <dd class="text-gray-900 dark:text-white">{{ $maintenance->supportTechnicians->map->displayName()->join(', ') }}</dd>
                </div>
                @endif
            </dl>
            @if($maintenance->entry_reason)
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Motivo de ingreso</p>
                <p class="text-sm text-gray-900 dark:text-white whitespace-pre-wrap">{{ $maintenance->entry_reason }}</p>
            </div>
            @endif
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Descripción del problema</p>
                <p class="text-sm text-gray-900 dark:text-white whitespace-pre-wrap">{{ $maintenance->work_description }}</p>
            </div>
            @if($maintenance->relationLoaded('attachments') && $maintenance->attachments->isNotEmpty())
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">Fotos y videos del problema</p>
                @include('mantenimientos.partials.problem-media', ['attachments' => $maintenance->attachments])
            </div>
            @endif
        </div>

        @if(! $maintenance->isClosed())
        <form action="{{ route('mantenimientos.estado', $maintenance) }}" method="POST" class="flex flex-wrap items-end gap-3">
            @csrf
            <div>
                <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Estado del mantenimiento</label>
                <select name="status" id="status" class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                    <option value="recien_ingresado" @selected($maintenance->status === 'recien_ingresado')>Recién ingresado</option>
                    <option value="en_reparacion" @selected($maintenance->status === 'en_reparacion')>En reparación</option>
                    <option value="terminado">Terminado</option>
                </select>
            </div>
            <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg">Guardar estado</button>
        </form>
        @else
        <p class="text-sm text-green-700 dark:text-green-300">Este mantenimiento está terminado. Solo un supervisor puede volver a abrirlo.</p>
        @endif

        <div>
            <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Tareas</h3>
            <p class="text-xs text-amber-700 dark:text-amber-300 mb-3">Cada tarea queda con fecha, hora y el nombre de quien la escribió. No se edita ni se borra.</p>
            @include('mantenimientos.partials.work-log', ['logs' => $maintenance->workLogs, 'showLabor' => auth()->user()->hasAnyRole(['administrator', 'supervisor'])])
            @if(! $maintenance->isClosed())
            <form action="{{ route('mantenimientos.registrar-trabajo.lineas', $maintenance) }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-3 border border-gray-200 dark:border-gray-600 rounded-lg p-4">
                @csrf
                <div>
                    <label for="log_body" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Tarea</label>
                    <textarea id="log_body" name="body" rows="3" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white @error('body') border-red-500 @enderror" placeholder="Por ejemplo: retiré la bomba y la envié a rectificar.">{{ old('body') }}</textarea>
                    @error('body')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="hours" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Horas utilizadas</label>
                    <input type="number" name="hours" id="hours" value="{{ old('hours', '0') }}" min="0" max="999" step="0.5" class="w-32 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                    @error('hours')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="external_part" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Pieza enviada fuera del taller</label>
                        <input type="text" name="external_part" id="external_part" value="{{ old('external_part') }}" maxlength="255" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white" placeholder="Solo si salió a reparar">
                    </div>
                    <div>
                        <label for="external_cost" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Costo de esa reparación ($)</label>
                        <input type="number" name="external_cost" id="external_cost" value="{{ old('external_cost') }}" min="0" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                    </div>
                </div>
                <div>
                    <label for="external_document" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Boleta o factura</label>
                    <input type="file" name="external_document" id="external_document" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-sm text-gray-600 dark:text-gray-400">
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Obligatoria si indicas pieza o costo. Máx. 10 MB.</p>
                    @error('external_document')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" class="inline-flex items-center px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-sm font-medium rounded-lg">
                    <i class="fas fa-plus mr-2"></i> Agregar tarea
                </button>
            </form>
            @endif
        </div>

        <!-- Repuestos utilizados -->
        <div>
            <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Repuestos utilizados</h3>
            @if($maintenance->maintenanceSpareParts->isEmpty())
                <p class="text-sm text-gray-500 dark:text-gray-400">Aún no se han agregado repuestos.</p>
            @else
                <ul class="border border-gray-200 dark:border-gray-600 rounded-lg divide-y divide-gray-200 dark:divide-gray-600">
                    @foreach($maintenance->maintenanceSpareParts as $pivot)
                    <li class="flex items-center justify-between px-4 py-2 text-sm">
                        <span class="text-gray-900 dark:text-white">{{ optional($pivot->sparePart)->code ?? '—' }} — {{ optional($pivot->sparePart)->description ?? '—' }} × {{ $pivot->quantity }}</span>
                        <form action="{{ route('mantenimientos.registrar-trabajo.repuestos.remove', [$maintenance, $pivot->id]) }}" method="POST" class="inline" onsubmit="return confirm('¿Quitar este repuesto?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-red-600 dark:text-red-400 hover:underline text-xs">Quitar</button>
                        </form>
                    </li>
                    @endforeach
                </ul>
            @endif
            @if($spareParts->isNotEmpty())
            <form action="{{ route('mantenimientos.registrar-trabajo.repuestos.add', $maintenance) }}" method="POST" class="mt-3 flex flex-wrap items-end gap-3">
                @csrf
                <div class="min-w-[200px]">
                    <label for="spare_part_id" class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Agregar repuesto</label>
                    <select name="spare_part_id" id="spare_part_id" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-sm">
                        <option value="">Seleccionar</option>
                        @foreach($spareParts as $sp)
                        <option value="{{ $sp->id }}">{{ $sp->code }} — {{ $sp->description }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-24">
                    <label for="quantity" class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Cantidad</label>
                    <input type="number" name="quantity" id="quantity" value="1" min="1" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 text-sm">
                </div>
                <button type="submit" class="px-3 py-2 bg-gray-200 dark:bg-gray-600 hover:bg-gray-300 dark:hover:bg-gray-500 rounded-lg text-sm font-medium text-gray-800 dark:text-gray-200">
                    <i class="fas fa-plus mr-1"></i> Agregar
                </button>
            </form>
            @else
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">No hay repuestos activos en el sistema para agregar. Contacte al administrador.</p>
            @endif
        </div>
    </div>
</div>
@endsection

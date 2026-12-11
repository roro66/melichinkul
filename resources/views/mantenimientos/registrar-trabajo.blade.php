@extends('layouts.app')

@section('title', 'Trabajos realizados · Mantenimiento #' . $maintenance->id)

@php
    $purchasedParts = $maintenance->relationLoaded('purchaseItems') ? $maintenance->purchaseItems : collect();
    $externalLogs = $maintenance->workLogs->filter(fn ($log) => $log->isExternal());
    $canManageRecords = auth()->user()->hasAnyRole(['administrator', 'supervisor']);
    $editingExternal = (int) session('editing_external');
    $field = 'w-full px-2 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white';
@endphp

@section('content')
<div class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Registrar trabajos</h1>
            <p class="mt-0.5 text-2xl font-bold text-indigo-600 dark:text-indigo-300">
                Mantenimiento #{{ $maintenance->id }}
            </p>
            <p class="text-xs text-gray-600 dark:text-gray-400">
                {{ $maintenance->vehicle->license_plate ?? '' }} {{ $maintenance->vehicle->brand ?? '' }} {{ $maintenance->vehicle->model ?? '' }}
                · Anotas como <strong>{{ auth()->user()->displayName() }}</strong>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if($maintenance->isPendingDecision())
            <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-lg font-medium {{ $maintenance->statusColorClasses() }}">Pendiente de decisión</span>
            @elseif(! $maintenance->isClosed())
            @php
                $statusChoice = old('status', $maintenance->status);
                $checkedPlanItems = array_map('intval', old('plan_item_ids', []));
            @endphp
            <form action="{{ route('mantenimientos.estado', $maintenance) }}" method="POST" class="flex flex-col items-end gap-2" x-data="{ status: @js($statusChoice) }">
                @csrf
                <div class="flex items-center gap-3">
                    <label for="status" class="text-lg font-medium text-gray-600 dark:text-gray-300">Estado</label>
                    <select name="status" id="status" x-model="status" class="w-auto px-3 py-2.5 text-xl border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                        <option value="recien_ingresado" @selected($statusChoice === 'recien_ingresado')>Pendiente</option>
                        <option value="en_reparacion" @selected($statusChoice === 'en_reparacion')>En reparación</option>
                        <option value="pendiente_repuestos" @selected($statusChoice === 'pendiente_repuestos')>Pendiente Repuestos</option>
                        <option value="pendiente_decision" @selected($statusChoice === 'pendiente_decision')>Pendiente de decisión</option>
                        <option value="terminado" @selected($statusChoice === 'terminado')>Terminado</option>
                    </select>
                    <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xl font-medium rounded-lg">Guardar</button>
                </div>
                <div x-show="status === 'terminado'" @style(['display: none' => $statusChoice !== 'terminado']) class="w-full max-w-md rounded-lg border border-amber-400 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/20 p-3 space-y-3">
                    <div>
                        <label for="closing_mileage" class="block text-lg font-medium text-gray-800 dark:text-gray-200">Kilometraje del vehículo <span class="text-red-600">*</span></label>
                        <input type="text" inputmode="numeric" name="closing_mileage" id="closing_mileage" value="{{ old('closing_mileage') }}" autocomplete="off"
                            :required="status === 'terminado'" :disabled="status !== 'terminado'"
                            class="mt-1 w-40 px-3 py-2.5 text-xl border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                            @if($lastKnownMileage > 0)
                                Último registrado: {{ number_format($lastKnownMileage, 0, ',', '.') }} km.
                            @else
                                Este vehículo no tiene kilometraje registrado.
                            @endif
                        </p>
                        @error('closing_mileage')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                    @if($planRows->isNotEmpty())
                    <fieldset>
                        <legend class="text-base font-medium text-gray-800 dark:text-gray-200">¿Se hizo algo del plan de mantención?</legend>
                        <div class="mt-1 space-y-1">
                            @foreach($planRows as $row)
                            <label class="flex items-start gap-2 text-sm text-gray-800 dark:text-gray-200">
                                <input type="checkbox" name="plan_item_ids[]" value="{{ $row['item']->id }}" @checked(in_array($row['item']->id, $checkedPlanItems, true)) :disabled="status !== 'terminado'" class="mt-0.5 rounded border-gray-300 dark:border-gray-600">
                                <span>
                                    <span class="font-medium">{{ $row['item']->name }}</span>
                                    <span class="text-gray-500 dark:text-gray-400">· {{ \App\Models\MaintenancePlanItem::intervalLabel($row['interval_km'], $row['interval_months']) }}</span>
                                    @if(in_array($row['status'], ['vencido', 'proximo'], true))
                                    <span class="{{ $row['status'] === 'vencido' ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400' }}">· {{ \App\Services\MaintenancePlanService::STATUS_LABELS[$row['status']] }}</span>
                                    @endif
                                </span>
                            </label>
                            @endforeach
                        </div>
                    </fieldset>
                    @endif
                </div>
                <div x-show="status === 'pendiente_decision'" @style(['display: none' => $statusChoice !== 'pendiente_decision']) class="w-full max-w-md rounded-lg border border-purple-400 dark:border-purple-500 bg-purple-50 dark:bg-purple-900/20 p-3 space-y-3">
                    <p class="text-sm text-purple-900 dark:text-purple-200">Se avisará a administración y supervisión para que decidan si se repara o se da de baja el vehículo.</p>
                    <div>
                        <label for="decision_reason" class="block text-lg font-medium text-gray-800 dark:text-gray-200">Qué hay que decidir y por qué <span class="text-red-600">*</span></label>
                        <textarea name="decision_reason" id="decision_reason" rows="3" maxlength="2000"
                            :required="status === 'pendiente_decision'" :disabled="status !== 'pendiente_decision'"
                            placeholder="Por ejemplo: hay que cambiar la caja de cambios."
                            class="mt-1 w-full px-3 py-2 text-base border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">{{ old('decision_reason') }}</textarea>
                        @error('decision_reason')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="estimated_repair_cost" class="block text-base font-medium text-gray-800 dark:text-gray-200">Costo estimado de la reparación (opcional)</label>
                        <input type="text" inputmode="numeric" name="estimated_repair_cost" id="estimated_repair_cost" value="{{ old('estimated_repair_cost') }}" autocomplete="off"
                            :disabled="status !== 'pendiente_decision'"
                            class="mt-1 w-40 px-3 py-2 text-base border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                        @error('estimated_repair_cost')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </form>
            @else
            @if($maintenance->status === 'dado_de_baja')
            <p class="text-xs text-red-700 dark:text-red-300">Cerrado: el vehículo se dio de baja.</p>
            @else
            <p class="text-xs text-green-700 dark:text-green-300">Terminado. Solo un supervisor puede volver a abrirlo.</p>
            @endif
            @endif
            @include('mantenimientos.partials.cerrar-registro')
        </div>
    </div>

    @if(session('success'))
    <div class="rounded-lg bg-green-50 dark:bg-green-900/20 px-3 py-2 text-green-800 dark:text-green-200 text-sm">{{ session('success') }}</div>
    @endif
    @if(session('error'))
    <div class="rounded-lg bg-red-50 dark:bg-red-900/20 px-3 py-2 text-red-800 dark:text-red-200 text-sm">{{ session('error') }}</div>
    @endif
    @if($errors->any())
    <div class="rounded-lg bg-red-50 dark:bg-red-900/20 px-3 py-2 text-red-800 dark:text-red-200 text-sm">
        <p class="font-medium">No se guardó. Revisa esto:</p>
        <ul class="mt-1 list-disc pl-5">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    @include('mantenimientos.partials.decision')

    <section class="rounded-lg border-2 border-sky-400 dark:border-sky-500 bg-sky-50 dark:bg-sky-950/30 px-3 py-2">
        <h2 class="text-xs font-semibold uppercase tracking-wide text-sky-800 dark:text-sky-200">Pedido, solo lectura</h2>
        <p class="mt-1 text-xs text-sky-950 dark:text-sky-100">
            <span class="font-medium">{{ $maintenance->createdBy?->displayName() ?: 'No registrado' }}</span>
            · {{ __('mantenimiento.types.' . $maintenance->type, [], 'es') }}
            · {{ $maintenance->priorityLabel() }}
            · {{ __('mantenimiento.mechanic_statuses.' . $maintenance->status, [], 'es') }}
            · {{ $maintenance->scheduled_date?->format('d/m/Y') ?? 'Sin fecha' }}
            · {{ $maintenance->responsibleTechnician?->displayName() ?: 'Sin técnico' }}
            @if($maintenance->relationLoaded('supportTechnicians') && $maintenance->supportTechnicians->isNotEmpty())
                · También: {{ $maintenance->supportTechnicians->map->displayName()->join(', ') }}
            @endif
        </p>
        <div class="mt-2 grid grid-cols-1 md:grid-cols-2 gap-2">
            <div class="rounded-lg border-2 border-sky-400 bg-white px-3 py-2 dark:border-sky-500 dark:bg-gray-900">
                <p class="text-sm font-bold uppercase tracking-wide text-sky-800 dark:text-sky-200">Motivo</p>
                <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white whitespace-pre-wrap">{{ $maintenance->entry_reason ?: '—' }}</p>
            </div>
            <div class="rounded-lg border-2 border-sky-400 bg-white px-3 py-2 dark:border-sky-500 dark:bg-gray-900">
                <p class="text-sm font-bold uppercase tracking-wide text-sky-800 dark:text-sky-200">Descripción</p>
                <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white whitespace-pre-wrap">{{ $maintenance->work_description }}</p>
            </div>
        </div>
        @if($maintenance->relationLoaded('attachments') && $maintenance->attachments->isNotEmpty())
        <div class="mt-2">
            @include('mantenimientos.partials.problem-media', ['attachments' => $maintenance->attachments])
        </div>
        @endif
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-3 items-start">
        <div class="grid grid-cols-1 gap-3">
        @if(\Illuminate\Support\Facades\Schema::hasColumn('maintenances', 'initial_diagnosis'))
        <section class="rounded-lg border-2 border-indigo-500 bg-indigo-50 p-3 space-y-2 dark:border-indigo-500 dark:bg-indigo-900/20">
            <div>
                <h3 class="text-sm font-semibold text-indigo-900 dark:text-indigo-200">Diagnóstico inicial</h3>
                <p class="text-xs text-indigo-900 dark:text-indigo-200">Lo que se encuentra al revisar el vehículo, antes de anotar las tareas.</p>
            </div>
            @if(! $maintenance->isClosed())
            <form action="{{ route('mantenimientos.registrar-trabajo.diagnostico', $maintenance) }}" method="POST" class="space-y-2">
                @csrf
                <label for="initial_diagnosis" class="block text-sm font-medium text-indigo-900 dark:text-indigo-200">Diagnóstico inicial</label>
                <textarea id="initial_diagnosis" name="initial_diagnosis" rows="4" class="{{ $field }} @error('initial_diagnosis') border-red-500 @enderror" placeholder="Por ejemplo: la bomba pierde aceite por el sello.">{{ old('initial_diagnosis', $maintenance->initial_diagnosis) }}</textarea>
                @error('initial_diagnosis')
                    <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
                <button type="submit" class="inline-flex items-center px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg">Guardar diagnóstico</button>
            </form>
            @else
            <p class="text-sm text-indigo-900 dark:text-indigo-200 whitespace-pre-wrap">{{ $maintenance->initial_diagnosis ?: 'Sin diagnóstico inicial.' }}</p>
            @endif
        </section>
        @endif
        <section class="rounded-lg border-2 border-amber-400 dark:border-amber-500 bg-amber-50/70 dark:bg-amber-950/20 p-3 space-y-2">
            <div>
                <h3 class="text-sm font-semibold text-amber-900 dark:text-amber-100">Tareas</h3>
                <p class="text-xs text-amber-800 dark:text-amber-200">Quedan con fecha, hora y el nombre de quien escribe. No se editan ni se borran.</p>
            </div>
            <div class="max-h-36 overflow-y-auto rounded-md bg-white/70 dark:bg-gray-900/40">
                @include('mantenimientos.partials.work-log', ['logs' => $maintenance->workLogs->reject(fn ($log) => $log->isExternal()), 'showLabor' => auth()->user()->hasAnyRole(['administrator', 'supervisor'])])
            </div>
            @if(! $maintenance->isClosed())
            <form action="{{ route('mantenimientos.registrar-trabajo.lineas', $maintenance) }}" method="POST" class="space-y-2">
                @csrf
                <div>
                    <label for="log_body" class="block text-xs font-medium text-amber-900 dark:text-amber-100 mb-0.5">Tarea</label>
                    <textarea id="log_body" name="body" rows="2" required class="{{ $field }} @error('body') border-red-500 @enderror" placeholder="Por ejemplo: retiré la bomba y la envié a rectificar.">{{ old('body') }}</textarea>
                    @error('body')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex flex-wrap items-end gap-2" data-task-hours>
                    <div class="w-32">
                        <label for="started_at" class="block text-xs font-medium text-amber-900 dark:text-amber-100 mb-0.5">Hora inicial</label>
                        <input type="text" name="started_at" id="started_at" value="{{ old('started_at') }}" required data-time-24 inputmode="numeric" maxlength="5" placeholder="08:30" autocomplete="off" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" title="Hora en formato 24 horas, por ejemplo 08:30 o 14:45" class="{{ $field }} @error('started_at') border-red-500 @enderror">
                    </div>
                    <div class="w-32">
                        <label for="ended_at" class="block text-xs font-medium text-amber-900 dark:text-amber-100 mb-0.5">Hora final</label>
                        <input type="text" name="ended_at" id="ended_at" value="{{ old('ended_at') }}" required data-time-24 inputmode="numeric" maxlength="5" placeholder="17:00" autocomplete="off" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" title="Hora en formato 24 horas, por ejemplo 08:30 o 14:45" class="{{ $field }} @error('ended_at') border-red-500 @enderror">
                    </div>
                    <div class="w-28">
                        <label for="task_hours" class="block text-xs font-medium text-amber-900 dark:text-amber-100 mb-0.5">Horas</label>
                        <input type="text" id="task_hours" readonly tabindex="-1" value="—" class="w-full px-2 py-1.5 text-sm font-semibold border border-gray-300 dark:border-gray-600 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-900 dark:text-white cursor-not-allowed">
                    </div>
                    <button type="submit" class="inline-flex items-center px-3 py-1.5 bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium rounded-lg">
                        <i class="fas fa-plus mr-2"></i> Agregar tarea
                    </button>
                </div>
                @error('started_at')
                    <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
                @error('ended_at')
                    <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </form>
            @endif
        </section>
        </div>

        <div class="grid grid-cols-1 gap-3">
            <section class="rounded-lg border-2 border-orange-400 dark:border-orange-500 bg-orange-50/70 dark:bg-orange-950/20 p-3 space-y-2">
                <div>
                    <h3 class="text-sm font-semibold text-orange-900 dark:text-orange-100">Mano de obra externa</h3>
                    <p class="text-xs text-orange-800 dark:text-orange-200">Rectificado, especialista de la marca u otro trabajo fuera del taller. Cada línea queda fija. El administrador o el supervisor puede corregirla.</p>
                </div>
                @if($externalLogs->isEmpty())
                    <p class="text-xs text-orange-800 dark:text-orange-200">Aún no hay trabajos externos.</p>
                @else
                    <ul class="max-h-40 overflow-y-auto rounded-md border border-orange-200 dark:border-orange-800 divide-y divide-orange-200 dark:divide-orange-800 bg-white/70 dark:bg-gray-900/40">
                        @foreach($externalLogs as $log)
                        <li class="px-2 py-2 text-xs space-y-1">
                            <div class="flex items-start justify-between gap-2">
                                <div class="text-gray-900 dark:text-white">
                                    <span class="font-medium">{{ $log->external_part }}</span>
                                    · ${{ number_format((int) $log->external_cost, 0, ',', '.') }}
                                    <span class="text-gray-500 dark:text-gray-400">· {{ $log->authorName() }} · {{ $log->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
                                </div>
                                @if($canManageRecords)
                                <form action="{{ route('mantenimientos.registrar-trabajo.externos.destroy', [$maintenance, $log]) }}" method="POST" class="shrink-0" onsubmit="return confirm('¿Eliminar esta línea de mano de obra externa?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 dark:text-red-400 hover:underline">Eliminar</button>
                                </form>
                                @endif
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @if($log->external_document_path)
                                    <a href="{{ Storage::url($log->external_document_path) }}" target="_blank" class="text-orange-800 dark:text-orange-200 hover:underline">Imagen</a>
                                @endif
                                @foreach($log->relationLoaded('files') ? $log->files : [] as $image)
                                    <span class="inline-flex items-center gap-1">
                                        <a href="{{ Storage::url($image->path) }}" target="_blank" class="text-orange-800 dark:text-orange-200 hover:underline">{{ $image->original_name ?: 'Imagen' }}</a>
                                        @if($canManageRecords)
                                        <button type="button" class="inline-flex items-center px-3 py-1.5 text-sm font-semibold rounded-md bg-red-600 text-white shadow" data-swal-delete="¿Borrar esta imagen?" data-swal-text="La imagen se elimina de esta línea." data-swal-action="{{ route('mantenimientos.registrar-trabajo.externos.archivos.destroy', [$maintenance, $log, $image]) }}">
                                            <i class="fas fa-trash-alt mr-2"></i> Borrar
                                        </button>
                                        @endif
                                    </span>
                                @endforeach
                            </div>
                            @if($canManageRecords)
                            <details @if($editingExternal === (int) $log->id) open @endif>
                                <summary class="cursor-pointer text-orange-800 dark:text-orange-200">Editar</summary>
                                <form action="{{ route('mantenimientos.registrar-trabajo.externos.update', [$maintenance, $log]) }}" method="POST" enctype="multipart/form-data" class="mt-1 space-y-2">
                                    @csrf
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        <div>
                                            <label class="block text-xs font-medium text-orange-900 dark:text-orange-100 mb-0.5" for="part_{{ $log->id }}">Pieza o trabajo</label>
                                            <input type="text" name="part" id="part_{{ $log->id }}" maxlength="255" required value="{{ $editingExternal === (int) $log->id ? old('part', $log->external_part) : $log->external_part }}" class="{{ $field }}">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-orange-900 dark:text-orange-100 mb-0.5" for="cost_{{ $log->id }}">Costo ($)</label>
                                            <input type="text" inputmode="numeric" name="cost" id="cost_{{ $log->id }}" value="{{ $editingExternal === (int) $log->id ? old('cost', $log->external_cost) : $log->external_cost }}" class="{{ $field }}" placeholder="12.990">
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <label for="images_{{ $log->id }}" class="relative inline-flex items-center overflow-hidden px-3 py-1.5 bg-orange-900 text-white text-sm font-medium rounded-lg cursor-pointer">
                                            <input type="file" name="images[]" id="images_{{ $log->id }}" accept="image/jpeg,image/png,image/webp" multiple class="absolute inset-0 h-full w-full cursor-pointer opacity-0" data-file-name="images_name_{{ $log->id }}">
                                            <i class="fas fa-paperclip mr-2"></i> Agregar imágenes
                                        </label>
                                        <span id="images_name_{{ $log->id }}" class="text-xs text-orange-800 dark:text-orange-200">Ningún archivo</span>
                                        <button type="submit" class="ml-auto px-3 py-1.5 bg-orange-900 text-white text-sm font-medium rounded-lg">Guardar</button>
                                    </div>
                                </form>
                            </details>
                            @endif
                        </li>
                        @endforeach
                    </ul>
                @endif
                @if(! $maintenance->isClosed())
                <form action="{{ route('mantenimientos.registrar-trabajo.externos.store', $maintenance) }}" method="POST" enctype="multipart/form-data" class="space-y-2">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <div>
                            <label for="job" class="block text-xs font-medium text-orange-900 dark:text-orange-100 mb-0.5">Pieza o trabajo</label>
                            <input type="text" name="job" id="job" value="{{ old('job') }}" maxlength="255" required class="{{ $field }} @error('job') border-red-500 @enderror" placeholder="Rectificar discos de freno">
                            @error('job')
                                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="job_cost" class="block text-xs font-medium text-orange-900 dark:text-orange-100 mb-0.5">Costo ($)</label>
                            <input type="text" inputmode="numeric" name="job_cost" id="job_cost" value="{{ old('job_cost') }}" class="{{ $field }} @error('job_cost') border-red-500 @enderror" placeholder="12.990">
                            @error('job_cost')
                                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <label for="job_images" class="relative inline-flex items-center overflow-hidden px-3 py-1.5 bg-orange-900 text-white text-sm font-medium rounded-lg cursor-pointer">
                            <input type="file" name="job_images[]" id="job_images" accept="image/jpeg,image/png,image/webp" multiple class="absolute inset-0 h-full w-full cursor-pointer opacity-0" data-file-name="job_images_name">
                            <i class="fas fa-paperclip mr-2"></i> Imágenes
                        </label>
                        <span id="job_images_name" class="text-xs text-orange-900 dark:text-orange-100">Ningún archivo</span>
                        <span class="text-xs text-orange-800 dark:text-orange-200">Puedes elegir varias. JPG, PNG o WEBP. Máx. 10 MB cada una.</span>
                        @error('job_images')
                            <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                        @error('job_images.*')
                            <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                        <button type="submit" class="ml-auto inline-flex items-center px-3 py-1.5 bg-orange-900 text-white text-sm font-medium rounded-lg">
                            <i class="fas fa-plus mr-2"></i> Agregar línea
                        </button>
                    </div>
                </form>
                @endif
            </section>

            <section class="rounded-lg border-2 border-emerald-500 dark:border-emerald-400 bg-emerald-50/70 dark:bg-emerald-950/20 p-3 space-y-2">
                <div>
                    <h3 class="text-sm font-semibold text-emerald-900 dark:text-emerald-100">Repuestos de bodega</h3>
                    <p class="text-xs text-emerald-800 dark:text-emerald-200">Descuentan stock al cerrar el mantenimiento.</p>
                </div>
                @if($maintenance->maintenanceSpareParts->isEmpty())
                    <p class="text-xs text-emerald-800 dark:text-emerald-200">Aún no hay repuestos de bodega.</p>
                @else
                    <ul class="max-h-24 overflow-y-auto rounded-md border border-emerald-200 dark:border-emerald-800 divide-y divide-emerald-200 dark:divide-emerald-800 bg-white/70 dark:bg-gray-900/40">
                        @foreach($maintenance->maintenanceSpareParts as $pivot)
                        <li class="flex items-center justify-between gap-2 px-2 py-1 text-xs">
                            <span class="text-gray-900 dark:text-white">{{ optional($pivot->sparePart)->code ?? '—' }} — {{ optional($pivot->sparePart)->description ?? '—' }} × {{ $pivot->quantity }}</span>
                            @if(! $maintenance->isClosed())
                            <form action="{{ route('mantenimientos.registrar-trabajo.repuestos.remove', [$maintenance, $pivot->id]) }}" method="POST" onsubmit="return confirm('¿Quitar este repuesto de bodega?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 dark:text-red-400 hover:underline">Quitar</button>
                            </form>
                            @endif
                        </li>
                        @endforeach
                    </ul>
                @endif
                @if(! $maintenance->isClosed())
                <form action="{{ route('mantenimientos.registrar-trabajo.repuestos.add', $maintenance) }}" method="POST" class="flex flex-wrap items-end gap-2">
                    @csrf
                    @if($spareParts->isNotEmpty())
                    <div class="min-w-[180px] flex-1">
                        <label for="spare_part_id" class="block text-xs font-medium text-emerald-900 dark:text-emerald-100 mb-0.5">Repuesto</label>
                        <select name="spare_part_id" id="spare_part_id" required class="{{ $field }}">
                            <option value="">Seleccionar</option>
                            @foreach($spareParts as $sp)
                            <option value="{{ $sp->id }}">{{ $sp->code }} — {{ $sp->description }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-20">
                        <label for="quantity" class="block text-xs font-medium text-emerald-900 dark:text-emerald-100 mb-0.5">Cant.</label>
                        <input type="number" name="quantity" id="quantity" value="1" min="1" class="{{ $field }}">
                    </div>
                    <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg">
                        <i class="fas fa-plus mr-1"></i> Agregar
                    </button>
                    @else
                    <p class="text-xs text-emerald-800 dark:text-emerald-200">No hay repuestos activos en bodega.</p>
                    @endif
                </form>
                @endif
            </section>

            <section class="rounded-lg border-2 border-violet-500 dark:border-violet-400 bg-violet-50/70 dark:bg-violet-950/20 p-3 space-y-2">
                <div>
                    <h3 class="text-sm font-semibold text-violet-900 dark:text-violet-100">Comprado para esta reparación</h3>
                    <p class="text-xs text-violet-800 dark:text-violet-200">Proveedor, documento y comprobante.</p>
                </div>
                @if($purchasedParts->isEmpty())
                    <p class="text-xs text-violet-800 dark:text-violet-200">Aún no hay compras.</p>
                @else
                    <ul class="max-h-24 overflow-y-auto rounded-md border border-violet-200 dark:border-violet-800 divide-y divide-violet-200 dark:divide-violet-800 bg-white/70 dark:bg-gray-900/40">
                        @foreach($purchasedParts as $item)
                        <li class="flex items-center justify-between gap-2 px-2 py-1 text-xs">
                            <span class="text-gray-900 dark:text-white">
                                {{ $item->product_name }} × {{ $item->quantity }}
                                · ${{ number_format((int) $item->line_total, 0, ',', '.') }}
                                · {{ $item->supplier_name }} · doc. {{ $item->document_number }}
                                @if($item->document_image_path)
                                    · <a href="{{ Storage::url($item->document_image_path) }}" target="_blank" class="text-violet-700 dark:text-violet-300 hover:underline">Comprobante</a>
                                @endif
                            </span>
                            @if(! $maintenance->isClosed())
                            <form action="{{ route('mantenimientos.registrar-trabajo.compras.remove', [$maintenance, $item]) }}" method="POST" class="shrink-0" onsubmit="return confirm('¿Quitar este repuesto comprado?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 dark:text-red-400 hover:underline">Quitar</button>
                            </form>
                            @endif
                        </li>
                        @endforeach
                    </ul>
                @endif
                @if(! $maintenance->isClosed())
                <form action="{{ route('mantenimientos.registrar-trabajo.compras.add', $maintenance) }}" method="POST" enctype="multipart/form-data" class="space-y-2">
                    @csrf
                    <div class="grid grid-cols-2 lg:grid-cols-3 gap-2">
                        @if($spareParts->isNotEmpty())
                        <div class="col-span-2 lg:col-span-1">
                            <label for="purchase_spare_part_id" class="block text-xs font-medium text-violet-900 dark:text-violet-100 mb-0.5">De bodega, si corresponde</label>
                            <select name="spare_part_id" id="purchase_spare_part_id" class="{{ $field }}">
                                <option value="">No está en bodega</option>
                                @foreach($spareParts as $sp)
                                <option value="{{ $sp->id }}" @selected((string) old('spare_part_id') === (string) $sp->id)>{{ $sp->code }} — {{ $sp->description }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        <div>
                            <label for="product_name" class="block text-xs font-medium text-violet-900 dark:text-violet-100 mb-0.5">Nombre</label>
                            <input type="text" name="product_name" id="product_name" value="{{ old('product_name') }}" maxlength="255" class="{{ $field }}">
                            @error('product_name')
                                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="supplier_name" class="block text-xs font-medium text-violet-900 dark:text-violet-100 mb-0.5">Proveedor</label>
                            <input type="text" name="supplier_name" id="supplier_name" value="{{ old('supplier_name') }}" required maxlength="255" class="{{ $field }}">
                            @error('supplier_name')
                                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="document_number" class="block text-xs font-medium text-violet-900 dark:text-violet-100 mb-0.5">N° documento</label>
                            <input type="text" name="document_number" id="document_number" value="{{ old('document_number') }}" required maxlength="255" class="{{ $field }}">
                            @error('document_number')
                                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="unit_price" class="block text-xs font-medium text-violet-900 dark:text-violet-100 mb-0.5">Precio ($)</label>
                            <input type="number" name="unit_price" id="unit_price" value="{{ old('unit_price') }}" required min="0" class="{{ $field }}">
                            @error('unit_price')
                                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="purchase_quantity" class="block text-xs font-medium text-violet-900 dark:text-violet-100 mb-0.5">Cantidad</label>
                            <input type="number" name="quantity" id="purchase_quantity" value="{{ old('quantity', 1) }}" required min="1" class="{{ $field }}">
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <label for="document_image" class="relative inline-flex items-center overflow-hidden px-3 py-1.5 bg-violet-600 hover:bg-violet-700 text-white text-sm font-medium rounded-lg cursor-pointer">
                            <input type="file" name="document_image" id="document_image" accept=".pdf,.jpg,.jpeg,.png,.webp" class="absolute inset-0 h-full w-full cursor-pointer opacity-0" data-file-name="document_image_name">
                            <i class="fas fa-paperclip mr-2"></i> Seleccionar comprobante
                        </label>
                        <span id="document_image_name" class="text-xs text-violet-900 dark:text-violet-100">Ningún archivo</span>
                        <span class="text-xs text-violet-800 dark:text-violet-200">PDF, JPG, PNG o WEBP. Máx. 10 MB.</span>
                        @error('document_image')
                            <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                        <button type="submit" class="ml-auto inline-flex items-center px-3 py-1.5 bg-violet-700 hover:bg-violet-800 text-white text-sm font-medium rounded-lg">
                            <i class="fas fa-plus mr-2"></i> Agregar compra
                        </button>
                    </div>
                </form>
                @endif
            </section>
        </div>
    </div>
</div>
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-file-name]').forEach(function (input) {
            input.addEventListener('change', function () {
                var target = document.getElementById(input.getAttribute('data-file-name'));
                if (!target) {
                    return;
                }
                var names = input.files ? Array.prototype.map.call(input.files, function (file) { return file.name; }) : [];
                target.textContent = names.length ? names.join(', ') : 'Ningún archivo';
            });
        });
        document.querySelectorAll('[data-task-hours]').forEach(function (row) {
            var start = row.querySelector('[name="started_at"]');
            var end = row.querySelector('[name="ended_at"]');
            var output = row.querySelector('#task_hours');
            var minutes = function (value) {
                var parts = /^([01]\d|2[0-3]):([0-5]\d)$/.exec(value || '');
                return parts ? parseInt(parts[1], 10) * 60 + parseInt(parts[2], 10) : null;
            };
            [start, end].forEach(function (input) {
                input.addEventListener('input', function () {
                    var digits = input.value.replace(/\D/g, '');
                    if (/^[3-9]/.test(digits) || /^2[4-9]/.test(digits)) {
                        digits = '0' + digits;
                    }
                    digits = digits.slice(0, 4);
                    input.value = digits.length > 2 ? digits.slice(0, 2) + ':' + digits.slice(2) : digits;
                });
                input.addEventListener('blur', function () {
                    var digits = input.value.replace(/\D/g, '');
                    if (digits.length === 1 || digits.length === 2) {
                        digits = digits.padStart(2, '0') + '00';
                    } else if (digits.length === 3) {
                        digits = '0' + digits;
                    }
                    if (digits.length === 4) {
                        input.value = digits.slice(0, 2) + ':' + digits.slice(2);
                    }
                    update();
                });
            });
            var update = function () {
                var from = minutes(start.value);
                var to = minutes(end.value);
                end.setCustomValidity('');
                if (from === null || to === null) {
                    output.value = '—';
                    return;
                }
                if (to <= from) {
                    output.value = '—';
                    end.setCustomValidity('La hora final debe ser posterior a la hora inicial.');
                    return;
                }
                var hours = Math.round((to - from) / 60 * 100) / 100;
                output.value = hours.toLocaleString('es-CL', { maximumFractionDigits: 2 }) + ' h';
            };
            start.addEventListener('input', update);
            end.addEventListener('input', update);
            update();
        });
        @if($errors->any())
        if (typeof swalError === 'function') {
            swalError(@json($errors->first()));
        }
        @endif
    });
</script>
@endpush
@endsection

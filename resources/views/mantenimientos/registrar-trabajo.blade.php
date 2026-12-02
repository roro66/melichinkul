@extends('layouts.app')

@section('title', 'Trabajos realizados · Mantenimiento #' . $maintenance->id)

@php
    $purchasedParts = $maintenance->relationLoaded('purchaseItems') ? $maintenance->purchaseItems : collect();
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
            @if(! $maintenance->isClosed())
            <form action="{{ route('mantenimientos.estado', $maintenance) }}" method="POST" class="flex items-center gap-2">
                @csrf
                <label for="status" class="text-xs font-medium text-gray-600 dark:text-gray-300">Estado</label>
                <select name="status" id="status" class="{{ $field }} w-auto">
                    <option value="recien_ingresado" @selected($maintenance->status === 'recien_ingresado')>Recién ingresado</option>
                    <option value="en_reparacion" @selected($maintenance->status === 'en_reparacion')>En reparación</option>
                    <option value="terminado">Terminado</option>
                </select>
                <button type="submit" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg">Guardar</button>
            </form>
            @else
            <p class="text-xs text-green-700 dark:text-green-300">Terminado. Solo un supervisor puede volver a abrirlo.</p>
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

    <section class="rounded-lg border-2 border-sky-400 dark:border-sky-500 bg-sky-50 dark:bg-sky-950/30 px-3 py-2">
        <h2 class="text-xs font-semibold uppercase tracking-wide text-sky-800 dark:text-sky-200">Pedido, solo lectura</h2>
        <p class="mt-1 text-xs text-sky-950 dark:text-sky-100">
            <span class="font-medium">{{ $maintenance->createdBy?->displayName() ?: 'No registrado' }}</span>
            · {{ __('mantenimiento.types.' . $maintenance->type, [], 'es') }}
            · {{ $maintenance->priorityLabel() }}
            · {{ __('mantenimiento.statuses.' . $maintenance->status, [], 'es') }}
            · {{ $maintenance->scheduled_date?->format('d/m/Y') ?? 'Sin fecha' }}
            · {{ $maintenance->responsibleTechnician?->displayName() ?: 'Sin técnico' }}
            @if($maintenance->relationLoaded('supportTechnicians') && $maintenance->supportTechnicians->isNotEmpty())
                · También: {{ $maintenance->supportTechnicians->map->displayName()->join(', ') }}
            @endif
        </p>
        @if($maintenance->entry_reason)
        <p class="mt-1 text-xs text-sky-950 dark:text-sky-100"><span class="font-medium">Motivo:</span> {{ $maintenance->entry_reason }}</p>
        @endif
        <p class="mt-1 text-sm text-sky-950 dark:text-sky-50 line-clamp-2">{{ $maintenance->work_description }}</p>
        @if($maintenance->relationLoaded('attachments') && $maintenance->attachments->isNotEmpty())
        <div class="mt-2">
            @include('mantenimientos.partials.problem-media', ['attachments' => $maintenance->attachments])
        </div>
        @endif
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-3 items-start">
        <section class="rounded-lg border-2 border-amber-400 dark:border-amber-500 bg-amber-50/70 dark:bg-amber-950/20 p-3 space-y-2">
            <div>
                <h3 class="text-sm font-semibold text-amber-900 dark:text-amber-100">Tareas</h3>
                <p class="text-xs text-amber-800 dark:text-amber-200">Quedan con fecha, hora y el nombre de quien escribe. No se editan ni se borran.</p>
            </div>
            <div class="max-h-36 overflow-y-auto rounded-md bg-white/70 dark:bg-gray-900/40">
                @include('mantenimientos.partials.work-log', ['logs' => $maintenance->workLogs, 'showLabor' => auth()->user()->hasAnyRole(['administrator', 'supervisor'])])
            </div>
            @if(! $maintenance->isClosed())
            <form action="{{ route('mantenimientos.registrar-trabajo.lineas', $maintenance) }}" method="POST" enctype="multipart/form-data" class="space-y-2">
                @csrf
                <div>
                    <label for="log_body" class="block text-xs font-medium text-amber-900 dark:text-amber-100 mb-0.5">Tarea</label>
                    <textarea id="log_body" name="body" rows="2" required class="{{ $field }} @error('body') border-red-500 @enderror" placeholder="Por ejemplo: retiré la bomba y la envié a rectificar.">{{ old('body') }}</textarea>
                    @error('body')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <div>
                        <label for="hours" class="block text-xs font-medium text-amber-900 dark:text-amber-100 mb-0.5">Horas</label>
                        <input type="number" name="hours" id="hours" value="{{ old('hours', '0') }}" min="0" max="999" step="0.5" class="{{ $field }}">
                        @error('hours')
                            <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="external_part" class="block text-xs font-medium text-amber-900 dark:text-amber-100 mb-0.5">Pieza fuera del taller</label>
                        <input type="text" name="external_part" id="external_part" value="{{ old('external_part') }}" maxlength="255" class="{{ $field }}" placeholder="Solo si salió">
                    </div>
                    <div>
                        <label for="external_cost" class="block text-xs font-medium text-amber-900 dark:text-amber-100 mb-0.5">Costo ($)</label>
                        <input type="text" inputmode="numeric" name="external_cost" id="external_cost" value="{{ old('external_cost') }}" class="{{ $field }} @error('external_cost') border-red-500 @enderror" placeholder="12.990">
                        @error('external_cost')
                            <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <label for="external_document" class="relative inline-flex items-center overflow-hidden px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-sm font-medium rounded-lg cursor-pointer">
                        <input type="file" name="external_document" id="external_document" accept=".pdf,.jpg,.jpeg,.png,.webp" class="absolute inset-0 h-full w-full cursor-pointer opacity-0" data-file-name="external_document_name">
                        <i class="fas fa-paperclip mr-2"></i> Seleccionar boleta o factura
                    </label>
                    <span id="external_document_name" class="text-xs text-amber-900 dark:text-amber-100">Ningún archivo</span>
                    <span class="text-xs text-amber-800 dark:text-amber-200">Obligatoria si hay pieza o costo. Máx. 10 MB.</span>
                    @error('external_document')
                        <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="ml-auto inline-flex items-center px-3 py-1.5 bg-amber-700 hover:bg-amber-800 text-white text-sm font-medium rounded-lg">
                        <i class="fas fa-plus mr-2"></i> Agregar tarea
                    </button>
                </div>
            </form>
            @endif
        </section>

        <div class="grid grid-cols-1 gap-3">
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
                target.textContent = input.files && input.files[0] ? input.files[0].name : 'Ningún archivo';
            });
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

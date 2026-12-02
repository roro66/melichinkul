<div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-6">
    <form wire:submit="save" class="space-y-6">
        @if($prefillNotice)
        <div class="p-4 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 text-sm text-gray-800 dark:text-gray-200">
            {{ $prefillNotice }}
        </div>
        @endif
        @if(!$maintenance && $templates->isNotEmpty())
        <div class="p-4 rounded-lg bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800">
            <label for="template_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Usar plantilla</label>
            <select id="template_id" wire:model.live="template_id"
                class="w-full max-w-md px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500">
                <option value="">Ninguna</option>
                @foreach($templates as $t)
                <option value="{{ $t->id }}">{{ $t->name }}@if($t->type) ({{ __('mantenimiento.types.' . $t->type, [], 'es') }})@endif</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Al guardar, se copiarán el tipo, descripción y repuestos de la plantilla al mantenimiento.</p>
        </div>
        @endif
        <div class="max-w-md">
            <label for="created_by_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                Creado por
            </label>
            <input type="text" id="created_by_name" value="{{ $createdByName }}" readonly
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white">
            @unless($maintenanceId)
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Se registra automáticamente con el usuario que crea el mantenimiento.</p>
            @endunless
        </div>

        <!-- Información Básica -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <label for="vehiculo_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Vehículo <span class="text-red-500">*</span>
                </label>
                <select id="vehicle_id" wire:model="vehicle_id" 
                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 @error("vehicle_id") border-red-500 dark:border-red-600 @enderror">
                    <option value="">Seleccionar vehículo</option>
                    @foreach($vehicles as $vehicle)
                        <option value="{{$vehicle->id}}">{{$vehicle->license_plate}} - {{$vehicle->brand}} {{$vehicle->model}}</option>
                    @endforeach
                </select>
                @error("vehicle_id")
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="tipo" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Tipo <span class="text-red-500">*</span>
                </label>
                <select id="type" wire:model="type" 
                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="preventive">Preventivo</option>
                    <option value="corrective">Correctivo</option>
                    <option value="inspection">Inspección</option>
                </select>
            </div>

            <div>
                <label for="prioridad" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Prioridad <span class="text-red-500">*</span>
                </label>
                <select id="priority" wire:model="priority"
                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="alta">Alta</option>
                    <option value="media">Media</option>
                    <option value="baja">Baja</option>
                </select>
            </div>
        </div>

        <div class="max-w-xs">
            <div>
                <label for="fecha_programada" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Fecha <span class="text-red-500">*</span>
                </label>
                <input type="date" id="scheduled_date" wire:model="scheduled_date" 
                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 @error("scheduled_date") border-red-500 dark:border-red-600 @enderror">
                @error("scheduled_date")
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Motivo y Descripción -->
        <div>
            <label for="motivo_ingreso" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                Motivo de Ingreso
            </label>
            <textarea id="entry_reason" wire:model="entry_reason" rows="2" 
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"></textarea>
        </div>

        <div>
            <label for="descripcion_trabajo" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                Descripción del problema <span class="text-red-500">*</span>
            </label>
            <textarea id="work_description" wire:model="work_description" rows="3" 
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 @error("work_description") border-red-500 dark:border-red-600 @enderror"></textarea>
            @error("work_description")
                <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>


        <!-- Técnico y Conductor -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <label for="taller_proveedor" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Taller/Proveedor
                </label>
                <input type="text" id="workshop_supplier" wire:model="workshop_supplier" 
                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>

            <div>
                <label for="tecnico_responsable_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Técnico responsable (mecánico) <span class="text-red-500">*</span>
                </label>
                <select id="responsible_technician_id" wire:model="responsible_technician_id" 
                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 @error('responsible_technician_id') border-red-500 @enderror">
                    <option value="">Seleccionar técnico</option>
                    @foreach($technicians as $technician)
                        <option value="{{$technician->id}}">{{$technician->name}} ({{$technician->email}})</option>
                    @endforeach
                </select>
                @error('responsible_technician_id')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="conductor_asignado_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Conductor Asignado
                </label>
                <select id="assigned_driver_id" wire:model="assigned_driver_id" 
                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                    <option value="">Sin asignar</option>
                    @foreach($drivers as $driver)
                        <option value="{{$driver->id}}">{{$driver->full_name}} ({{$driver->rut}})</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if($hasSupportTechnicians)
        <div>
            <p class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Otros mecánicos que también pueden anotar</p>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">Siguen viendo la tarea junto con el responsable. Cada línea queda a nombre de quien esté conectado.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                @foreach($technicians as $technician)
                    @if((string) $technician->id === (string) $responsible_technician_id)
                        @continue
                    @endif
                    <label class="flex items-center gap-2 text-sm text-gray-800 dark:text-gray-200">
                        <input type="checkbox" value="{{ $technician->id }}" wire:model="support_technician_ids" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600">
                        <span>{{ $technician->name }} ({{ $technician->email }})</span>
                    </label>
                @endforeach
            </div>
            @error('support_technician_ids')
                <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
            @error('support_technician_ids.*')
                <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>
        @endif

        <!-- Observaciones -->
        <div>
            <label for="observaciones" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                Observaciones
            </label>
            <textarea id="observations" wire:model="observations" rows="3" 
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"></textarea>
        </div>

        <div class="border-t border-gray-200 dark:border-gray-700 pt-6">
            <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-1">Fotos y videos del problema</h4>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">Los que envía el chofer. Hasta 6 archivos. Cada imagen hasta 8 MB y cada video hasta 20 MB.</p>
            @if(isset($maintenance) && $maintenance->relationLoaded('attachments') && $maintenance->attachments->isNotEmpty())
                @include('mantenimientos.partials.problem-media', ['attachments' => $maintenance->attachments])
            @endif
            <input type="file" id="problem_media" wire:model="problemMedia" multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/quicktime,video/webm"
                class="w-full text-sm text-gray-600 dark:text-gray-400 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-900/30 dark:file:text-indigo-300">
            @error('problemMedia')
                <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
            @error('problemMedia.*')
                <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
            <div wire:loading wire:target="problemMedia" class="mt-2 text-sm text-gray-500 dark:text-gray-400">Subiendo archivos…</div>
        </div>

        <!-- Botones -->
        <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200 dark:border-gray-700">
            <a href="{{route('mantenimientos.index')}}" 
                class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 transition-colors duration-150">
                Cancelar
            </a>
            <button type="submit" 
                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 text-white rounded-lg transition-colors duration-150">
                {{ $maintenanceId ? "Actualizar" : "Crear" }} Mantenimiento
            </button>
        </div>

        @if($quickSupplierModalOpen)
            <div class="fixed inset-0 z-[110] flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/60 dark:bg-black/75" wire:click="closeQuickSupplierModal" aria-hidden="true"></div>
                <div class="relative w-full max-w-md rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-900 shadow-2xl p-6" @click.stop>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-1">Nuevo proveedor</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">Se guarda en el catálogo y se asigna a esta línea.</p>
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Nombre <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="quickSupplierName" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                            @error('quickSupplierName')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">RUT</label>
                            <input type="text" wire:model="quickSupplierRut" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                            @error('quickSupplierRut')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Contacto</label>
                            <input type="text" wire:model="quickSupplierContactName" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                            @error('quickSupplierContactName')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Teléfono</label>
                                <input type="text" wire:model="quickSupplierPhone" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                                @error('quickSupplierPhone')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Correo</label>
                                <input type="email" wire:model="quickSupplierEmail" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                                @error('quickSupplierEmail')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 mt-6">
                        <button type="button" wire:click="closeQuickSupplierModal" class="px-4 py-2 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600">
                            Cancelar
                        </button>
                        <button type="button" wire:click="saveQuickSupplier" wire:loading.attr="disabled" class="px-4 py-2 text-sm rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveQuickSupplier">Guardar</span>
                            <span wire:loading wire:target="saveQuickSupplier">Guardando…</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif

        @if($quickSparePartModalOpen)
            <div class="fixed inset-0 z-[110] flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-black/60 dark:bg-black/75" wire:click="closeQuickSparePartModal" aria-hidden="true"></div>
                <div class="relative w-full max-w-lg rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-900 shadow-2xl p-6 max-h-[90vh] overflow-y-auto" @click.stop>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-1">Nuevo repuesto en bodega</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">Se crea activo y queda seleccionado en esta línea.</p>
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Código <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="quickSpareCode" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                            @error('quickSpareCode')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Descripción <span class="text-red-500">*</span></label>
                            <input type="text" wire:model="quickSpareDescription" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                            @error('quickSpareDescription')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Marca</label>
                            <input type="text" wire:model="quickSpareBrand" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                            @error('quickSpareBrand')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Categoría <span class="text-red-500">*</span></label>
                            <select wire:model="quickSpareCategory" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                                @foreach($sparePartCategories as $catKey => $catLabel)
                                    <option value="{{ $catKey }}">{{ $catLabel }}</option>
                                @endforeach
                            </select>
                            @error('quickSpareCategory')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Precio referencia ($)</label>
                            <input type="number" min="0" wire:model="quickSpareReferencePrice" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                            @error('quickSpareReferencePrice')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 mt-6">
                        <button type="button" wire:click="closeQuickSparePartModal" class="px-4 py-2 text-sm rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600">
                            Cancelar
                        </button>
                        <button type="button" wire:click="saveQuickSparePart" wire:loading.attr="disabled" class="px-4 py-2 text-sm rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveQuickSparePart">Guardar</span>
                            <span wire:loading wire:target="saveQuickSparePart">Guardando…</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </form>
</div>

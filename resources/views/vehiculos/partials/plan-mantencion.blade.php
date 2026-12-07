@php
    use App\Models\MaintenancePlanItem;
    use App\Services\MaintenancePlanService;

    $canEditPlan = auth()->user()?->can('vehicles.edit');
    $planInput = 'w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white';
    $planLabel = 'block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1';
    $currentKm = (float) ($vehicle->current_mileage ?? 0);
    $planForm = old('_tab') === 'plan' ? old('_form') : null;
    $planOld = fn (string $form, string $key, $default = '') => $planForm === $form ? old($key, $default) : $default;
@endphp

<div x-data="{ planForm: @js($planForm) }" class="space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Plan de mantención</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Cada ítem se calcula desde la última vez que se hizo, por km o por tiempo (lo que ocurra primero).
                Avisa {{ number_format(MaintenancePlanService::WARN_KM, 0, ',', '.') }} km o {{ MaintenancePlanService::WARN_DAYS }} días antes.
                Kilometraje actual: <strong>{{ number_format($currentKm, 0, ',', '.') }} km</strong>.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('plan-mantencion.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 text-sm font-medium rounded-md text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600">
                <i class="fas fa-list mr-2"></i> Ítems generales
            </a>
            @if($canEditPlan)
            <button type="button" @click="planForm = planForm === 'new' ? null : 'new'" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700">
                <i class="fas fa-plus mr-2"></i> Ítem solo para este vehículo
            </button>
            @endif
        </div>
    </div>

    @if($errors->any() && old('_tab') === 'plan')
    <div class="rounded-lg bg-red-50 dark:bg-red-900/20 px-3 py-2 text-red-800 dark:text-red-200 text-sm">
        <p class="font-medium">No se guardó. Revisa esto:</p>
        <ul class="mt-1 list-disc pl-5">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    @if($canEditPlan)
    <form x-show="planForm === 'new'" style="display: none" action="{{ route('plan-mantencion.items.store') }}" method="POST" class="rounded-lg border border-gray-200 dark:border-gray-700 p-4 grid grid-cols-1 md:grid-cols-4 gap-3">
        @csrf
        <input type="hidden" name="_tab" value="plan">
        <input type="hidden" name="_form" value="new">
        <input type="hidden" name="vehicle_id" value="{{ $vehicle->id }}">
        <div class="md:col-span-2">
            <label class="{{ $planLabel }}">Qué se hace</label>
            <input type="text" name="name" value="{{ $planOld('new', 'name') }}" required maxlength="255" placeholder="Ej.: Cambio de aceite" class="{{ $planInput }}">
        </div>
        <div>
            <label class="{{ $planLabel }}">Cada cuántos km</label>
            <input type="text" inputmode="numeric" name="interval_km" value="{{ $planOld('new', 'interval_km') }}" placeholder="Ej.: 10.000" class="{{ $planInput }}">
        </div>
        <div>
            <label class="{{ $planLabel }}">Cada cuántos meses</label>
            <input type="number" name="interval_months" value="{{ $planOld('new', 'interval_months') }}" min="1" max="120" placeholder="Opcional" class="{{ $planInput }}">
        </div>
        <div class="md:col-span-2">
            <label class="{{ $planLabel }}">Detalle (opcional)</label>
            <input type="text" name="description" value="{{ $planOld('new', 'description') }}" maxlength="2000" placeholder="Ej.: Aceite 5W-30 y filtro" class="{{ $planInput }}">
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg">Agregar</button>
            <button type="button" @click="planForm = null" class="px-4 py-2 bg-gray-200 dark:bg-gray-600 hover:bg-gray-300 dark:hover:bg-gray-500 rounded-lg text-gray-900 dark:text-white">Cancelar</button>
        </div>
    </form>
    @endif

    @if($generalPlanItems->isEmpty() && $ownPlanItems->isEmpty())
        <div class="text-center py-12">
            <i class="fas fa-calendar-check text-gray-400 dark:text-gray-500 text-5xl mb-4"></i>
            <p class="text-base text-gray-500 dark:text-gray-400">Este vehículo todavía no tiene plan de mantención.</p>
            <p class="text-xs text-gray-400 dark:text-gray-500 mt-2">Agregue ítems generales (para toda la flota) o ítems solo para este vehículo.</p>
        </div>
    @else
    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-600">
        <table class="min-w-full w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Ítem</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Intervalo</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Última vez</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Próxima</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Estado</th>
                    @if($canEditPlan)
                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Acciones</th>
                    @endif
                </tr>
            </thead>
            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                @foreach($generalPlanItems->concat($ownPlanItems) as $row)
                    @php
                        $item = $row['item'];
                        $last = $row['last'];
                        $doneKey = 'done-'.$item->id;
                        $adjustKey = 'adjust-'.$item->id;
                        $editKey = 'edit-'.$item->id;
                        $muted = $row['status'] === 'desactivado';
                    @endphp
                    <tr class="{{ $muted ? 'bg-gray-50 dark:bg-gray-900/50' : '' }}">
                        <td class="px-4 py-3 align-top">
                            <span class="font-medium text-gray-900 dark:text-white">{{ $item->name }}</span>
                            <span class="ml-1 inline-flex items-center px-2 py-0.5 rounded text-xs {{ $item->isGeneral() ? 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-300' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' }}">
                                {{ $item->isGeneral() ? 'General' : 'Solo este vehículo' }}
                            </span>
                            @if($item->description)
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $item->description }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 align-top text-gray-700 dark:text-gray-300">
                            {{ MaintenancePlanItem::intervalLabel($row['interval_km'], $row['interval_months']) }}
                            @if($row['customized'])
                            <p class="text-xs text-indigo-600 dark:text-indigo-400">Propio de este vehículo (general: {{ MaintenancePlanItem::intervalLabel($item->interval_km, $item->interval_months) }})</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 align-top text-gray-700 dark:text-gray-300">
                            @if($last)
                                {{ $last->done_on->format('d/m/Y') }} · {{ number_format((float) $last->mileage, 0, ',', '.') }} km
                                @if($last->maintenance_id)
                                <a href="{{ route('mantenimientos.show', $last->maintenance_id) }}" class="block text-xs text-indigo-600 dark:text-indigo-400 hover:underline">Mantenimiento #{{ $last->maintenance_id }}</a>
                                @endif
                            @else
                                <span class="text-gray-400 dark:text-gray-500">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 align-top text-gray-700 dark:text-gray-300">
                            @forelse(MaintenancePlanService::nextLabels($row) as $label)
                                <span class="block">{{ $label }}</span>
                            @empty
                                <span class="text-gray-400 dark:text-gray-500">{{ $muted ? '—' : 'Registre la última vez' }}</span>
                            @endforelse
                        </td>
                        <td class="px-4 py-3 align-top">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ MaintenancePlanService::STATUS_CLASSES[$row['status']] }}">
                                {{ MaintenancePlanService::STATUS_LABELS[$row['status']] }}
                            </span>
                        </td>
                        @if($canEditPlan)
                        <td class="px-4 py-3 align-top text-right whitespace-nowrap">
                            @if(! $muted)
                            <button type="button" @click="planForm = planForm === '{{ $doneKey }}' ? null : '{{ $doneKey }}'" class="text-indigo-600 dark:text-indigo-400 hover:underline mr-3">Registrar realizado</button>
                            @endif
                            @if($item->isGeneral())
                            <button type="button" @click="planForm = planForm === '{{ $adjustKey }}' ? null : '{{ $adjustKey }}'" class="text-gray-600 dark:text-gray-400 hover:underline">Ajustar</button>
                            @else
                            <button type="button" @click="planForm = planForm === '{{ $editKey }}' ? null : '{{ $editKey }}'" class="text-gray-600 dark:text-gray-400 hover:underline mr-3">Editar</button>
                            <form action="{{ route('plan-mantencion.items.toggle', $item) }}" method="POST" class="inline" onsubmit="return confirm('{{ $item->active ? '¿Dejar de usar este ítem en el plan?' : '¿Volver a usar este ítem en el plan?' }}');">
                                @csrf
                                <button type="submit" class="text-gray-600 dark:text-gray-400 hover:underline">{{ $item->active ? 'Desactivar' : 'Activar' }}</button>
                            </form>
                            @endif
                        </td>
                        @endif
                    </tr>
                    @if($canEditPlan)
                    @if(! $muted)
                    <tr x-show="planForm === '{{ $doneKey }}'" style="display: none" class="bg-gray-50 dark:bg-gray-900/50">
                        <td colspan="6" class="px-4 py-3">
                            <form action="{{ route('plan-mantencion.realizado', [$vehicle, $item]) }}" method="POST" class="flex flex-wrap items-end gap-3">
                                @csrf
                                <input type="hidden" name="_tab" value="plan">
                                <input type="hidden" name="_form" value="{{ $doneKey }}">
                                <div>
                                    <label class="{{ $planLabel }}">Fecha en que se hizo</label>
                                    <input type="date" name="done_on" value="{{ $planOld($doneKey, 'done_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required class="{{ $planInput }}">
                                </div>
                                <div>
                                    <label class="{{ $planLabel }}">Kilometraje</label>
                                    <input type="text" inputmode="numeric" name="mileage" value="{{ $planOld($doneKey, 'mileage', $currentKm > 0 ? number_format($currentKm, 0, ',', '.') : '') }}" required class="{{ $planInput }}">
                                </div>
                                <div class="flex-1 min-w-[200px]">
                                    <label class="{{ $planLabel }}">Nota (opcional)</label>
                                    <input type="text" name="notes" value="{{ $planOld($doneKey, 'notes') }}" maxlength="500" placeholder="Ej.: Hecho en taller externo" class="{{ $planInput }}">
                                </div>
                                <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg">Guardar</button>
                            </form>
                            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Use esto para anotar cuándo se hizo por última vez. Al terminar un mantenimiento, el mecánico también puede marcar el ítem.</p>
                        </td>
                    </tr>
                    @endif
                    @if($item->isGeneral())
                    <tr x-show="planForm === '{{ $adjustKey }}'" style="display: none" class="bg-gray-50 dark:bg-gray-900/50">
                        <td colspan="6" class="px-4 py-3">
                            <form action="{{ route('plan-mantencion.ajuste', [$vehicle, $item]) }}" method="POST" class="flex flex-wrap items-end gap-3">
                                @csrf
                                <input type="hidden" name="_tab" value="plan">
                                <input type="hidden" name="_form" value="{{ $adjustKey }}">
                                <div>
                                    <label class="{{ $planLabel }}">Cada cuántos km (este vehículo)</label>
                                    <input type="text" inputmode="numeric" name="interval_km" value="{{ $planOld($adjustKey, 'interval_km', $row['setting']?->interval_km ? number_format($row['setting']->interval_km, 0, ',', '.') : '') }}" placeholder="General: {{ $item->interval_km ? number_format($item->interval_km, 0, ',', '.') : '—' }}" class="{{ $planInput }}">
                                </div>
                                <div>
                                    <label class="{{ $planLabel }}">Cada cuántos meses</label>
                                    <input type="number" name="interval_months" value="{{ $planOld($adjustKey, 'interval_months', $row['setting']?->interval_months) }}" min="1" max="120" placeholder="General: {{ $item->interval_months ?: '—' }}" class="{{ $planInput }}">
                                </div>
                                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300 pb-2">
                                    <input type="checkbox" name="disabled" value="1" @checked($row['setting']?->disabled) class="rounded border-gray-300 dark:border-gray-600">
                                    No aplica a este vehículo
                                </label>
                                <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg">Guardar</button>
                            </form>
                            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Deje los campos vacíos para usar el intervalo general.</p>
                        </td>
                    </tr>
                    @else
                    <tr x-show="planForm === '{{ $editKey }}'" style="display: none" class="bg-gray-50 dark:bg-gray-900/50">
                        <td colspan="6" class="px-4 py-3">
                            <form action="{{ route('plan-mantencion.items.update', $item) }}" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="_tab" value="plan">
                                <input type="hidden" name="_form" value="{{ $editKey }}">
                                <div class="md:col-span-2">
                                    <label class="{{ $planLabel }}">Qué se hace</label>
                                    <input type="text" name="name" value="{{ $planOld($editKey, 'name', $item->name) }}" required maxlength="255" class="{{ $planInput }}">
                                </div>
                                <div>
                                    <label class="{{ $planLabel }}">Cada cuántos km</label>
                                    <input type="text" inputmode="numeric" name="interval_km" value="{{ $planOld($editKey, 'interval_km', $item->interval_km ? number_format($item->interval_km, 0, ',', '.') : '') }}" class="{{ $planInput }}">
                                </div>
                                <div>
                                    <label class="{{ $planLabel }}">Cada cuántos meses</label>
                                    <input type="number" name="interval_months" value="{{ $planOld($editKey, 'interval_months', $item->interval_months) }}" min="1" max="120" class="{{ $planInput }}">
                                </div>
                                <div class="md:col-span-2">
                                    <label class="{{ $planLabel }}">Detalle (opcional)</label>
                                    <input type="text" name="description" value="{{ $planOld($editKey, 'description', $item->description) }}" maxlength="2000" class="{{ $planInput }}">
                                </div>
                                <div class="flex items-end">
                                    <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg">Guardar</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                    @endif
                    @endif
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

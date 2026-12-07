@extends('layouts.app')

@section('title', 'Plan de mantención')

@php
    use App\Models\MaintenancePlanItem;
    use App\Services\MaintenancePlanService;

    $canEditPlan = auth()->user()?->can('vehicles.edit');
    $planInput = 'w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white';
    $planLabel = 'block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1';
    $planForm = old('_form');
    $planOld = fn (string $form, string $key, $default = '') => $planForm === $form ? old($key, $default) : $default;
@endphp

@section('content')
<div class="space-y-6" x-data="{ planForm: @js($planForm) }">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Plan de mantención</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Los ítems generales corren para todos los vehículos. En la ficha de cada vehículo se puede cambiar el intervalo, marcar que no aplica o agregar ítems propios.
            </p>
        </div>
        @if($canEditPlan)
        <button type="button" @click="planForm = planForm === 'new' ? null : 'new'" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700">
            <i class="fas fa-plus mr-2"></i> Nuevo ítem general
        </button>
        @endif
    </div>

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

    @if($canEditPlan)
    <form x-show="planForm === 'new'" style="display: none" action="{{ route('plan-mantencion.items.store') }}" method="POST" class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-4 grid grid-cols-1 md:grid-cols-4 gap-3">
        @csrf
        <input type="hidden" name="_form" value="new">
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
        <p class="md:col-span-2 text-xs text-gray-500 dark:text-gray-400">Indique km, meses o ambos. Con ambos, toca lo que ocurra primero.</p>
    </form>
    @endif

    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
        <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-700">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Ítems generales</h2>
        </div>
        @if($items->isEmpty())
            <p class="px-4 py-12 text-center text-gray-500 dark:text-gray-400">Todavía no hay ítems generales. Ej.: cambio de aceite cada 10.000 km, alineación cada 30.000 km.</p>
        @else
        <div class="overflow-x-auto">
            <table class="min-w-full w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Ítem</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Intervalo</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">No aplica en</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Estado</th>
                        @if($canEditPlan)
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Acciones</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($items as $item)
                    @php $editKey = 'edit-'.$item->id; @endphp
                    <tr class="{{ $item->active ? '' : 'bg-gray-50 dark:bg-gray-900/50' }}">
                        <td class="px-4 py-3">
                            <span class="font-medium text-gray-900 dark:text-white">{{ $item->name }}</span>
                            @if($item->description)
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $item->description }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ MaintenancePlanItem::intervalLabel($item->interval_km, $item->interval_months) }}</td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $item->disabled_count ? $item->disabled_count.' vehículo(s)' : '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $item->active ? MaintenancePlanService::STATUS_CLASSES['al_dia'] : MaintenancePlanService::STATUS_CLASSES['desactivado'] }}">
                                {{ $item->active ? 'Activo' : 'Desactivado' }}
                            </span>
                        </td>
                        @if($canEditPlan)
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <button type="button" @click="planForm = planForm === '{{ $editKey }}' ? null : '{{ $editKey }}'" class="text-indigo-600 dark:text-indigo-400 hover:underline mr-3">Editar</button>
                            <form action="{{ route('plan-mantencion.items.toggle', $item) }}" method="POST" class="inline" onsubmit="return confirm('{{ $item->active ? '¿Desactivar este ítem para toda la flota? Se conserva lo registrado.' : '¿Volver a activar este ítem?' }}');">
                                @csrf
                                <button type="submit" class="text-gray-600 dark:text-gray-400 hover:underline">{{ $item->active ? 'Desactivar' : 'Activar' }}</button>
                            </form>
                        </td>
                        @endif
                    </tr>
                    @if($canEditPlan)
                    <tr x-show="planForm === '{{ $editKey }}'" style="display: none" class="bg-gray-50 dark:bg-gray-900/50">
                        <td colspan="5" class="px-4 py-3">
                            <form action="{{ route('plan-mantencion.items.update', $item) }}" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                                @csrf
                                @method('PUT')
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
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
        <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-700">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Estado de la flota</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400">"Sin registro" significa que falta anotar la última vez que se hizo; sin ese dato no se puede calcular cuándo toca.</p>
        </div>
        @if($fleet->isEmpty())
            <p class="px-4 py-12 text-center text-gray-500 dark:text-gray-400">Ningún vehículo tiene ítems en el plan.</p>
        @else
        <div class="overflow-x-auto">
            <table class="min-w-full w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Vehículo</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">Km actual</th>
                        @foreach(['vencido', 'proximo', 'al_dia', 'sin_registro'] as $status)
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">{{ MaintenancePlanService::STATUS_LABELS[$status] }}</th>
                        @endforeach
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($fleet as $row)
                    <tr>
                        <td class="px-4 py-3">
                            <span class="font-medium text-gray-900 dark:text-white">{{ $row['vehicle']->license_plate }}</span>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $row['vehicle']->brand }} {{ $row['vehicle']->model }}</span>
                        </td>
                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                            {{ number_format((float) $row['vehicle']->current_mileage, 0, ',', '.') }} km
                            @if($row['vehicle']->mileage_updated_at)
                            <span class="block text-xs text-gray-500 dark:text-gray-400">al {{ \Illuminate\Support\Carbon::parse($row['vehicle']->mileage_updated_at)->format('d/m/Y') }}</span>
                            @endif
                        </td>
                        @foreach(['vencido', 'proximo', 'al_dia', 'sin_registro'] as $status)
                        <td class="px-4 py-3 text-center">
                            @if($row[$status] > 0)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ MaintenancePlanService::STATUS_CLASSES[$status] }}">{{ $row[$status] }}</span>
                            @else
                            <span class="text-gray-400 dark:text-gray-500">—</span>
                            @endif
                        </td>
                        @endforeach
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('vehiculos.show', $row['vehicle']->id) }}?tab=plan" class="whitespace-nowrap text-indigo-600 dark:text-indigo-400 hover:underline">Ver plan</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>
@endsection

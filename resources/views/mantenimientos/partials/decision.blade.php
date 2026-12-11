@php
    $canDecide = auth()->user()->hasAnyRole(['administrator', 'supervisor']);
    $decisionField = 'w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white';
@endphp
@if($maintenance->isPendingDecision())
<section class="rounded-lg border-2 border-purple-400 dark:border-purple-500 bg-purple-50 dark:bg-purple-900/20 p-4 space-y-3">
    <div>
        <h2 class="text-lg font-bold text-purple-900 dark:text-purple-200">Pendiente de decisión</h2>
        <p class="text-sm text-purple-900 dark:text-purple-200">Hay que decidir si se repara o se da de baja el vehículo.</p>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-sm">
        <div class="md:col-span-2">
            <p class="font-medium text-gray-600 dark:text-gray-400">Motivo</p>
            <p class="text-gray-900 dark:text-white whitespace-pre-wrap">{{ $maintenance->decision_reason ?: '—' }}</p>
        </div>
        <div class="space-y-2">
            <div>
                <p class="font-medium text-gray-600 dark:text-gray-400">Costo estimado de la reparación</p>
                <p class="text-gray-900 dark:text-white">{{ $maintenance->estimated_repair_cost ? '$'.number_format($maintenance->estimated_repair_cost, 0, ',', '.') : 'No informado' }}</p>
            </div>
            <div>
                <p class="font-medium text-gray-600 dark:text-gray-400">Lo pidió</p>
                <p class="text-gray-900 dark:text-white">
                    {{ $maintenance->decisionRequestedBy?->displayName() ?: '—' }}
                    @if($maintenance->decision_requested_at)
                    · {{ $maintenance->decision_requested_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                    @endif
                </p>
            </div>
        </div>
    </div>

    @if($canDecide)
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <form action="{{ route('mantenimientos.decidir', $maintenance) }}" method="POST" class="rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 p-3 space-y-2">
            @csrf
            <input type="hidden" name="decision" value="reparar">
            <p class="font-semibold text-gray-900 dark:text-white">Reparar</p>
            <div>
                <label for="repair_status" class="block text-sm text-gray-600 dark:text-gray-400">Cómo sigue</label>
                <select name="repair_status" id="repair_status" class="{{ $decisionField }}">
                    @foreach(\App\Models\Maintenance::REPAIR_STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected(old('repair_status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="repair_notes" class="block text-sm text-gray-600 dark:text-gray-400">Comentario (opcional)</label>
                <textarea name="decision_notes" id="repair_notes" rows="2" maxlength="2000" class="{{ $decisionField }}" placeholder="Por ejemplo: se compra caja nueva."></textarea>
            </div>
            <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg">Reparar</button>
        </form>
        <form action="{{ route('mantenimientos.decidir', $maintenance) }}" method="POST" class="rounded-lg border border-red-200 dark:border-red-800 bg-white dark:bg-gray-800 p-3 space-y-2"
            onsubmit="return confirm('¿Dar de baja el vehículo {{ $maintenance->vehicle?->license_plate }}? El mantenimiento se cerrará.');">
            @csrf
            <input type="hidden" name="decision" value="baja">
            <p class="font-semibold text-gray-900 dark:text-white">Dar de baja</p>
            <p class="text-sm text-gray-600 dark:text-gray-400">El vehículo queda dado de baja y el mantenimiento se cierra sin pedir kilometraje.</p>
            <div>
                <label for="baja_notes" class="block text-sm text-gray-600 dark:text-gray-400">Comentario (opcional)</label>
                <textarea name="decision_notes" id="baja_notes" rows="2" maxlength="2000" class="{{ $decisionField }}"></textarea>
            </div>
            <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg">Dar de baja el vehículo</button>
        </form>
    </div>
    @else
    <p class="text-sm font-medium text-purple-900 dark:text-purple-200">Espera la decisión de administración o supervisión. Puedes seguir anotando tareas.</p>
    @endif
</section>
@endif

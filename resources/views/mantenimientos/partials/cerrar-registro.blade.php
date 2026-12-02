<div class="flex flex-wrap gap-3">
    @can('maintenances.pending_tasks')
    <a href="{{ route('mantenimientos.tareas-pendientes') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg">
        <i class="fas fa-check mr-2"></i> Listo por ahora
    </a>
    @else
    <a href="{{ route('mantenimientos.index') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg">
        <i class="fas fa-check mr-2"></i> Listo por ahora
    </a>
    @endcan
    @can('maintenances.view')
    <a href="{{ route('mantenimientos.show', $maintenance) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
        Ver el mantenimiento
    </a>
    @endcan
</div>

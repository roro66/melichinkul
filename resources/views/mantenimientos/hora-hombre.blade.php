@extends('layouts.app')

@section('title', 'Hora hombre')

@section('content')
<div class="max-w-lg space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Valor hora hombre</h1>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">Lo usan administración y supervisión. La mano de obra de cada tarea es las horas que anota el mecánico por este valor. Las tareas ya guardadas no cambian.</p>
    </div>
    <form action="{{ route('mantenimientos.hora-hombre.update') }}" method="POST" class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-6 space-y-4">
        @csrf
        <div>
            <label for="hourly_rate" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Pesos por hora</label>
            <input type="number" name="hourly_rate" id="hourly_rate" min="0" step="1" required value="{{ old('hourly_rate', $rate) }}"
                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
            @error('hourly_rate')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg">Guardar</button>
    </form>
</div>
@endsection

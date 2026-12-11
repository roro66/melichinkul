@if($logs->isEmpty())
    <p class="text-sm text-gray-500 dark:text-gray-400">Aún no hay líneas en el registro.</p>
@else
    <ol class="space-y-3">
        @foreach($logs as $log)
        <li class="rounded-lg border border-gray-200 dark:border-gray-600 px-4 py-3">
            <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $log->authorName() }}</span>
                <time datetime="{{ $log->created_at?->toIso8601String() }}">{{ $log->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</time>
                @if($log->isReopen())
                <span class="inline-flex items-center px-2 py-0.5 rounded-full font-medium bg-indigo-100 dark:bg-indigo-900/30 text-indigo-800 dark:text-indigo-300">Reabierto</span>
                @elseif($log->isDecision())
                <span class="inline-flex items-center px-2 py-0.5 rounded-full font-medium bg-purple-100 dark:bg-purple-900/30 text-purple-800 dark:text-purple-300">Decisión</span>
                @elseif($log->situation)
                <span class="inline-flex items-center px-2 py-0.5 rounded-full font-medium {{ $log->isWaiting() ? 'bg-amber-100 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300' }}">
                    {{ $log->situationLabel() }}
                </span>
                @endif
                @if((float) $log->hours > 0)
                <span>@if($log->timeRangeLabel()){{ $log->timeRangeLabel() }} · @endif{{ rtrim(rtrim(number_format((float) $log->hours, 2, ',', '.'), '0'), ',') }} h</span>
                @endif
            </div>
            <p class="mt-1 text-sm text-gray-900 dark:text-white whitespace-pre-wrap">{{ $log->body }}</p>
            @if(! $log->isExternal() && ($log->external_part || (int) $log->external_cost > 0))
            <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">
                Fuera del taller: {{ $log->external_part ?: 'pieza' }}
                @if((int) $log->external_cost > 0)
                    · ${{ number_format((int) $log->external_cost, 0, ',', '.') }}
                @endif
                @if($log->external_document_path)
                    · <a href="{{ Storage::url($log->external_document_path) }}" target="_blank" class="text-indigo-600 dark:text-indigo-400 hover:underline">Imagen</a>
                @endif
            </p>
            @endif
            @if($log->isExternal())
            <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">
                Mano de obra externa: {{ $log->external_part ?: $log->body }}
                @if((int) $log->external_cost > 0)
                    · ${{ number_format((int) $log->external_cost, 0, ',', '.') }}
                @endif
            </p>
            @endif
            @if(!empty($showLabor) && $log->laborAmount() > 0)
            <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Mano de obra de esta tarea: ${{ number_format($log->laborAmount(), 0, ',', '.') }}</p>
            @endif
            @if($log->partLabel())
            <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Pieza: {{ $log->partLabel() }}</p>
            @endif
        </li>
        @endforeach
    </ol>
@endif

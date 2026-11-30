@if($logs->isEmpty())
    <p class="text-sm text-gray-500 dark:text-gray-400">Aún no hay líneas en el registro.</p>
@else
    <ol class="space-y-3">
        @foreach($logs as $log)
        <li class="rounded-lg border border-gray-200 dark:border-gray-600 px-4 py-3">
            <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                <span class="text-sm font-semibold text-gray-900 dark:text-white">{{ $log->authorName() }}</span>
                <time datetime="{{ $log->created_at?->toIso8601String() }}">{{ $log->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</time>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full font-medium {{ $log->isWaiting() ? 'bg-amber-100 dark:bg-amber-900/30 text-amber-800 dark:text-amber-300' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300' }}">
                    {{ $log->situationLabel() }}
                </span>
            </div>
            <p class="mt-1 text-sm text-gray-900 dark:text-white whitespace-pre-wrap">{{ $log->body }}</p>
            @if($log->partLabel())
            <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">Pieza: {{ $log->partLabel() }}</p>
            @endif
        </li>
        @endforeach
    </ol>
@endif

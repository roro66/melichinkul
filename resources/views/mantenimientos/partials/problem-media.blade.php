<div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-3">
    @foreach($attachments as $file)
        <figure class="relative rounded-lg border border-gray-200 dark:border-gray-600 overflow-hidden bg-gray-50 dark:bg-gray-900">
            @if($file->isVideo())
                <video controls preload="metadata" class="w-full max-h-48 bg-black" src="{{ Storage::url($file->path) }}"></video>
            @else
                <a href="{{ Storage::url($file->path) }}" target="_blank">
                    <img src="{{ Storage::url($file->path) }}" alt="{{ $file->original_name }}" class="w-full h-32 object-cover">
                </a>
            @endif
            @if(auth()->user()?->hasAnyRole(['administrator', 'supervisor']))
                <form action="{{ route('mantenimientos.archivos.destroy', [$file->maintenance_id, $file]) }}" method="POST" class="absolute top-1 right-1" onsubmit="return confirm('¿Borrar este archivo?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-2 py-0.5 text-xs rounded bg-red-600 text-white">Borrar</button>
                </form>
            @endif
        </figure>
    @endforeach
</div>

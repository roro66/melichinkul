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
                <button type="button" class="absolute top-2 right-2 inline-flex items-center px-3 py-1.5 text-sm font-semibold rounded-md bg-red-600 text-white shadow" data-swal-delete="¿Borrar este archivo?" data-swal-text="La imagen o el video se elimina del mantenimiento." data-swal-action="{{ route('mantenimientos.archivos.destroy', [$file->maintenance_id, $file]) }}">
                    <i class="fas fa-trash-alt mr-2"></i> Borrar
                </button>
            @endif
        </figure>
    @endforeach
</div>

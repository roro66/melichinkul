<div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-3">
    @foreach($attachments as $file)
        <figure class="rounded-lg border border-gray-200 dark:border-gray-600 overflow-hidden bg-gray-50 dark:bg-gray-900">
            @if($file->isVideo())
                <video controls preload="metadata" class="w-full max-h-48 bg-black" src="{{ Storage::url($file->path) }}"></video>
            @else
                <a href="{{ Storage::url($file->path) }}" target="_blank">
                    <img src="{{ Storage::url($file->path) }}" alt="{{ $file->original_name }}" class="w-full h-32 object-cover">
                </a>
            @endif
        </figure>
    @endforeach
</div>

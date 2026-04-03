@props(['images'])

<div x-data="{ current: 0 }" class="space-y-4">
    <!-- Main Image -->
    <div class="aspect-w-4 aspect-h-3 bg-gray-100 rounded-lg overflow-hidden">
        @foreach($images as $index => $image)
            <img
                x-show="current === {{ $index }}"
                src="{{ Storage::url($image->path) }}"
                alt="Auction image {{ $index + 1 }}"
                class="w-full h-96 object-contain"
            >
        @endforeach
    </div>

    <!-- Thumbnails -->
    @if($images->count() > 1)
        <div class="flex gap-2 overflow-x-auto">
            @foreach($images as $index => $image)
                <button
                    @click="current = {{ $index }}"
                    :class="current === {{ $index }} ? 'ring-2 ring-blue-500' : 'ring-1 ring-gray-200'"
                    class="flex-shrink-0 w-20 h-20 rounded-lg overflow-hidden"
                >
                    <img
                        src="{{ Storage::url(dirname($image->path) . '/thumbs/' . basename($image->path)) }}"
                        alt="Thumbnail {{ $index + 1 }}"
                        class="w-full h-full object-cover"
                        onerror="this.onerror=null;this.src='{{ Storage::url($image->path) }}';"
                    >
                </button>
            @endforeach
        </div>
    @endif
</div>

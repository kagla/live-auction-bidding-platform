@props(['auction'])

<div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow duration-200">
    <a href="{{ route('auctions.show', $auction) }}" class="block">
        <!-- Image -->
        <div class="relative aspect-w-16 aspect-h-9 bg-gray-100">
            @if($auction->images->isNotEmpty())
                @php
                    $firstImage = $auction->images->sortBy('sort_order')->first();
                    $thumbPath = dirname($firstImage->path) . '/thumbs/' . basename($firstImage->path);
                @endphp
                <img
                    src="{{ Storage::url($thumbPath) }}"
                    alt="{{ $auction->title }}"
                    class="w-full h-48 object-cover"
                    onerror="this.onerror=null;this.src='{{ Storage::url($firstImage->path) }}';"
                >
            @else
                <div class="w-full h-48 flex items-center justify-center text-gray-400">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                </div>
            @endif

            <!-- Category Badge -->
            @if($auction->category)
                <span class="absolute top-2 left-2 bg-blue-600 text-white text-xs font-semibold px-2 py-1 rounded">
                    {{ $auction->category->name }}
                </span>
            @endif

            <!-- Viewer Count -->
            <span class="absolute top-2 right-2 bg-black bg-opacity-50 text-white text-xs px-2 py-1 rounded flex items-center gap-1">
                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path d="M10 12a2 2 0 100-4 2 2 0 000 4z"/><path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd"/></svg>
                {{ $auction->viewers_count ?? $auction->viewers()->where('last_seen_at', '>=', now()->subMinutes(5))->count() }}
            </span>
        </div>

        <!-- Content -->
        <div class="p-4">
            <h3 class="text-lg font-semibold text-gray-900 truncate">{{ $auction->title }}</h3>

            <div class="mt-2 flex items-baseline justify-between">
                <div>
                    <span class="text-sm text-gray-500">현재가</span>
                    <p class="text-xl font-bold text-red-600">{{ number_format($auction->current_price) }}원</p>
                </div>
                <div class="text-right">
                    <span class="text-xs text-gray-400">입찰 {{ $auction->bid_count ?? 0 }}회</span>
                </div>
            </div>

            @if($auction->buy_now_price)
                <p class="mt-1 text-sm text-gray-500">
                    즉시구매 <span class="font-semibold">{{ number_format($auction->buy_now_price) }}원</span>
                </p>
            @endif

            <!-- Countdown -->
            <div class="mt-3">
                <x-countdown :ends-at="$auction->ends_at->toIso8601String()" />
            </div>
        </div>
    </a>
</div>

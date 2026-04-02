<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $auction->title }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
                    {{ session('success') }}
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Left: Image Gallery -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    @if($auction->images->isNotEmpty())
                        <x-image-gallery :images="$auction->images->sortBy('sort_order')" />
                    @else
                        <div class="h-96 flex items-center justify-center bg-gray-100 rounded-lg text-gray-400">
                            이미지가 없습니다.
                        </div>
                    @endif
                </div>

                <!-- Right: Auction Info -->
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <!-- Category -->
                    @if($auction->category)
                        <span class="inline-block bg-blue-100 text-blue-800 text-xs font-semibold px-2.5 py-0.5 rounded mb-3">
                            {{ $auction->category->name }}
                        </span>
                    @endif

                    <!-- Title -->
                    <h1 class="text-2xl font-bold text-gray-900 mb-2">{{ $auction->title }}</h1>

                    <!-- Seller & Viewers -->
                    <div class="flex items-center justify-between text-sm text-gray-500 mb-6">
                        <span>판매자: {{ $auction->user->name }}</span>
                        <span class="flex items-center gap-1">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M10 12a2 2 0 100-4 2 2 0 000 4z"/><path fill-rule="evenodd" d="M.458 10C1.732 5.943 5.522 3 10 3s8.268 2.943 9.542 7c-1.274 4.057-5.064 7-9.542 7S1.732 14.057.458 10zM14 10a4 4 0 11-8 0 4 4 0 018 0z" clip-rule="evenodd"/></svg>
                            {{ $viewerCount }}명 시청중
                        </span>
                    </div>

                    <!-- Price Details -->
                    <div class="space-y-3 mb-6 border-t border-b py-4">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">현재가</span>
                            <span class="text-2xl font-bold text-red-600">{{ number_format($auction->current_price) }}원</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">시작가</span>
                            <span class="text-gray-800">{{ number_format($auction->starting_price) }}원</span>
                        </div>
                        @if($auction->buy_now_price)
                            <div class="flex justify-between items-center">
                                <span class="text-gray-600">즉시구매가</span>
                                <span class="text-gray-800 font-semibold">{{ number_format($auction->buy_now_price) }}원</span>
                            </div>
                        @endif
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">입찰 단위</span>
                            <span class="text-gray-800">{{ number_format($auction->bid_increment) }}원</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">입찰 횟수</span>
                            <span class="text-gray-800">{{ $auction->bid_count ?? 0 }}회</span>
                        </div>
                    </div>

                    <!-- Countdown -->
                    <div class="mb-6">
                        <span class="text-sm text-gray-600">남은 시간</span>
                        <div class="mt-1">
                            <x-countdown :ends-at="$auction->ends_at->toIso8601String()" />
                        </div>
                    </div>

                    <!-- Bid Form Placeholder -->
                    <div class="bg-gray-50 rounded-lg p-4 text-center text-gray-500" id="bid-section">
                        입찰 기능은 곧 추가됩니다.
                    </div>

                    <!-- Edit Button -->
                    @auth
                        @if($auction->user_id === auth()->id() && $auction->status === 'pending')
                            <div class="mt-4">
                                <a href="{{ route('auctions.edit', $auction) }}"
                                   class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                                    경매 수정
                                </a>
                            </div>
                        @endif
                    @endauth
                </div>
            </div>

            <!-- Tabbed Section -->
            <div class="mt-8 bg-white rounded-lg shadow-sm" x-data="{ tab: 'description' }">
                <!-- Tabs -->
                <div class="border-b flex">
                    <button @click="tab = 'description'"
                            :class="tab === 'description' ? 'border-b-2 border-indigo-500 text-indigo-600' : 'text-gray-500 hover:text-gray-700'"
                            class="px-6 py-4 text-sm font-medium transition">
                        상품 설명
                    </button>
                    <button @click="tab = 'history'"
                            :class="tab === 'history' ? 'border-b-2 border-indigo-500 text-indigo-600' : 'text-gray-500 hover:text-gray-700'"
                            class="px-6 py-4 text-sm font-medium transition">
                        입찰 히스토리
                    </button>
                    <button @click="tab = 'qna'"
                            :class="tab === 'qna' ? 'border-b-2 border-indigo-500 text-indigo-600' : 'text-gray-500 hover:text-gray-700'"
                            class="px-6 py-4 text-sm font-medium transition">
                        Q&A
                    </button>
                </div>

                <!-- Tab Content -->
                <div class="p-6">
                    <!-- Description -->
                    <div x-show="tab === 'description'">
                        <div class="prose max-w-none">
                            {!! nl2br(e($auction->description)) !!}
                        </div>
                    </div>

                    <!-- Bid History -->
                    <div x-show="tab === 'history'" x-cloak>
                        @if($auction->bids->isEmpty())
                            <p class="text-gray-500 text-center py-8">아직 입찰 내역이 없습니다.</p>
                        @else
                            <div class="space-y-3">
                                @foreach($auction->bids->sortByDesc('created_at') as $bid)
                                    <div class="flex justify-between items-center py-2 border-b last:border-0">
                                        <div>
                                            <span class="font-medium">{{ $bid->user->name }}</span>
                                            <span class="text-sm text-gray-500 ml-2">{{ $bid->created_at->format('Y-m-d H:i:s') }}</span>
                                        </div>
                                        <span class="font-bold text-red-600">{{ number_format($bid->amount) }}원</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- Q&A -->
                    <div x-show="tab === 'qna'" x-cloak>
                        <p class="text-gray-500 text-center py-8">Q&A 기능은 곧 추가됩니다.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    {{-- Reserved for future Echo integration --}}
    @endpush
</x-app-layout>

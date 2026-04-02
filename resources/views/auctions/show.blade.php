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
                            <span class="text-2xl font-bold text-red-600" data-current-price>{{ number_format($auction->current_price) }}원</span>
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
                            <span class="text-gray-800" data-bid-count>{{ $auction->bid_count ?? 0 }}회</span>
                        </div>
                    </div>

                    <!-- Countdown -->
                    <div class="mb-6">
                        <span class="text-sm text-gray-600">남은 시간</span>
                        <div class="mt-1">
                            <x-countdown :ends-at="$auction->ends_at->toIso8601String()" />
                        </div>
                    </div>

                    <!-- Bid Form -->
                    <div class="bg-gray-50 rounded-lg p-4" id="bid-section">
                        @auth
                            @if($auction->user_id !== auth()->id() && $auction->isActive())
                                <form action="{{ route('bids.store', $auction) }}" method="POST" class="space-y-3">
                                    @csrf
                                    <div>
                                        <label for="amount" class="block text-sm font-medium text-gray-700 mb-1">입찰 금액 (원)</label>
                                        <input type="number"
                                               name="amount"
                                               id="amount"
                                               value="{{ old('amount', $auction->current_price + $auction->bid_increment) }}"
                                               min="{{ $auction->current_price + $auction->bid_increment }}"
                                               step="{{ $auction->bid_increment }}"
                                               class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                               required>
                                        @error('amount')
                                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                        @enderror
                                        @error('auction')
                                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                        @enderror
                                    </div>
                                    <button type="submit"
                                            class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-4 rounded-md transition">
                                        입찰하기
                                    </button>
                                </form>

                                @if($auction->buy_now_price)
                                    <a href="#"
                                       class="mt-2 block w-full text-center bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-4 rounded-md transition">
                                        즉시구매 ({{ number_format($auction->buy_now_price) }}원)
                                    </a>
                                @endif

                                <button type="button"
                                        class="mt-2 w-full bg-gray-200 hover:bg-gray-300 text-gray-700 font-semibold py-3 px-4 rounded-md transition">
                                    자동 입찰 설정
                                </button>
                            @elseif($auction->user_id === auth()->id())
                                <p class="text-center text-gray-500">본인의 경매에는 입찰할 수 없습니다.</p>
                            @else
                                <p class="text-center text-gray-500">이 경매는 종료되었습니다.</p>
                            @endif
                        @else
                            <p class="text-center text-gray-500">
                                입찰하려면 <a href="{{ route('login') }}" class="text-indigo-600 hover:underline font-semibold">로그인</a>이 필요합니다.
                            </p>
                        @endauth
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
                        @if($auction->questions->isEmpty())
                            <p class="text-gray-500 text-center py-8">아직 질문이 없습니다.</p>
                        @else
                            <div class="space-y-6">
                                @foreach($auction->questions->sortByDesc('created_at') as $question)
                                    <div class="border rounded-lg p-4">
                                        <div class="flex items-center justify-between mb-2">
                                            <span class="font-medium text-gray-900">{{ $question->user->name }}</span>
                                            <span class="text-sm text-gray-500">{{ $question->created_at->format('Y-m-d H:i') }}</span>
                                        </div>
                                        <p class="text-gray-700 mb-3">{{ $question->question }}</p>

                                        @if($question->answer)
                                            <div class="bg-blue-50 rounded-lg p-3 mt-2">
                                                <div class="flex items-center justify-between mb-1">
                                                    <span class="text-sm font-medium text-blue-800">답변</span>
                                                    <span class="text-xs text-blue-600">{{ $question->answered_at->format('Y-m-d H:i') }}</span>
                                                </div>
                                                <p class="text-blue-900">{{ $question->answer }}</p>
                                            </div>
                                        @elseif(auth()->check() && (auth()->id() === $auction->user_id || auth()->user()->isAdmin()))
                                            <form action="{{ route('questions.answer', $question) }}" method="POST" class="mt-2">
                                                @csrf
                                                <textarea name="answer" rows="2" required maxlength="1000"
                                                          class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                                                          placeholder="답변을 입력하세요..."></textarea>
                                                @error('answer')
                                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                                @enderror
                                                <button type="submit"
                                                        class="mt-1 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-md transition">
                                                    답변하기
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @auth
                            <form action="{{ route('questions.store', $auction) }}" method="POST" class="mt-6 border-t pt-4">
                                @csrf
                                <label for="question" class="block text-sm font-medium text-gray-700 mb-1">질문하기</label>
                                <textarea name="question" id="question" rows="3" required maxlength="1000"
                                          class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                          placeholder="궁금한 점을 질문해 주세요...">{{ old('question') }}</textarea>
                                @error('question')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                                <button type="submit"
                                        class="mt-2 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-md transition">
                                    질문 등록
                                </button>
                            </form>
                        @else
                            <p class="mt-6 text-center text-gray-500 border-t pt-4">
                                질문하려면 <a href="{{ route('login') }}" class="text-indigo-600 hover:underline font-semibold">로그인</a>이 필요합니다.
                            </p>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof window.Echo !== 'undefined') {
            window.Echo.channel('auction.{{ $auction->id }}')
                .listen('BidPlaced', (e) => {
                    // Update price display
                    const priceEl = document.querySelector('[data-current-price]');
                    if (priceEl) {
                        priceEl.textContent = Number(e.current_price).toLocaleString() + '원';
                    }

                    // Update bid count
                    const countEl = document.querySelector('[data-bid-count]');
                    if (countEl) {
                        countEl.textContent = e.bid_count + '회';
                    }

                    // Update bid form min value and default
                    const amountInput = document.getElementById('amount');
                    if (amountInput) {
                        const minBid = Number(e.current_price) + {{ $auction->bid_increment }};
                        amountInput.min = minBid;
                        amountInput.value = minBid;
                    }
                })
                .listen('AuctionExtended', (e) => {
                    // Dispatch event for countdown component
                    window.dispatchEvent(new CustomEvent('auction-extended', {
                        detail: { new_ends_at: e.new_ends_at }
                    }));
                })
                .listen('AuctionEnded', (e) => {
                    location.reload();
                });
        }
    });
    </script>
    @endpush
</x-app-layout>

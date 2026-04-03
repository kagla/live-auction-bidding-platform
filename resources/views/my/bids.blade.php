<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            내 입찰 내역
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Status Filter Tabs -->
            <div class="bg-white rounded-lg shadow-sm p-4 mb-6">
                <div class="flex gap-2">
                    <a href="{{ route('my.bids') }}"
                       class="px-4 py-2 rounded-md text-sm font-medium transition {{ !$status ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        전체
                    </a>
                    <a href="{{ route('my.bids', ['status' => 'active']) }}"
                       class="px-4 py-2 rounded-md text-sm font-medium transition {{ $status === 'active' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        진행중
                    </a>
                    <a href="{{ route('my.bids', ['status' => 'ended']) }}"
                       class="px-4 py-2 rounded-md text-sm font-medium transition {{ $status === 'ended' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        종료
                    </a>
                </div>
            </div>

            <!-- Bid List -->
            @if($bids->isEmpty())
                <div class="bg-white rounded-lg shadow-sm p-12 text-center text-gray-500">
                    입찰 내역이 없습니다.
                </div>
            @else
                <div class="space-y-4">
                    @foreach($bids as $bid)
                        @php
                            $auction = $bid->auction;
                            $isWinner = $auction->status === 'ended' && $auction->winner_id === auth()->id();
                        @endphp
                        <div class="bg-white rounded-lg shadow-sm overflow-hidden {{ $isWinner ? 'ring-2 ring-green-500' : '' }}">
                            <a href="{{ route('auctions.show', $auction) }}" class="flex items-center p-4 hover:bg-gray-50 transition">
                                <!-- Image -->
                                <div class="flex-shrink-0 w-20 h-20 bg-gray-100 rounded-lg overflow-hidden">
                                    @if($auction->images->isNotEmpty())
                                        <img src="{{ Storage::url($auction->images->sortBy('sort_order')->first()->path) }}"
                                             alt="{{ $auction->title }}"
                                             class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-gray-400">
                                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                        </div>
                                    @endif
                                </div>

                                <!-- Info -->
                                <div class="ml-4 flex-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-sm font-semibold text-gray-900 truncate">{{ $auction->title }}</h3>
                                        @if($auction->category)
                                            <span class="text-xs bg-blue-100 text-blue-800 px-2 py-0.5 rounded">{{ $auction->category->name }}</span>
                                        @endif
                                        @if($bid->is_auto_bid)
                                            <span class="text-xs bg-purple-100 text-purple-800 px-2 py-0.5 rounded">자동입찰</span>
                                        @endif
                                    </div>
                                    <p class="text-sm text-gray-500 mt-1">{{ $bid->created_at->format('Y-m-d H:i') }}</p>
                                </div>

                                <!-- Amount -->
                                <div class="ml-4 text-right">
                                    <p class="text-lg font-bold {{ $isWinner ? 'text-green-600' : 'text-gray-900' }}">
                                        {{ number_format($bid->amount) }}원
                                    </p>
                                    @if($isWinner)
                                        <span class="text-xs text-green-600 font-semibold">낙찰</span>
                                    @elseif($auction->status === 'active')
                                        <span class="text-xs text-gray-500">진행중</span>
                                    @else
                                        <span class="text-xs text-gray-400">종료</span>
                                    @endif
                                </div>
                            </a>
                            @if($isWinner)
                                @php
                                    $payment = \App\Models\Payment::where('auction_id', $auction->id)->where('user_id', auth()->id())->first();
                                @endphp
                                <div class="px-4 pb-4 flex justify-end">
                                    @if($payment && $payment->status === 'paid')
                                        <a href="{{ route('payments.detail', $auction) }}"
                                           class="inline-flex items-center px-3 py-1.5 bg-green-100 text-green-700 text-sm font-semibold rounded-md hover:bg-green-200 transition">
                                            결제 완료 — 상세 보기
                                        </a>
                                    @else
                                        <a href="{{ route('payments.checkout', $auction) }}"
                                           class="inline-flex items-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-bold rounded-md transition">
                                            💳 결제하기 ({{ number_format($auction->current_price) }}원)
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="mt-6">
                    {{ $bids->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>

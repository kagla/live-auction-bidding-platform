<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">결제 상세</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">

                {{-- 결제 상태 헤더 --}}
                <div class="text-center mb-8">
                    @if($payment->status === 'paid')
                        <div class="text-5xl mb-3">&#10003;</div>
                        <h3 class="text-2xl font-bold text-green-600">결제 완료</h3>
                        <p class="text-gray-500 mt-1">{{ $payment->paid_at->format('Y년 m월 d일 H:i') }}</p>
                    @elseif($payment->status === 'pending')
                        <div class="text-5xl mb-3">&#9203;</div>
                        <h3 class="text-2xl font-bold text-yellow-600">결제 대기</h3>
                    @else
                        <div class="text-5xl mb-3">&#10007;</div>
                        <h3 class="text-2xl font-bold text-red-600">결제 실패</h3>
                    @endif
                </div>

                {{-- 상품 정보 --}}
                <div class="border rounded-lg overflow-hidden mb-6">
                    <div class="bg-gray-50 px-4 py-3 border-b">
                        <h4 class="font-semibold text-gray-700">상품 정보</h4>
                    </div>
                    <div class="p-4">
                        <div class="flex gap-4">
                            @if($auction->images->isNotEmpty())
                                <div class="w-20 h-20 rounded-lg overflow-hidden flex-shrink-0">
                                    <img src="{{ Storage::url($auction->images->sortBy('sort_order')->first()->path) }}"
                                         alt="{{ $auction->title }}" class="w-full h-full object-cover">
                                </div>
                            @endif
                            <div>
                                <p class="font-bold text-gray-900">{{ $auction->title }}</p>
                                @if($auction->category)
                                    <span class="text-xs bg-blue-100 text-blue-800 px-2 py-0.5 rounded">{{ $auction->category->name }}</span>
                                @endif
                                <p class="text-sm text-gray-500 mt-1">판매자: {{ $auction->user->name }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 결제 정보 --}}
                <div class="border rounded-lg overflow-hidden mb-6">
                    <div class="bg-gray-50 px-4 py-3 border-b">
                        <h4 class="font-semibold text-gray-700">결제 정보</h4>
                    </div>
                    <div class="p-4 space-y-3 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-500">주문번호</span>
                            <span class="font-mono text-gray-700">#{{ $payment->id }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">경매번호</span>
                            <span class="text-gray-700">#{{ $auction->id }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">결제수단</span>
                            <span class="text-gray-700">신용카드 (이니시스)</span>
                        </div>
                        @if($payment->pg_tid)
                            <div class="flex justify-between">
                                <span class="text-gray-500">거래번호 (TID)</span>
                                <span class="font-mono text-xs text-gray-700">{{ $payment->pg_tid }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between">
                            <span class="text-gray-500">결제상태</span>
                            @if($payment->status === 'paid')
                                <span class="text-green-600 font-semibold">결제완료</span>
                            @elseif($payment->status === 'pending')
                                <span class="text-yellow-600 font-semibold">결제대기</span>
                            @elseif($payment->status === 'refunded')
                                <span class="text-purple-600 font-semibold">환불완료</span>
                            @else
                                <span class="text-red-600 font-semibold">결제실패</span>
                            @endif
                        </div>
                        @if($payment->paid_at)
                            <div class="flex justify-between">
                                <span class="text-gray-500">결제일시</span>
                                <span class="text-gray-700">{{ $payment->paid_at->format('Y-m-d H:i:s') }}</span>
                            </div>
                        @endif
                        <hr>
                        <div class="flex justify-between text-base">
                            <span class="font-semibold">결제금액</span>
                            <span class="font-bold text-red-600 text-lg">₩{{ number_format($payment->amount) }}</span>
                        </div>
                    </div>
                </div>

                {{-- 버튼 --}}
                <div class="flex gap-3">
                    <a href="{{ route('auctions.show', $auction) }}"
                       class="flex-1 text-center bg-gray-200 hover:bg-gray-300 text-gray-700 font-semibold py-3 px-4 rounded-md transition">
                        경매 상세로 이동
                    </a>
                    <a href="{{ route('my.bids') }}"
                       class="flex-1 text-center bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 px-4 rounded-md transition">
                        내 입찰 내역
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">내 결제 내역</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                @if($payments->isEmpty())
                    <p class="text-gray-500 text-center py-8">결제 내역이 없습니다.</p>
                @else
                    <div class="space-y-4">
                        @foreach($payments as $payment)
                            <div class="flex items-center justify-between border-b pb-4">
                                <div>
                                    <a href="{{ route('auctions.show', $payment->auction_id) }}" class="text-indigo-600 hover:underline font-medium">
                                        {{ $payment->auction->title }}
                                    </a>
                                    <p class="text-sm text-gray-500">{{ $payment->created_at->format('Y-m-d H:i') }}</p>
                                </div>
                                <div class="flex items-center gap-4">
                                    <span class="font-semibold">₩{{ number_format($payment->amount) }}</span>
                                    @if($payment->status === 'paid')
                                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800">결제완료</span>
                                    @elseif($payment->status === 'pending')
                                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-yellow-100 text-yellow-800">결제대기</span>
                                    @elseif($payment->status === 'failed')
                                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800">결제실패</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-6">
                        {{ $payments->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>

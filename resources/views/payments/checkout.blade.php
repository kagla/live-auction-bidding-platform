<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">결제하기</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold mb-4">{{ $auction->title }}</h3>
                <p class="text-sm text-gray-500 mb-2">경매 ID: {{ $auction->id }}</p>
                <p class="text-2xl font-bold text-indigo-600 mb-4">₩{{ number_format($payment->amount) }}</p>

                <div class="mb-6">
                    @if($payment->status === 'paid')
                        <span class="inline-block px-3 py-1 text-sm font-medium rounded-full bg-green-100 text-green-800">결제완료</span>
                    @elseif($payment->status === 'pending')
                        <span class="inline-block px-3 py-1 text-sm font-medium rounded-full bg-yellow-100 text-yellow-800">결제대기</span>
                    @endif
                </div>

                @if($payment->status === 'paid')
                    <div class="bg-green-50 border border-green-200 rounded-lg p-4 text-green-700">
                        결제가 완료되었습니다
                    </div>
                @else
                    <form action="{{ route('payments.process', $auction) }}" method="POST">
                        @csrf
                        <input type="hidden" name="goodname" value="{{ $auction->title }}">
                        <input type="hidden" name="price" value="{{ $payment->amount }}">
                        <input type="hidden" name="mid" value="INIpayTest">
                        <input type="hidden" name="oid" value="{{ $payment->id }}">
                        <button type="submit" class="w-full bg-indigo-600 text-white py-3 px-6 rounded-lg font-semibold hover:bg-indigo-700 transition">
                            결제하기
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>

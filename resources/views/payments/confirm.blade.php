<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">결제 확인</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="text-center mb-6">
                    <div class="text-4xl mb-2">💳</div>
                    <h3 class="text-xl font-bold text-gray-900">결제를 진행하시겠습니까?</h3>
                </div>

                <div class="bg-gray-50 rounded-lg p-4 mb-6 space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-500">상품명</span>
                        <span class="font-semibold">{{ $auction->title }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">경매 번호</span>
                        <span>#{{ $auction->id }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">판매자</span>
                        <span>{{ $auction->user->name }}</span>
                    </div>
                    <hr>
                    <div class="flex justify-between text-lg">
                        <span class="font-semibold">결제 금액</span>
                        <span class="font-bold text-red-600">₩{{ number_format($payment->amount) }}</span>
                    </div>
                </div>

                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3 mb-6 text-sm text-yellow-700">
                    <strong>테스트 모드:</strong> 실제 결제가 이루어지지 않습니다. 결제 완료 버튼을 누르면 테스트 결제로 처리됩니다.
                </div>

                <div class="flex gap-3">
                    <a href="{{ route('payments.checkout', $auction) }}"
                       class="flex-1 text-center bg-gray-200 hover:bg-gray-300 text-gray-700 font-semibold py-3 px-4 rounded-md transition">
                        취소
                    </a>
                    <form action="{{ route('payments.confirm', $auction) }}" method="POST" class="flex-1">
                        @csrf
                        <button type="submit"
                                class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-4 rounded-md transition">
                            결제 완료
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

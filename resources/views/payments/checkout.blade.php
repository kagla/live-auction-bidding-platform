<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">결제하기</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            @if(session('error'))
                <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="text-center mb-6">
                    <div class="text-4xl mb-2">💳</div>
                    <h3 class="text-xl font-bold text-gray-900">결제 정보 확인</h3>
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
                        <span class="font-bold text-red-600">₩{{ number_format($price) }}</span>
                    </div>
                </div>

                {{-- 이니시스 웹표준결제 폼 --}}
                <form id="ini_pay_form" method="POST" accept-charset="UTF-8">
                    <input type="hidden" name="version" value="1.0">
                    <input type="hidden" name="mid" value="{{ $mid }}">
                    <input type="hidden" name="oid" value="{{ $oid }}">
                    <input type="hidden" name="goodname" value="{{ $auction->title }}">
                    <input type="hidden" name="price" value="{{ $price }}">
                    <input type="hidden" name="currency" value="WON">
                    <input type="hidden" name="buyername" value="{{ auth()->user()->name }}">
                    <input type="hidden" name="buyertel" value="010-0000-0000">
                    <input type="hidden" name="buyeremail" value="{{ auth()->user()->email }}">
                    <input type="hidden" name="timestamp" value="{{ $timestamp }}">
                    <input type="hidden" name="signature" value="{{ $signature }}">
                    <input type="hidden" name="mKey" value="{{ $mKey }}">
                    <input type="hidden" name="returnUrl" value="{{ $returnUrl }}">
                    <input type="hidden" name="closeUrl" value="{{ $closeUrl }}">
                    <input type="hidden" name="gopaymethod" value="Card">
                    <input type="hidden" name="acceptmethod" value="below1000">
                    <input type="hidden" name="payViewType" value="overlay">

                    <button type="button" onclick="payRequest()"
                            class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-6 rounded-lg transition">
                        이니시스 결제하기
                    </button>
                </form>

                <p class="text-xs text-gray-400 mt-3 text-center">
                    KG이니시스 테스트 결제 (실제 결제되지 않습니다)
                </p>

                <div class="mt-4 text-center">
                    <a href="{{ route('auctions.show', $auction) }}" class="text-sm text-gray-500 hover:underline">취소하고 돌아가기</a>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script src="https://stdpay.inicis.com/stdjs/INIStdPay.js" charset="UTF-8"></script>
    <script>
        let polling = false;

        function payRequest() {
            INIStdPay.pay('ini_pay_form');
            // 결제창이 열리면 폴링 시작
            polling = true;
            pollPaymentStatus();
        }

        function pollPaymentStatus() {
            if (!polling) return;
            fetch('{{ route("payments.status", $auction) }}')
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'paid') {
                        polling = false;
                        window.location.href = '{{ route("payments.detail", $auction) }}';
                    } else if (data.status === 'failed') {
                        polling = false;
                        location.reload();
                    } else {
                        setTimeout(pollPaymentStatus, 2000);
                    }
                })
                .catch(() => setTimeout(pollPaymentStatus, 3000));
        }
    </script>
    @endpush
</x-app-layout>

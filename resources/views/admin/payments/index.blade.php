<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">결제 관리</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">경매</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">구매자</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">금액</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">상태</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">PG TID</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">결제일시</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($payments as $payment)
                            <tr>
                                <td class="px-4 py-3 text-sm">{{ $payment->id }}</td>
                                <td class="px-4 py-3 text-sm">{{ $payment->auction->title }}</td>
                                <td class="px-4 py-3 text-sm">{{ $payment->user->name }}</td>
                                <td class="px-4 py-3 text-sm">₩{{ number_format($payment->amount) }}</td>
                                <td class="px-4 py-3 text-sm">
                                    @if($payment->status === 'paid')
                                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-800">결제완료</span>
                                    @elseif($payment->status === 'pending')
                                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-yellow-100 text-yellow-800">결제대기</span>
                                    @elseif($payment->status === 'failed')
                                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-red-100 text-red-800">결제실패</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500">{{ $payment->pg_tid ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-500">{{ $payment->paid_at?->format('Y-m-d H:i') ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="mt-6">
                    {{ $payments->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

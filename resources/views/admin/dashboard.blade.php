<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">관리자 대시보드</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            {{-- Stats Cards --}}
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="text-sm text-gray-500">총 경매</div>
                    <div class="text-3xl font-bold text-gray-900">{{ number_format($stats['total_auctions']) }}</div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="text-sm text-gray-500">진행 중</div>
                    <div class="text-3xl font-bold text-blue-600">{{ number_format($stats['active_auctions']) }}</div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="text-sm text-gray-500">총 매출</div>
                    <div class="text-3xl font-bold text-green-600">{{ '₩' . number_format($stats['total_revenue']) }}</div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="text-sm text-gray-500">총 입찰</div>
                    <div class="text-3xl font-bold text-purple-600">{{ number_format($stats['total_bids']) }}</div>
                </div>
            </div>

            {{-- Main Content with Sidebar --}}
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                {{-- Sidebar --}}
                <div class="md:col-span-1">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-4">
                        <nav class="space-y-2">
                            <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 rounded-md bg-indigo-50 text-indigo-700 font-medium">대시보드</a>
                            <a href="{{ route('admin.categories.index') }}" class="block px-4 py-2 rounded-md text-gray-700 hover:bg-gray-50">카테고리 관리</a>
                            <a href="{{ route('admin.auctions.index') }}" class="block px-4 py-2 rounded-md text-gray-700 hover:bg-gray-50">경매 관리</a>
                            <a href="{{ route('admin.users.index') }}" class="block px-4 py-2 rounded-md text-gray-700 hover:bg-gray-50">사용자 관리</a>
                            <span class="block px-4 py-2 rounded-md text-gray-400">문의 관리</span>
                            <span class="block px-4 py-2 rounded-md text-gray-400">결제 관리</span>
                        </nav>
                    </div>
                </div>

                {{-- Recent Activity --}}
                <div class="md:col-span-3">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 mb-6">
                        <h3 class="text-lg font-semibold mb-4">최근 경매</h3>
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">제목</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">판매자</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">상태</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">현재가</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach($recentAuctions as $auction)
                                <tr>
                                    <td class="px-4 py-2 text-sm">{{ $auction->title }}</td>
                                    <td class="px-4 py-2 text-sm">{{ $auction->user->name }}</td>
                                    <td class="px-4 py-2 text-sm">{{ $auction->status }}</td>
                                    <td class="px-4 py-2 text-sm">{{ '₩' . number_format($auction->current_price) }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <h3 class="text-lg font-semibold mb-4">최근 입찰</h3>
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">입찰자</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">경매</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">금액</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">일시</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach($recentBids as $bid)
                                <tr>
                                    <td class="px-4 py-2 text-sm">{{ $bid->user->name }}</td>
                                    <td class="px-4 py-2 text-sm">{{ $bid->auction->title }}</td>
                                    <td class="px-4 py-2 text-sm">{{ '₩' . number_format($bid->amount) }}</td>
                                    <td class="px-4 py-2 text-sm">{{ $bid->created_at->diffForHumans() }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

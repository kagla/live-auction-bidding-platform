<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            내 경매
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <p class="text-sm text-gray-500">전체 경매</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['total'] }}</p>
                </div>
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <p class="text-sm text-gray-500">진행중</p>
                    <p class="text-2xl font-bold text-indigo-600">{{ $stats['active'] }}</p>
                </div>
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <p class="text-sm text-gray-500">총 수익</p>
                    <p class="text-2xl font-bold text-green-600">{{ number_format($stats['revenue']) }}원</p>
                </div>
                <div class="bg-white rounded-lg shadow-sm p-6">
                    <p class="text-sm text-gray-500">총 입찰수</p>
                    <p class="text-2xl font-bold text-gray-900">{{ $stats['total_bids'] }}</p>
                </div>
            </div>

            <!-- Status Filter Tabs -->
            <div class="bg-white rounded-lg shadow-sm p-4 mb-6">
                <div class="flex gap-2">
                    <a href="{{ route('my.auctions') }}"
                       class="px-4 py-2 rounded-md text-sm font-medium transition {{ !$status ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        전체
                    </a>
                    <a href="{{ route('my.auctions', ['status' => 'active']) }}"
                       class="px-4 py-2 rounded-md text-sm font-medium transition {{ $status === 'active' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        진행중
                    </a>
                    <a href="{{ route('my.auctions', ['status' => 'pending']) }}"
                       class="px-4 py-2 rounded-md text-sm font-medium transition {{ $status === 'pending' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        예정
                    </a>
                    <a href="{{ route('my.auctions', ['status' => 'ended']) }}"
                       class="px-4 py-2 rounded-md text-sm font-medium transition {{ $status === 'ended' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        종료
                    </a>
                </div>
            </div>

            <!-- Auction Grid -->
            @if($auctions->isEmpty())
                <div class="bg-white rounded-lg shadow-sm p-12 text-center text-gray-500">
                    등록된 경매가 없습니다.
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($auctions as $auction)
                        <x-auction-card :auction="$auction" />
                    @endforeach
                </div>

                <div class="mt-6">
                    {{ $auctions->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            경매 목록
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Filters -->
            <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                <form method="GET" action="{{ route('auctions.index') }}" class="flex flex-wrap gap-4 items-end">
                    <!-- Category Filter -->
                    <div class="flex-1 min-w-[200px]">
                        <label for="category" class="block text-sm font-medium text-gray-700 mb-1">카테고리</label>
                        <select name="category" id="category" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">전체</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected(request('category') == $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Search -->
                    <div class="flex-1 min-w-[200px]">
                        <label for="search" class="block text-sm font-medium text-gray-700 mb-1">검색</label>
                        <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="검색어를 입력하세요"
                               class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <input type="hidden" name="status" value="{{ $status }}">

                    <div>
                        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 transition">
                            검색
                        </button>
                    </div>
                </form>

                <!-- Status Tabs -->
                <div class="mt-4 flex gap-2 border-t pt-4">
                    <a href="{{ route('auctions.index', array_merge(request()->except('status', 'page'), ['status' => 'active'])) }}"
                       class="px-4 py-2 rounded-md text-sm font-medium transition {{ $status === 'active' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        진행중
                    </a>
                    <a href="{{ route('auctions.index', array_merge(request()->except('status', 'page'), ['status' => 'pending'])) }}"
                       class="px-4 py-2 rounded-md text-sm font-medium transition {{ $status === 'pending' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                        예정
                    </a>
                    <a href="{{ route('auctions.index', array_merge(request()->except('status', 'page'), ['status' => 'ended'])) }}"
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

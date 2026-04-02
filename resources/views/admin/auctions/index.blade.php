<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">경매 관리</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('success') }}</div>
            @endif

            {{-- Status Filter Tabs --}}
            <div class="mb-4 flex gap-2">
                <a href="{{ route('admin.auctions.index') }}" class="px-4 py-2 rounded-md {{ !request('status') ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-700' }}">전체</a>
                <a href="{{ route('admin.auctions.index', ['status' => 'active']) }}" class="px-4 py-2 rounded-md {{ request('status') === 'active' ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-700' }}">진행 중</a>
                <a href="{{ route('admin.auctions.index', ['status' => 'ended']) }}" class="px-4 py-2 rounded-md {{ request('status') === 'ended' ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-700' }}">종료</a>
                <a href="{{ route('admin.auctions.index', ['status' => 'pending']) }}" class="px-4 py-2 rounded-md {{ request('status') === 'pending' ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-700' }}">대기</a>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">제목</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">판매자</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">카테고리</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">현재가</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">상태</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">입찰수</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">작업</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($auctions as $auction)
                        <tr>
                            <td class="px-4 py-2 text-sm">{{ $auction->id }}</td>
                            <td class="px-4 py-2 text-sm">{{ Str::limit($auction->title, 30) }}</td>
                            <td class="px-4 py-2 text-sm">{{ $auction->user->name }}</td>
                            <td class="px-4 py-2 text-sm">{{ $auction->category->name }}</td>
                            <td class="px-4 py-2 text-sm">{{ '₩' . number_format($auction->current_price) }}</td>
                            <td class="px-4 py-2 text-sm">{{ $auction->status }}</td>
                            <td class="px-4 py-2 text-sm">{{ $auction->bids_count }}</td>
                            <td class="px-4 py-2 flex gap-2">
                                @if($auction->status === 'active')
                                <form action="{{ route('admin.auctions.suspend', $auction) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="px-3 py-1 bg-yellow-500 text-white rounded text-xs hover:bg-yellow-600">중단</button>
                                </form>
                                @endif
                                <form action="{{ route('admin.auctions.destroy', $auction) }}" method="POST" onsubmit="return confirm('정말 삭제하시겠습니까?')">
                                    @csrf
                                    @method('DELETE')
                                    <x-danger-button class="text-xs">삭제</x-danger-button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="mt-4">
                    {{ $auctions->withQueryString()->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

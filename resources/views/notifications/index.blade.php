<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                알림
            </h2>
            @if(auth()->user()->unreadNotifications->count() > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="text-sm text-blue-600 hover:text-blue-800">
                        전체 읽음
                    </button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                @forelse($notifications as $notification)
                    <div class="border-b border-gray-200 {{ $notification->read_at ? 'bg-white' : 'bg-blue-50' }}">
                        <div class="p-4 flex items-start justify-between">
                            <div class="flex-1">
                                <p class="text-sm text-gray-900">
                                    {{ $notification->data['message'] ?? '' }}
                                </p>
                                @if(isset($notification->data['auction_id']))
                                    <a href="{{ route('auctions.show', $notification->data['auction_id']) }}" class="text-sm text-blue-600 hover:text-blue-800 mt-1 inline-block">
                                        경매 보기
                                    </a>
                                @endif
                                <p class="text-xs text-gray-500 mt-1">
                                    {{ $notification->created_at->diffForHumans() }}
                                </p>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-gray-500">
                        알림이 없습니다.
                    </div>
                @endforelse
            </div>

            <div class="mt-4">
                {{ $notifications->links() }}
            </div>
        </div>
    </div>
</x-app-layout>

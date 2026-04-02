<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $inquiry->subject }}</h2>
                @if($inquiry->status === 'open')
                    <span class="inline-block bg-green-100 text-green-800 text-xs font-semibold px-2.5 py-0.5 rounded">진행중</span>
                @else
                    <span class="inline-block bg-gray-100 text-gray-600 text-xs font-semibold px-2.5 py-0.5 rounded">종료</span>
                @endif
            </div>
            <div class="flex items-center gap-3">
                @if($inquiry->status === 'open')
                    <form action="{{ route('admin.inquiries.close', $inquiry) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-md transition"
                                onclick="return confirm('문의를 종료하시겠습니까?')">
                            종료
                        </button>
                    </form>
                @endif
                <a href="{{ route('admin.inquiries.index') }}" class="text-sm text-gray-500 hover:text-gray-700">목록으로</a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white rounded-lg shadow-sm flex flex-col" style="height: 600px;">
                <!-- Messages -->
                <div class="flex-1 overflow-y-auto p-6 space-y-4" id="message-area">
                    @foreach($inquiry->messages as $message)
                        @if($message->user && $message->user->isAdmin())
                            <!-- Admin message (left) -->
                            <div class="flex justify-start">
                                <div class="max-w-xs lg:max-w-md">
                                    <div class="text-xs text-gray-500 mb-1">관리자</div>
                                    <div class="bg-gray-200 text-gray-900 rounded-lg px-4 py-2">
                                        {{ $message->message }}
                                    </div>
                                    <div class="text-xs text-gray-400 mt-1">{{ $message->created_at->format('Y-m-d H:i') }}</div>
                                </div>
                            </div>
                        @else
                            <!-- User message (right) -->
                            <div class="flex justify-end">
                                <div class="max-w-xs lg:max-w-md">
                                    <div class="text-xs text-gray-500 mb-1 text-right">{{ $message->user->name ?? '회원' }}</div>
                                    <div class="bg-blue-500 text-white rounded-lg px-4 py-2">
                                        {{ $message->message }}
                                    </div>
                                    <div class="text-xs text-gray-400 mt-1 text-right">{{ $message->created_at->format('Y-m-d H:i') }}</div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>

                <!-- Input -->
                <div class="border-t p-4">
                    @if($inquiry->status === 'open')
                        <form action="{{ route('admin.inquiries.messages', $inquiry) }}" method="POST" class="flex gap-2">
                            @csrf
                            <input type="text" name="message" required maxlength="2000"
                                   class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                   placeholder="답변을 입력하세요...">
                            <button type="submit"
                                    class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-md transition">
                                전송
                            </button>
                        </form>
                    @else
                        <p class="text-center text-gray-500">이 문의는 종료되었습니다.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const area = document.getElementById('message-area');
            if (area) area.scrollTop = area.scrollHeight;
        });
    </script>
    @endpush
</x-app-layout>

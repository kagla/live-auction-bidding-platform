<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">문의 관리</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">회원</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">제목</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">상태</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">등록일</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">메시지</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($inquiries as $inquiry)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $inquiry->id }}</td>
                                <td class="px-6 py-4 text-sm text-gray-900">{{ $inquiry->user->name }}</td>
                                <td class="px-6 py-4 text-sm">
                                    <a href="{{ route('admin.inquiries.show', $inquiry) }}" class="text-indigo-600 hover:underline">
                                        {{ $inquiry->subject }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    @if($inquiry->status === 'open')
                                        <span class="inline-block bg-green-100 text-green-800 text-xs font-semibold px-2 py-0.5 rounded">진행중</span>
                                    @else
                                        <span class="inline-block bg-gray-100 text-gray-600 text-xs font-semibold px-2 py-0.5 rounded">종료</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ $inquiry->created_at->format('Y-m-d H:i') }}</td>
                                <td class="px-6 py-4 text-sm text-gray-500">{{ $inquiry->messages_count ?? $inquiry->messages->count() }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500">문의가 없습니다.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="px-6 py-4">
                    {{ $inquiries->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

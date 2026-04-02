<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">1:1 문의</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Create Form -->
            <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">새 문의</h3>
                <form action="{{ route('inquiries.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="subject" class="block text-sm font-medium text-gray-700 mb-1">제목</label>
                        <input type="text" name="subject" id="subject" required maxlength="255"
                               value="{{ old('subject') }}"
                               class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                               placeholder="문의 제목을 입력하세요">
                        @error('subject')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="message" class="block text-sm font-medium text-gray-700 mb-1">내용</label>
                        <textarea name="message" id="message" rows="4" required maxlength="2000"
                                  class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                  placeholder="문의 내용을 입력하세요">{{ old('message') }}</textarea>
                        @error('message')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit"
                            class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-md transition">
                        문의하기
                    </button>
                </form>
            </div>

            <!-- Inquiry List -->
            <div class="bg-white rounded-lg shadow-sm">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">내 문의 목록</h3>
                    @if($inquiries->isEmpty())
                        <p class="text-gray-500 text-center py-8">문의 내역이 없습니다.</p>
                    @else
                        <div class="space-y-3">
                            @foreach($inquiries as $inquiry)
                                <a href="{{ route('inquiries.show', $inquiry) }}"
                                   class="block border rounded-lg p-4 hover:bg-gray-50 transition">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-3">
                                            <span class="font-medium text-gray-900">{{ $inquiry->subject }}</span>
                                            @if($inquiry->status === 'open')
                                                <span class="inline-block bg-green-100 text-green-800 text-xs font-semibold px-2 py-0.5 rounded">진행중</span>
                                            @else
                                                <span class="inline-block bg-gray-100 text-gray-600 text-xs font-semibold px-2 py-0.5 rounded">종료</span>
                                            @endif
                                        </div>
                                        <span class="text-sm text-gray-500">{{ $inquiry->updated_at->format('Y-m-d H:i') }}</span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                        <div class="mt-4">
                            {{ $inquiries->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

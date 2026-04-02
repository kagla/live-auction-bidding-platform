<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">카테고리 관리</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">{{ session('error') }}</div>
            @endif

            {{-- Create Form --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 mb-6">
                <h3 class="text-lg font-semibold mb-4">카테고리 추가</h3>
                <form action="{{ route('admin.categories.store') }}" method="POST" class="flex items-end gap-4">
                    @csrf
                    <div>
                        <x-input-label for="name" value="이름" />
                        <x-text-input id="name" name="name" type="text" required class="mt-1 block w-full" />
                    </div>
                    <div>
                        <x-input-label for="slug" value="슬러그" />
                        <x-text-input id="slug" name="slug" type="text" required class="mt-1 block w-full" />
                    </div>
                    <div>
                        <x-input-label for="sort_order" value="정렬순서" />
                        <x-text-input id="sort_order" name="sort_order" type="number" value="0" class="mt-1 block w-full" />
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="checkbox" name="is_active" value="1" checked id="is_active" class="rounded border-gray-300">
                        <x-input-label for="is_active" value="활성" />
                    </div>
                    <x-primary-button>생성</x-primary-button>
                </form>
                <x-input-error :messages="$errors->all()" class="mt-2" />
            </div>

            {{-- Category List --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">이름</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">슬러그</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">정렬순서</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">활성</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">경매 수</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">작업</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($categories as $category)
                        <tr>
                            <form action="{{ route('admin.categories.update', $category) }}" method="POST" class="contents">
                                @csrf
                                @method('PUT')
                                <td class="px-4 py-2"><x-text-input name="name" value="{{ $category->name }}" class="w-full text-sm" /></td>
                                <td class="px-4 py-2"><x-text-input name="slug" value="{{ $category->slug }}" class="w-full text-sm" /></td>
                                <td class="px-4 py-2"><x-text-input name="sort_order" type="number" value="{{ $category->sort_order }}" class="w-20 text-sm" /></td>
                                <td class="px-4 py-2">
                                    <input type="checkbox" name="is_active" value="1" {{ $category->is_active ? 'checked' : '' }} class="rounded border-gray-300">
                                </td>
                                <td class="px-4 py-2 text-sm">{{ $category->auctions_count }}</td>
                                <td class="px-4 py-2 flex gap-2">
                                    <x-primary-button class="text-xs">수정</x-primary-button>
                            </form>
                            <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" onsubmit="return confirm('정말 삭제하시겠습니까?')">
                                @csrf
                                @method('DELETE')
                                <x-danger-button class="text-xs">삭제</x-danger-button>
                            </form>
                                </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>

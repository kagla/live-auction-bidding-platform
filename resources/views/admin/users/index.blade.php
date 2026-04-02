<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">사용자 관리</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('success') }}</div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">이름</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">이메일</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">역할</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">경매 수</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">입찰 수</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">작업</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($users as $user)
                        <tr>
                            <td class="px-4 py-2 text-sm">{{ $user->id }}</td>
                            <td class="px-4 py-2 text-sm">{{ $user->name }}</td>
                            <td class="px-4 py-2 text-sm">{{ $user->email }}</td>
                            <td class="px-4 py-2">
                                <form action="{{ route('admin.users.role', $user) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" onchange="this.form.submit()" class="text-sm rounded-md border-gray-300">
                                        <option value="user" {{ $user->role === 'user' ? 'selected' : '' }}>user</option>
                                        <option value="admin" {{ $user->role === 'admin' ? 'selected' : '' }}>admin</option>
                                    </select>
                                </form>
                            </td>
                            <td class="px-4 py-2 text-sm">{{ $user->auctions_count }}</td>
                            <td class="px-4 py-2 text-sm">{{ $user->bids_count }}</td>
                            <td class="px-4 py-2">
                                <form action="{{ route('admin.users.ban', $user) }}" method="POST" onsubmit="return confirm('이 사용자의 모든 활성 경매를 종료하시겠습니까?')">
                                    @csrf
                                    @method('PATCH')
                                    <x-danger-button class="text-xs">제재</x-danger-button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="mt-4">
                    {{ $users->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

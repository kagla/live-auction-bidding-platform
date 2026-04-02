<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index()
    {
        $users = User::withCount(['auctions', 'bids'])
            ->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    public function updateRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role' => 'required|in:user,admin',
        ]);

        $user->update($validated);

        return redirect()->route('admin.users.index')
            ->with('success', '사용자 역할이 변경되었습니다.');
    }

    public function ban(User $user)
    {
        $user->auctions()
            ->where('status', 'active')
            ->update(['status' => 'ended']);

        return redirect()->route('admin.users.index')
            ->with('success', '사용자의 모든 활성 경매가 종료되었습니다.');
    }
}

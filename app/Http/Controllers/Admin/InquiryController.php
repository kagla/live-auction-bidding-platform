<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function index()
    {
        $inquiries = Inquiry::with('user')
            ->latest()
            ->paginate(20);

        return view('admin.inquiries.index', compact('inquiries'));
    }

    public function show(Inquiry $inquiry)
    {
        $inquiry->load('messages.user');

        return view('admin.inquiries.show', compact('inquiry'));
    }

    public function sendMessage(Request $request, Inquiry $inquiry)
    {
        $request->validate([
            'message' => 'required|max:2000',
        ]);

        $inquiry->messages()->create([
            'user_id' => $request->user()->id,
            'message' => $request->message,
        ]);

        return redirect()->route('admin.inquiries.show', $inquiry);
    }

    public function close(Inquiry $inquiry)
    {
        $inquiry->update(['status' => 'closed']);

        return redirect()->route('admin.inquiries.show', $inquiry)
            ->with('success', '문의가 종료되었습니다.');
    }
}

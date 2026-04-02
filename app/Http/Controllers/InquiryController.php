<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function index(Request $request)
    {
        $inquiries = Inquiry::where('user_id', $request->user()->id)
            ->latest()
            ->paginate(20);

        return view('inquiries.index', compact('inquiries'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'subject' => 'required|max:255',
            'message' => 'required|max:2000',
        ]);

        $inquiry = Inquiry::create([
            'user_id' => $request->user()->id,
            'subject' => $request->subject,
            'status' => 'open',
        ]);

        $inquiry->messages()->create([
            'user_id' => $request->user()->id,
            'message' => $request->message,
        ]);

        return redirect()->route('inquiries.show', $inquiry);
    }

    public function show(Request $request, Inquiry $inquiry)
    {
        if ($inquiry->user_id !== $request->user()->id) {
            abort(403);
        }

        $inquiry->load('messages.user');

        return view('inquiries.show', compact('inquiry'));
    }

    public function sendMessage(Request $request, Inquiry $inquiry)
    {
        if ($inquiry->user_id !== $request->user()->id) {
            abort(403);
        }

        $request->validate([
            'message' => 'required|max:2000',
        ]);

        $inquiry->messages()->create([
            'user_id' => $request->user()->id,
            'message' => $request->message,
        ]);

        return redirect()->route('inquiries.show', $inquiry);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;

class PaymentController extends Controller
{
    public function index()
    {
        $payments = Payment::with(['auction', 'user'])
            ->latest()
            ->paginate(20);

        return view('admin.payments.index', compact('payments'));
    }
}

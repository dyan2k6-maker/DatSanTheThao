<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Settlement;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSettlementController extends Controller
{
    public function index(): View
    {
        $settlements = Settlement::with('owner')->latest('id')->paginate(15);
        $owners = User::where('role', 'owner')->where('status', 'active')->get();

        return view('admin.settlements.index', compact('settlements', 'owners'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'owner_id' => ['required', 'exists:users,id'],
            'period_from' => ['required', 'date'],
            'period_to' => ['required', 'date', 'after_or_equal:period_from'],
            'gross_amount' => ['required', 'integer', 'min:0'],
            'fee_amount' => ['required', 'integer', 'min:0'],
        ]);

        Settlement::create([
            'owner_id' => $validated['owner_id'],
            'period_from' => $validated['period_from'],
            'period_to' => $validated['period_to'],
            'gross_amount' => $validated['gross_amount'],
            'fee_amount' => $validated['fee_amount'],
            'net_amount' => max(0, $validated['gross_amount'] - $validated['fee_amount']),
            'status' => 'pending',
        ]);

        return back()->with('success', 'Đã tạo kỳ đối soát mới.');
    }

    public function markPaid(Settlement $settlement): RedirectResponse
    {
        $settlement->update(['status' => 'paid', 'paid_at' => now()]);

        return back()->with('success', 'Đã đánh dấu đã chuyển khoản đối soát.');
    }
}


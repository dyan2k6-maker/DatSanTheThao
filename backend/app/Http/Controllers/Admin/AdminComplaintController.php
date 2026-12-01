<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminComplaintController extends Controller
{
    public function index(Request $request): View
    {
        $query = Complaint::with(['user', 'owner', 'booking.court'])->latest('id');
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        $complaints = $query->paginate(15)->withQueryString();

        return view('admin.complaints.index', compact('complaints'));
    }

    public function resolve(Request $request, Complaint $complaint): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:in_progress,resolved,rejected'],
            'resolution' => ['required', 'string', 'max:2000'],
        ]);

        $complaint->update([
            'status' => $validated['status'],
            'resolution' => $validated['resolution'],
            'resolved_at' => $validated['status'] === 'resolved' ? now() : null,
        ]);

        return back()->with('success', 'Đã cập nhật xử lý khiếu nại.');
    }
}


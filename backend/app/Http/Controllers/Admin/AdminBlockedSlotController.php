<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedSlot;
use App\Models\Court;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminBlockedSlotController extends Controller
{
    public function index(): View
    {
        $blockedSlots = BlockedSlot::with(['court', 'subCourt'])->latest('block_date')->paginate(15);
        $courts = Court::where('status', 'approved')->with('subCourts')->get();

        return view('admin.blocked-slots.index', compact('blockedSlots', 'courts'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'court_id' => ['required', 'exists:courts,id'],
            'sub_court_id' => ['nullable', 'exists:sub_courts,id'],
            'block_date' => ['required', 'date'],
            'from_time' => ['required', 'date_format:H:i'],
            'to_time' => ['required', 'date_format:H:i', 'after:from_time'],
            'reason' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:maintenance,fixed_customer,offline_booking'],
        ]);

        $court = Court::findOrFail($validated['court_id']);

        BlockedSlot::create([
            'court_id' => $court->id,
            'sub_court_id' => $validated['sub_court_id'] ?: null,
            'owner_id' => $court->owner_id,
            'block_date' => $validated['block_date'],
            'from_time' => $validated['from_time'],
            'to_time' => $validated['to_time'],
            'reason' => $validated['reason'] ?? null,
            'type' => $validated['type'],
        ]);

        return back()->with('success', 'Đã khóa khung giờ.');
    }

    public function destroy(BlockedSlot $blockedSlot): RedirectResponse
    {
        $blockedSlot->delete();

        return back()->with('success', 'Đã mở khóa khung giờ.');
    }
}


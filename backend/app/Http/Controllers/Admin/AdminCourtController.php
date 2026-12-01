<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Court;
use App\Models\CourtPriceRule;
use App\Models\SubCourt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminCourtController extends Controller
{
    public function index(Request $request): View
    {
        $query = Court::with(['owner', 'subCourts'])->latest('id');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($sport = $request->query('sport')) {
            $query->where('sport', $sport);
        }
        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $courts = $query->paginate(15)->withQueryString();

        return view('admin.courts.index', compact('courts'));
    }

    public function show(Court $court): View
    {
        $court->load(['owner', 'subCourts', 'priceRules']);

        return view('admin.courts.show', compact('court'));
    }

    public function approve(Court $court): RedirectResponse
    {
        $court->update([
            'status' => 'approved',
            'is_active' => true,
            'reject_reason' => null,
        ]);

        return back()->with('success', "Đã duyệt sân {$court->name}.");
    }

    public function reject(Request $request, Court $court): RedirectResponse
    {
        $request->validate(['reject_reason' => ['required', 'string', 'max:500']]);
        $court->update([
            'status' => 'rejected',
            'is_active' => false,
            'reject_reason' => $request->input('reject_reason'),
        ]);

        return back()->with('success', "Đã từ chối sân {$court->name}.");
    }

    public function toggleActive(Court $court): RedirectResponse
    {
        $court->update(['is_active' => ! $court->is_active]);

        return back()->with('success', $court->is_active ? 'Đã mở hoạt động sân.' : 'Đã tạm ẩn sân.');
    }

    public function storeSubCourt(Request $request, Court $court): RedirectResponse
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:100']]);
        SubCourt::create([
            'court_id' => $court->id,
            'name' => $validated['name'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Đã thêm sân con mới.');
    }

    public function storePriceRule(Request $request, Court $court): RedirectResponse
    {
        $validated = $request->validate([
            'from_time' => ['required', 'date_format:H:i'],
            'to_time' => ['required', 'date_format:H:i', 'after:from_time'],
            'price' => ['required', 'integer', 'min:0'],
            'label' => ['nullable', 'string', 'max:100'],
        ]);

        CourtPriceRule::create([
            'court_id' => $court->id,
            'from_time' => $validated['from_time'],
            'to_time' => $validated['to_time'],
            'price' => $validated['price'],
            'label' => $validated['label'] ?? null,
        ]);

        return back()->with('success', 'Đã thêm quy tắc giá.');
    }

    public function destroyPriceRule(Court $court, CourtPriceRule $rule): RedirectResponse
    {
        $rule->delete();

        return back()->with('success', 'Đã xóa quy tắc giá.');
    }
}


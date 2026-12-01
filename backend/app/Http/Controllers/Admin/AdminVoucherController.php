<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminVoucherController extends Controller
{
    public function index(): View
    {
        $vouchers = Voucher::latest('id')->paginate(15);

        return view('admin.vouchers.index', compact('vouchers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:vouchers,code'],
            'title' => ['required', 'string', 'max:255'],
            'discount_percent' => ['nullable', 'integer', 'min:1', 'max:100'],
            'discount_amount' => ['nullable', 'integer', 'min:1000'],
            'max_discount' => ['nullable', 'integer', 'min:0'],
            'min_order' => ['nullable', 'integer', 'min:0'],
            'expires_at' => ['required', 'date'],
        ]);

        Voucher::create([
            'code' => strtoupper(trim($validated['code'])),
            'title' => $validated['title'],
            'discount_percent' => $validated['discount_percent'] ?? null,
            'discount_amount' => $validated['discount_amount'] ?? null,
            'max_discount' => $validated['max_discount'] ?? null,
            'min_order' => $validated['min_order'] ?? 0,
            'expires_at' => $validated['expires_at'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Đã tạo mã giảm giá mới.');
    }

    public function toggle(Voucher $voucher): RedirectResponse
    {
        $voucher->update(['is_active' => ! $voucher->is_active]);

        return back()->with('success', 'Đã cập nhật trạng thái mã giảm giá.');
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        $voucher->delete();

        return back()->with('success', 'Đã xóa mã giảm giá.');
    }
}


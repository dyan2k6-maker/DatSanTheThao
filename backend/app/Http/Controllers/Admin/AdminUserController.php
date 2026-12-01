<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query()->latest('id');

        if ($role = $request->query('role')) {
            $query->where('role', $role);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function show(User $user): View
    {
        $extra = [];
        if ($user->role === 'owner') {
            $user->load(['courts.subCourts', 'courts.reviews']);
            $courtIds = $user->courts->pluck('id');
            $extra['totalBookings'] = \App\Models\Booking::whereIn('court_id', $courtIds)->count();
            $extra['totalRevenue'] = (int) \App\Models\BookingPayment::whereHas('booking', fn ($q) => $q->whereIn('court_id', $courtIds))
                ->where('type', '!=', 'refund')->sum('amount');
            $extra['reviewsCount'] = \App\Models\Review::whereIn('court_id', $courtIds)->count();
        } elseif ($user->role === 'user') {
            $user->load(['bookings.court', 'bookings.subCourt', 'reviews.court']);
            $extra['totalSpent'] = (int) $user->bookings->sum('amount_paid');
        }

        return view('admin.users.show', compact('user', 'extra'));
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->role === 'admin') {
            return back()->with('error', 'Không thể thay đổi trạng thái tài khoản Quản trị viên.');
        }
        $validated = $request->validate(['status' => ['required', 'in:active,pending,locked,rejected']]);
        $user->update(['status' => $validated['status']]);

        return back()->with('success', "Đã cập nhật trạng thái tài khoản {$user->full_name}.");
    }

    public function lock(User $user): RedirectResponse
    {
        if ($user->role === 'admin') {
            return back()->with('error', 'Không thể khóa tài khoản Admin.');
        }
        $user->update(['status' => 'locked']);

        return back()->with('success', "Đã khóa tài khoản {$user->full_name}.");
    }

    public function unlock(User $user): RedirectResponse
    {
        $user->update(['status' => 'active']);

        return back()->with('success', "Đã mở khóa tài khoản {$user->full_name}.");
    }

    public function approveOwner(User $user): RedirectResponse
    {
        $user->update(['status' => 'active']);

        return back()->with('success', "Đã duyệt chủ sân {$user->full_name}.");
    }

    public function rejectOwner(User $user): RedirectResponse
    {
        $user->update(['status' => 'rejected']);

        return back()->with('success', "Đã từ chối chủ sân {$user->full_name}.");
    }
}


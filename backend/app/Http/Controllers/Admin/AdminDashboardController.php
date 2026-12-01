<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Complaint;
use App\Models\Court;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $totalCourts = Court::count();
        $activeCourts = Court::where('status', 'approved')->where('is_active', true)->count();
        $pendingCourts = Court::where('status', 'pending')->count();

        $todayBookings = Booking::whereDate('booking_date', today())->count();
        $weekBookings = Booking::whereBetween('booking_date', [now()->startOfWeek()->format('Y-m-d'), now()->endOfWeek()->format('Y-m-d')])->count();
        $monthBookings = Booking::whereMonth('booking_date', now()->month)->whereYear('booking_date', now()->year)->count();

        $paidMonth = (int) BookingPayment::whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->where('type', '!=', 'refund')
            ->sum('amount');
        $refundMonth = (int) BookingPayment::whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->where('type', 'refund')
            ->sum('amount');
        $monthRevenue = max(0, $paidMonth - $refundMonth);

        $pendingBookingsCount = Booking::where('status', 'pending')->count();
        $pendingComplaintsCount = Complaint::where('status', 'pending')->count();

        $pendingBookings = Booking::with(['user', 'court', 'subCourt'])
            ->where('status', 'pending')
            ->latest('id')
            ->limit(8)
            ->get();

        $recentBookings = Booking::with(['user', 'court', 'subCourt'])
            ->latest('id')
            ->limit(10)
            ->get();

        // Dữ liệu biểu đồ doanh thu 7 ngày gần nhất
        $chartLabels = [];
        $chartData = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = today()->subDays($i);
            $chartLabels[] = $d->format('d/m');
            $paid = (int) BookingPayment::whereDate('paid_at', $d)->where('type', '!=', 'refund')->sum('amount');
            $refund = (int) BookingPayment::whereDate('paid_at', $d)->where('type', 'refund')->sum('amount');
            $chartData[] = max(0, $paid - $refund);
        }

        return view('admin.dashboard', compact(
            'totalCourts',
            'activeCourts',
            'pendingCourts',
            'todayBookings',
            'weekBookings',
            'monthBookings',
            'monthRevenue',
            'pendingBookingsCount',
            'pendingComplaintsCount',
            'pendingBookings',
            'recentBookings',
            'chartLabels',
            'chartData'
        ));
    }
}


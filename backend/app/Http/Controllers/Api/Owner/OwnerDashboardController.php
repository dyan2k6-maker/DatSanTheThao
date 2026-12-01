<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Court;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OwnerDashboardController extends Controller
{
    /**
     * Dashboard tổng quan cho chủ sân.
     */
    public function dashboard(Request $request): JsonResponse
    {
        $ownerId = $request->user()->id;
        $today = today();
        $monthStart = now()->startOfMonth();

        $todayRevenue = $this->sumNetPayments($ownerId, $today->copy()->startOfDay(), $today->copy()->endOfDay());
        $monthRevenue = $this->sumNetPayments($ownerId, $monthStart, now()->endOfDay());

        $pendingCount = Booking::where('owner_id', $ownerId)->where('status', 'pending')->count();
        $playingCount = Booking::where('owner_id', $ownerId)->where('status', 'checked_in')->count();
        $todayBookingsCount = Booking::where('owner_id', $ownerId)->whereDate('booking_date', $today)->count();

        $activeCourtsCount = Court::where('owner_id', $ownerId)->where('status', 'approved')->where('is_active', true)->count();
        $pendingCourtsCount = Court::where('owner_id', $ownerId)->where('status', 'pending')->count();

        $chart7Days = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = today()->subDays($i);
            $chart7Days[] = [
                'date' => $d->format('Y-m-d'),
                'label' => $d->format('d/m'),
                'revenue' => $this->sumNetPayments($ownerId, $d->copy()->startOfDay(), $d->copy()->endOfDay()),
            ];
        }

        return response()->json([
            'todayRevenue' => $todayRevenue,
            'monthRevenue' => $monthRevenue,
            'pendingBookings' => $pendingCount,
            'playingBookings' => $playingCount,
            'todayBookings' => $todayBookingsCount,
            'activeCourts' => $activeCourtsCount,
            'pendingCourts' => $pendingCourtsCount,
            'chart7Days' => $chart7Days,
        ]);
    }

    /**
     * Báo cáo doanh thu chi tiết theo kỳ (so sánh kỳ trước công bằng).
     */
    public function revenue(Request $request): JsonResponse
    {
        $ownerId = $request->user()->id;
        $period = $request->query('period', 'month');
        $offset = (int) $request->query('offset', 0);
        $courtId = $request->query('court_id');
        $method = $request->query('method');

        [$from, $to, $prevFrom, $prevTo] = $this->resolvePeriod($period, $offset, $request->query('from'), $request->query('to'));

        $actualRevenue = $this->sumNetPayments($ownerId, $from, $to, $courtId, $method);
        $prevRevenue = $this->sumNetPayments($ownerId, $prevFrom, $prevTo, $courtId, $method);

        $growthPercent = $prevRevenue > 0
            ? round((($actualRevenue - $prevRevenue) / $prevRevenue) * 100, 1)
            : null;

        $bookingQuery = Booking::where('owner_id', $ownerId)
            ->whereBetween('booking_date', [$from->format('Y-m-d'), $to->format('Y-m-d')]);

        if ($courtId) {
            $bookingQuery->where('court_id', $courtId);
        }

        $completedCount = (clone $bookingQuery)->where('status', 'completed')->count();
        $expectedRevenue = (int) (clone $bookingQuery)->whereIn('status', ['confirmed', 'checked_in', 'completed'])->sum('final_amount');
        $debtAmount = (int) (clone $bookingQuery)->whereIn('status', ['confirmed', 'checked_in', 'completed'])->sum('remaining');

        $paidBookingIds = BookingPayment::whereHas('booking', function ($q) use ($ownerId, $courtId) {
            $q->where('owner_id', $ownerId);
            if ($courtId) {
                $q->where('court_id', $courtId);
            }
        })
            ->whereBetween('paid_at', [$from, $to])
            ->where('type', '!=', 'refund')
            ->distinct('booking_id')
            ->count('booking_id');

        $avgPerBooking = $paidBookingIds > 0 ? (int) round($actualRevenue / $paidBookingIds) : null;

        $cashAmount = $this->sumNetPayments($ownerId, $from, $to, $courtId, 'cash');
        $qrAmount = $this->sumNetPayments($ownerId, $from, $to, $courtId, 'qr');

        $byCourt = Court::where('owner_id', $ownerId)->get()->map(function ($court) use ($ownerId, $from, $to, $method) {
            return [
                'courtId' => (string) $court->id,
                'courtName' => $court->name,
                'revenue' => $this->sumNetPayments($ownerId, $from, $to, (string) $court->id, $method),
            ];
        })->values()->all();

        $transactions = BookingPayment::whereHas('booking', function ($q) use ($ownerId, $courtId) {
            $q->where('owner_id', $ownerId);
            if ($courtId) {
                $q->where('court_id', $courtId);
            }
        })
            ->whereBetween('paid_at', [$from, $to])
            ->when($method, fn ($q) => $q->where('method', $method))
            ->with('booking:id,code,court_id')
            ->latest('paid_at')
            ->limit(50)
            ->get()
            ->map(fn ($p) => [
                'id' => (string) $p->id,
                'bookingId' => (string) $p->booking_id,
                'bookingCode' => $p->booking?->code,
                'type' => $p->type,
                'method' => $p->method,
                'amount' => (int) $p->amount,
                'paidAt' => $p->paid_at?->toIso8601String(),
                'note' => $p->note,
            ]);

        return response()->json([
            'period' => $period,
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'actualRevenue' => $actualRevenue,
            'previousRevenue' => $prevRevenue,
            'growthPercent' => $growthPercent,
            'expectedRevenue' => $expectedRevenue,
            'debtAmount' => $debtAmount,
            'completedBookings' => $completedCount,
            'paidBookings' => $paidBookingIds,
            'avgPerBooking' => $avgPerBooking,
            'methodBreakdown' => [
                'cash' => $cashAmount,
                'qr' => $qrAmount,
            ],
            'byCourt' => $byCourt,
            'transactions' => $transactions,
        ]);
    }

    private function sumNetPayments(int $ownerId, Carbon $from, Carbon $to, ?string $courtId = null, ?string $method = null): int
    {
        $base = BookingPayment::whereHas('booking', function ($q) use ($ownerId, $courtId) {
            $q->where('owner_id', $ownerId);
            if ($courtId) {
                $q->where('court_id', $courtId);
            }
        })
            ->whereBetween('paid_at', [$from, $to])
            ->when($method, fn ($q) => $q->where('method', $method));

        $paid = (int) (clone $base)->where('type', '!=', 'refund')->sum('amount');
        $refund = (int) (clone $base)->where('type', 'refund')->sum('amount');

        return max(0, $paid - $refund);
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: Carbon, 3: Carbon}
     */
    private function resolvePeriod(string $period, int $offset, ?string $customFrom, ?string $customTo): array
    {
        if ($period === 'custom' && $customFrom && $customTo) {
            $from = Carbon::parse($customFrom)->startOfDay();
            $to = Carbon::parse($customTo)->endOfDay();
            $days = $from->diffInDays($to) + 1;

            return [$from, $to, $from->copy()->subDays($days), $to->copy()->subDays($days)];
        }

        $now = now();
        if ($period === 'today') {
            $from = $now->copy()->addDays($offset)->startOfDay();
            $to = $from->copy()->endOfDay();

            return [$from, $to, $from->copy()->subDay(), $to->copy()->subDay()];
        }

        if ($period === 'week') {
            $from = $now->copy()->addWeeks($offset)->startOfWeek();
            $to = $offset === 0 ? $now->copy()->endOfDay() : $from->copy()->endOfWeek();
            $days = $from->diffInDays($to);

            return [$from, $to, $from->copy()->subWeek(), $from->copy()->subWeek()->addDays($days)->endOfDay()];
        }

        if ($period === 'year') {
            $from = $now->copy()->addYears($offset)->startOfYear();
            $to = $offset === 0 ? $now->copy()->endOfDay() : $from->copy()->endOfYear();
            $days = $from->diffInDays($to);

            return [$from, $to, $from->copy()->subYear(), $from->copy()->subYear()->addDays($days)->endOfDay()];
        }

        // Mặc định: month
        $from = $now->copy()->addMonths($offset)->startOfMonth();
        $to = $offset === 0 ? $now->copy()->endOfDay() : $from->copy()->endOfMonth();
        $days = $from->diffInDays($to);

        return [$from, $to, $from->copy()->subMonth(), $from->copy()->subMonth()->addDays($days)->endOfDay()];
    }
}


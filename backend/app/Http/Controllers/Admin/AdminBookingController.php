<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Services\BookingService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminBookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly PaymentService $paymentService,
    ) {}

    public function index(Request $request): View
    {
        $query = Booking::with(['user', 'court', 'subCourt'])->latest('id');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($date = $request->query('date')) {
            $query->whereDate('booking_date', $date);
        }
        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('full_name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
            });
        }

        $bookings = $query->paginate(15)->withQueryString();

        return view('admin.bookings.index', compact('bookings'));
    }

    public function show(Booking $booking): View
    {
        $booking->load(['user', 'court', 'subCourt', 'payments', 'extraCharges', 'slots']);

        return view('admin.bookings.show', compact('booking'));
    }

    public function approve(Booking $booking): RedirectResponse
    {
        try {
            $this->bookingService->transition($booking, 'confirmed');
            $booking->update(['status' => 'confirmed', 'approved_at' => now()]);

            return back()->with('success', "Đã duyệt đơn {$booking->code}.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reject(Request $request, Booking $booking): RedirectResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);
        try {
            $this->bookingService->transition($booking, 'rejected');
            $booking->update([
                'status' => 'rejected',
                'reject_reason' => $request->input('reason'),
                'rejected_at' => now(),
            ]);
            BookingSlot::where('booking_id', $booking->id)->update(['active' => null]);

            return back()->with('success', "Đã từ chối đơn {$booking->code}.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function checkIn(Booking $booking): RedirectResponse
    {
        try {
            $this->bookingService->transition($booking, 'checked_in');
            $booking->update(['status' => 'checked_in', 'checked_in_at' => now()]);

            return back()->with('success', "Đã check-in đơn {$booking->code}.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function checkOut(Booking $booking): RedirectResponse
    {
        try {
            $this->bookingService->transition($booking, 'completed');
            $booking->update([
                'status' => 'completed',
                'checked_out_at' => now(),
                'completed_at' => now(),
            ]);

            return back()->with('success', "Đã check-out hoàn thành đơn {$booking->code}.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        try {
            $this->bookingService->cancelBooking($booking, $request->user(), $request->input('reason', 'Admin hủy'));

            return back()->with('success', "Đã hủy đơn {$booking->code}.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function recordPayment(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:deposit,full,balance,extra,refund'],
            'method' => ['required', 'in:cash,qr'],
            'amount' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $this->paymentService->recordPayment(
            $booking,
            $validated['type'],
            $validated['method'],
            (int) $validated['amount'],
            $request->user()->id,
            $validated['note'] ?? null
        );

        return back()->with('success', 'Đã ghi nhận thanh toán.');
    }

    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,confirmed,checked_in,completed,cancelled,rejected,no_show'],
        ]);

        $newStatus = $validated['status'];
        $booking->update([
            'status' => $newStatus,
            'approved_at' => $newStatus === 'confirmed' ? ($booking->approved_at ?? now()) : $booking->approved_at,
            'checked_in_at' => $newStatus === 'checked_in' ? ($booking->checked_in_at ?? now()) : $booking->checked_in_at,
            'completed_at' => $newStatus === 'completed' ? ($booking->completed_at ?? now()) : $booking->completed_at,
            'cancelled_at' => $newStatus === 'cancelled' ? ($booking->cancelled_at ?? now()) : $booking->cancelled_at,
        ]);

        if (in_array($newStatus, ['cancelled', 'rejected', 'no_show'], true)) {
            BookingSlot::where('booking_id', $booking->id)->update(['active' => null]);
        }

        return back()->with('success', "Đã cập nhật trạng thái đơn {$booking->code}.");
    }
}


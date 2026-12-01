<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Services\BookingService;
use App\Services\NotificationService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class OwnerBookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly PaymentService $paymentService,
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * Danh sách đơn đặt sân của chủ sân.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        $query = Booking::where('owner_id', $request->user()->id)
            ->with(['court:id,name', 'subCourt:id,name', 'user:id,full_name,phone', 'payments', 'extraCharges'])
            ->latest('id');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($date = $request->query('date')) {
            $query->whereDate('booking_date', $date);
        }

        if ($courtId = $request->query('court_id')) {
            $query->where('court_id', $courtId);
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => BookingResource::collection($paginator->items()),
            'meta' => [
                'currentPage' => $paginator->currentPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
                'lastPage' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * Chi tiết 1 đơn đặt sân của chủ sân.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $booking = Booking::where('id', $id)
            ->where('owner_id', $request->user()->id)
            ->with(['court:id,name', 'subCourt:id,name', 'user:id,full_name,phone', 'payments', 'extraCharges'])
            ->firstOrFail();

        return response()->json([
            'data' => new BookingResource($booking),
        ]);
    }

    /**
     * Duyệt đơn (pending -> confirmed).
     */
    public function approve(Request $request, string $id): JsonResponse
    {
        $booking = Booking::where('id', $id)
            ->where('owner_id', $request->user()->id)
            ->firstOrFail();

        $this->bookingService->transition($booking, 'confirmed');

        $booking->update([
            'status' => 'confirmed',
            'approved_at' => now(),
        ]);

        $this->notificationService->send(
            $booking->user_id,
            'Đơn đặt sân đã được duyệt',
            "Đơn {$booking->code} đã được chủ sân xác nhận.",
            'booking',
            ['bookingId' => (string) $booking->id]
        );

        return response()->json([
            'message' => 'Đã duyệt đơn.',
            'data' => new BookingResource($booking->fresh(['court', 'subCourt', 'payments', 'extraCharges'])),
        ]);
    }

    /**
     * Từ chối đơn (pending -> rejected) và giải phóng slot.
     */
    public function reject(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $booking = Booking::where('id', $id)
            ->where('owner_id', $request->user()->id)
            ->firstOrFail();

        DB::transaction(function () use ($booking, $validated) {
            $this->bookingService->transition($booking, 'rejected');

            $booking->update([
                'status' => 'rejected',
                'reject_reason' => $validated['reason'],
                'rejected_at' => now(),
            ]);

            BookingSlot::where('booking_id', $booking->id)->update(['active' => null]);
        });

        $this->notificationService->send(
            $booking->user_id,
            'Đơn đặt sân bị từ chối',
            "Đơn {$booking->code} bị từ chối: {$validated['reason']}",
            'booking',
            ['bookingId' => (string) $booking->id]
        );

        return response()->json([
            'message' => 'Đã từ chối đơn.',
            'data' => new BookingResource($booking->fresh(['court', 'subCourt', 'payments', 'extraCharges'])),
        ]);
    }

    /**
     * Check-in đơn (confirmed -> checked_in). Cho phép khác ngày nhưng trả cờ dateWarning.
     */
    public function checkIn(Request $request, string $id): JsonResponse
    {
        $booking = Booking::where('id', $id)
            ->where('owner_id', $request->user()->id)
            ->firstOrFail();

        $this->bookingService->transition($booking, 'checked_in');

        $dateWarning = ! $booking->booking_date->isToday();

        $booking->update([
            'status' => 'checked_in',
            'checked_in_at' => now(),
        ]);

        return response()->json([
            'message' => 'Check-in thành công.',
            'dateWarning' => $dateWarning,
            'data' => new BookingResource($booking->fresh(['court', 'subCourt', 'payments', 'extraCharges'])),
        ]);
    }

    /**
     * Check-out đơn (checked_in -> completed). Nếu còn nợ phải thu nốt hoặc markDebt=true.
     */
    public function checkOut(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'paymentMethod' => ['nullable', 'in:cash,qr'],
            'markDebt' => ['nullable', 'boolean'],
        ]);

        $booking = Booking::where('id', $id)
            ->where('owner_id', $request->user()->id)
            ->firstOrFail();

        DB::transaction(function () use ($booking, $validated, $request) {
            $this->bookingService->transition($booking, 'completed');

            $this->paymentService->recalculate($booking);
            $booking->refresh();

            if ($booking->remaining > 0) {
                if (! empty($validated['paymentMethod'])) {
                    $this->paymentService->recordPayment(
                        $booking,
                        'balance',
                        $validated['paymentMethod'],
                        (int) $booking->remaining,
                        $request->user()->id,
                        'Thanh toán khi check-out'
                    );
                } elseif (empty($validated['markDebt'])) {
                    throw new ConflictHttpException(
                        'Đơn còn công nợ '.number_format((int) $booking->remaining).'đ. Vui lòng chọn phương thức thu tiền hoặc đánh dấu ghi nợ (markDebt=true).'
                    );
                }
            }

            $booking->update([
                'status' => 'completed',
                'checked_out_at' => now(),
                'completed_at' => now(),
            ]);
        });

        return response()->json([
            'message' => 'Check-out thành công.',
            'data' => new BookingResource($booking->fresh(['court', 'subCourt', 'payments', 'extraCharges'])),
        ]);
    }

    /**
     * Đánh dấu khách không đến (confirmed -> no_show).
     */
    public function noShow(Request $request, string $id): JsonResponse
    {
        $booking = Booking::where('id', $id)
            ->where('owner_id', $request->user()->id)
            ->firstOrFail();

        DB::transaction(function () use ($booking) {
            $this->bookingService->transition($booking, 'no_show');

            $booking->update([
                'status' => 'no_show',
                'no_show_at' => now(),
            ]);

            BookingSlot::where('booking_id', $booking->id)->update(['active' => null]);
        });

        return response()->json([
            'message' => 'Đã đánh dấu không đến.',
            'data' => new BookingResource($booking->fresh(['court', 'subCourt', 'payments', 'extraCharges'])),
        ]);
    }

    /**
     * Chủ sân hủy đơn.
     */
    public function cancel(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $booking = Booking::where('id', $id)
            ->where('owner_id', $request->user()->id)
            ->firstOrFail();

        $cancelled = $this->bookingService->cancelBooking(
            $booking,
            $request->user(),
            $validated['reason'] ?? null
        );

        return response()->json([
            'message' => 'Đã hủy đơn.',
            'data' => new BookingResource($cancelled),
        ]);
    }

    /**
     * Ghi nhận thanh toán cho đơn.
     */
    public function recordPayment(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:deposit,full,balance,extra,refund'],
            'method' => ['required', 'in:cash,qr'],
            'amount' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $booking = Booking::where('id', $id)
            ->where('owner_id', $request->user()->id)
            ->firstOrFail();

        $this->paymentService->recordPayment(
            $booking,
            $validated['type'],
            $validated['method'],
            (int) $validated['amount'],
            $request->user()->id,
            $validated['note'] ?? null
        );

        return response()->json([
            'message' => 'Ghi nhận thanh toán thành công.',
            'data' => new BookingResource($booking->fresh(['court', 'subCourt', 'payments', 'extraCharges'])),
        ]);
    }

    /**
     * Thêm phí phát sinh vào đơn.
     */
    public function addExtraCharge(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1'],
        ]);

        $booking = Booking::where('id', $id)
            ->where('owner_id', $request->user()->id)
            ->firstOrFail();

        $this->paymentService->addExtraCharge($booking, $validated['name'], (int) $validated['amount']);

        return response()->json([
            'message' => 'Đã thêm phí phát sinh.',
            'data' => new BookingResource($booking->fresh(['court', 'subCourt', 'payments', 'extraCharges'])),
        ]);
    }
}


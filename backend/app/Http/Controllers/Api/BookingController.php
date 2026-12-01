<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
    ) {}

    /**
     * Danh sách đơn đặt sân của người dùng hiện tại.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        $query = Booking::where('user_id', $request->user()->id)
            ->with(['court:id,name', 'subCourt:id,name', 'payments', 'extraCharges'])
            ->latest('id');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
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
     * Chi tiết một đơn đặt sân của người dùng.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $booking = Booking::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->with(['court:id,name', 'subCourt:id,name', 'payments', 'extraCharges'])
            ->firstOrFail();

        return response()->json([
            'data' => new BookingResource($booking),
        ]);
    }

    /**
     * Tạo đơn đặt sân mới.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'courtId' => ['required', 'integer', 'exists:courts,id'],
            'subCourtId' => ['required', 'integer', 'exists:sub_courts,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'selectedSlots' => ['required', 'array', 'min:1'],
            'selectedSlots.*' => ['required', 'date_format:H:i'],
            'paymentMethod' => ['required', 'in:cash,qr'],
            'voucherCode' => ['nullable', 'string'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $booking = $this->bookingService->createBooking($request->user(), $validated);

        return response()->json([
            'message' => 'Đặt sân thành công.',
            'data' => new BookingResource($booking),
        ], 201);
    }

    /**
     * Hủy đơn đặt sân của người dùng (kiểm tra free_cancellation_hours).
     */
    public function cancel(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $booking = Booking::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->with('court')
            ->firstOrFail();

        $freeHours = (int) ($booking->court?->free_cancellation_hours ?? 0);
        $slotStart = Carbon::parse($booking->booking_date->format('Y-m-d').' '.substr((string) $booking->start_time, 0, 5));
        $withinFreeWindow = now()->diffInHours($slotStart, false) >= $freeHours;

        $cancelled = $this->bookingService->cancelBooking(
            $booking,
            $request->user(),
            $validated['reason'] ?? null
        );

        return response()->json([
            'message' => $withinFreeWindow
                ? 'Hủy đơn thành công (trong thời hạn hủy miễn phí).'
                : 'Hủy đơn thành công (ngoài thời hạn hủy miễn phí).',
            'withinFreeCancellation' => $withinFreeWindow,
            'data' => new BookingResource($cancelled),
        ]);
    }
}


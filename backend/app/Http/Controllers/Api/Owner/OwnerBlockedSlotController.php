<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Models\BlockedSlot;
use App\Models\BookingSlot;
use App\Models\Court;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class OwnerBlockedSlotController extends Controller
{
    /**
     * Danh sách khung giờ bị khóa của chủ sân.
     */
    public function index(Request $request): JsonResponse
    {
        $query = BlockedSlot::where('owner_id', $request->user()->id)
            ->latest('block_date');

        if ($courtId = $request->query('court_id')) {
            $query->where('court_id', $courtId);
        }

        if ($date = $request->query('date')) {
            $query->whereDate('block_date', $date);
        }

        $items = $query->get()->map(fn (BlockedSlot $b) => [
            'id' => (string) $b->id,
            'courtId' => (string) $b->court_id,
            'subCourtId' => $b->sub_court_id ? (string) $b->sub_court_id : null,
            'date' => $b->block_date?->format('Y-m-d'),
            'fromTime' => substr((string) $b->from_time, 0, 5),
            'toTime' => substr((string) $b->to_time, 0, 5),
            'reason' => $b->reason,
            'type' => $b->type,
        ]);

        return response()->json(['data' => $items]);
    }

    /**
     * Khóa khung giờ mới (chặn khóa đè lên đơn đang hoạt động).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'courtId' => ['required', 'integer'],
            'subCourtId' => ['nullable', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'fromTime' => ['required', 'date_format:H:i'],
            'toTime' => ['required', 'date_format:H:i', 'after:fromTime'],
            'reason' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'in:maintenance,fixed_customer,offline_booking'],
        ]);

        $court = Court::where('id', $validated['courtId'])
            ->where('owner_id', $request->user()->id)
            ->firstOrFail();

        $subCourtIds = $validated['subCourtId']
            ? [$validated['subCourtId']]
            : $court->subCourts()->pluck('id')->all();

        $hasActiveBooking = BookingSlot::whereIn('sub_court_id', $subCourtIds)
            ->whereDate('slot_date', $validated['date'])
            ->where('active', true)
            ->where('start_time', '<', $validated['toTime'])
            ->where('end_time', '>', $validated['fromTime'])
            ->exists();

        if ($hasActiveBooking) {
            throw new ConflictHttpException('Không thể khóa vì đang có đơn đặt sân hoạt động trong khung giờ này.');
        }

        $blocked = BlockedSlot::create([
            'court_id' => $court->id,
            'sub_court_id' => $validated['subCourtId'] ?? null,
            'owner_id' => $request->user()->id,
            'block_date' => $validated['date'],
            'from_time' => $validated['fromTime'],
            'to_time' => $validated['toTime'],
            'reason' => $validated['reason'] ?? null,
            'type' => $validated['type'] ?? 'maintenance',
        ]);

        return response()->json([
            'message' => 'Đã khóa khung giờ.',
            'data' => [
                'id' => (string) $blocked->id,
                'courtId' => (string) $blocked->court_id,
                'subCourtId' => $blocked->sub_court_id ? (string) $blocked->sub_court_id : null,
                'date' => $blocked->block_date?->format('Y-m-d'),
                'fromTime' => substr((string) $blocked->from_time, 0, 5),
                'toTime' => substr((string) $blocked->to_time, 0, 5),
                'reason' => $blocked->reason,
                'type' => $blocked->type,
            ],
        ], 201);
    }

    /**
     * Mở khóa khung giờ.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        BlockedSlot::where('id', $id)
            ->where('owner_id', $request->user()->id)
            ->firstOrFail()
            ->delete();

        return response()->json(['message' => 'Đã mở khóa khung giờ.']);
    }
}


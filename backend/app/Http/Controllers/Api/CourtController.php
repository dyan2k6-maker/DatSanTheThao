<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourtResource;
use App\Http\Resources\ReviewResource;
use App\Models\BlockedSlot;
use App\Models\BookingSlot;
use App\Models\Court;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourtController extends Controller
{
    /**
     * Danh sách sân công khai (chỉ sân approved, is_active, hỗ trợ lọc, tìm kiếm, Haversine, phân trang).
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        $query = Court::query()
            ->where('status', 'approved')
            ->where('is_active', true)
            ->with(['subCourts' => fn ($q) => $q->where('is_active', true), 'priceRules']);

        if ($sport = $request->query('sport')) {
            $query->where('sport', $sport);
        }

        if ($courtType = $request->query('court_type')) {
            $query->where('type', $courtType);
        }

        if ($surface = $request->query('surface')) {
            $query->where('surface', $surface);
        }

        if ($minRating = $request->query('min_rating')) {
            $query->where('rating', '>=', (float) $minRating);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($minPrice = $request->query('min_price')) {
            $query->whereHas('priceRules', fn ($q) => $q->where('price', '>=', (int) $minPrice));
        }

        if ($maxPrice = $request->query('max_price')) {
            $query->whereHas('priceRules', fn ($q) => $q->where('price', '<=', (int) $maxPrice));
        }

        $lat = $request->query('lat');
        $lng = $request->query('lng');
        $radius = (float) $request->query('radius', 10);

        if ($lat !== null && $lng !== null) {
            $latF = (float) $lat;
            $lngF = (float) $lng;

            // Bounding box sơ bộ để tận dụng index lat/lng
            $latDelta = $radius / 111.0;
            $lngDelta = $radius / (111.0 * max(cos(deg2rad($latF)), 0.01));

            $query->whereBetween('lat', [$latF - $latDelta, $latF + $latDelta])
                ->whereBetween('lng', [$lngF - $lngDelta, $lngF + $lngDelta]);

            $haversine = '(6371 * acos(least(1, cos(radians(?)) * cos(radians(lat)) * cos(radians(lng) - radians(?)) + sin(radians(?)) * sin(radians(lat)))))';
            $query->selectRaw("courts.*, {$haversine} AS distance_km", [$latF, $lngF, $latF])
                ->having('distance_km', '<=', $radius);
        }

        $sort = $request->query('sort', 'rating');
        match ($sort) {
            'nearest' => ($lat !== null && $lng !== null)
                ? $query->orderBy('distance_km')
                : $query->orderByDesc('rating'),
            'price_asc' => $query->withMin('priceRules', 'price')->orderBy('price_rules_min_price'),
            'price_desc' => $query->withMax('priceRules', 'price')->orderByDesc('price_rules_max_price'),
            default => $query->orderByDesc('rating')->orderByDesc('review_count'),
        };

        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => CourtResource::collection($paginator->items()),
            'meta' => [
                'currentPage' => $paginator->currentPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
                'lastPage' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * Chi tiết một sân công khai (404 nếu chưa duyệt hoặc bị ẩn).
     */
    public function show(string $id): JsonResponse
    {
        $court = Court::where('id', $id)
            ->where('status', 'approved')
            ->where('is_active', true)
            ->with(['subCourts' => fn ($q) => $q->where('is_active', true), 'priceRules'])
            ->firstOrFail();

        return response()->json([
            'data' => new CourtResource($court),
        ]);
    }

    /**
     * Danh sách đánh giá của sân.
     */
    public function reviews(Request $request, string $id): JsonResponse
    {
        $court = Court::where('id', $id)
            ->where('status', 'approved')
            ->where('is_active', true)
            ->firstOrFail();

        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $paginator = $court->reviews()
            ->with('user:id,full_name,avatar')
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'data' => ReviewResource::collection($paginator->items()),
            'meta' => [
                'currentPage' => $paginator->currentPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
                'lastPage' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * Kiểm tra tình trạng trống/đã đặt/bị khóa/đã qua giờ của từng sân con theo ngày.
     */
    public function availability(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $court = Court::where('id', $id)
            ->where('status', 'approved')
            ->where('is_active', true)
            ->with(['subCourts' => fn ($q) => $q->where('is_active', true), 'priceRules'])
            ->firstOrFail();

        $date = $validated['date'] ?? now()->format('Y-m-d');
        $carbonDate = Carbon::parse($date);
        $isToday = $carbonDate->isToday();
        $isPastDate = $carbonDate->isBefore(today());
        $dayType = $carbonDate->isWeekend() ? 'weekend' : 'weekday';

        $slotMinutes = max((int) ($court->slot_duration_minutes ?: 60), 30);
        $open = Carbon::parse("{$date} ".substr((string) $court->open_time, 0, 5));
        $close = Carbon::parse("{$date} ".substr((string) $court->close_time, 0, 5));

        $subCourtIds = $court->subCourts->pluck('id')->all();

        $bookedSlots = BookingSlot::whereIn('sub_court_id', $subCourtIds)
            ->whereDate('slot_date', $date)
            ->where('active', true)
            ->get(['sub_court_id', 'start_time']);

        $blockedSlots = BlockedSlot::where('court_id', $court->id)
            ->whereDate('block_date', $date)
            ->get(['sub_court_id', 'from_time', 'to_time', 'reason']);

        $rules = $court->priceRules->sortByDesc('priority');

        $subCourtAvailability = $court->subCourts->map(function ($subCourt) use (
            $open,
            $close,
            $slotMinutes,
            $dayType,
            $rules,
            $bookedSlots,
            $blockedSlots,
            $isToday,
            $isPastDate
        ) {
            $slots = [];
            $cursor = $open->copy();

            while ($cursor->copy()->addMinutes($slotMinutes)->lte($close)) {
                $startStr = $cursor->format('H:i');
                $endStr = $cursor->copy()->addMinutes($slotMinutes)->format('H:i');

                // Tìm giá theo bảng giá (khớp day_type hoặc all)
                $matchedRule = $rules->first(function ($r) use ($dayType, $startStr) {
                    $rStart = substr((string) $r->start_time, 0, 5);
                    $rEnd = substr((string) $r->end_time, 0, 5);

                    return ($r->day_type === $dayType || $r->day_type === 'all')
                        && $startStr >= $rStart
                        && $startStr < $rEnd;
                });

                $price = $matchedRule ? (int) $matchedRule->price : 0;

                // Xác định trạng thái khung giờ
                $status = 'available';
                $isBooked = $bookedSlots->contains(function ($b) use ($subCourt, $startStr) {
                    return (int) $b->sub_court_id === (int) $subCourt->id
                        && substr((string) $b->start_time, 0, 5) === $startStr;
                });

                $isBlocked = $blockedSlots->contains(function ($bl) use ($subCourt, $startStr) {
                    $sameSub = $bl->sub_court_id === null || (int) $bl->sub_court_id === (int) $subCourt->id;
                    $bStart = substr((string) $bl->from_time, 0, 5);
                    $bEnd = substr((string) $bl->to_time, 0, 5);

                    return $sameSub && $startStr >= $bStart && $startStr < $bEnd;
                });

                if ($isPastDate || ($isToday && $startStr <= now()->format('H:i'))) {
                    $status = 'past';
                } elseif ($isBlocked) {
                    $status = 'blocked';
                } elseif ($isBooked) {
                    $status = 'booked';
                }

                $slots[] = [
                    'startTime' => $startStr,
                    'endTime' => $endStr,
                    'price' => $price,
                    'status' => $status,
                ];

                $cursor->addMinutes($slotMinutes);
            }

            return [
                'subCourtId' => (string) $subCourt->id,
                'subCourtName' => $subCourt->name,
                'slots' => $slots,
            ];
        })->values()->all();

        return response()->json([
            'courtId' => (string) $court->id,
            'date' => $date,
            'slotDurationMinutes' => $slotMinutes,
            'subCourts' => $subCourtAvailability,
        ]);
    }
}

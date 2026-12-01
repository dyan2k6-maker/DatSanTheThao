<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourtResource;
use App\Models\Booking;
use App\Models\Court;
use App\Models\CourtPriceRule;
use App\Models\SubCourt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class OwnerCourtController extends Controller
{
    /**
     * Danh sách sân của chủ sân hiện tại.
     */
    public function index(Request $request): JsonResponse
    {
        $courts = Court::where('owner_id', $request->user()->id)
            ->with(['subCourts', 'priceRules'])
            ->latest('id')
            ->get();

        return response()->json([
            'data' => CourtResource::collection($courts),
        ]);
    }

    /**
     * Chi tiết 1 sân của chủ sân.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $court = Court::where('id', $id)
            ->where('owner_id', $request->user()->id)
            ->with(['subCourts', 'priceRules'])
            ->firstOrFail();

        return response()->json([
            'data' => new CourtResource($court),
        ]);
    }

    /**
     * Tạo sân mới (luôn ở trạng thái pending chờ admin duyệt).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sport' => ['required', 'string', 'max:50'],
            'type' => ['nullable', 'string', 'max:100'],
            'surface' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'address' => ['required', 'string', 'max:500'],
            'lat' => ['nullable', 'numeric'],
            'lng' => ['nullable', 'numeric'],
            'images' => ['nullable', 'array'],
            'amenities' => ['nullable', 'array'],
            'attrs' => ['nullable', 'array'],
            'depositPercent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'freeCancellationHours' => ['nullable', 'integer', 'min:0'],
            'openTime' => ['required', 'date_format:H:i'],
            'closeTime' => ['required', 'date_format:H:i'],
            'slotDurationMinutes' => ['nullable', 'integer', 'min:30', 'max:180'],
            'subCourts' => ['required', 'array', 'min:1'],
            'subCourts.*' => ['required', 'string', 'max:100'],
        ]);

        $court = Court::create([
            'owner_id' => $request->user()->id,
            'name' => $validated['name'],
            'sport' => $validated['sport'],
            'type' => $validated['type'] ?? null,
            'surface' => $validated['surface'] ?? null,
            'description' => $validated['description'] ?? null,
            'address' => $validated['address'],
            'lat' => $validated['lat'] ?? null,
            'lng' => $validated['lng'] ?? null,
            'images' => $validated['images'] ?? [],
            'amenities' => $validated['amenities'] ?? [],
            'attrs' => $validated['attrs'] ?? [],
            'deposit_percent' => $validated['depositPercent'] ?? 30,
            'free_cancellation_hours' => $validated['freeCancellationHours'] ?? 24,
            'open_time' => $validated['openTime'],
            'close_time' => $validated['closeTime'],
            'slot_duration_minutes' => $validated['slotDurationMinutes'] ?? 60,
            'status' => 'pending',
            'is_active' => false,
        ]);

        foreach ($validated['subCourts'] as $scName) {
            SubCourt::create([
                'court_id' => $court->id,
                'name' => $scName,
                'is_active' => true,
            ]);
        }

        return response()->json([
            'message' => 'Tạo sân thành công, đang chờ quản trị viên duyệt.',
            'data' => new CourtResource($court->load(['subCourts', 'priceRules'])),
        ], 201);
    }

    /**
     * Cập nhật thông tin sân. Nếu sửa trường quan trọng → đưa về pending.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $court = Court::where('id', $id)
            ->where('owner_id', $request->user()->id)
            ->firstOrFail();

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'sport' => ['sometimes', 'string', 'max:50'],
            'type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'surface' => ['sometimes', 'nullable', 'string', 'max:100'],
            'description' => ['sometimes', 'nullable', 'string'],
            'address' => ['sometimes', 'string', 'max:500'],
            'lat' => ['sometimes', 'nullable', 'numeric'],
            'lng' => ['sometimes', 'nullable', 'numeric'],
            'images' => ['sometimes', 'array'],
            'amenities' => ['sometimes', 'array'],
            'attrs' => ['sometimes', 'array'],
            'depositPercent' => ['sometimes', 'integer', 'min:0', 'max:100'],
            'freeCancellationHours' => ['sometimes', 'integer', 'min:0'],
            'openTime' => ['sometimes', 'date_format:H:i'],
            'closeTime' => ['sometimes', 'date_format:H:i'],
        ]);

        $criticalFields = ['name', 'address', 'lat', 'lng', 'sport', 'images'];
        $needsReapproval = false;
        foreach ($criticalFields as $field) {
            if (array_key_exists($field, $validated) && $validated[$field] !== $court->{$field}) {
                $needsReapproval = true;
                break;
            }
        }

        $court->update([
            'name' => $validated['name'] ?? $court->name,
            'sport' => $validated['sport'] ?? $court->sport,
            'type' => array_key_exists('type', $validated) ? $validated['type'] : $court->type,
            'surface' => array_key_exists('surface', $validated) ? $validated['surface'] : $court->surface,
            'description' => array_key_exists('description', $validated) ? $validated['description'] : $court->description,
            'address' => $validated['address'] ?? $court->address,
            'lat' => array_key_exists('lat', $validated) ? $validated['lat'] : $court->lat,
            'lng' => array_key_exists('lng', $validated) ? $validated['lng'] : $court->lng,
            'images' => $validated['images'] ?? $court->images,
            'amenities' => $validated['amenities'] ?? $court->amenities,
            'attrs' => $validated['attrs'] ?? $court->attrs,
            'deposit_percent' => $validated['depositPercent'] ?? $court->deposit_percent,
            'free_cancellation_hours' => $validated['freeCancellationHours'] ?? $court->free_cancellation_hours,
            'open_time' => $validated['openTime'] ?? $court->open_time,
            'close_time' => $validated['closeTime'] ?? $court->close_time,
            'status' => $needsReapproval ? 'pending' : $court->status,
        ]);

        return response()->json([
            'message' => $needsReapproval
                ? 'Cập nhật thành công. Sân đã chuyển về trạng thái chờ duyệt do thay đổi thông tin quan trọng.'
                : 'Cập nhật thông tin sân thành công.',
            'data' => new CourtResource($court->fresh(['subCourts', 'priceRules'])),
        ]);
    }

    /**
     * Bật/tắt hoạt động sân (chỉ khi sân đã được duyệt).
     */
    public function toggleActive(Request $request, string $id): JsonResponse
    {
        $court = Court::where('id', $id)
            ->where('owner_id', $request->user()->id)
            ->firstOrFail();

        if ($court->status !== 'approved') {
            throw new ConflictHttpException('Chỉ có thể bật/tắt sân đã được duyệt.');
        }

        $court->update(['is_active' => ! $court->is_active]);

        return response()->json([
            'message' => $court->is_active ? 'Đã mở hoạt động sân.' : 'Đã tạm ẩn sân.',
            'isActive' => (bool) $court->is_active,
        ]);
    }

    /**
     * Xóa mềm sân (chặn nếu còn đơn confirmed/checked_in sắp tới).
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $court = Court::where('id', $id)
            ->where('owner_id', $request->user()->id)
            ->firstOrFail();

        $hasActiveBookings = Booking::where('court_id', $court->id)
            ->whereIn('status', ['confirmed', 'checked_in'])
            ->whereDate('booking_date', '>=', today())
            ->exists();

        if ($hasActiveBookings) {
            throw new ConflictHttpException('Không thể xóa sân khi vẫn còn đơn đã xác nhận hoặc đang thi đấu.');
        }

        $court->delete();

        return response()->json([
            'message' => 'Đã xóa sân.',
        ]);
    }

    /**
     * Thêm quy tắc giá cho sân (kiểm tra không chồng khung giờ cùng loại ngày).
     */
    public function storePriceRule(Request $request, string $id): JsonResponse
    {
        $court = Court::where('id', $id)
            ->where('owner_id', $request->user()->id)
            ->firstOrFail();

        $validated = $request->validate([
            'dayType' => ['required', 'in:weekday,weekend,all'],
            'startTime' => ['required', 'date_format:H:i'],
            'endTime' => ['required', 'date_format:H:i', 'after:startTime'],
            'price' => ['required', 'integer', 'min:0'],
            'label' => ['nullable', 'string', 'max:100'],
        ]);

        $overlap = CourtPriceRule::where('court_id', $court->id)
            ->where('day_type', $validated['dayType'])
            ->where('start_time', '<', $validated['endTime'])
            ->where('end_time', '>', $validated['startTime'])
            ->exists();

        if ($overlap) {
            throw new ConflictHttpException('Khung giờ bị chồng lấn với quy tắc giá hiện có.');
        }

        $rule = CourtPriceRule::create([
            'court_id' => $court->id,
            'day_type' => $validated['dayType'],
            'start_time' => $validated['startTime'],
            'end_time' => $validated['endTime'],
            'price' => $validated['price'],
            'label' => $validated['label'] ?? null,
        ]);

        return response()->json([
            'message' => 'Đã thêm quy tắc giá.',
            'data' => [
                'id' => (string) $rule->id,
                'dayType' => $rule->day_type,
                'startTime' => substr((string) $rule->start_time, 0, 5),
                'endTime' => substr((string) $rule->end_time, 0, 5),
                'price' => (int) $rule->price,
                'label' => $rule->label,
            ],
        ], 201);
    }

    /**
     * Xóa quy tắc giá.
     */
    public function destroyPriceRule(Request $request, string $id, string $ruleId): JsonResponse
    {
        $court = Court::where('id', $id)
            ->where('owner_id', $request->user()->id)
            ->firstOrFail();

        CourtPriceRule::where('id', $ruleId)
            ->where('court_id', $court->id)
            ->firstOrFail()
            ->delete();

        return response()->json([
            'message' => 'Đã xóa quy tắc giá.',
        ]);
    }
}


<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviewService,
    ) {}

    /**
     * Tạo đánh giá mới cho đơn đã check-in hoặc hoàn thành.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bookingId' => ['required', 'integer', 'exists:bookings,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'tags' => ['nullable', 'array'],
            'images' => ['nullable', 'array'],
        ]);

        $review = $this->reviewService->create($request->user(), $validated);

        return response()->json([
            'message' => 'Đánh giá thành công.',
            'data' => new ReviewResource($review),
        ], 201);
    }

    /**
     * Cập nhật đánh giá của chính mình.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $review = Review::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $validated = $request->validate([
            'rating' => ['sometimes', 'integer', 'min:1', 'max:5'],
            'comment' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'tags' => ['sometimes', 'array'],
            'images' => ['sometimes', 'array'],
        ]);

        $updated = $this->reviewService->update($review, $validated);

        return response()->json([
            'message' => 'Cập nhật đánh giá thành công.',
            'data' => new ReviewResource($updated),
        ]);
    }

    /**
     * Xóa đánh giá của chính mình.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $review = Review::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $this->reviewService->delete($review);

        return response()->json([
            'message' => 'Đã xóa đánh giá.',
        ]);
    }
}


<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ReviewService
{
    /**
     * Tạo đánh giá cho đơn đã checked_in hoặc completed (mỗi đơn tối đa 1 đánh giá).
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Review
    {
        return DB::transaction(function () use ($user, $data) {
            $booking = Booking::where('id', $data['bookingId'])
                ->where('user_id', $user->id)
                ->firstOrFail();

            if (! in_array($booking->status, ['checked_in', 'completed'], true)) {
                throw new ConflictHttpException('Chỉ có thể đánh giá đơn đã check-in hoặc hoàn thành.');
            }

            if (Review::where('booking_id', $booking->id)->exists()) {
                throw new ConflictHttpException('Đơn đặt sân này đã được đánh giá.');
            }

            $review = Review::create([
                'court_id' => $booking->court_id,
                'booking_id' => $booking->id,
                'user_id' => $user->id,
                'rating' => (int) $data['rating'],
                'comment' => $data['comment'] ?? null,
                'tags' => $data['tags'] ?? [],
                'images' => $data['images'] ?? [],
                'is_edited' => false,
            ]);

            $this->recalculateCourtRating($booking->court_id);

            return $review->load('user:id,full_name,avatar');
        });
    }

    /**
     * Cập nhật đánh giá của chính mình.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Review $review, array $data): Review
    {
        return DB::transaction(function () use ($review, $data) {
            $review->update([
                'rating' => $data['rating'] ?? $review->rating,
                'comment' => array_key_exists('comment', $data) ? $data['comment'] : $review->comment,
                'tags' => array_key_exists('tags', $data) ? $data['tags'] : $review->tags,
                'images' => array_key_exists('images', $data) ? $data['images'] : $review->images,
                'is_edited' => true,
            ]);

            $this->recalculateCourtRating($review->court_id);

            return $review->fresh('user:id,full_name,avatar');
        });
    }

    /**
     * Xóa đánh giá và tính lại điểm sao của sân.
     */
    public function delete(Review $review): void
    {
        DB::transaction(function () use ($review) {
            $courtId = $review->court_id;
            $review->delete();
            $this->recalculateCourtRating($courtId);
        });
    }

    /**
     * Tính lại rating trung bình và review_count của sân.
     */
    private function recalculateCourtRating(int $courtId): void
    {
        $stats = Review::where('court_id', $courtId)
            ->selectRaw('COUNT(*) as cnt, COALESCE(AVG(rating), 0) as avg_rating')
            ->first();

        Court::where('id', $courtId)->update([
            'review_count' => (int) ($stats->cnt ?? 0),
            'rating' => round((float) ($stats->avg_rating ?? 0), 2),
        ]);
    }
}


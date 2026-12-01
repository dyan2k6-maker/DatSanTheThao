<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Review;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $completedBookings = Booking::where('status', 'completed')->take(10)->get();

        $comments = [
            5 => [
                'Mặt sân rất êm, đèn sáng đều không bị chói. Bãi xe rộng rãi!',
                'Sân đẹp, sạch sẽ, chủ sân hỗ trợ cực kỳ nhiệt tình.',
                'Chất lượng sân chuẩn thi đấu, giá hợp lý, sẽ quay lại thường xuyên.',
            ],
            4 => [
                'Sân tốt, trải nghiệm hài lòng, cuối tuần hơi đông một chút.',
                'Đặt lịch nhanh gọn, check-in QR tiện lợi.',
            ],
            3 => [
                'Sân ổn trong tầm giá, cần vệ sinh thêm khu vực phòng thay đồ.',
            ],
        ];

        foreach ($completedBookings as $idx => $booking) {
            $rating = match ($idx % 5) {
                0, 1, 2 => 5,
                3 => 4,
                default => 3,
            };

            $pool = $comments[$rating];
            $comment = $pool[$idx % count($pool)];

            Review::create([
                'booking_id' => $booking->id,
                'court_id' => $booking->court_id,
                'user_id' => $booking->user_id,
                'rating' => $rating,
                'comment' => $comment,
                'status' => ($idx === 9) ? 'hidden' : 'approved',
            ]);
        }
    }
}


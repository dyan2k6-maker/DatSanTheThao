<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Complaint;
use Illuminate\Database\Seeder;

class ComplaintSeeder extends Seeder
{
    public function run(): void
    {
        $bookings = Booking::take(3)->get();
        if ($bookings->isEmpty()) {
            return;
        }

        $samples = [
            [
                'content' => 'Chủ sân từ chối lịch đặt sát giờ nhưng tiền cọc chưa thấy hoàn trả.',
                'status' => 'new',
                'admin_note' => 'Đang liên hệ chủ sân để kiểm tra giao dịch hoàn tiền cọc.',
            ],
            [
                'content' => 'Đèn sân số 2 bị chớp liên tục trong khung giờ tối gây ảnh hưởng trận đấu.',
                'status' => 'in_progress',
                'admin_note' => 'Chủ sân đã tiếp nhận và hẹn kiểm tra lại hệ thống điện.',
            ],
            [
                'content' => 'Áp nhầm mã giảm giá nhưng vẫn bị trừ đủ tiền cọc tại quầy.',
                'status' => 'resolved',
                'admin_note' => 'Đã đối soát và hoàn lại phần chênh lệch cho khách hàng.',
            ],
        ];

        foreach ($samples as $idx => $sample) {
            $booking = $bookings[$idx % $bookings->count()];
            Complaint::create([
                'booking_id' => $booking->id,
                'user_id' => $booking->user_id,
                'owner_id' => $booking->owner_id,
                'content' => $sample['content'],
                'status' => $sample['status'],
                'admin_note' => $sample['admin_note'],
            ]);
        }
    }
}


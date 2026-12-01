<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Tournament;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Seeder;

class UserNotificationSeeder extends Seeder
{
    public function run(): void
    {
        $user1 = User::where('email', 'trongnghia@gmail.com')->first();
        $owner1 = User::where('email', 'chusan.minh@datsan.vn')->first();
        $owner2 = User::where('email', 'chusan.phong@datsan.vn')->first();
        $booking = Booking::first();
        $court = Court::where('status', 'approved')->first();
        $tour = Tournament::where('status', 'open')->first();

        $notifications = [
            [
                'user_id' => $user1?->id,
                'related_type' => $booking ? Booking::class : null,
                'related_id' => $booking?->id,
                'title' => 'Đặt sân thành công 🎉',
                'body' => 'Lịch đặt sân của bạn đã được xác nhận. Mở mã QR khi tới sân nhé!',
                'type' => 'booking_confirmed',
                'is_read' => false,
            ],
            [
                'user_id' => $user1?->id,
                'related_type' => $booking ? Booking::class : null,
                'related_id' => $booking?->id,
                'title' => 'Đã gửi yêu cầu đặt sân ⏳',
                'body' => 'Yêu cầu đặt sân của bạn đang chờ chủ sân duyệt.',
                'type' => 'booking_pending',
                'is_read' => true,
            ],
            [
                'user_id' => $owner1?->id,
                'related_type' => $booking ? Booking::class : null,
                'related_id' => $booking?->id,
                'title' => 'Có lịch đặt sân mới 📋',
                'body' => 'Khách hàng vừa đặt lịch sân hôm nay. Vui lòng kiểm tra và duyệt.',
                'type' => 'booking_new',
                'is_read' => false,
            ],
            [
                'user_id' => $owner1?->id,
                'related_type' => $court ? Court::class : null,
                'related_id' => $court?->id,
                'title' => 'Sân của bạn đã được duyệt! 🎉',
                'body' => 'Cụm sân của bạn đã được Ban quản trị phê duyệt và hiển thị công khai.',
                'type' => 'court_approved',
                'is_read' => true,
            ],
            [
                'user_id' => $owner1?->id,
                'related_type' => $tour ? Tournament::class : null,
                'related_id' => $tour?->id,
                'title' => 'Giải đấu đã được phê duyệt! 🏆',
                'body' => 'Giải đấu của bạn đã được duyệt, các đội có thể bắt đầu đăng ký.',
                'type' => 'tournament_approved',
                'is_read' => false,
            ],
            [
                'user_id' => $owner2?->id,
                'related_type' => null,
                'related_id' => null,
                'title' => 'Đối soát & Quyết toán hoàn tất 💵',
                'body' => 'Hệ thống đã chuyển khoản doanh thu kỳ đối soát vào tài khoản ngân hàng của bạn.',
                'type' => 'settlement_success',
                'is_read' => false,
            ],
        ];

        foreach ($notifications as $item) {
            UserNotification::create($item);
        }
    }
}


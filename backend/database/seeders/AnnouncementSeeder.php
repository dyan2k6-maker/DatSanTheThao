<?php

namespace Database\Seeders;

use App\Models\Announcement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class AnnouncementSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'title' => 'GIẢM ĐẾN 20% GIỜ VÀNG',
                'body' => 'Áp dụng cho mọi cụm sân đặt trước 17h hôm nay. Dùng mã GIAMGIA10 hoặc CUOITUAN20 khi thanh toán.',
                'type' => 'promotion',
                'is_active' => true,
                'starts_at' => Carbon::now()->subDays(5),
                'ends_at' => Carbon::now()->addDays(30),
            ],
            [
                'title' => 'GIẢI BÓNG ĐÁ MÙA XUÂN 2026',
                'body' => 'Tổng giải thưởng 15.000.000đ + Cúp Vô Địch. Đăng ký đội ngay trong mục Giải đấu!',
                'type' => 'event',
                'is_active' => true,
                'starts_at' => Carbon::now()->subDays(3),
                'ends_at' => Carbon::now()->addDays(20),
            ],
            [
                'title' => 'Bảo trì hệ thống đối soát định kỳ',
                'body' => 'Hệ thống đối soát tự động tạm bảo trì từ 02:00 đến 03:00 sáng Chủ nhật.',
                'type' => 'maintenance',
                'is_active' => false,
                'starts_at' => Carbon::now()->subDays(15),
                'ends_at' => Carbon::now()->subDays(10),
            ],
        ];

        foreach ($items as $item) {
            Announcement::create($item);
        }
    }
}


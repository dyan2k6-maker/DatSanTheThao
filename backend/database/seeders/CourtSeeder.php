<?php

namespace Database\Seeders;

use App\Models\Court;
use App\Models\CourtPriceRule;
use App\Models\SubCourt;
use App\Models\User;
use Illuminate\Database\Seeder;

class CourtSeeder extends Seeder
{
    public function run(): void
    {
        $ownerMinh = User::where('email', 'chusan.minh@datsan.vn')->firstOrFail();
        $ownerPhong = User::where('email', 'chusan.phong@datsan.vn')->firstOrFail();
        $ownerTung = User::where('email', 'chusan.tung@datsan.vn')->firstOrFail();
        $ownerBao = User::where('email', 'chusan.bao@datsan.vn')->firstOrFail();

        $courtsData = [
            [
                'owner_id' => $ownerMinh->id,
                'name' => 'Sân Bóng Đá Mini Chảo Lửa 7 Người',
                'sport' => 'football',
                'type' => 'Sân 7 người',
                'surface' => 'Cỏ nhân tạo',
                'description' => 'Cụm 4 sân bóng đá mini 7 người chuẩn FIFA, cỏ sợi gân êm ái, thoát nước nhanh, dàn đèn LED cao áp chống chói.',
                'address' => '30 Phan Thúc Duyện, Phường 4, Tân Bình, TP.HCM',
                'lat' => 10.8038,
                'lng' => 106.6612,
                'images' => [
                    'https://images.unsplash.com/photo-1529900748604-07564a03e7a6?w=800',
                    'https://images.unsplash.com/photo-1574629810360-7efbbe195018?w=800',
                ],
                'amenities' => ['parking', 'canteen', 'wifi', 'shower', 'light', 'rent_gear', 'tribune', 'first_aid'],
                'attrs' => [
                    'courtType' => 'Sân 7 người',
                    'surface' => 'Cỏ nhân tạo',
                    'dimension' => '50x30m (Sân 7 chuẩn)',
                    'environment' => 'Ngoài trời',
                    'lighting' => true,
                    'rentGear' => true,
                    'hasTribune' => true,
                ],
                'deposit_percent' => 30,
                'free_cancellation_hours' => 4,
                'open_time' => '06:00:00',
                'close_time' => '23:00:00',
                'slot_duration_minutes' => 60,
                'rating' => 4.80,
                'review_count' => 156,
                'status' => 'approved',
                'is_active' => true,
                'sub_courts' => ['Sân 7A1', 'Sân 7A2', 'Sân 7B1', 'Sân 7B2'],
                'price_rules' => [
                    ['from_time' => '06:00:00', 'to_time' => '16:00:00', 'price' => 300000, 'label' => 'Giờ thường ban ngày'],
                    ['from_time' => '16:00:00', 'to_time' => '21:00:00', 'price' => 480000, 'label' => 'Giờ vàng buổi tối'],
                    ['from_time' => '21:00:00', 'to_time' => '23:00:00', 'price' => 350000, 'label' => 'Giờ đêm'],
                ],
            ],
            [
                'owner_id' => $ownerMinh->id,
                'name' => 'Sân Cầu Lông Chảo Lửa Center',
                'sport' => 'badminton',
                'type' => 'Sân tiêu chuẩn',
                'surface' => 'Sàn cao su thảm PVC',
                'description' => 'Nhà thi đấu cầu lông 6 thảm PVC chuyên dụng 5 lớp, trần cao 11m thoáng gió, đèn LED chống chói 500 Lux.',
                'address' => '30 Phan Thúc Duyện, Phường 4, Tân Bình, TP.HCM',
                'lat' => 10.8035,
                'lng' => 106.6615,
                'images' => [
                    'https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?w=800',
                    'https://images.unsplash.com/photo-1613918108466-292b78a8ef95?w=800',
                ],
                'amenities' => ['parking', 'canteen', 'wifi', 'shower', 'light', 'rent_gear'],
                'attrs' => [
                    'surface' => 'Sàn cao su thảm PVC',
                    'courtType' => 'Sân đơn & đôi tiêu chuẩn BWF',
                    'ceilingHeight' => '10m - 12m (Chuẩn giải đấu BWF)',
                    'antiGlareLighting' => true,
                    'isIndoor' => true,
                    'racketRental' => true,
                ],
                'deposit_percent' => 30,
                'free_cancellation_hours' => 2,
                'open_time' => '06:00:00',
                'close_time' => '23:00:00',
                'slot_duration_minutes' => 60,
                'rating' => 4.90,
                'review_count' => 98,
                'status' => 'approved',
                'is_active' => true,
                'sub_courts' => ['Sân CL 01', 'Sân CL 02', 'Sân CL 03', 'Sân CL 04'],
                'price_rules' => [
                    ['from_time' => '06:00:00', 'to_time' => '17:00:00', 'price' => 120000, 'label' => 'Giờ thường'],
                    ['from_time' => '17:00:00', 'to_time' => '22:00:00', 'price' => 170000, 'label' => 'Giờ cao điểm'],
                    ['from_time' => '22:00:00', 'to_time' => '23:00:00', 'price' => 130000, 'label' => 'Giờ muộn'],
                ],
            ],
            [
                'owner_id' => $ownerMinh->id,
                'name' => 'Sân Pickleball Chảo Lửa Pro',
                'sport' => 'pickleball',
                'type' => 'Sân tiêu chuẩn',
                'surface' => 'Sân cứng Acrylic',
                'description' => 'Cụm 3 sân Pickleball mới khánh thành với mặt sân Acrylic 5 lớp chuẩn USAPA, mái che cao thoáng.',
                'address' => '30 Phan Thúc Duyện, Phường 4, Tân Bình, TP.HCM',
                'lat' => 10.8041,
                'lng' => 106.6609,
                'images' => [
                    'https://images.unsplash.com/photo-1622279457486-62dcc4a431d6?w=800',
                ],
                'amenities' => ['parking', 'canteen', 'wifi', 'shower', 'light', 'rent_gear', 'first_aid'],
                'attrs' => [
                    'surface' => 'Sân cứng Acrylic 5 lớp',
                    'environment' => 'Có mái che thoáng khí',
                    'courtCountStandard' => 3,
                    'portableNet' => true,
                    'paddleRental' => true,
                ],
                'deposit_percent' => 30,
                'free_cancellation_hours' => 4,
                'open_time' => '06:00:00',
                'close_time' => '23:00:00',
                'slot_duration_minutes' => 60,
                'rating' => 4.70,
                'review_count' => 64,
                'status' => 'approved',
                'is_active' => true,
                'sub_courts' => ['Sân PB 01', 'Sân PB 02', 'Sân PB 03'],
                'price_rules' => [
                    ['from_time' => '06:00:00', 'to_time' => '16:00:00', 'price' => 160000, 'label' => 'Ban ngày'],
                    ['from_time' => '16:00:00', 'to_time' => '22:00:00', 'price' => 240000, 'label' => 'Giờ vàng tối'],
                    ['from_time' => '22:00:00', 'to_time' => '23:00:00', 'price' => 180000, 'label' => 'Giờ đêm'],
                ],
            ],
            [
                'owner_id' => $ownerPhong->id,
                'name' => 'Sân Bóng Đá Mini 5 Người Sao Vàng',
                'sport' => 'football',
                'type' => 'Sân 5 người',
                'surface' => 'Cỏ nhân tạo',
                'description' => 'Sân bóng mini 5 người trung tâm Quận 10, cỏ nhân tạo đạt chuẩn châu Âu.',
                'address' => '238 Đường 3/2, Phường 12, Quận 10, TP.HCM',
                'lat' => 10.7712,
                'lng' => 106.6738,
                'images' => [
                    'https://images.unsplash.com/photo-1574629810360-7efbbe195018?w=800',
                ],
                'amenities' => ['parking', 'canteen', 'wifi', 'shower', 'light', 'rent_gear'],
                'attrs' => [
                    'courtType' => 'Sân 5 người',
                    'surface' => 'Cỏ nhân tạo',
                    'dimension' => '40x20m (Tiêu chuẩn 5)',
                    'environment' => 'Ngoài trời',
                ],
                'deposit_percent' => 20,
                'free_cancellation_hours' => 2,
                'open_time' => '06:00:00',
                'close_time' => '23:00:00',
                'slot_duration_minutes' => 60,
                'rating' => 4.60,
                'review_count' => 112,
                'status' => 'approved',
                'is_active' => true,
                'sub_courts' => ['Sân 5A', 'Sân 5B', 'Sân 5C'],
                'price_rules' => [
                    ['from_time' => '06:00:00', 'to_time' => '16:00:00', 'price' => 200000, 'label' => 'Giờ thường'],
                    ['from_time' => '16:00:00', 'to_time' => '21:00:00', 'price' => 340000, 'label' => 'Giờ vàng'],
                    ['from_time' => '21:00:00', 'to_time' => '23:00:00', 'price' => 240000, 'label' => 'Giờ khuya'],
                ],
            ],
            [
                'owner_id' => $ownerPhong->id,
                'name' => 'Sân Bóng Rổ Sao Vàng Arena',
                'sport' => 'basketball',
                'type' => 'Sân 5x5',
                'surface' => 'Sàn gỗ chuyên dụng',
                'description' => 'Sân bóng rổ trong nhà sàn gỗ Maple tiêu chuẩn NBA, bảng điểm điện tử hiện đại.',
                'address' => '238 Đường 3/2, Phường 12, Quận 10, TP.HCM',
                'lat' => 10.7715,
                'lng' => 106.6741,
                'images' => [
                    'https://images.unsplash.com/photo-1546519638-68e109498ffc?w=800',
                ],
                'amenities' => ['parking', 'canteen', 'wifi', 'shower', 'light', 'rent_gear', 'tribune'],
                'attrs' => [
                    'courtType' => 'Sân Full Court 5x5 chuẩn FIBA',
                    'surface' => 'Sàn gỗ Maple chuyên dụng',
                    'environment' => 'Trong nhà',
                    'hoopCount' => 2,
                    'digitalScoreboard' => true,
                ],
                'deposit_percent' => 30,
                'free_cancellation_hours' => 4,
                'open_time' => '06:00:00',
                'close_time' => '23:00:00',
                'slot_duration_minutes' => 60,
                'rating' => 4.90,
                'review_count' => 88,
                'status' => 'approved',
                'is_active' => true,
                'sub_courts' => ['Sân Rổ Full 01', 'Sân Rổ 3x3 VIP'],
                'price_rules' => [
                    ['from_time' => '06:00:00', 'to_time' => '17:00:00', 'price' => 250000, 'label' => 'Giờ thường'],
                    ['from_time' => '17:00:00', 'to_time' => '22:00:00', 'price' => 380000, 'label' => 'Giờ cao điểm'],
                    ['from_time' => '22:00:00', 'to_time' => '23:00:00', 'price' => 280000, 'label' => 'Giờ muộn'],
                ],
            ],
            [
                'owner_id' => $ownerPhong->id,
                'name' => 'Sân Tennis Sao Vàng Club',
                'sport' => 'tennis',
                'type' => 'Sân cứng',
                'surface' => 'Sân cứng Acrylic',
                'description' => 'Sân tennis cứng Acrylic tiêu chuẩn ITF, có máy bắn bóng tự động.',
                'address' => '238 Đường 3/2, Phường 12, Quận 10, TP.HCM',
                'lat' => 10.7718,
                'lng' => 106.6735,
                'images' => [
                    'https://images.unsplash.com/photo-1554068865-24cecd4e34b8?w=800',
                ],
                'amenities' => ['parking', 'canteen', 'wifi', 'shower', 'light', 'rent_gear'],
                'attrs' => [
                    'surface' => 'Sân cứng Acrylic',
                    'courtType' => 'Sân đôi tiêu chuẩn',
                    'environment' => 'Ngoài trời',
                    'nightLights' => true,
                ],
                'deposit_percent' => 30,
                'free_cancellation_hours' => 4,
                'open_time' => '06:00:00',
                'close_time' => '23:00:00',
                'slot_duration_minutes' => 60,
                'rating' => 4.80,
                'review_count' => 74,
                'status' => 'approved',
                'is_active' => true,
                'sub_courts' => ['Sân Tennis T1', 'Sân Tennis T2'],
                'price_rules' => [
                    ['from_time' => '06:00:00', 'to_time' => '16:00:00', 'price' => 220000, 'label' => 'Giờ sáng - trưa'],
                    ['from_time' => '16:00:00', 'to_time' => '22:00:00', 'price' => 350000, 'label' => 'Giờ bật đèn'],
                    ['from_time' => '22:00:00', 'to_time' => '23:00:00', 'price' => 250000, 'label' => 'Giờ đêm'],
                ],
            ],
            [
                'owner_id' => $ownerTung->id,
                'name' => 'CLB Cầu Lông Arena Cầu Giấy',
                'sport' => 'badminton',
                'type' => 'Sân tiêu chuẩn',
                'surface' => 'Sàn cao su thảm PVC',
                'description' => 'Sân cầu lông cao cấp khu Cầu Giấy, 5 thảm PVC mới 100%, ánh sáng chuẩn thi đấu.',
                'address' => '15 Lê Văn Lương, Trung Hòa, Cầu Giấy, Hà Nội',
                'lat' => 21.0045,
                'lng' => 105.8034,
                'images' => [
                    'https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?w=800',
                ],
                'amenities' => ['parking', 'canteen', 'wifi', 'shower', 'light', 'rent_gear'],
                'attrs' => [
                    'surface' => 'Sàn cao su thảm PVC',
                    'courtType' => 'Sân đơn & đôi tiêu chuẩn BWF',
                    'isIndoor' => true,
                ],
                'deposit_percent' => 30,
                'free_cancellation_hours' => 2,
                'open_time' => '06:00:00',
                'close_time' => '23:00:00',
                'slot_duration_minutes' => 60,
                'rating' => 4.80,
                'review_count' => 92,
                'status' => 'approved',
                'is_active' => true,
                'sub_courts' => ['Sân CG 1', 'Sân CG 2', 'Sân CG 3'],
                'price_rules' => [
                    ['from_time' => '06:00:00', 'to_time' => '17:00:00', 'price' => 130000, 'label' => 'Giờ thường'],
                    ['from_time' => '17:00:00', 'to_time' => '22:00:00', 'price' => 180000, 'label' => 'Giờ cao điểm'],
                    ['from_time' => '22:00:00', 'to_time' => '23:00:00', 'price' => 140000, 'label' => 'Giờ muộn'],
                ],
            ],
            [
                'owner_id' => $ownerBao->id,
                'name' => 'Sân Diamond Pickleball Tây Hồ',
                'sport' => 'pickleball',
                'type' => 'Sân tiêu chuẩn',
                'surface' => 'Sân cứng Acrylic',
                'description' => 'Sân mới hoàn thiện tại quận Tây Hồ, đang chờ kiểm định nghiệm thu.',
                'address' => '88 Hoàng Hoa Thám, Tây Hồ, Hà Nội',
                'lat' => 21.0412,
                'lng' => 105.8198,
                'images' => [
                    'https://images.unsplash.com/photo-1622279457486-62dcc4a431d6?w=800',
                ],
                'amenities' => ['parking', 'wifi', 'light', 'shower'],
                'attrs' => [
                    'surface' => 'Sân cứng Acrylic 5 lớp',
                    'environment' => 'Ngoài trời',
                ],
                'deposit_percent' => 30,
                'free_cancellation_hours' => 4,
                'open_time' => '06:00:00',
                'close_time' => '22:00:00',
                'slot_duration_minutes' => 60,
                'rating' => 5.00,
                'review_count' => 0,
                'status' => 'pending',
                'is_active' => true,
                'sub_courts' => ['Sân Diamond 1', 'Sân Diamond 2'],
                'price_rules' => [
                    ['from_time' => '06:00:00', 'to_time' => '17:00:00', 'price' => 160000, 'label' => 'Ban ngày'],
                    ['from_time' => '17:00:00', 'to_time' => '22:00:00', 'price' => 210000, 'label' => 'Buổi tối'],
                ],
            ],
            [
                'owner_id' => $ownerPhong->id,
                'name' => 'Sân Cầu Lông Sao Vàng Quận 7',
                'sport' => 'badminton',
                'type' => 'Sân tiêu chuẩn',
                'surface' => 'Sàn cao su thảm PVC',
                'description' => 'Chi nhánh cầu lông mới tại Quận 7, đang hoàn thiện giấy phép PCCC.',
                'address' => '102 Nguyễn Thị Thập, Tân Phú, Quận 7, TP.HCM',
                'lat' => 10.7412,
                'lng' => 106.7188,
                'images' => [
                    'https://images.unsplash.com/photo-1626224583764-f87db24ac4ea?w=800',
                ],
                'amenities' => ['parking', 'light'],
                'attrs' => [
                    'surface' => 'Sàn cao su thảm PVC',
                    'isIndoor' => true,
                ],
                'deposit_percent' => 30,
                'free_cancellation_hours' => 2,
                'open_time' => '06:00:00',
                'close_time' => '22:00:00',
                'slot_duration_minutes' => 60,
                'rating' => 0.00,
                'review_count' => 0,
                'status' => 'rejected',
                'reject_reason' => 'Ảnh chụp mặt sân không rõ ràng và biên bản an toàn PCCC cơ sở chưa hoàn thiện.',
                'is_active' => false,
                'sub_courts' => ['Sân Q7-1', 'Sân Q7-2'],
                'price_rules' => [
                    ['from_time' => '06:00:00', 'to_time' => '17:00:00', 'price' => 140000, 'label' => 'Giá ban ngày'],
                    ['from_time' => '17:00:00', 'to_time' => '22:00:00', 'price' => 180000, 'label' => 'Giá buổi tối'],
                ],
            ],
        ];

        foreach ($courtsData as $item) {
            $subCourts = $item['sub_courts'];
            $priceRules = $item['price_rules'];
            unset($item['sub_courts'], $item['price_rules']);

            $court = Court::create($item);

            foreach ($subCourts as $scName) {
                SubCourt::create([
                    'court_id' => $court->id,
                    'name' => $scName,
                    'is_active' => true,
                ]);
            }

            foreach ($priceRules as $rule) {
                CourtPriceRule::create([
                    'court_id' => $court->id,
                    'from_time' => $rule['from_time'],
                    'to_time' => $rule['to_time'],
                    'price' => $rule['price'],
                    'label' => $rule['label'],
                ]);
            }
        }
    }
}


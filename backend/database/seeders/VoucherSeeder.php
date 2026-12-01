<?php

namespace Database\Seeders;

use App\Models\Voucher;
use Illuminate\Database\Seeder;

class VoucherSeeder extends Seeder
{
    public function run(): void
    {
        $vouchers = [
            [
                'code' => 'GIAMGIA10',
                'discount_percent' => 10,
                'discount_amount' => null,
                'max_discount' => 50000,
                'min_order' => 150000,
                'expires_at' => '2026-12-31',
                'title' => 'Giảm 10% đơn đặt sân',
                'description' => 'Áp dụng cho mọi môn thể thao từ 150k (tối đa 50k)',
                'is_active' => true,
            ],
            [
                'code' => 'SINHVIEN15',
                'discount_percent' => 15,
                'discount_amount' => null,
                'max_discount' => 70000,
                'min_order' => 100000,
                'expires_at' => '2026-12-31',
                'title' => 'Ưu đãi sinh viên 15%',
                'description' => 'Dành riêng cho sinh viên thể thao năng động',
                'is_active' => true,
            ],
            [
                'code' => 'DATSAN50K',
                'discount_percent' => null,
                'discount_amount' => 50000,
                'max_discount' => 50000,
                'min_order' => 300000,
                'expires_at' => '2026-12-15',
                'title' => 'Giảm ngay 50.000đ',
                'description' => 'Áp dụng cho đơn đặt sân trên 300.000đ',
                'is_active' => true,
            ],
            [
                'code' => 'CUOITUAN20',
                'discount_percent' => 20,
                'discount_amount' => null,
                'max_discount' => 80000,
                'min_order' => 200000,
                'expires_at' => '2026-12-31',
                'title' => 'Cuối tuần rực lửa giảm 20%',
                'description' => 'Ưu đãi đặc biệt cho các trận giao hữu cuối tuần',
                'is_active' => true,
            ],
            [
                'code' => 'HE2025',
                'discount_percent' => null,
                'discount_amount' => 30000,
                'max_discount' => 30000,
                'min_order' => 150000,
                'expires_at' => '2025-09-01',
                'title' => 'Ưu đãi mùa hè (Đã hết hạn)',
                'description' => 'Mã khuyến mãi cũ đã quá hạn sử dụng',
                'is_active' => false,
            ],
            [
                'code' => 'NEWUSER30K',
                'discount_percent' => null,
                'discount_amount' => 30000,
                'max_discount' => 30000,
                'min_order' => 120000,
                'expires_at' => '2027-03-31',
                'title' => 'Chào bạn mới - Giảm 30K',
                'description' => 'Dành cho khách hàng đặt sân lần đầu tiên',
                'is_active' => true,
            ],
        ];

        foreach ($vouchers as $v) {
            Voucher::create($v);
        }
    }
}


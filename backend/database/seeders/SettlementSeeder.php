<?php

namespace Database\Seeders;

use App\Models\Court;
use App\Models\Settlement;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class SettlementSeeder extends Seeder
{
    public function run(): void
    {
        $ownerMinh = User::where('email', 'chusan.minh@datsan.vn')->first();
        $ownerPhong = User::where('email', 'chusan.phong@datsan.vn')->first();
        $ownerTung = User::where('email', 'chusan.tung@datsan.vn')->first();

        $courtMinh = $ownerMinh ? Court::where('owner_id', $ownerMinh->id)->first() : null;
        $courtPhong = $ownerPhong ? Court::where('owner_id', $ownerPhong->id)->first() : null;

        $items = [
            [
                'owner_id' => $ownerMinh?->id,
                'court_id' => $courtMinh?->id,
                'period_start' => Carbon::now()->subDays(30)->toDateString(),
                'period_end' => Carbon::now()->subDays(16)->toDateString(),
                'gross_amount' => 12500000,
                'platform_fee' => 1250000,
                'net_payout' => 11250000,
                'ref_code' => 'CK-DS261101',
                'status' => 'settled',
                'settled_at' => Carbon::now()->subDays(14),
                'note' => 'Quyết toán kỳ 1 tháng 11/2026 cho Cụm Sân Chảo Lửa',
            ],
            [
                'owner_id' => $ownerMinh?->id,
                'court_id' => $courtMinh?->id,
                'period_start' => Carbon::now()->subDays(15)->toDateString(),
                'period_end' => Carbon::today()->toDateString(),
                'gross_amount' => 9800000,
                'platform_fee' => 980000,
                'net_payout' => 8820000,
                'ref_code' => null,
                'status' => 'pending',
                'settled_at' => null,
                'note' => 'Chờ đối soát kỳ 2 tháng 11/2026',
            ],
            [
                'owner_id' => $ownerPhong?->id,
                'court_id' => $courtPhong?->id,
                'period_start' => Carbon::now()->subDays(30)->toDateString(),
                'period_end' => Carbon::now()->subDays(16)->toDateString(),
                'gross_amount' => 8400000,
                'platform_fee' => 840000,
                'net_payout' => 7560000,
                'ref_code' => 'CK-DS261102',
                'status' => 'settled',
                'settled_at' => Carbon::now()->subDays(13),
                'note' => 'Đã chuyển khoản VietQR/Techcombank cho Sao Vàng Sport',
            ],
            [
                'owner_id' => $ownerTung?->id,
                'court_id' => null,
                'period_start' => Carbon::now()->subDays(15)->toDateString(),
                'period_end' => Carbon::today()->toDateString(),
                'gross_amount' => 6200000,
                'platform_fee' => 620000,
                'net_payout' => 5580000,
                'ref_code' => null,
                'status' => 'pending',
                'settled_at' => null,
                'note' => 'Tổng hợp doanh thu Arena Hà Nội chờ chi trả',
            ],
        ];

        foreach ($items as $item) {
            if ($item['owner_id']) {
                Settlement::create($item);
            }
        }
    }
}


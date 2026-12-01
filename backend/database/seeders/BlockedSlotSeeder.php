<?php

namespace Database\Seeders;

use App\Models\BlockedSlot;
use App\Models\Court;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class BlockedSlotSeeder extends Seeder
{
    public function run(): void
    {
        $court1 = Court::with('subCourts')->where('name', 'Sân Bóng Đá Mini Chảo Lửa 7 Người')->first();
        $court4 = Court::with('subCourts')->where('name', 'Sân Bóng Đá Mini 5 Người Sao Vàng')->first();
        $court2 = Court::with('subCourts')->where('name', 'Sân Cầu Lông Chảo Lửa Center')->first();

        $rows = [];

        if ($court1 && $court1->subCourts->count() >= 2) {
            $rows[] = [
                'court_id' => $court1->id,
                'sub_court_id' => $court1->subCourts[0]->id,
                'owner_id' => $court1->owner_id,
                'block_date' => Carbon::today()->toDateString(),
                'from_time' => '14:00:00',
                'to_time' => '16:00:00',
                'reason' => 'Bảo trì dàn đèn cao áp',
                'type' => 'maintenance',
            ];
            $rows[] = [
                'court_id' => $court1->id,
                'sub_court_id' => $court1->subCourts[1]->id,
                'owner_id' => $court1->owner_id,
                'block_date' => Carbon::today()->toDateString(),
                'from_time' => '17:00:00',
                'to_time' => '19:00:00',
                'reason' => 'Đội bóng FC Bách Khoa thuê cố định tháng',
                'type' => 'fixed',
            ];
        }

        if ($court4 && $court4->subCourts->count() >= 2) {
            $rows[] = [
                'court_id' => $court4->id,
                'sub_court_id' => $court4->subCourts[1]->id,
                'owner_id' => $court4->owner_id,
                'block_date' => Carbon::tomorrow()->toDateString(),
                'from_time' => '18:00:00',
                'to_time' => '20:00:00',
                'reason' => 'Lớp năng khiếu bóng đá thiếu nhi',
                'type' => 'fixed',
            ];
        }

        if ($court2 && $court2->subCourts->count() >= 1) {
            $rows[] = [
                'court_id' => $court2->id,
                'sub_court_id' => $court2->subCourts[0]->id,
                'owner_id' => $court2->owner_id,
                'block_date' => Carbon::tomorrow()->toDateString(),
                'from_time' => '09:00:00',
                'to_time' => '11:00:00',
                'reason' => 'Vệ sinh và dán lại vạch thảm PVC',
                'type' => 'maintenance',
            ];
        }

        foreach ($rows as $row) {
            BlockedSlot::create($row);
        }
    }
}


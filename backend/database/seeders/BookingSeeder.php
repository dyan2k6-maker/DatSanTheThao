<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BookingExtraCharge;
use App\Models\BookingPayment;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class BookingSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::where('role', 'user')->where('status', 'active')->get();
        $courts = Court::with(['subCourts', 'priceRules'])->where('status', 'approved')->get();
        $vouchers = Voucher::where('is_active', true)->get();

        if ($users->isEmpty() || $courts->isEmpty()) {
            return;
        }

        // Track used active slots to guarantee no collision on (sub_court_id, slot_date, start_time, active=1)
        $usedActiveSlots = [];
        $today = Carbon::today();
        $codeCounter = 1001;

        // 32 bookings covering all 7 statuses
        $statusPool = [
            'pending', 'pending', 'pending', 'pending',
            'confirmed', 'confirmed', 'confirmed', 'confirmed', 'confirmed',
            'checked_in', 'checked_in', 'checked_in',
            'completed', 'completed', 'completed', 'completed', 'completed', 'completed',
            'completed', 'completed', 'completed', 'completed', 'completed', 'completed',
            'cancelled', 'cancelled', 'cancelled',
            'rejected', 'rejected',
            'no_show', 'no_show', 'no_show',
        ];

        $hours = [7, 8, 9, 15, 17, 18, 19, 20, 21];

        foreach ($statusPool as $idx => $status) {
            $user = $users[$idx % $users->count()];
            $court = $courts[$idx % $courts->count()];
            $subCourt = $court->subCourts[$idx % $court->subCourts->count()];

            // Determine date offset based on status
            if ($idx < 4) {
                $targetDate = $today->copy(); // Today's bookings for immediate demo
            } elseif (in_array($status, ['pending', 'confirmed'])) {
                $targetDate = $today->copy()->addDays(($idx % 4) + 1);
            } elseif ($status === 'checked_in') {
                $targetDate = $today->copy();
            } else {
                $targetDate = $today->copy()->subDays(($idx % 25) + 2);
            }

            $dateStr = $targetDate->toDateString();

            // Pick a non-colliding start hour (and 1 or 2 hour duration)
            $durationHours = ($idx % 5 === 0) ? 2 : 1;
            $startHour = $hours[$idx % count($hours)];

            while (true) {
                $conflict = false;
                for ($h = 0; $h < $durationHours; $h++) {
                    $key = "{$subCourt->id}|{$dateStr}|" . ($startHour + $h);
                    if (isset($usedActiveSlots[$key])) {
                        $conflict = true;
                        break;
                    }
                }
                if (!$conflict && ($startHour + $durationHours) <= 23) {
                    break;
                }
                $targetDate->subDay();
                $dateStr = $targetDate->toDateString();
                $startHour = 7 + (($startHour + 1) % 14);
            }

            $isReleased = in_array($status, ['cancelled', 'rejected']);
            if (!$isReleased) {
                for ($h = 0; $h < $durationHours; $h++) {
                    $usedActiveSlots["{$subCourt->id}|{$dateStr}|" . ($startHour + $h)] = true;
                }
            }

            $startTimeStr = sprintf('%02d:00:00', $startHour);
            $endTimeStr = sprintf('%02d:00:00', $startHour + $durationHours);

            // Compute price per hour from court price rules
            $slotItems = [];
            $totalPrice = 0;
            for ($h = 0; $h < $durationHours; $h++) {
                $slotFrom = sprintf('%02d:00:00', $startHour + $h);
                $slotTo = sprintf('%02d:00:00', $startHour + $h + 1);
                $price = 200000;
                foreach ($court->priceRules as $rule) {
                    if ($slotFrom >= $rule->from_time && $slotFrom < $rule->to_time) {
                        $price = $rule->price;
                        break;
                    }
                }
                $totalPrice += $price;
                $slotItems[] = [
                    'from' => substr($slotFrom, 0, 5),
                    'to' => substr($slotTo, 0, 5),
                    'price' => $price,
                ];
            }

            // Apply voucher on every 4th booking
            $voucher = ($idx % 4 === 0 && $vouchers->isNotEmpty()) ? $vouchers[$idx % $vouchers->count()] : null;
            $discountAmount = 0;
            if ($voucher && $totalPrice >= $voucher->min_order) {
                if ($voucher->discount_percent) {
                    $discountAmount = (int) min($voucher->max_discount, round($totalPrice * $voucher->discount_percent / 100));
                } elseif ($voucher->discount_amount) {
                    $discountAmount = (int) min($voucher->max_discount, $voucher->discount_amount);
                }
            } else {
                $voucher = null;
            }

            $finalAmount = max(0, $totalPrice - $discountAmount);
            $deposit = (int) round($finalAmount * ($court->deposit_percent / 100));
            $paymentMethod = ($idx % 3 === 0) ? 'cash' : 'qr';

            $code = sprintf('DS-%s-%d', $targetDate->format('ymd'), $codeCounter++);

            // Timestamps consistent with status
            $createdAt = $targetDate->copy()->subHours(rand(3, 24));
            $approvedAt = in_array($status, ['confirmed', 'checked_in', 'completed', 'no_show'])
                ? $createdAt->copy()->addMinutes(20)
                : null;
            $checkedInAt = in_array($status, ['checked_in', 'completed'])
                ? $targetDate->copy()->setTime($startHour, 0)
                : null;
            $checkedOutAt = ($status === 'completed')
                ? $targetDate->copy()->setTime($startHour + $durationHours, 0)
                : null;
            $completedAt = ($status === 'completed') ? $checkedOutAt->copy() : null;
            $cancelledAt = ($status === 'cancelled') ? $createdAt->copy()->addHours(1) : null;
            $rejectedAt = ($status === 'rejected') ? $createdAt->copy()->addMinutes(30) : null;
            $noShowAt = ($status === 'no_show') ? $targetDate->copy()->setTime($startHour, 30) : null;

            $booking = Booking::create([
                'code' => $code,
                'user_id' => $user->id,
                'court_id' => $court->id,
                'sub_court_id' => $subCourt->id,
                'owner_id' => $court->owner_id,
                'booking_date' => $dateStr,
                'start_time' => $startTimeStr,
                'end_time' => $endTimeStr,
                'selected_slots' => $slotItems,
                'total_price' => $totalPrice,
                'deposit' => $deposit,
                'voucher_id' => $voucher?->id,
                'voucher_code' => $voucher?->code,
                'discount_amount' => $discountAmount,
                'final_amount' => $finalAmount,
                'amount_paid' => 0,
                'remaining' => $finalAmount,
                'payment_method' => $paymentMethod,
                'payment_status' => 'unpaid',
                'status' => $status,
                'note' => ($idx % 3 === 0) ? 'Nhờ chuẩn bị giúp nước lạnh và áo bib' : null,
                'reject_reason' => ($status === 'rejected') ? 'Sân bảo trì đột xuất hệ thống đèn' : null,
                'cancel_reason' => ($status === 'cancelled') ? 'Đội bận việc đột xuất xin hủy lịch' : null,
                'cancelled_by' => ($status === 'cancelled') ? 'user' : null,
                'qr_payload' => json_encode(['code' => $code, 'courtId' => $court->id]),
                'approved_at' => $approvedAt,
                'checked_in_at' => $checkedInAt,
                'checked_out_at' => $checkedOutAt,
                'completed_at' => $completedAt,
                'cancelled_at' => $cancelledAt,
                'rejected_at' => $rejectedAt,
                'no_show_at' => $noShowAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            // Create hourly BookingSlot records
            foreach ($slotItems as $slot) {
                BookingSlot::create([
                    'booking_id' => $booking->id,
                    'sub_court_id' => $subCourt->id,
                    'slot_date' => $dateStr,
                    'start_time' => $slot['from'] . ':00',
                    'end_time' => $slot['to'] . ':00',
                    'price' => $slot['price'],
                    'active' => $isReleased ? null : true,
                ]);
            }

            // Extra charges on checked_in or every 3rd completed booking
            $extraTotal = 0;
            if ($status === 'checked_in' || ($status === 'completed' && $idx % 3 === 0)) {
                $charges = [
                    ['name' => '4 chai nước suối Aquafina', 'amount' => 40000],
                    ['name' => 'Thuê dụng cụ thi đấu', 'amount' => 50000],
                ];
                foreach ($charges as $ch) {
                    BookingExtraCharge::create([
                        'booking_id' => $booking->id,
                        'name' => $ch['name'],
                        'amount' => $ch['amount'],
                        'charged_at' => $checkedInAt ?? $targetDate->copy()->setTime($startHour, 15),
                    ]);
                    $extraTotal += $ch['amount'];
                }
            }

            // Payments & payment_status calculation
            $totalDue = $finalAmount + $extraTotal;
            $amountPaid = 0;
            $paymentStatus = 'unpaid';

            if ($status === 'completed') {
                if ($paymentMethod === 'qr') {
                    BookingPayment::create([
                        'booking_id' => $booking->id,
                        'type' => 'full',
                        'method' => 'qr',
                        'amount' => $finalAmount,
                        'paid_at' => $createdAt->copy()->addMinutes(5),
                        'note' => 'Thanh toán trực tuyến mã QR',
                    ]);
                    $amountPaid += $finalAmount;
                    if ($extraTotal > 0) {
                        BookingPayment::create([
                            'booking_id' => $booking->id,
                            'type' => 'extra',
                            'method' => 'cash',
                            'amount' => $extraTotal,
                            'paid_at' => $completedAt,
                            'note' => 'Thu tiền phát sinh tại sân',
                            'recorded_by' => 'Chủ sân',
                        ]);
                        $amountPaid += $extraTotal;
                    }
                } else {
                    BookingPayment::create([
                        'booking_id' => $booking->id,
                        'type' => 'full',
                        'method' => 'cash',
                        'amount' => $totalDue,
                        'paid_at' => $completedAt,
                        'note' => 'Thu tiền mặt khi check-out',
                        'recorded_by' => 'Chủ sân',
                    ]);
                    $amountPaid = $totalDue;
                }
                $paymentStatus = 'paid';
            } elseif (in_array($status, ['confirmed', 'checked_in'])) {
                if ($paymentMethod === 'qr') {
                    BookingPayment::create([
                        'booking_id' => $booking->id,
                        'type' => 'full',
                        'method' => 'qr',
                        'amount' => $finalAmount,
                        'paid_at' => $createdAt->copy()->addMinutes(5),
                        'note' => 'Thanh toán trước qua QR',
                    ]);
                    $amountPaid = $finalAmount;
                    $paymentStatus = ($extraTotal > 0) ? 'partial' : 'paid';
                } else {
                    BookingPayment::create([
                        'booking_id' => $booking->id,
                        'type' => 'deposit',
                        'method' => 'cash',
                        'amount' => $deposit,
                        'paid_at' => $approvedAt ?? $createdAt,
                        'note' => 'Tiền cọc giữ sân',
                        'recorded_by' => 'Chủ sân',
                    ]);
                    $amountPaid = $deposit;
                    $paymentStatus = 'partial';
                }
            } elseif ($status === 'cancelled' && $paymentMethod === 'qr') {
                BookingPayment::create([
                    'booking_id' => $booking->id,
                    'type' => 'full',
                    'method' => 'qr',
                    'amount' => $finalAmount,
                    'paid_at' => $createdAt->copy()->addMinutes(5),
                    'note' => 'Thanh toán QR trước khi hủy',
                ]);
                BookingPayment::create([
                    'booking_id' => $booking->id,
                    'type' => 'refund',
                    'method' => 'qr',
                    'amount' => $finalAmount,
                    'paid_at' => $cancelledAt,
                    'note' => 'Hoàn tiền do hủy đúng hạn',
                ]);
                $amountPaid = 0;
                $paymentStatus = 'refunded';
            }

            $booking->update([
                'amount_paid' => $amountPaid,
                'remaining' => max(0, $totalDue - $amountPaid),
                'payment_status' => $paymentStatus,
            ]);
        }
    }
}


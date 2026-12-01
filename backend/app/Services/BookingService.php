<?php

namespace App\Services;

use App\Models\BlockedSlot;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\SubCourt;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class BookingService
{
    /**
     * Máy trạng thái hợp lệ của đơn đặt sân.
     *
     * @var array<string, array<int, string>>
     */
    public const TRANSITIONS = [
        'pending' => ['confirmed', 'rejected', 'cancelled'],
        'confirmed' => ['checked_in', 'cancelled', 'no_show'],
        'checked_in' => ['completed'],
        'completed' => [],
        'cancelled' => [],
        'rejected' => [],
        'no_show' => [],
    ];

    public function __construct(
        private readonly PricingService $pricingService,
        private readonly PaymentService $paymentService,
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * Kiểm tra và chuyển trạng thái đơn đặt sân.
     */
    public function transition(Booking $booking, string $toStatus): void
    {
        $allowed = self::TRANSITIONS[$booking->status] ?? [];
        if (! in_array($toStatus, $allowed, true)) {
            throw new ConflictHttpException(
                "Không thể chuyển trạng thái đơn từ '{$booking->status}' sang '{$toStatus}'."
            );
        }
    }

    /**
     * Tạo đơn đặt sân mới trong transaction, chống đặt trùng bằng unique index.
     *
     * @param  array<string, mixed>  $data
     */
    public function createBooking(User $user, array $data): Booking
    {
        return DB::transaction(function () use ($user, $data) {
            $court = Court::where('id', $data['courtId'])
                ->where('status', 'approved')
                ->where('is_active', true)
                ->firstOrFail();

            $subCourt = SubCourt::where('id', $data['subCourtId'])
                ->where('court_id', $court->id)
                ->where('is_active', true)
                ->firstOrFail();

            $date = $data['date'];
            $slots = array_values(array_unique($data['selectedSlots']));
            sort($slots);

            $slotMinutes = max((int) ($court->slot_duration_minutes ?: 60), 30);
            $this->validateSlots($date, $slots, $slotMinutes, $court, $subCourt);

            // Tính giá từng khung giờ trên server
            $pricing = $this->pricingService->calculateSlotsPrice($court, $date, $slots);
            $totalPrice = $pricing['totalPrice'];

            // Áp dụng voucher nếu có
            $voucherId = null;
            $voucherCode = null;
            $discountAmount = 0;

            if (! empty($data['voucherCode'])) {
                $applied = $this->pricingService->applyVoucher($data['voucherCode'], $totalPrice);
                $voucherId = $applied['voucher']->id;
                $voucherCode = $applied['voucher']->code;
                $discountAmount = $applied['discountAmount'];
            }

            $finalAmount = max(0, $totalPrice - $discountAmount);
            $deposit = (int) floor($finalAmount * ((int) $court->deposit_percent) / 100);

            $startTime = $slots[0];
            $endTime = Carbon::parse("{$date} ".end($slots))->addMinutes($slotMinutes)->format('H:i');

            $paymentMethod = $data['paymentMethod'];
            $qrSimulated = filter_var(env('PAYMENT_QR_SIMULATED', true), FILTER_VALIDATE_BOOLEAN);
            $isQrPaid = $paymentMethod === 'qr' && $qrSimulated;

            $booking = Booking::create([
                'code' => $this->generateUniqueCode(),
                'user_id' => $user->id,
                'court_id' => $court->id,
                'sub_court_id' => $subCourt->id,
                'owner_id' => $court->owner_id,
                'booking_date' => $date,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'selected_slots' => $slots,
                'total_price' => $totalPrice,
                'deposit' => $deposit,
                'voucher_id' => $voucherId,
                'voucher_code' => $voucherCode,
                'discount_amount' => $discountAmount,
                'final_amount' => $finalAmount,
                'amount_paid' => 0,
                'remaining' => $finalAmount,
                'payment_method' => $paymentMethod,
                'payment_status' => 'unpaid',
                'status' => $isQrPaid ? 'confirmed' : 'pending',
                'note' => $data['note'] ?? null,
                'qr_payload' => $paymentMethod === 'qr' ? "DATSAN|{$court->id}|{$finalAmount}" : null,
                'approved_at' => $isQrPaid ? now() : null,
            ]);

            // Tạo các dòng booking_slots để khóa giờ (unique constraint chống race condition)
            foreach ($pricing['items'] as $item) {
                try {
                    BookingSlot::create([
                        'booking_id' => $booking->id,
                        'sub_court_id' => $subCourt->id,
                        'slot_date' => $date,
                        'start_time' => $item['startTime'],
                        'end_time' => $item['endTime'],
                        'price' => $item['price'],
                        'active' => true,
                    ]);
                } catch (QueryException $e) {
                    if ($this->isDuplicateKeyException($e)) {
                        throw new ConflictHttpException('Khung giờ vừa có người đặt.');
                    }
                    throw $e;
                }
            }

            if ($isQrPaid && $finalAmount > 0) {
                $this->paymentService->recordPayment(
                    $booking,
                    'full',
                    'qr',
                    $finalAmount,
                    $user->id,
                    'Thanh toán QR mô phỏng'
                );
            }

            $this->notificationService->send(
                $user->id,
                'Đặt sân thành công',
                "Đơn {$booking->code} tại {$court->name} ({$date} {$startTime}-{$endTime}) đã được tạo.",
                'booking',
                ['bookingId' => (string) $booking->id]
            );

            $this->notificationService->send(
                $court->owner_id,
                'Có đơn đặt sân mới',
                "Khách {$user->full_name} vừa đặt {$subCourt->name} ngày {$date} ({$startTime}-{$endTime}).",
                'booking',
                ['bookingId' => (string) $booking->id]
            );

            return $booking->fresh(['court', 'subCourt', 'payments', 'extraCharges']);
        });
    }

    /**
     * Hủy đơn đặt sân và giải phóng slot.
     */
    public function cancelBooking(Booking $booking, User $actor, ?string $reason = null): Booking
    {
        return DB::transaction(function () use ($booking, $actor, $reason) {
            $this->transition($booking, 'cancelled');

            $booking->update([
                'status' => 'cancelled',
                'cancel_reason' => $reason,
                'cancelled_by' => $actor->role,
                'cancelled_at' => now(),
            ]);

            // Giải phóng slot (đặt active = null để không vướng unique key)
            BookingSlot::where('booking_id', $booking->id)->update(['active' => null]);

            $targetUserId = $actor->id === $booking->user_id ? $booking->owner_id : $booking->user_id;
            $this->notificationService->send(
                $targetUserId,
                'Đơn đặt sân đã bị hủy',
                "Đơn {$booking->code} đã bị hủy".($reason ? ": {$reason}" : '.'),
                'booking',
                ['bookingId' => (string) $booking->id]
            );

            return $booking->fresh(['court', 'subCourt', 'payments', 'extraCharges']);
        });
    }

    /**
     * Kiểm tra tính hợp lệ của các khung giờ đặt.
     *
     * @param  array<int, string>  $slots
     */
    private function validateSlots(string $date, array $slots, int $slotMinutes, Court $court, SubCourt $subCourt): void
    {
        if (empty($slots)) {
            throw new ConflictHttpException('Vui lòng chọn ít nhất một khung giờ.');
        }

        $carbonDate = Carbon::parse($date);
        if ($carbonDate->isBefore(today())) {
            throw new ConflictHttpException('Không thể đặt sân cho ngày đã qua.');
        }

        for ($i = 0; $i < count($slots); $i++) {
            $current = Carbon::parse("{$date} {$slots[$i]}");

            if ($carbonDate->isToday() && $slots[$i] <= now()->format('H:i')) {
                throw new ConflictHttpException("Khung giờ {$slots[$i]} đã qua.");
            }

            if ($i > 0) {
                $prev = Carbon::parse("{$date} {$slots[$i - 1]}");
                if ($prev->diffInMinutes($current) !== $slotMinutes) {
                    throw new ConflictHttpException('Các khung giờ đặt phải liền kề nhau.');
                }
            }

            // Kiểm tra trùng blocked_slots
            $isBlocked = BlockedSlot::where('court_id', $court->id)
                ->whereDate('block_date', $date)
                ->where(function ($q) use ($subCourt) {
                    $q->whereNull('sub_court_id')
                        ->orWhere('sub_court_id', $subCourt->id);
                })
                ->where('from_time', '<=', $slots[$i])
                ->where('to_time', '>', $slots[$i])
                ->exists();

            if ($isBlocked) {
                throw new ConflictHttpException("Khung giờ {$slots[$i]} đang bị khóa.");
            }
        }
    }

    /**
     * Sinh mã đơn duy nhất dạng DS-YYMMDD-XXXX.
     */
    private function generateUniqueCode(): string
    {
        $prefix = 'DS-'.now()->format('ymd').'-';
        for ($i = 0; $i < 5; $i++) {
            $code = $prefix.strtoupper(Str::random(4));
            if (! Booking::where('code', $code)->exists()) {
                return $code;
            }
        }

        return $prefix.strtoupper(Str::random(6));
    }

    private function isDuplicateKeyException(QueryException $e): bool
    {
        $code = $e->errorInfo[1] ?? null;

        return $code === 1062 || str_contains($e->getMessage(), 'UNIQUE constraint failed');
    }
}


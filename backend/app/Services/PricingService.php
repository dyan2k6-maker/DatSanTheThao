<?php

namespace App\Services;

use App\Models\Court;
use App\Models\Voucher;
use Carbon\Carbon;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class PricingService
{
    /**
     * Tính giá từng khung giờ theo bảng giá của sân.
     *
     * @param  array<int, string>  $slots  Danh sách giờ bắt đầu (vd: ['18:00', '19:00'])
     * @return array{items: array<int, array{startTime: string, endTime: string, price: int}>, totalPrice: int}
     */
    public function calculateSlotsPrice(Court $court, string $date, array $slots): array
    {
        $carbonDate = Carbon::parse($date);
        $dayType = $carbonDate->isWeekend() ? 'weekend' : 'weekday';
        $slotMinutes = max((int) ($court->slot_duration_minutes ?: 60), 30);

        $rules = $court->priceRules()->get();

        $items = [];
        $totalPrice = 0;

        foreach ($slots as $startStr) {
            $start = Carbon::parse("{$date} {$startStr}");
            $endStr = $start->copy()->addMinutes($slotMinutes)->format('H:i');

            $matchedRule = $rules->first(function ($r) use ($dayType, $startStr) {
                $rStart = substr((string) ($r->from_time ?? $r->start_time), 0, 5);
                $rEnd = substr((string) ($r->to_time ?? $r->end_time), 0, 5);

                $dayMatches = $r->day_type === null || $r->day_type === $dayType || $r->day_type === 'all';

                return $dayMatches
                    && $startStr >= $rStart
                    && $startStr < $rEnd;
            });

            $price = $matchedRule ? (int) $matchedRule->price : 0;
            $totalPrice += $price;

            $items[] = [
                'startTime' => $startStr,
                'endTime' => $endStr,
                'price' => $price,
            ];
        }

        return [
            'items' => $items,
            'totalPrice' => $totalPrice,
        ];
    }

    /**
     * Áp dụng voucher và trả về số tiền được giảm.
     *
     * @return array{voucher: Voucher, discountAmount: int}
     */
    public function applyVoucher(string $code, int $totalAmount): array
    {
        $voucher = Voucher::where('code', strtoupper(trim($code)))->lockForUpdate()->first();

        if (! $voucher || ! $voucher->is_active) {
            throw new ConflictHttpException('Mã giảm giá không tồn tại hoặc đã ngừng áp dụng.');
        }

        if ($voucher->expires_at && $voucher->expires_at->isBefore(today())) {
            throw new ConflictHttpException('Mã giảm giá đã hết hạn.');
        }

        if ($voucher->min_order && $totalAmount < (int) $voucher->min_order) {
            throw new ConflictHttpException('Đơn hàng chưa đạt giá trị tối thiểu để áp dụng mã giảm giá.');
        }

        $discount = 0;
        if ($voucher->discount_percent) {
            $discount = (int) floor($totalAmount * ((int) $voucher->discount_percent) / 100);
            if ($voucher->max_discount) {
                $discount = min($discount, (int) $voucher->max_discount);
            }
        } elseif ($voucher->discount_amount) {
            $discount = min((int) $voucher->discount_amount, $totalAmount);
        }

        return [
            'voucher' => $voucher,
            'discountAmount' => $discount,
        ];
    }
}

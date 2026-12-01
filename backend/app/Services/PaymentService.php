<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingExtraCharge;
use App\Models\BookingPayment;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * Ghi nhận một khoản thanh toán (deposit, full, balance, extra, refund) và tính lại công nợ.
     */
    public function recordPayment(
        Booking $booking,
        string $type,
        string $method,
        int $amount,
        ?int $recordedBy = null,
        ?string $note = null
    ): BookingPayment {
        return DB::transaction(function () use ($booking, $type, $method, $amount, $recordedBy, $note) {
            $payment = BookingPayment::create([
                'booking_id' => $booking->id,
                'type' => $type,
                'method' => $method,
                'amount' => $amount,
                'paid_at' => now(),
                'note' => $note,
                'recorded_by' => $recordedBy,
            ]);

            $this->recalculate($booking);

            return $payment;
        });
    }

    /**
     * Thêm phí phát sinh vào đơn và tính lại công nợ.
     */
    public function addExtraCharge(Booking $booking, string $name, int $amount): BookingExtraCharge
    {
        return DB::transaction(function () use ($booking, $name, $amount) {
            $charge = BookingExtraCharge::create([
                'booking_id' => $booking->id,
                'name' => $name,
                'amount' => $amount,
                'charged_at' => now(),
            ]);

            $this->recalculate($booking);

            return $charge;
        });
    }

    /**
     * Tính lại amount_paid, remaining và payment_status dựa trên payments và extra_charges.
     */
    public function recalculate(Booking $booking): Booking
    {
        $booking->refresh();

        $extraTotal = (int) $booking->extraCharges()->sum('amount');
        $totalPayable = max(0, (int) $booking->final_amount + $extraTotal);

        $paid = (int) $booking->payments()
            ->where('type', '!=', 'refund')
            ->sum('amount');

        $refunded = (int) $booking->payments()
            ->where('type', 'refund')
            ->sum('amount');

        $netPaid = max(0, $paid - $refunded);
        $remaining = max(0, $totalPayable - $netPaid);

        if ($refunded > 0 && $netPaid === 0) {
            $paymentStatus = 'refunded';
        } elseif ($remaining === 0 && ($totalPayable > 0 || $netPaid > 0)) {
            $paymentStatus = 'paid';
        } elseif ($netPaid > 0) {
            $paymentStatus = 'partial';
        } else {
            $paymentStatus = 'unpaid';
        }

        $booking->update([
            'amount_paid' => $netPaid,
            'remaining' => $remaining,
            'payment_status' => $paymentStatus,
        ]);

        return $booking;
    }
}


<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    /**
     * Chuyển đổi Booking model sang định dạng camelCase cho API.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'code' => $this->code,
            'userId' => (string) $this->user_id,
            'courtId' => (string) $this->court_id,
            'subCourtId' => (string) $this->sub_court_id,
            'ownerId' => (string) $this->owner_id,
            'courtName' => $this->whenLoaded('court', fn () => $this->court?->name),
            'subCourt' => $this->whenLoaded('subCourt', fn () => $this->subCourt?->name),
            'userName' => $this->whenLoaded('user', fn () => $this->user?->full_name),
            'userPhone' => $this->whenLoaded('user', fn () => $this->user?->phone),
            'date' => $this->booking_date?->format('Y-m-d'),
            'startTime' => substr((string) $this->start_time, 0, 5),
            'endTime' => substr((string) $this->end_time, 0, 5),
            'selectedSlots' => $this->selected_slots ?? [],
            'totalPrice' => (int) $this->total_price,
            'deposit' => (int) $this->deposit,
            'voucherCode' => $this->voucher_code,
            'discountAmount' => (int) $this->discount_amount,
            'finalAmount' => (int) $this->final_amount,
            'amountPaid' => (int) $this->amount_paid,
            'remaining' => (int) $this->remaining,
            'paymentMethod' => $this->payment_method,
            'paymentStatus' => $this->payment_status,
            'status' => $this->status,
            'note' => $this->note,
            'rejectReason' => $this->reject_reason,
            'cancelReason' => $this->cancel_reason,
            'cancelledBy' => $this->cancelled_by,
            'qrPayload' => $this->qr_payload,
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map(fn ($p) => [
                'id' => (string) $p->id,
                'type' => $p->type,
                'method' => $p->method,
                'amount' => (int) $p->amount,
                'paidAt' => $p->paid_at?->toIso8601String(),
                'note' => $p->note,
            ])->values()->all()),
            'extraCharges' => $this->whenLoaded('extraCharges', fn () => $this->extraCharges->map(fn ($c) => [
                'id' => (string) $c->id,
                'name' => $c->name,
                'amount' => (int) $c->amount,
                'chargedAt' => $c->charged_at?->toIso8601String(),
            ])->values()->all()),
            'timeline' => [
                'createdAt' => $this->created_at?->toIso8601String(),
                'approvedAt' => $this->approved_at?->toIso8601String(),
                'checkedInAt' => $this->checked_in_at?->toIso8601String(),
                'checkedOutAt' => $this->checked_out_at?->toIso8601String(),
                'completedAt' => $this->completed_at?->toIso8601String(),
                'cancelledAt' => $this->cancelled_at?->toIso8601String(),
                'rejectedAt' => $this->rejected_at?->toIso8601String(),
                'noShowAt' => $this->no_show_at?->toIso8601String(),
            ],
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}


<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VoucherResource extends JsonResource
{
    /**
     * Chuyển đổi Voucher model sang định dạng API.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'code' => $this->code,
            'title' => $this->title,
            'description' => $this->description,
            'discountPercent' => $this->discount_percent !== null ? (int) $this->discount_percent : null,
            'discountAmount' => $this->discount_amount !== null ? (int) $this->discount_amount : null,
            'maxDiscount' => $this->max_discount !== null ? (int) $this->max_discount : null,
            'minOrder' => (int) ($this->min_order ?? 0),
            'expiresAt' => $this->expires_at?->format('Y-m-d'),
            'isActive' => (bool) $this->is_active,
        ];
    }
}


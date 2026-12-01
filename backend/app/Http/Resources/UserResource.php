<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Chuyển đổi User model sang định dạng camelCase cho API.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'role' => $this->role,
            'fullName' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'avatar' => $this->avatar,
            'status' => $this->status,
            'points' => (int) ($this->points ?? 0),
            'businessLicense' => $this->business_license,
            'idCard' => $this->id_card,
            'courtClusterName' => $this->court_cluster_name,
            'courtClusterAddress' => $this->court_cluster_address,
            'bankName' => $this->bank_name,
            'bankAccountNumber' => $this->bank_account_number,
            'bankAccountName' => $this->bank_account_name,
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}


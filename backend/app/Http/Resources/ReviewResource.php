<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    /**
     * Chuyển đổi Review model sang định dạng API.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'courtId' => (string) $this->court_id,
            'bookingId' => (string) $this->booking_id,
            'userId' => (string) $this->user_id,
            'userName' => $this->whenLoaded('user', fn () => $this->user?->full_name),
            'userAvatar' => $this->whenLoaded('user', fn () => $this->user?->avatar),
            'rating' => (int) $this->rating,
            'comment' => $this->comment,
            'tags' => $this->tags ?? [],
            'images' => $this->images ?? [],
            'isEdited' => (bool) ($this->is_edited ?? false),
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}


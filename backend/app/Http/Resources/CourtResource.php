<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourtResource extends JsonResource
{
    /**
     * Chuyển đổi Court model sang định dạng camelCase cho API.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $subCourtsLoaded = $this->relationLoaded('subCourts');
        $priceRulesLoaded = $this->relationLoaded('priceRules');

        $minPrice = $priceRulesLoaded ? $this->priceRules->min('price') : null;
        $maxPrice = $priceRulesLoaded ? $this->priceRules->max('price') : null;

        return [
            'id' => (string) $this->id,
            'ownerId' => (string) $this->owner_id,
            'name' => $this->name,
            'sport' => $this->sport,
            'type' => $this->type,
            'surface' => $this->surface,
            'description' => $this->description,
            'address' => $this->address,
            'lat' => $this->lat !== null ? (float) $this->lat : null,
            'lng' => $this->lng !== null ? (float) $this->lng : null,
            'images' => $this->images ?? [],
            'amenities' => $this->amenities ?? [],
            'attrs' => $this->attrs ?? (object) [],
            'depositPercent' => (int) $this->deposit_percent,
            'freeCancellationHours' => (int) $this->free_cancellation_hours,
            'openTime' => substr((string) $this->open_time, 0, 5),
            'closeTime' => substr((string) $this->close_time, 0, 5),
            'slotDurationMinutes' => (int) $this->slot_duration_minutes,
            'rating' => (float) $this->rating,
            'reviewCount' => (int) $this->review_count,
            'status' => $this->status,
            'isActive' => (bool) $this->is_active,
            'distanceKm' => isset($this->distance_km) ? round((float) $this->distance_km, 2) : null,
            'minPrice' => $minPrice !== null ? (int) $minPrice : null,
            'maxPrice' => $maxPrice !== null ? (int) $maxPrice : null,
            'subCourts' => $subCourtsLoaded
                ? $this->subCourts->pluck('name')->values()->all()
                : [],
            'subCourtItems' => $subCourtsLoaded
                ? $this->subCourts->map(fn ($sc) => [
                    'id' => (string) $sc->id,
                    'name' => $sc->name,
                    'isActive' => (bool) $sc->is_active,
                ])->values()->all()
                : [],
            'priceRules' => $priceRulesLoaded
                ? $this->priceRules->map(fn ($rule) => [
                    'id' => (string) $rule->id,
                    'dayType' => $rule->day_type,
                    'startTime' => substr((string) $rule->start_time, 0, 5),
                    'endTime' => substr((string) $rule->end_time, 0, 5),
                    'price' => (int) $rule->price,
                    'priority' => (int) ($rule->priority ?? 0),
                    'label' => $rule->label,
                ])->values()->all()
                : [],
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}


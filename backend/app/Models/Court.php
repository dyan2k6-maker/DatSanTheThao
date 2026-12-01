<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Court extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'owner_id',
        'name',
        'sport',
        'type',
        'surface',
        'description',
        'address',
        'lat',
        'lng',
        'images',
        'amenities',
        'attrs',
        'deposit_percent',
        'free_cancellation_hours',
        'open_time',
        'close_time',
        'slot_duration_minutes',
        'rating',
        'review_count',
        'status',
        'reject_reason',
        'is_active',
    ];

    protected $attributes = [
        'images' => '[]',
        'amenities' => '[]',
    ];

    protected $casts = [
        'images' => 'array',
        'amenities' => 'array',
        'attrs' => 'array',
        'lat' => 'decimal:7',
        'lng' => 'decimal:7',
        'rating' => 'decimal:2',
        'deposit_percent' => 'integer',
        'free_cancellation_hours' => 'integer',
        'slot_duration_minutes' => 'integer',
        'review_count' => 'integer',
        'is_active' => 'boolean',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function subCourts()
    {
        return $this->hasMany(SubCourt::class);
    }

    public function priceRules()
    {
        return $this->hasMany(CourtPriceRule::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function blockedSlots()
    {
        return $this->hasMany(BlockedSlot::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function settlements()
    {
        return $this->hasMany(Settlement::class);
    }
}


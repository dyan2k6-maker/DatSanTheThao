<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingExtraCharge extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'name',
        'amount',
        'charged_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'charged_at' => 'datetime',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }
}


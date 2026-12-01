<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingSlot extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'sub_court_id',
        'slot_date',
        'start_time',
        'end_time',
        'price',
        'active',
    ];

    protected $casts = [
        'slot_date' => 'date',
        'price' => 'integer',
        'active' => 'boolean',
    ];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function subCourt()
    {
        return $this->belongsTo(SubCourt::class);
    }
}


<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'user_id',
        'court_id',
        'sub_court_id',
        'owner_id',
        'booking_date',
        'start_time',
        'end_time',
        'selected_slots',
        'total_price',
        'deposit',
        'voucher_id',
        'voucher_code',
        'discount_amount',
        'final_amount',
        'amount_paid',
        'remaining',
        'payment_method',
        'payment_status',
        'status',
        'note',
        'reject_reason',
        'cancel_reason',
        'cancelled_by',
        'qr_payload',
        'approved_at',
        'checked_in_at',
        'checked_out_at',
        'completed_at',
        'cancelled_at',
        'rejected_at',
        'no_show_at',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'selected_slots' => 'array',
        'total_price' => 'integer',
        'deposit' => 'integer',
        'discount_amount' => 'integer',
        'final_amount' => 'integer',
        'amount_paid' => 'integer',
        'remaining' => 'integer',
        'approved_at' => 'datetime',
        'checked_in_at' => 'datetime',
        'checked_out_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'rejected_at' => 'datetime',
        'no_show_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function court()
    {
        return $this->belongsTo(Court::class);
    }

    public function subCourt()
    {
        return $this->belongsTo(SubCourt::class);
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function slots()
    {
        return $this->hasMany(BookingSlot::class);
    }

    public function payments()
    {
        return $this->hasMany(BookingPayment::class);
    }

    public function extraCharges()
    {
        return $this->hasMany(BookingExtraCharge::class);
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }
}

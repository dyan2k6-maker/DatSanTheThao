<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Voucher extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'discount_percent',
        'discount_amount',
        'max_discount',
        'min_order',
        'expires_at',
        'title',
        'description',
        'is_active',
    ];

    protected $casts = [
        'discount_percent' => 'integer',
        'discount_amount' => 'integer',
        'max_discount' => 'integer',
        'min_order' => 'integer',
        'expires_at' => 'date',
        'is_active' => 'boolean',
    ];

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }
}


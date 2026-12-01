<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'role',
        'full_name',
        'email',
        'phone',
        'password',
        'avatar',
        'status',
        'points',
        'business_license',
        'id_card',
        'court_cluster_name',
        'court_cluster_address',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'points' => 'integer',
        'password' => 'hashed',
    ];

    public function courts()
    {
        return $this->hasMany(Court::class, 'owner_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'user_id');
    }

    public function ownerBookings()
    {
        return $this->hasMany(Booking::class, 'owner_id');
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function tournaments()
    {
        return $this->hasMany(Tournament::class, 'owner_id');
    }

    public function notifications()
    {
        return $this->hasMany(UserNotification::class);
    }

    public function settlements()
    {
        return $this->hasMany(Settlement::class, 'owner_id');
    }

    public function blockedSlots()
    {
        return $this->hasMany(BlockedSlot::class, 'owner_id');
    }
}

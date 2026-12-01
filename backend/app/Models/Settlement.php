<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Settlement extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id',
        'court_id',
        'period_start',
        'period_end',
        'gross_amount',
        'platform_fee',
        'net_payout',
        'ref_code',
        'status',
        'settled_at',
        'note',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'gross_amount' => 'integer',
        'platform_fee' => 'integer',
        'net_payout' => 'integer',
        'settled_at' => 'datetime',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function court()
    {
        return $this->belongsTo(Court::class);
    }
}


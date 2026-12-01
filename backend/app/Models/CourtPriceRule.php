<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourtPriceRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'court_id',
        'from_time',
        'to_time',
        'price',
        'label',
    ];

    protected $casts = [
        'price' => 'integer',
    ];

    public function court()
    {
        return $this->belongsTo(Court::class);
    }
}


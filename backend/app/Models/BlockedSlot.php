<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlockedSlot extends Model
{
    use HasFactory;

    protected $fillable = [
        'court_id',
        'sub_court_id',
        'owner_id',
        'block_date',
        'from_time',
        'to_time',
        'reason',
        'type',
    ];

    protected $casts = [
        'block_date' => 'date',
    ];

    public function court()
    {
        return $this->belongsTo(Court::class);
    }

    public function subCourt()
    {
        return $this->belongsTo(SubCourt::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}


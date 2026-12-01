<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tournament extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'owner_id',
        'name',
        'sport',
        'cover',
        'prize',
        'fee',
        'max_teams',
        'register_from',
        'register_to',
        'rules',
        'status',
        'approved_at',
        'reject_reason',
    ];

    protected $casts = [
        'fee' => 'integer',
        'max_teams' => 'integer',
        'register_from' => 'date',
        'register_to' => 'date',
        'approved_at' => 'datetime',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function teams()
    {
        return $this->hasMany(TournamentTeam::class);
    }

    public function matches()
    {
        return $this->hasMany(TournamentMatch::class);
    }

    public function standings()
    {
        return $this->hasMany(TournamentStanding::class);
    }
}


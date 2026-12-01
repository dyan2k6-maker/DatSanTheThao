<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TournamentTeam extends Model
{
    use HasFactory;

    protected $fillable = [
        'tournament_id',
        'user_id',
        'name',
        'captain',
        'phone',
        'status',
    ];

    public function tournament()
    {
        return $this->belongsTo(Tournament::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function homeMatches()
    {
        return $this->hasMany(TournamentMatch::class, 'home_team_id');
    }

    public function awayMatches()
    {
        return $this->hasMany(TournamentMatch::class, 'away_team_id');
    }

    public function standing()
    {
        return $this->hasOne(TournamentStanding::class, 'team_id');
    }
}


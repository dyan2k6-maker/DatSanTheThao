<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TournamentResource extends JsonResource
{
    /**
     * Chuyển đổi Tournament model sang định dạng API.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'ownerId' => (string) $this->owner_id,
            'name' => $this->name,
            'sport' => $this->sport,
            'cover' => $this->cover,
            'prize' => $this->prize,
            'fee' => (int) $this->fee,
            'maxTeams' => (int) $this->max_teams,
            'registerFrom' => $this->register_from?->format('Y-m-d'),
            'registerTo' => $this->register_to?->format('Y-m-d'),
            'rules' => $this->rules,
            'status' => $this->status,
            'approvedAt' => $this->approved_at?->toIso8601String(),
            'teams' => $this->whenLoaded('teams', fn () => $this->teams->map(fn ($t) => [
                'id' => (string) $t->id,
                'name' => $t->name,
                'captainName' => $t->captain_name,
                'captainPhone' => $t->captain_phone,
                'status' => $t->status,
            ])->values()->all()),
            'matches' => $this->whenLoaded('matches', fn () => $this->matches->map(fn ($m) => [
                'id' => (string) $m->id,
                'round' => $m->round,
                'teamAId' => (string) $m->team_a_id,
                'teamBId' => (string) $m->team_b_id,
                'scoreA' => $m->score_a !== null ? (int) $m->score_a : null,
                'scoreB' => $m->score_b !== null ? (int) $m->score_b : null,
                'matchDate' => $m->match_date?->format('Y-m-d'),
                'matchTime' => $m->match_time ? substr((string) $m->match_time, 0, 5) : null,
                'status' => $m->status,
            ])->values()->all()),
            'standings' => $this->whenLoaded('standings', fn () => $this->standings->map(fn ($s) => [
                'id' => (string) $s->id,
                'teamId' => (string) $s->team_id,
                'played' => (int) $s->played,
                'won' => (int) $s->won,
                'drawn' => (int) $s->drawn,
                'lost' => (int) $s->lost,
                'goalsFor' => (int) $s->goals_for,
                'goalsAgainst' => (int) $s->goals_against,
                'points' => (int) $s->points,
            ])->values()->all()),
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}


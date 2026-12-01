<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tournament;
use App\Models\TournamentTeam;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class TournamentRegistrationController extends Controller
{
    /**
     * Đăng ký đội tham gia giải đấu.
     */
    public function store(Request $request, string $id): JsonResponse
    {
        $tournament = Tournament::findOrFail($id);

        if (! in_array($tournament->status, ['upcoming', 'registering', 'approved'], true)) {
            throw new ConflictHttpException('Giải đấu hiện không mở đăng ký.');
        }

        $currentCount = $tournament->teams()->where('status', '!=', 'rejected')->count();
        if ($currentCount >= (int) $tournament->max_teams) {
            throw new ConflictHttpException('Giải đấu đã đủ số lượng đội tham gia.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'captainName' => ['required', 'string', 'max:255'],
            'captainPhone' => ['required', 'string', 'max:20'],
        ]);

        $team = TournamentTeam::create([
            'tournament_id' => $tournament->id,
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'captain_name' => $validated['captainName'],
            'captain_phone' => $validated['captainPhone'],
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Đăng ký đội thành công, đang chờ duyệt.',
            'data' => [
                'id' => (string) $team->id,
                'tournamentId' => (string) $team->tournament_id,
                'name' => $team->name,
                'status' => $team->status,
            ],
        ], 201);
    }
}


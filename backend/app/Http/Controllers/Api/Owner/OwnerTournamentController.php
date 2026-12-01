<?php

namespace App\Http\Controllers\Api\Owner;

use App\Http\Controllers\Controller;
use App\Http\Resources\TournamentResource;
use App\Models\Complaint;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\TournamentStanding;
use App\Models\TournamentTeam;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OwnerTournamentController extends Controller
{
    /**
     * Danh sách giải đấu của chủ sân.
     */
    public function index(Request $request): JsonResponse
    {
        $tournaments = Tournament::where('owner_id', $request->user()->id)
            ->with(['teams', 'matches', 'standings'])
            ->latest('id')
            ->get();

        return response()->json([
            'data' => TournamentResource::collection($tournaments),
        ]);
    }

    /**
     * Tạo giải đấu mới.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sport' => ['required', 'string', 'max:50'],
            'cover' => ['nullable', 'string', 'max:500'],
            'prize' => ['nullable', 'string', 'max:255'],
            'fee' => ['required', 'integer', 'min:0'],
            'maxTeams' => ['required', 'integer', 'min:2'],
            'registerFrom' => ['nullable', 'date_format:Y-m-d'],
            'registerTo' => ['nullable', 'date_format:Y-m-d'],
            'rules' => ['nullable', 'string'],
        ]);

        $tournament = Tournament::create([
            'owner_id' => $request->user()->id,
            'name' => $validated['name'],
            'sport' => $validated['sport'],
            'cover' => $validated['cover'] ?? null,
            'prize' => $validated['prize'] ?? null,
            'fee' => $validated['fee'],
            'max_teams' => $validated['maxTeams'],
            'register_from' => $validated['registerFrom'] ?? null,
            'register_to' => $validated['registerTo'] ?? null,
            'rules' => $validated['rules'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Tạo giải đấu thành công.',
            'data' => new TournamentResource($tournament),
        ], 201);
    }

    /**
     * Duyệt đội tham gia giải đấu.
     */
    public function approveTeam(Request $request, string $id, string $teamId): JsonResponse
    {
        $tournament = Tournament::where('id', $id)->where('owner_id', $request->user()->id)->firstOrFail();
        $team = TournamentTeam::where('id', $teamId)->where('tournament_id', $tournament->id)->firstOrFail();

        $team->update(['status' => 'approved']);
        TournamentStanding::firstOrCreate([
            'tournament_id' => $tournament->id,
            'team_id' => $team->id,
        ]);

        return response()->json(['message' => 'Đã duyệt đội tham gia.']);
    }

    /**
     * Từ chối đội tham gia giải đấu.
     */
    public function rejectTeam(Request $request, string $id, string $teamId): JsonResponse
    {
        $tournament = Tournament::where('id', $id)->where('owner_id', $request->user()->id)->firstOrFail();
        $team = TournamentTeam::where('id', $teamId)->where('tournament_id', $tournament->id)->firstOrFail();

        $team->update(['status' => 'rejected']);

        return response()->json(['message' => 'Đã từ chối đội tham gia.']);
    }

    /**
     * Nhập kết quả trận đấu và cập nhật bảng xếp hạng.
     */
    public function recordMatchResult(Request $request, string $id, string $matchId): JsonResponse
    {
        $validated = $request->validate([
            'scoreA' => ['required', 'integer', 'min:0'],
            'scoreB' => ['required', 'integer', 'min:0'],
        ]);

        $tournament = Tournament::where('id', $id)->where('owner_id', $request->user()->id)->firstOrFail();
        $match = TournamentMatch::where('id', $matchId)->where('tournament_id', $tournament->id)->firstOrFail();

        DB::transaction(function () use ($tournament, $match, $validated) {
            $match->update([
                'score_a' => $validated['scoreA'],
                'score_b' => $validated['scoreB'],
                'status' => 'completed',
            ]);

            $this->updateStanding($tournament->id, $match->team_a_id, $validated['scoreA'], $validated['scoreB']);
            $this->updateStanding($tournament->id, $match->team_b_id, $validated['scoreB'], $validated['scoreA']);
        });

        return response()->json(['message' => 'Đã cập nhật kết quả trận đấu và bảng xếp hạng.']);
    }

    /**
     * Danh sách khiếu nại liên quan đến sân của chủ sân.
     */
    public function complaints(Request $request): JsonResponse
    {
        $courtIds = $request->user()->courts()->pluck('id');
        $complaints = Complaint::whereIn('court_id', $courtIds)->latest('id')->get();

        return response()->json(['data' => $complaints]);
    }

    /**
     * Chủ sân phản hồi khiếu nại.
     */
    public function replyComplaint(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'resolution' => ['required', 'string', 'max:2000'],
        ]);

        $courtIds = $request->user()->courts()->pluck('id');
        $complaint = Complaint::where('id', $id)->whereIn('court_id', $courtIds)->firstOrFail();

        $complaint->update([
            'resolution' => $validated['resolution'],
            'status' => 'in_progress',
        ]);

        return response()->json(['message' => 'Đã gửi phản hồi khiếu nại.']);
    }

    private function updateStanding(int $tournamentId, int $teamId, int $gf, int $ga): void
    {
        $standing = TournamentStanding::firstOrCreate([
            'tournament_id' => $tournamentId,
            'team_id' => $teamId,
        ]);

        $won = $gf > $ga ? 1 : 0;
        $drawn = $gf === $ga ? 1 : 0;
        $lost = $gf < $ga ? 1 : 0;
        $points = $won * 3 + $drawn;

        $standing->increment('played', 1);
        $standing->increment('won', $won);
        $standing->increment('drawn', $drawn);
        $standing->increment('lost', $lost);
        $standing->increment('goals_for', $gf);
        $standing->increment('goals_against', $ga);
        $standing->increment('points', $points);
    }
}


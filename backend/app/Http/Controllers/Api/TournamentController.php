<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TournamentResource;
use App\Models\Tournament;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TournamentController extends Controller
{
    /**
     * Danh sách giải đấu công khai.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        $query = Tournament::query()
            ->where('status', '!=', 'rejected')
            ->latest('id');

        if ($sport = $request->query('sport')) {
            $query->where('sport', $sport);
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => TournamentResource::collection($paginator->items()),
            'meta' => [
                'currentPage' => $paginator->currentPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
                'lastPage' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * Chi tiết giải đấu kèm danh sách đội, trận đấu, bảng xếp hạng.
     */
    public function show(string $id): JsonResponse
    {
        $tournament = Tournament::with([
            'teams',
            'matches',
            'standings' => fn ($q) => $q->orderByDesc('points'),
        ])->findOrFail($id);

        return response()->json([
            'data' => new TournamentResource($tournament),
        ]);
    }
}


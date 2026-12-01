<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourtResource;
use App\Models\Court;
use App\Models\Favorite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    /**
     * Danh sách sân yêu thích của người dùng.
     */
    public function index(Request $request): JsonResponse
    {
        $courtIds = Favorite::where('user_id', $request->user()->id)->pluck('court_id');
        $courts = Court::whereIn('id', $courtIds)
            ->where('status', 'approved')
            ->where('is_active', true)
            ->with(['subCourts' => fn ($q) => $q->where('is_active', true), 'priceRules'])
            ->get();

        return response()->json([
            'data' => CourtResource::collection($courts),
        ]);
    }

    /**
     * Thêm sân vào danh sách yêu thích.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'courtId' => ['required', 'integer', 'exists:courts,id'],
        ]);

        Favorite::firstOrCreate([
            'user_id' => $request->user()->id,
            'court_id' => $validated['courtId'],
        ]);

        return response()->json([
            'message' => 'Đã thêm vào danh sách yêu thích.',
        ], 201);
    }

    /**
     * Xóa sân khỏi danh sách yêu thích.
     */
    public function destroy(Request $request, string $courtId): JsonResponse
    {
        Favorite::where('user_id', $request->user()->id)
            ->where('court_id', $courtId)
            ->delete();

        return response()->json([
            'message' => 'Đã xóa khỏi danh sách yêu thích.',
        ]);
    }
}


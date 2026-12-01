<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ComplaintController extends Controller
{
    /**
     * Danh sách khiếu nại của người dùng hiện tại.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $paginator = Complaint::where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate($perPage);

        $data = collect($paginator->items())->map(fn (Complaint $c) => [
            'id' => (string) $c->id,
            'userId' => (string) $c->user_id,
            'bookingId' => $c->booking_id ? (string) $c->booking_id : null,
            'courtId' => $c->court_id ? (string) $c->court_id : null,
            'title' => $c->title,
            'content' => $c->content,
            'status' => $c->status,
            'resolution' => $c->resolution,
            'resolvedAt' => $c->resolved_at?->toIso8601String(),
            'createdAt' => $c->created_at?->toIso8601String(),
        ]);

        return response()->json([
            'data' => $data,
            'meta' => [
                'currentPage' => $paginator->currentPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
                'lastPage' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * Gửi khiếu nại mới.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bookingId' => ['nullable', 'integer', 'exists:bookings,id'],
            'courtId' => ['nullable', 'integer', 'exists:courts,id'],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $complaint = Complaint::create([
            'user_id' => $request->user()->id,
            'booking_id' => $validated['bookingId'] ?? null,
            'court_id' => $validated['courtId'] ?? null,
            'title' => $validated['title'],
            'content' => $validated['content'],
            'status' => 'pending',
        ]);

        return response()->json([
            'message' => 'Gửi khiếu nại thành công.',
            'data' => [
                'id' => (string) $complaint->id,
                'status' => $complaint->status,
                'title' => $complaint->title,
                'createdAt' => $complaint->created_at?->toIso8601String(),
            ],
        ], 201);
    }
}


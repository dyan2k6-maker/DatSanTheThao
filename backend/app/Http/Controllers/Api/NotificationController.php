<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Danh sách thông báo của người dùng hiện tại.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $paginator = UserNotification::where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate($perPage);

        $data = collect($paginator->items())->map(fn (UserNotification $n) => [
            'id' => (string) $n->id,
            'title' => $n->title,
            'body' => $n->body,
            'type' => $n->type,
            'data' => $n->data,
            'isRead' => (bool) $n->is_read,
            'createdAt' => $n->created_at?->toIso8601String(),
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
     * Đếm số thông báo chưa đọc.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $count = UserNotification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'unreadCount' => $count,
        ]);
    }

    /**
     * Đánh dấu một thông báo đã đọc.
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = UserNotification::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $notification->update(['is_read' => true]);

        return response()->json([
            'message' => 'Đã đánh dấu đã đọc.',
        ]);
    }

    /**
     * Đánh dấu tất cả thông báo đã đọc.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        UserNotification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json([
            'message' => 'Đã đánh dấu tất cả thông báo đã đọc.',
        ]);
    }
}


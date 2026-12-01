<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Http\Resources\CourtResource;
use App\Http\Resources\UserResource;
use App\Http\Resources\VoucherResource;
use App\Models\Announcement;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Complaint;
use App\Models\Court;
use App\Models\Settlement;
use App\Models\User;
use App\Models\Voucher;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function __construct(
        private readonly NotificationService $notificationService,
    ) {}

    /**
     * Thống kê tổng quan hệ thống.
     */
    public function stats(): JsonResponse
    {
        return response()->json([
            'totalUsers' => User::where('role', 'user')->count(),
            'totalOwners' => User::where('role', 'owner')->count(),
            'pendingOwners' => User::where('role', 'owner')->where('status', 'pending')->count(),
            'totalCourts' => Court::count(),
            'pendingCourts' => Court::where('status', 'pending')->count(),
            'totalBookings' => Booking::count(),
            'totalRevenue' => (int) BookingPayment::where('type', '!=', 'refund')->sum('amount'),
            'pendingComplaints' => Complaint::where('status', 'pending')->count(),
        ]);
    }

    /**
     * Danh sách người dùng.
     */
    public function users(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $query = User::query()->latest('id');

        if ($role = $request->query('role')) {
            $query->where('role', $role);
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => UserResource::collection($paginator->items()),
            'meta' => [
                'currentPage' => $paginator->currentPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
                'lastPage' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * Khóa tài khoản người dùng.
     */
    public function lockUser(Request $request, string $id): JsonResponse
    {
        $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $user = User::findOrFail($id);
        $user->update(['status' => 'locked']);

        return response()->json(['message' => 'Đã khóa tài khoản.', 'data' => new UserResource($user)]);
    }

    /**
     * Mở khóa tài khoản người dùng.
     */
    public function unlockUser(string $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $user->update(['status' => 'active']);

        return response()->json(['message' => 'Đã mở khóa tài khoản.', 'data' => new UserResource($user)]);
    }

    /**
     * Duyệt tài khoản chủ sân.
     */
    public function approveOwner(string $id): JsonResponse
    {
        $owner = User::where('role', 'owner')->findOrFail($id);
        $owner->update(['status' => 'active']);

        return response()->json(['message' => 'Đã duyệt tài khoản chủ sân.', 'data' => new UserResource($owner)]);
    }

    /**
     * Từ chối tài khoản chủ sân.
     */
    public function rejectOwner(Request $request, string $id): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $owner = User::where('role', 'owner')->findOrFail($id);
        $owner->update(['status' => 'rejected']);

        return response()->json(['message' => 'Đã từ chối tài khoản chủ sân.', 'data' => new UserResource($owner)]);
    }

    /**
     * Danh sách sân (admin xem tất cả trạng thái).
     */
    public function courts(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $query = Court::with(['subCourts', 'priceRules'])->latest('id');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => CourtResource::collection($paginator->items()),
            'meta' => [
                'currentPage' => $paginator->currentPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
                'lastPage' => $paginator->lastPage(),
            ],
        ]);
    }

    /**
     * Duyệt sân.
     */
    public function approveCourt(string $id): JsonResponse
    {
        $court = Court::findOrFail($id);
        $court->update([
            'status' => 'approved',
            'is_active' => true,
            'reject_reason' => null,
        ]);

        $this->notificationService->send(
            $court->owner_id,
            'Sân đã được duyệt',
            "Sân {$court->name} đã được quản trị viên phê duyệt và hiển thị công khai.",
            'system',
            ['courtId' => (string) $court->id]
        );

        return response()->json(['message' => 'Đã duyệt sân.', 'data' => new CourtResource($court)]);
    }

    /**
     * Từ chối sân.
     */
    public function rejectCourt(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $court = Court::findOrFail($id);
        $court->update([
            'status' => 'rejected',
            'is_active' => false,
            'reject_reason' => $validated['reason'],
        ]);

        $this->notificationService->send(
            $court->owner_id,
            'Sân bị từ chối',
            "Sân {$court->name} bị từ chối: {$validated['reason']}",
            'system',
            ['courtId' => (string) $court->id]
        );

        return response()->json(['message' => 'Đã từ chối sân.', 'data' => new CourtResource($court)]);
    }

    /**
     * Danh sách khiếu nại & xử lý khiếu nại.
     */
    public function complaints(): JsonResponse
    {
        return response()->json(['data' => Complaint::latest('id')->get()]);
    }

    public function resolveComplaint(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:in_progress,resolved,rejected'],
            'resolution' => ['required', 'string', 'max:2000'],
        ]);

        $complaint = Complaint::findOrFail($id);
        $complaint->update([
            'status' => $validated['status'],
            'resolution' => $validated['resolution'],
            'resolved_at' => $validated['status'] === 'resolved' ? now() : null,
        ]);

        return response()->json(['message' => 'Đã cập nhật xử lý khiếu nại.', 'data' => $complaint]);
    }

    /**
     * CRUD Voucher.
     */
    public function vouchers(): JsonResponse
    {
        return response()->json(['data' => VoucherResource::collection(Voucher::latest('id')->get())]);
    }

    public function storeVoucher(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:vouchers,code'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'discountPercent' => ['nullable', 'integer', 'min:1', 'max:100'],
            'discountAmount' => ['nullable', 'integer', 'min:1000'],
            'maxDiscount' => ['nullable', 'integer', 'min:0'],
            'minOrder' => ['nullable', 'integer', 'min:0'],
            'expiresAt' => ['nullable', 'date_format:Y-m-d'],
            'isActive' => ['nullable', 'boolean'],
        ]);

        $voucher = Voucher::create([
            'code' => strtoupper(trim($validated['code'])),
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'discount_percent' => $validated['discountPercent'] ?? null,
            'discount_amount' => $validated['discountAmount'] ?? null,
            'max_discount' => $validated['maxDiscount'] ?? null,
            'min_order' => $validated['minOrder'] ?? 0,
            'expires_at' => $validated['expiresAt'] ?? null,
            'is_active' => $validated['isActive'] ?? true,
        ]);

        return response()->json(['message' => 'Đã tạo voucher.', 'data' => new VoucherResource($voucher)], 201);
    }

    public function destroyVoucher(string $id): JsonResponse
    {
        Voucher::findOrFail($id)->delete();

        return response()->json(['message' => 'Đã xóa voucher.']);
    }

    /**
     * CRUD Thông báo chung (Announcements).
     */
    public function announcements(): JsonResponse
    {
        return response()->json(['data' => Announcement::latest('id')->get()]);
    }

    public function storeAnnouncement(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'targetRole' => ['nullable', 'in:all,user,owner'],
        ]);

        $item = Announcement::create([
            'title' => $validated['title'],
            'content' => $validated['content'],
            'target_role' => $validated['targetRole'] ?? 'all',
            'is_active' => true,
        ]);

        return response()->json(['message' => 'Đã tạo thông báo chung.', 'data' => $item], 201);
    }

    public function destroyAnnouncement(string $id): JsonResponse
    {
        Announcement::findOrFail($id)->delete();

        return response()->json(['message' => 'Đã xóa thông báo chung.']);
    }

    /**
     * Đối soát (Settlements) & xem mọi đơn đặt sân.
     */
    public function settlements(): JsonResponse
    {
        return response()->json(['data' => Settlement::latest('id')->get()]);
    }

    public function bookings(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);
        $paginator = Booking::with(['court:id,name', 'subCourt:id,name', 'user:id,full_name,phone'])
            ->latest('id')
            ->paginate($perPage);

        return response()->json([
            'data' => BookingResource::collection($paginator->items()),
            'meta' => [
                'currentPage' => $paginator->currentPage(),
                'perPage' => $paginator->perPage(),
                'total' => $paginator->total(),
                'lastPage' => $paginator->lastPage(),
            ],
        ]);
    }
}


<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SystemController extends Controller
{
    /**
     * Kiểm tra tình trạng hoạt động của API và kết nối DB.
     */
    public function health(): JsonResponse
    {
        $dbOk = true;
        try {
            DB::connection()->getPdo();
        } catch (\Throwable) {
            $dbOk = false;
        }

        return response()->json([
            'status' => $dbOk ? 'ok' : 'degraded',
            'app' => config('app.name'),
            'timezone' => config('app.timezone'),
            'timestamp' => now()->toIso8601String(),
            'database' => $dbOk ? 'connected' : 'disconnected',
        ], $dbOk ? 200 : 503);
    }

    /**
     * Trả về danh mục dùng chung cho ứng dụng (môn thể thao, tiện ích, trạng thái, phương thức thanh toán).
     */
    public function meta(): JsonResponse
    {
        return response()->json([
            'sports' => [
                ['key' => 'football', 'label' => 'Bóng đá'],
                ['key' => 'badminton', 'label' => 'Cầu lông'],
                ['key' => 'pickleball', 'label' => 'Pickleball'],
                ['key' => 'tennis', 'label' => 'Tennis'],
                ['key' => 'basketball', 'label' => 'Bóng rổ'],
                ['key' => 'volleyball', 'label' => 'Bóng chuyền'],
            ],
            'amenities' => [
                'Bãi đỗ xe',
                'Wifi miễn phí',
                'Nước uống',
                'Phòng thay đồ',
                'Nhà vệ sinh',
                'Cho thuê vợt/bóng',
                'Đèn chiếu sáng',
                'Mái che',
                'Ghế ngồi chờ',
                'Căng tin',
            ],
            'bookingStatuses' => [
                ['key' => 'pending', 'label' => 'Chờ duyệt'],
                ['key' => 'confirmed', 'label' => 'Đã xác nhận'],
                ['key' => 'checked_in', 'label' => 'Đang thi đấu'],
                ['key' => 'completed', 'label' => 'Hoàn thành'],
                ['key' => 'cancelled', 'label' => 'Đã hủy'],
                ['key' => 'rejected', 'label' => 'Bị từ chối'],
                ['key' => 'no_show', 'label' => 'Không đến'],
            ],
            'paymentStatuses' => [
                ['key' => 'unpaid', 'label' => 'Chưa thanh toán'],
                ['key' => 'partial', 'label' => 'Thanh toán một phần'],
                ['key' => 'paid', 'label' => 'Đã thanh toán'],
                ['key' => 'refunded', 'label' => 'Đã hoàn tiền'],
            ],
            'paymentMethods' => [
                ['key' => 'cash', 'label' => 'Tiền mặt tại sân'],
                ['key' => 'qr', 'label' => 'Chuyển khoản QR'],
            ],
        ]);
    }
}


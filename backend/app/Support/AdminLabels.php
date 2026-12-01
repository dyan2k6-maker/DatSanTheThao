<?php

namespace App\Support;

class AdminLabels
{
    public static function bookingStatus(?string $status): array
    {
        return match ($status) {
            'pending' => ['label' => 'Chờ duyệt', 'color' => 'bg-warning text-dark'],
            'confirmed' => ['label' => 'Đã xác nhận', 'color' => 'bg-primary'],
            'checked_in' => ['label' => 'Đã check-in', 'color' => 'bg-purple text-white'],
            'completed' => ['label' => 'Hoàn thành', 'color' => 'bg-success'],
            'cancelled' => ['label' => 'Đã hủy', 'color' => 'bg-secondary'],
            'rejected' => ['label' => 'Từ chối', 'color' => 'bg-danger'],
            'no_show' => ['label' => 'Không đến', 'color' => 'bg-orange text-white'],
            default => ['label' => (string) $status, 'color' => 'bg-dark'],
        };
    }

    public static function paymentStatus(?string $status): array
    {
        return match ($status) {
            'unpaid' => ['label' => 'Chưa thanh toán', 'color' => 'bg-danger'],
            'partial' => ['label' => 'Thanh toán một phần', 'color' => 'bg-warning text-dark'],
            'paid' => ['label' => 'Đã thanh toán', 'color' => 'bg-success'],
            'refunded' => ['label' => 'Đã hoàn tiền', 'color' => 'bg-secondary'],
            default => ['label' => (string) $status, 'color' => 'bg-dark'],
        };
    }

    public static function userStatus(?string $status): array
    {
        return match ($status) {
            'active' => ['label' => 'Đang hoạt động', 'color' => 'bg-success'],
            'pending' => ['label' => 'Chờ duyệt chủ sân', 'color' => 'bg-warning text-dark'],
            'locked' => ['label' => 'Đã khóa', 'color' => 'bg-danger'],
            'rejected' => ['label' => 'Đã từ chối', 'color' => 'bg-secondary'],
            default => ['label' => (string) $status, 'color' => 'bg-dark'],
        };
    }

    public static function userRole(?string $role): array
    {
        return match ($role) {
            'user' => ['label' => 'Người chơi', 'color' => 'bg-primary'],
            'owner' => ['label' => 'Chủ sân', 'color' => 'bg-purple text-white'],
            'admin' => ['label' => 'Quản trị viên', 'color' => 'bg-danger'],
            default => ['label' => (string) $role, 'color' => 'bg-secondary'],
        };
    }

    public static function courtStatus(?string $status): array
    {
        return match ($status) {
            'approved' => ['label' => 'Đã duyệt', 'color' => 'bg-success'],
            'pending' => ['label' => 'Chờ duyệt', 'color' => 'bg-warning text-dark'],
            'rejected' => ['label' => 'Từ chối', 'color' => 'bg-danger'],
            default => ['label' => (string) $status, 'color' => 'bg-secondary'],
        };
    }

    public static function sport(?string $sport): string
    {
        return match ($sport) {
            'football' => 'Bóng đá',
            'badminton' => 'Cầu lông',
            'pickleball' => 'Pickleball',
            'tennis' => 'Tennis',
            'basketball' => 'Bóng rổ',
            'volleyball' => 'Bóng chuyền',
            default => (string) $sport,
        };
    }

    public static function paymentMethod(?string $method): string
    {
        return match ($method) {
            'cash' => 'Tiền mặt',
            'qr' => 'Chuyển khoản QR',
            default => (string) $method,
        };
    }

    public static function paymentType(?string $type): string
    {
        return match ($type) {
            'deposit' => 'Tiền cọc',
            'full' => 'Thanh toán đủ',
            'balance' => 'Thu phần còn lại',
            'extra' => 'Phụ thu',
            'refund' => 'Hoàn tiền',
            default => (string) $type,
        };
    }

    public static function complaintStatus(?string $status): array
    {
        return match ($status) {
            'pending' => ['label' => 'Chờ xử lý', 'color' => 'bg-warning text-dark'],
            'in_progress' => ['label' => 'Đang xử lý', 'color' => 'bg-primary'],
            'resolved' => ['label' => 'Đã giải quyết', 'color' => 'bg-success'],
            'rejected' => ['label' => 'Từ chối', 'color' => 'bg-danger'],
            default => ['label' => (string) $status, 'color' => 'bg-secondary'],
        };
    }

    public static function blockType(?string $type): string
    {
        return match ($type) {
            'maintenance' => 'Bảo trì sân',
            'fixed_customer' => 'Khách thuê cố định',
            'offline_booking' => 'Đặt ngoài ứng dụng',
            default => (string) $type,
        };
    }

    public static function targetRole(?string $role): string
    {
        return match ($role) {
            'all' => 'Tất cả người dùng',
            'user' => 'Người chơi',
            'owner' => 'Chủ sân',
            default => (string) $role,
        };
    }
}


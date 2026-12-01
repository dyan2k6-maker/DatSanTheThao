<?php

use App\Http\Controllers\Api\Admin\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\ComplaintController;
use App\Http\Controllers\Api\CourtController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\Owner\OwnerBlockedSlotController;
use App\Http\Controllers\Api\Owner\OwnerBookingController;
use App\Http\Controllers\Api\Owner\OwnerCourtController;
use App\Http\Controllers\Api\Owner\OwnerDashboardController;
use App\Http\Controllers\Api\Owner\OwnerTournamentController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\SystemController;
use App\Http\Controllers\Api\TournamentController;
use App\Http\Controllers\Api\TournamentRegistrationController;
use App\Http\Controllers\Api\UploadController;
use App\Http\Controllers\Api\VoucherController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (v1)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {
    // Hệ thống & danh mục công khai
    Route::get('/health', [SystemController::class, 'health']);
    Route::get('/meta', [SystemController::class, 'meta']);

    // Tra cứu công khai: Sân, Voucher, Giải đấu
    Route::get('/courts', [CourtController::class, 'index']);
    Route::get('/courts/{id}', [CourtController::class, 'show']);
    Route::get('/courts/{id}/reviews', [CourtController::class, 'reviews']);
    Route::get('/courts/{id}/availability', [CourtController::class, 'availability']);

    Route::get('/vouchers', [VoucherController::class, 'index']);
    Route::post('/vouchers/validate', [VoucherController::class, 'validateCode']);

    Route::get('/tournaments', [TournamentController::class, 'index']);
    Route::get('/tournaments/{id}', [TournamentController::class, 'show']);

    // Xác thực (Sanctum)
    Route::prefix('auth')->group(function () {
        Route::middleware('throttle:auth')->group(function () {
            Route::post('/register', [AuthController::class, 'register']);
            Route::post('/login', [AuthController::class, 'login']);
        });

        Route::middleware('throttle:otp')->group(function () {
            Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
            Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
            Route::post('/reset-password', [AuthController::class, 'resetPassword']);
        });

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [AuthController::class, 'me']);
            Route::put('/profile', [AuthController::class, 'updateProfile']);
            Route::put('/password', [AuthController::class, 'updatePassword']);
        });
    });

    // Upload ảnh & API người dùng (yêu cầu đăng nhập)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/uploads', [UploadController::class, 'store']);

        // Đặt sân
        Route::get('/bookings', [BookingController::class, 'index']);
        Route::post('/bookings', [BookingController::class, 'store']);
        Route::get('/bookings/{id}', [BookingController::class, 'show']);
        Route::post('/bookings/{id}/cancel', [BookingController::class, 'cancel']);

        // Yêu thích
        Route::get('/favorites', [FavoriteController::class, 'index']);
        Route::post('/favorites', [FavoriteController::class, 'store']);
        Route::delete('/favorites/{courtId}', [FavoriteController::class, 'destroy']);

        // Đánh giá
        Route::post('/reviews', [ReviewController::class, 'store']);
        Route::put('/reviews/{id}', [ReviewController::class, 'update']);
        Route::delete('/reviews/{id}', [ReviewController::class, 'destroy']);

        // Khiếu nại
        Route::get('/complaints', [ComplaintController::class, 'index']);
        Route::post('/complaints', [ComplaintController::class, 'store']);

        // Thông báo
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);

        // Đăng ký giải đấu
        Route::post('/tournaments/{id}/teams', [TournamentRegistrationController::class, 'store']);
    });

    // API Chủ sân (role:owner)
    Route::middleware(['auth:sanctum', 'role:owner'])->prefix('owner')->group(function () {
        Route::get('/dashboard', [OwnerDashboardController::class, 'dashboard']);
        Route::get('/revenue', [OwnerDashboardController::class, 'revenue']);

        Route::get('/courts', [OwnerCourtController::class, 'index']);
        Route::post('/courts', [OwnerCourtController::class, 'store']);
        Route::get('/courts/{id}', [OwnerCourtController::class, 'show']);
        Route::put('/courts/{id}', [OwnerCourtController::class, 'update']);
        Route::post('/courts/{id}/toggle-active', [OwnerCourtController::class, 'toggleActive']);
        Route::delete('/courts/{id}', [OwnerCourtController::class, 'destroy']);
        Route::post('/courts/{id}/price-rules', [OwnerCourtController::class, 'storePriceRule']);
        Route::delete('/courts/{id}/price-rules/{ruleId}', [OwnerCourtController::class, 'destroyPriceRule']);

        Route::get('/bookings', [OwnerBookingController::class, 'index']);
        Route::get('/bookings/{id}', [OwnerBookingController::class, 'show']);
        Route::post('/bookings/{id}/approve', [OwnerBookingController::class, 'approve']);
        Route::post('/bookings/{id}/reject', [OwnerBookingController::class, 'reject']);
        Route::post('/bookings/{id}/check-in', [OwnerBookingController::class, 'checkIn']);
        Route::post('/bookings/{id}/check-out', [OwnerBookingController::class, 'checkOut']);
        Route::post('/bookings/{id}/no-show', [OwnerBookingController::class, 'noShow']);
        Route::post('/bookings/{id}/cancel', [OwnerBookingController::class, 'cancel']);
        Route::post('/bookings/{id}/payments', [OwnerBookingController::class, 'recordPayment']);
        Route::post('/bookings/{id}/extra-charges', [OwnerBookingController::class, 'addExtraCharge']);

        Route::get('/blocked-slots', [OwnerBlockedSlotController::class, 'index']);
        Route::post('/blocked-slots', [OwnerBlockedSlotController::class, 'store']);
        Route::delete('/blocked-slots/{id}', [OwnerBlockedSlotController::class, 'destroy']);

        Route::get('/tournaments', [OwnerTournamentController::class, 'index']);
        Route::post('/tournaments', [OwnerTournamentController::class, 'store']);
        Route::post('/tournaments/{id}/teams/{teamId}/approve', [OwnerTournamentController::class, 'approveTeam']);
        Route::post('/tournaments/{id}/teams/{teamId}/reject', [OwnerTournamentController::class, 'rejectTeam']);
        Route::post('/tournaments/{id}/matches/{matchId}/result', [OwnerTournamentController::class, 'recordMatchResult']);

        Route::get('/complaints', [OwnerTournamentController::class, 'complaints']);
        Route::post('/complaints/{id}/reply', [OwnerTournamentController::class, 'replyComplaint']);
    });

    // API Quản trị (role:admin)
    Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
        Route::get('/stats', [AdminController::class, 'stats']);
        Route::get('/users', [AdminController::class, 'users']);
        Route::post('/users/{id}/lock', [AdminController::class, 'lockUser']);
        Route::post('/users/{id}/unlock', [AdminController::class, 'unlockUser']);
        Route::post('/owners/{id}/approve', [AdminController::class, 'approveOwner']);
        Route::post('/owners/{id}/reject', [AdminController::class, 'rejectOwner']);
        Route::get('/courts', [AdminController::class, 'courts']);
        Route::post('/courts/{id}/approve', [AdminController::class, 'approveCourt']);
        Route::post('/courts/{id}/reject', [AdminController::class, 'rejectCourt']);
        Route::get('/complaints', [AdminController::class, 'complaints']);
        Route::post('/complaints/{id}/resolve', [AdminController::class, 'resolveComplaint']);
        Route::get('/vouchers', [AdminController::class, 'vouchers']);
        Route::post('/vouchers', [AdminController::class, 'storeVoucher']);
        Route::delete('/vouchers/{id}', [AdminController::class, 'destroyVoucher']);
        Route::get('/announcements', [AdminController::class, 'announcements']);
        Route::post('/announcements', [AdminController::class, 'storeAnnouncement']);
        Route::delete('/announcements/{id}', [AdminController::class, 'destroyAnnouncement']);
        Route::get('/settlements', [AdminController::class, 'settlements']);
        Route::get('/bookings', [AdminController::class, 'bookings']);
    });
});

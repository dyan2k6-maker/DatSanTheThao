<?php

use App\Http\Controllers\Admin\AdminAnnouncementController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminBlockedSlotController;
use App\Http\Controllers\Admin\AdminBookingController;
use App\Http\Controllers\Admin\AdminComplaintController;
use App\Http\Controllers\Admin\AdminCourtController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminReviewController;
use App\Http\Controllers\Admin\AdminSettlementController;
use App\Http\Controllers\Admin\AdminTournamentController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminVoucherController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('admin.dashboard'));

Route::prefix('admin')->name('admin.')->group(function () {
    // Đăng nhập / Đăng xuất
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.post');
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    // Khu vực yêu cầu quyền admin
    Route::middleware('admin.web')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        // Người dùng
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::post('/users/{user}/status', [AdminUserController::class, 'updateStatus'])->name('users.status');
        Route::post('/users/{user}/lock', [AdminUserController::class, 'lock'])->name('users.lock');
        Route::post('/users/{user}/unlock', [AdminUserController::class, 'unlock'])->name('users.unlock');
        Route::post('/users/{user}/approve-owner', [AdminUserController::class, 'approveOwner'])->name('users.approve-owner');
        Route::post('/users/{user}/reject-owner', [AdminUserController::class, 'rejectOwner'])->name('users.reject-owner');

        // Sân + Sân con + Bảng giá
        Route::get('/courts', [AdminCourtController::class, 'index'])->name('courts.index');
        Route::get('/courts/{court}', [AdminCourtController::class, 'show'])->name('courts.show');
        Route::post('/courts/{court}/approve', [AdminCourtController::class, 'approve'])->name('courts.approve');
        Route::post('/courts/{court}/reject', [AdminCourtController::class, 'reject'])->name('courts.reject');
        Route::post('/courts/{court}/toggle-active', [AdminCourtController::class, 'toggleActive'])->name('courts.toggle-active');
        Route::post('/courts/{court}/sub-courts', [AdminCourtController::class, 'storeSubCourt'])->name('courts.sub-courts.store');
        Route::post('/courts/{court}/price-rules', [AdminCourtController::class, 'storePriceRule'])->name('courts.price-rules.store');
        Route::delete('/courts/{court}/price-rules/{rule}', [AdminCourtController::class, 'destroyPriceRule'])->name('courts.price-rules.destroy');

        // Đơn đặt sân
        Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/{booking}', [AdminBookingController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{booking}/approve', [AdminBookingController::class, 'approve'])->name('bookings.approve');
        Route::post('/bookings/{booking}/reject', [AdminBookingController::class, 'reject'])->name('bookings.reject');
        Route::post('/bookings/{booking}/check-in', [AdminBookingController::class, 'checkIn'])->name('bookings.check-in');
        Route::post('/bookings/{booking}/check-out', [AdminBookingController::class, 'checkOut'])->name('bookings.check-out');
        Route::post('/bookings/{booking}/cancel', [AdminBookingController::class, 'cancel'])->name('bookings.cancel');
        Route::post('/bookings/{booking}/payments', [AdminBookingController::class, 'recordPayment'])->name('bookings.payments.store');
        Route::post('/bookings/{booking}/status', [AdminBookingController::class, 'updateStatus'])->name('bookings.status');

        // Mã giảm giá
        Route::get('/vouchers', [AdminVoucherController::class, 'index'])->name('vouchers.index');
        Route::post('/vouchers', [AdminVoucherController::class, 'store'])->name('vouchers.store');
        Route::post('/vouchers/{voucher}/toggle', [AdminVoucherController::class, 'toggle'])->name('vouchers.toggle');
        Route::delete('/vouchers/{voucher}', [AdminVoucherController::class, 'destroy'])->name('vouchers.destroy');

        // Giải đấu
        Route::get('/tournaments', [AdminTournamentController::class, 'index'])->name('tournaments.index');
        Route::get('/tournaments/{tournament}', [AdminTournamentController::class, 'show'])->name('tournaments.show');
        Route::post('/tournaments/{tournament}/approve', [AdminTournamentController::class, 'approve'])->name('tournaments.approve');
        Route::post('/tournaments/{tournament}/reject', [AdminTournamentController::class, 'reject'])->name('tournaments.reject');

        // Đánh giá
        Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
        Route::delete('/reviews/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');

        // Khiếu nại
        Route::get('/complaints', [AdminComplaintController::class, 'index'])->name('complaints.index');
        Route::post('/complaints/{complaint}/resolve', [AdminComplaintController::class, 'resolve'])->name('complaints.resolve');

        // Đối soát
        Route::get('/settlements', [AdminSettlementController::class, 'index'])->name('settlements.index');
        Route::post('/settlements', [AdminSettlementController::class, 'store'])->name('settlements.store');
        Route::post('/settlements/{settlement}/paid', [AdminSettlementController::class, 'markPaid'])->name('settlements.paid');

        // Thông báo
        Route::get('/announcements', [AdminAnnouncementController::class, 'index'])->name('announcements.index');
        Route::post('/announcements', [AdminAnnouncementController::class, 'store'])->name('announcements.store');
        Route::delete('/announcements/{announcement}', [AdminAnnouncementController::class, 'destroy'])->name('announcements.destroy');

        // Khung giờ bị khóa
        Route::get('/blocked-slots', [AdminBlockedSlotController::class, 'index'])->name('blocked-slots.index');
        Route::post('/blocked-slots', [AdminBlockedSlotController::class, 'store'])->name('blocked-slots.store');
        Route::delete('/blocked-slots/{blockedSlot}', [AdminBlockedSlotController::class, 'destroy'])->name('blocked-slots.destroy');
    });
});

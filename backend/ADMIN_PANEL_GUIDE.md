# Hướng dẫn Trang Quản trị (Admin Panel) — DatSanTheThao

## 1. Luồng hoạt động của trang quản trị
1. Người dùng truy cập `http://127.0.0.1:8000/admin` (hoặc `/`).
2. Middleware `AdminPanelAuth` (`admin.web`) kiểm tra phiên đăng nhập (`Auth::check()`), `role === 'admin'` và `status === 'active'`.
3. Nếu chưa đăng nhập hoặc không đủ quyền → tự động chuyển hướng về `/admin/login`.
4. Sau khi đăng nhập thành công tại `AdminAuthController@login`, hệ thống chuyển vào trang Tổng quan (`/admin`) với giao diện Bootstrap 5 (Sidebar + Header).
5. Mọi thao tác quản lý đi qua **Web Route (`routes/web.php`) → Middleware `admin.web` → Admin Controller (`app/Http/Controllers/Admin/*`) → Service / Model → MySQL (`datsanthethao`) → Blade View (`resources/views/admin/*`)**.

---

## 2. Danh sách tất cả Route của Admin Panel
- **Xác thực**:
  - `GET /admin/login` (`admin.login`) — Form đăng nhập
  - `POST /admin/login` (`admin.login.post`) — Xử lý đăng nhập
  - `POST /admin/logout` (`admin.logout`) — Đăng xuất
- **Tổng quan**:
  - `GET /admin` (`admin.dashboard`) — Dashboard thống kê
- **Người dùng**:
  - `GET /admin/users` (`admin.users.index`)
  - `POST /admin/users/{user}/lock`, `POST /admin/users/{user}/unlock`
  - `POST /admin/users/{user}/approve-owner`, `POST /admin/users/{user}/reject-owner`
- **Sân thể thao**:
  - `GET /admin/courts`, `GET /admin/courts/{court}`
  - `POST /admin/courts/{court}/approve`, `POST /admin/courts/{court}/reject`, `POST /admin/courts/{court}/toggle-active`
  - `POST /admin/courts/{court}/sub-courts`, `POST /admin/courts/{court}/price-rules`, `DELETE /admin/courts/{court}/price-rules/{rule}`
- **Đơn đặt sân**:
  - `GET /admin/bookings`, `GET /admin/bookings/{booking}`
  - `POST /admin/bookings/{booking}/approve`, `reject`, `check-in`, `check-out`, `cancel`, `payments`
- **Mã giảm giá**: `GET /admin/vouchers`, `POST /admin/vouchers`, `POST /admin/vouchers/{voucher}/toggle`, `DELETE /admin/vouchers/{voucher}`
- **Giải đấu**: `GET /admin/tournaments`, `GET /admin/tournaments/{tournament}`, `POST /admin/tournaments/{tournament}/approve`, `reject`
- **Đánh giá**: `GET /admin/reviews`, `DELETE /admin/reviews/{review}`
- **Khiếu nại**: `GET /admin/complaints`, `POST /admin/complaints/{complaint}/resolve`
- **Đối soát**: `GET /admin/settlements`, `POST /admin/settlements`, `POST /admin/settlements/{settlement}/paid`
- **Thông báo**: `GET /admin/announcements`, `POST /admin/announcements`, `DELETE /admin/announcements/{announcement}`
- **Khung giờ bị khóa**: `GET /admin/blocked-slots`, `POST /admin/blocked-slots`, `DELETE /admin/blocked-slots/{blockedSlot}`

---

## 3. Cấu trúc thư mục các file đã tạo
- **Middleware**: `app/Http/Middleware/AdminPanelAuth.php` (đăng ký alias `admin.web` trong `app/Http/Kernel.php`)
- **Controllers** (`app/Http/Controllers/Admin/`):
  - `AdminAuthController.php`, `AdminDashboardController.php`, `AdminUserController.php`, `AdminCourtController.php`, `AdminBookingController.php`, `AdminVoucherController.php`, `AdminTournamentController.php`, `AdminReviewController.php`, `AdminComplaintController.php`, `AdminSettlementController.php`, `AdminAnnouncementController.php`, `AdminBlockedSlotController.php`
- **Views** (`resources/views/admin/`):
  - `layouts/app.blade.php`, `auth/login.blade.php`, `dashboard.blade.php`
  - `users/index.blade.php`, `courts/index.blade.php`, `courts/show.blade.php`, `bookings/index.blade.php`, `bookings/show.blade.php`, `vouchers/index.blade.php`, `tournaments/index.blade.php`, `tournaments/show.blade.php`, `reviews/index.blade.php`, `complaints/index.blade.php`, `settlements/index.blade.php`, `announcements/index.blade.php`, `blocked-slots/index.blade.php`
- **Routes**: `routes/web.php`

---

## 4. Cách đăng nhập vào trang quản trị
1. Khởi động MySQL trong XAMPP Control Panel.
2. Chạy server Laravel trong thư mục `backend/`:
   ```bash
   cd e:\Study\LTDD\DatSanTheThao\backend
   php artisan serve
   ```
3. Mở trình duyệt truy cập: **`http://127.0.0.1:8000/admin`** (tự động chuyển tới `/admin/login`).

---

## 5. Tài khoản Admin demo để test
- **Email**: `admin@datsan.vn`
- **Mật khẩu**: `password`
- *(Lưu ý: Các tài khoản `owner` hoặc `user` khác sẽ bị chặn không cho vào trang quản trị).*

---

## 6. Các chức năng chính của từng trang
- **Tổng quan**: Thống kê sân, đơn hôm nay/tuần/tháng, doanh thu tháng (VND), đơn chờ duyệt, khiếu nại mới.
- **Đơn đặt sân**: Tìm kiếm, lọc theo trạng thái/ngày, xem chi tiết, duyệt, từ chối, check-in, check-out, hủy, ghi nhận thanh toán.
- **Sân thể thao**: Tìm kiếm, lọc, duyệt/từ chối sân, bật/tắt hoạt động, thêm sân con & bảng giá.
- **Người dùng**: Tìm kiếm, lọc vai trò/trạng thái, khóa/mở khóa tài khoản, duyệt/từ chối chủ sân (`owner`).
- **Mã giảm giá, Giải đấu, Đánh giá, Khiếu nại, Đối soát, Thông báo, Khung giờ khóa**: Đầy đủ danh sách, tạo mới, duyệt/xử lý và xóa.

---

## 7. Hướng dẫn chạy và kiểm tra
- Chỉ sử dụng **1 database duy nhất** là `datsanthethao` trên MySQL (`127.0.0.1:3306`). Database `datsanthethao_test` đã được xóa.
- Kiểm tra danh sách route: `php artisan route:list --path=admin`


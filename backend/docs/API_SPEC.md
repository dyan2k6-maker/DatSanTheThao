# Đặc tả API Backend — DatSanTheThao (`v1`)

Base URL: `http://localhost:8000/api/v1`

## Quy ước chung
- **Xác thực**: Bearer Token (Laravel Sanctum) trong header `Authorization: Bearer <token>`.
- **Định dạng lỗi**: `{ "message": "...", "errors": { ... } }` với các mã HTTP `401`, `403`, `404`, `405`, `409`, `422`, `429`, `500`.
- **Kiểu dữ liệu**: `id` là chuỗi (`"1"`), tên trường `camelCase`, ngày `YYYY-MM-DD`, giờ `HH:mm`, thời điểm ISO 8601 (`+07:00`), tiền là số nguyên VND.

---

## 1. Hệ thống & Upload
| Method | Endpoint | Quyền | Mô tả |
|---|---|---|---|
| `GET` | `/health` | Công khai | Kiểm tra trạng thái API & MySQL |
| `GET` | `/meta` | Công khai | Danh mục môn thể thao, tiện ích, trạng thái, phương thức thanh toán |
| `POST` | `/uploads` | `auth:sanctum` | Upload ảnh (`file`: jpg/png/webp, tối đa 2MB), trả về `url` |

## 2. Xác thực (`/auth`)
| Method | Endpoint | Quyền | Mô tả |
|---|---|---|---|
| `POST` | `/auth/register` | Công khai | Đăng ký `user` hoặc `owner` (owner mặc định `pending`) |
| `POST` | `/auth/login` | Công khai | Đăng nhập bằng `email` hoặc `phone` + `password` |
| `POST` | `/auth/logout` | `auth:sanctum` | Thu hồi token hiện tại |
| `GET` | `/auth/me` | `auth:sanctum` | Lấy thông tin tài khoản hiện tại |
| `PUT` | `/auth/profile` | `auth:sanctum` | Cập nhật hồ sơ cá nhân |
| `PUT` | `/auth/password` | `auth:sanctum` | Đổi mật khẩu |
| `POST` | `/auth/forgot-password` | Công khai | Gửi OTP 6 số (hết hạn 10 phút) |
| `POST` | `/auth/verify-otp` | Công khai | Kiểm tra OTP (tối đa 5 lần thử) |
| `POST` | `/auth/reset-password` | Công khai | Đặt lại mật khẩu bằng OTP |

## 3. Tra cứu công khai
| Method | Endpoint | Mô tả |
|---|---|---|
| `GET` | `/courts` | Danh sách sân `approved` & `is_active` (lọc `sport`, `min_price`, `max_price`, `search`, `lat,lng,radius`, `sort`) |
| `GET` | `/courts/{id}` | Chi tiết sân, sân con, bảng giá |
| `GET` | `/courts/{id}/reviews` | Danh sách đánh giá của sân |
| `GET` | `/courts/{id}/availability?date=YYYY-MM-DD` | Trạng thái từng khung giờ (`available`/`booked`/`blocked`/`past`) |
| `GET` | `/vouchers` | Danh sách voucher còn hạn |
| `POST` | `/vouchers/validate` | Kiểm tra mã voucher & tính tiền giảm |
| `GET` | `/tournaments` | Danh sách giải đấu |
| `GET` | `/tournaments/{id}` | Chi tiết giải đấu (`teams`, `matches`, `standings`) |

## 4. API Người dùng (`auth:sanctum`)
- `GET /bookings`, `POST /bookings`, `GET /bookings/{id}`, `POST /bookings/{id}/cancel`
- `GET /favorites`, `POST /favorites`, `DELETE /favorites/{courtId}`
- `POST /reviews`, `PUT /reviews/{id}`, `DELETE /reviews/{id}`
- `GET /complaints`, `POST /complaints`
- `GET /notifications`, `GET /notifications/unread-count`, `POST /notifications/{id}/read`, `POST /notifications/read-all`
- `POST /tournaments/{id}/teams`

## 5. API Chủ sân (`auth:sanctum`, `role:owner`)
- **Sân**: `GET /owner/courts`, `POST /owner/courts`, `GET /owner/courts/{id}`, `PUT /owner/courts/{id}`, `POST /owner/courts/{id}/toggle-active`, `DELETE /owner/courts/{id}`, `POST /owner/courts/{id}/price-rules`, `DELETE /owner/courts/{id}/price-rules/{ruleId}`
- **Đơn đặt sân**: `GET /owner/bookings`, `GET /owner/bookings/{id}`, `POST /owner/bookings/{id}/approve`, `POST /owner/bookings/{id}/reject`, `POST /owner/bookings/{id}/check-in`, `POST /owner/bookings/{id}/check-out`, `POST /owner/bookings/{id}/no-show`, `POST /owner/bookings/{id}/cancel`, `POST /owner/bookings/{id}/payments`, `POST /owner/bookings/{id}/extra-charges`
- **Khóa giờ**: `GET /owner/blocked-slots`, `POST /owner/blocked-slots`, `DELETE /owner/blocked-slots/{id}`
- **Thống kê**: `GET /owner/dashboard`, `GET /owner/revenue`
- **Giải đấu & Khiếu nại**: `GET /owner/tournaments`, `POST /owner/tournaments`, `POST /owner/tournaments/{id}/teams/{teamId}/approve`, `POST /owner/tournaments/{id}/teams/{teamId}/reject`, `POST /owner/tournaments/{id}/matches/{matchId}/result`, `GET /owner/complaints`, `POST /owner/complaints/{id}/reply`

## 6. API Quản trị (`auth:sanctum`, `role:admin`)
- `GET /admin/stats`
- `GET /admin/users`, `POST /admin/users/{id}/lock`, `POST /admin/users/{id}/unlock`
- `POST /admin/owners/{id}/approve`, `POST /admin/owners/{id}/reject`
- `GET /admin/courts`, `POST /admin/courts/{id}/approve`, `POST /admin/courts/{id}/reject`
- `GET /admin/complaints`, `POST /admin/complaints/{id}/resolve`
- `GET /admin/vouchers`, `POST /admin/vouchers`, `DELETE /admin/vouchers/{id}`
- `GET /admin/announcements`, `POST /admin/announcements`, `DELETE /admin/announcements/{id}`
- `GET /admin/settlements`, `GET /admin/bookings`


# Hướng dẫn Backend Laravel API — DatSanTheThao

## 1. Cấu trúc thư mục chính (`backend/app/`)
- `Http/Controllers/Api/`: Controller xử lý request/response JSON (chia 3 nhóm: Công khai/User, `Owner/`, `Admin/`).
- `Http/Middleware/EnsureUserHasRole.php`: Kiểm tra vai trò (`role:owner`, `role:admin`) và trạng thái `active`.
- `Http/Resources/`: Chuẩn hóa dữ liệu trả về (`camelCase`, `id` dạng chuỗi, ngày/giờ chuẩn).
- `Services/`: Chứa toàn bộ nghiệp vụ (`BookingService`, `PricingService`, `PaymentService`, `ReviewService`, `NotificationService`).
- `Exceptions/Handler.php`: Bắt mọi ngoại lệ trên `api/*` và trả về JSON thống nhất.

## 2. Vòng đời một Request API
```
Client (Mobile / Postman)
   │  HTTP Request (kèm Bearer Token nếu cần)
   ▼
routes/api.php (prefix /api/v1)
   │
   ▼
Middleware (throttle, auth:sanctum, role:owner|admin)
   │
   ▼
Controller (Validate dữ liệu đầu vào)
   │
   ▼
Service (Xử lý nghiệp vụ trong DB::transaction)
   │
   ▼
Model (Eloquent) ──► MySQL (datsanthethao)
   │
   ▼
API Resource ──► JSON Response
```

## 3. Ví dụ luồng Đặt sân (`POST /api/v1/bookings`)
1. `BookingController@store` validate `courtId`, `subCourtId`, `date`, `selectedSlots`, `paymentMethod`.
2. `BookingService@createBooking` mở `DB::transaction`:
   - Kiểm tra sân `approved` & `is_active`, khung giờ liền kề, không quá khứ, không trùng `blocked_slots`.
   - `PricingService` tính giá từng khung giờ theo `court_price_rules` và áp `voucherCode` (nếu có).
   - Tạo bản ghi `bookings` (mã `DS-YYMMDD-XXXX`) và các dòng `booking_slots` (`active = true`).
   - Nếu trùng giờ, MySQL báo lỗi unique key → `BookingService` ném `ConflictHttpException` → `Handler` trả `409`.
   - Nếu thanh toán QR mô phỏng (`PAYMENT_QR_SIMULATED=true`), `PaymentService` ghi nhận `BookingPayment` và chuyển đơn sang `confirmed`.

## 4. Cách chạy dự án trên máy local
```bash
cd e:\Study\LTDD\DatSanTheThao\backend
php artisan serve
# API chạy tại: http://127.0.0.1:8000/api/v1
```
Chạy kiểm thử tự động (trên DB riêng `datsanthethao_test`):
```bash
php artisan test
```


# Thiết Kế Cơ Sở Dữ Liệu Laravel Cho Dự Án DatSanTheThao

Tài liệu này được tổng hợp từ việc đọc trực tiếp toàn bộ dữ liệu mẫu (`frontend/data/seed.js`), tầng truy cập dữ liệu (`frontend/services/db.js`, `frontend/services/auth.js`), hằng số (`frontend/constants/*`) và các màn hình sử dụng thực tế trong `frontend/app/**`.

**Quy ước thiết kế áp dụng xuyên suốt:**
- **Tiền tệ (VND):** Dùng `unsignedBigInteger` (đồng bộ cho mọi cột giá, cọc, giảm giá, phí phát sinh, tổng thu, hoàn tiền) vì tiền VND không có phần thập phân và tránh lỗi tràn số / sai số dấu phẩy động (khắc phục vấn đề `decimal(10,2)` ở migration mẫu).
- **Trạng thái / loại (Status / Type):** Dùng `string` (độ dài 32 hoặc 50) kết hợp danh sách giá trị hợp lệ kiểm soát ở tầng Model/Validation, tránh `ENUM` cứng trong MySQL để dễ mở rộng.
- **Khóa chính:** Dùng `id` (`bigIncrements` / `bigint unsigned`) trên toàn bộ bảng Laravel; nếu cần giữ mã tham chiếu cũ khi import seed có thể thêm hoặc map qua `code` / `legacy_id`.

---

## 1. Tổng quan & Bảng ánh xạ

Tổng cộng đề xuất **17 bảng nghiệp vụ** (chưa tính các bảng hạ tầng mặc định của Laravel như `password_reset_tokens`, `failed_jobs`, `personal_access_tokens`, `migrations`).

| # | Nguồn Frontend | Bảng Laravel | Model Eloquent | Ghi chú |
|---|---|---|---|---|
| 1 | `users` (`SEED_USERS`) | `users` | `User` | Bổ sung thông tin chủ sân & ngân hàng |
| 2 | `courts` (`SEED_COURTS`) | `courts` *(hoặc `venues`)* | `Court` *(hoặc `Venue`)* | Cụm sân thể thao |
| 3 | `courts[].subCourts` | `sub_courts` | `SubCourt` | Tách bảng con để đặt/khóa theo từng sân con |
| 4 | `courts[].priceRules` | `court_price_rules` | `CourtPriceRule` | Tách bảng con để tính giá theo khung giờ |
| 5 | `bookings` (`SEED_BOOKINGS`) | `bookings` | `Booking` | Đơn đặt sân |
| 6 | `bookings[].payments` | `booking_payments` | `BookingPayment` | Lịch sử giao dịch thu/cọc/hoàn tiền |
| 7 | `bookings[].extraCharges` | `booking_extra_charges` | `BookingExtraCharge` | Phát sinh nước uống, thuê vợt/bóng... |
| 8 | `blockedSlots` (`SEED_BLOCKED_SLOTS`) | `blocked_slots` | `BlockedSlot` | Khung giờ bảo trì / khách cố định |
| 9 | `reviews` (`SEED_REVIEWS`) | `reviews` | `Review` | Đánh giá sân theo đơn đặt |
| 10 | `tournaments` (`SEED_TOURNAMENTS`) | `tournaments` | `Tournament` | Giải đấu phong trào |
| 11 | `tournaments[].teams` | `tournament_teams` | `TournamentTeam` | Đội đăng ký tham gia giải |
| 12 | `tournaments[].matches` | `tournament_matches` | `TournamentMatch` | Lịch thi đấu & tỷ số |
| 13 | `tournaments[].standings` | `tournament_standings` | `TournamentStanding` | Bảng xếp hạng giải đấu |
| 14 | `vouchers` (`SEED_VOUCHERS`) | `vouchers` | `Voucher` | Mã giảm giá |
| 15 | `notifications` (`SEED_NOTIFICATIONS`) | `notifications` | `Notification` | Thông báo hệ thống |
| 16 | `complaints` (`SEED_COMPLAINTS`) | `complaints` | `Complaint` | Khiếu nại sau đặt sân |
| 17 | `@datsan_favorites` (`AsyncStorage`) | `favorites` | `Favorite` | Sân yêu thích của người dùng |

> **Ghi chú về tính năng nhắn tin:** Tính năng chat User–Chủ sân đã quyết định bỏ nên **không** thiết kế bảng `conversations`/`messages`. Trong frontend hiện chỉ còn vết comment `{/* Contact Bar: Call & Chat */}` tại `frontend/app/court-detail/[id].jsx` (thực tế chỉ có nút gọi hotline) và icon `chatbubble-ellipses-outline` tại `frontend/app/booking-detail/[id].jsx` dùng để hiển thị ghi chú đơn (`booking.note`).

---

## 2. Sơ đồ quan hệ thực thể (Mermaid ERD)

```mermaid
erDiagram
    users ||--o{ courts : "owns (owner_id)"
    users ||--o{ bookings : "books (user_id)"
    users ||--o{ reviews : "writes"
    users ||--o{ notifications : "receives"
    users ||--o{ complaints : "files"
    users ||--o{ tournaments : "organizes (owner_id)"
    users ||--o{ favorites : "bookmarks"

    courts ||--o{ sub_courts : "has"
    courts ||--o{ court_price_rules : "has"
    courts ||--o{ bookings : "receives"
    courts ||--o{ blocked_slots : "has"
    courts ||--o{ reviews : "receives"
    courts ||--o{ favorites : "in"

    sub_courts ||--o{ bookings : "assigned_to"
    sub_courts ||--o{ blocked_slots : "blocks"

    vouchers ||--o{ bookings : "applied_to"

    bookings ||--o{ booking_payments : "has"
    bookings ||--o{ booking_extra_charges : "has"
    bookings ||--o| reviews : "has_one"
    bookings ||--o{ complaints : "has"

    tournaments ||--o{ tournament_teams : "has"
    tournaments ||--o{ tournament_matches : "has"
    tournaments ||--o{ tournament_standings : "has"
```

---

## 3. Chi tiết cấu trúc từng bảng

### 3.1 `users` (Người dùng, Chủ sân, Quản trị viên)
- **Mục đích:** Lưu tài khoản đăng nhập và hồ sơ theo 3 vai trò (`user`, `owner`, `admin`).
- **Màn hình dùng:** `frontend/services/auth.js`, `frontend/app/(auth)/*`, `frontend/app/(tabs)/profile.jsx`, `frontend/app/admin-users.jsx`, `frontend/app/(admin)/moderation.jsx`, `frontend/app/bank-info.jsx`.

| Tên cột | Kiểu Laravel/SQL | Null | Mặc định | Khóa/FK | Index/Unique | Nguồn frontend | Ghi chú |
|---|---|---|---|---|---|---|---|
| `id` | `id()` / `bigint unsigned` | No | AI | PK | - | `seed.js: id` | - |
| `role` | `string(20)` | No | `'user'` | - | Index | `seed.js: role` | `admin`, `owner`, `user` |
| `full_name` | `string(150)` | No | - | - | - | `seed.js: fullName` | Thay/đồng bộ cột `name` mặc định |
| `email` | `string(150)` | No | - | - | Unique | `seed.js: email` | - |
| `phone` | `string(20)` | No | - | - | Unique | `seed.js: phone` | Dùng đăng nhập trong `auth.js` |
| `password` | `string(255)` | No | - | - | - | `auth.js: password` | Bắt buộc cho Laravel Sanctum |
| `avatar` | `string(500)` | Yes | `null` | - | - | `seed.js: avatar` | URL ảnh đại diện |
| `status` | `string(20)` | No | `'active'` | - | Index | `seed.js/auth.js: status` | `active`, `pending`, `locked` |
| `points` | `unsignedInteger` | No | `0` | - | - | `seed.js: points` | Cộng điểm khi đăng ký/đánh giá |
| `business_license` | `string(100)` | Yes | `null` | - | - | `seed.js: businessLicense` | Dành cho `owner` |
| `id_card` | `string(50)` | Yes | `null` | - | - | `seed.js: idCard` | CCCD chủ sân |
| `court_cluster_name` | `string(200)` | Yes | `null` | - | - | `seed.js: courtClusterName` | Tên cụm sân khi đăng ký |
| `court_cluster_address` | `string(255)` | Yes | `null` | - | - | `seed.js: courtClusterAddress` | Địa chỉ cụm sân |
| `bank_name` | `string(100)` | Yes | `null` | - | - | `seed.js: bankInfo.bankName` | Hoặc tách bảng `owner_bank_accounts` |
| `bank_account_number` | `string(50)` | Yes | `null` | - | - | `seed.js: bankInfo.accountNumber` | STK nhận đối soát |
| `bank_account_name` | `string(150)` | Yes | `null` | - | - | `seed.js: bankInfo.accountName` | Chủ tài khoản ngân hàng |
| `email_verified_at` | `timestamp` | Yes | `null` | - | - | Laravel mặc định | - |
| `remember_token` | `string(100)` | Yes | `null` | - | - | Laravel mặc định | - |
| `timestamps` | `timestamp` | Yes | `null` | - | - | `seed.js: createdAt` | `created_at`, `updated_at` |

### 3.2 `courts` (Cụm sân thể thao)
- **Mục đích:** Lưu thông tin cụm sân thể thao do chủ sân đăng ký và được admin duyệt.
- **Màn hình dùng:** `frontend/app/(tabs)/index.jsx`, `frontend/app/(tabs)/search.jsx`, `frontend/app/court-detail/[id].jsx`, `frontend/app/court-create.jsx`, `frontend/app/court-form.jsx`, `frontend/app/(owner)/courts.jsx`, `frontend/app/(admin)/moderation.jsx`.

| Tên cột | Kiểu Laravel/SQL | Null | Mặc định | Khóa/FK | Index/Unique | Nguồn frontend | Ghi chú |
|---|---|---|---|---|---|---|---|
| `id` | `id()` / `bigint unsigned` | No | AI | PK | - | `seed.js: id` | - |
| `owner_id` | `foreignId` | No | - | FK -> `users.id` | Index | `seed.js: ownerId` | `onDelete('cascade')` |
| `name` | `string(200)` | No | - | - | - | `seed.js: name` | - |
| `sport` | `string(30)` | No | - | - | Index | `seed.js: sport` | `football`, `badminton`, `tennis`, `pickleball`, `basketball`, `volleyball` |
| `type` | `string(100)` | No | - | - | - | `seed.js: type` | VD: `Sân 7 người`, `Sân tiêu chuẩn` |
| `surface` | `string(100)` | No | - | - | - | `seed.js: surface` | VD: `Cỏ nhân tạo`, `Sàn cao su thảm PVC` |
| `description` | `text` | Yes | `null` | - | - | `seed.js: description` | - |
| `address` | `string(255)` | No | - | - | - | `seed.js: address` | - |
| `lat` | `decimal(10,7)` | Yes | `null` | - | - | `seed.js: lat` | Tọa độ tính khoảng cách |
| `lng` | `decimal(10,7)` | Yes | `null` | - | - | `seed.js: lng` | Tọa độ tính khoảng cách |
| `images` | `json` | No | `'[]'` | - | - | `seed.js: images` | Mảng URL ảnh |
| `amenities` | `json` | No | `'[]'` | - | - | `seed.js: amenities` | Mảng mã tiện ích (`parking`, `wifi`...) |
| `attrs` | `json` | Yes | `null` | - | - | `seed.js: attrs`, `sportForms.js` | Thông số kỹ thuật riêng từng môn |
| `deposit_percent` | `unsignedTinyInteger` | No | `30` | - | - | `seed.js: depositPercent` | % tiền cọc |
| `free_cancellation_hours` | `unsignedSmallInteger` | No | `4` | - | - | `seed.js: freeCancellationHours` | Số giờ hủy miễn phí trước giờ chơi |
| `open_time` | `time` | No | `'06:00:00'` | - | - | `seed.js: openTime` | Giờ mở cửa (`HH:mm`) |
| `close_time` | `time` | No | `'23:00:00'` | - | - | `seed.js: closeTime` | Giờ đóng cửa (`HH:mm`) |
| `slot_duration_minutes` | `unsignedSmallInteger` | No | `60` | - | - | `seed.js: slotDurationMinutes` | Độ dài 1 ca đặt (phút) |
| `rating` | `decimal(3,2)` | No | `0.00` | - | - | `seed.js: rating` | Trường tính toán/cache từ `reviews` |
| `review_count` | `unsignedInteger` | No | `0` | - | - | `seed.js: reviewCount` | Trường tính toán/cache từ `reviews` |
| `status` | `string(20)` | No | `'pending'` | - | Index | `seed.js: status` | `pending`, `approved`, `rejected` |
| `reject_reason` | `text` | Yes | `null` | - | - | `seed.js: rejectReason` | Lý do admin từ chối |
| `is_active` | `boolean` | No | `true` | - | Index | `seed.js: isActive` | Chủ sân bật/tạm ẩn sân |
| `timestamps` | `timestamp` | Yes | `null` | - | - | - | `created_at`, `updated_at` |

### 3.3 `sub_courts` (Sân con thuộc cụm sân)
- **Mục đích:** Lưu từng sân con (`Sân 7A1`, `Sân CL 01`...) để kiểm tra trùng lịch và khóa lịch chính xác.
- **Màn hình dùng:** `frontend/app/court-detail/[id].jsx`, `frontend/app/checkout.jsx`, `frontend/app/schedule.jsx`, `frontend/app/court-form.jsx`.

| Tên cột | Kiểu Laravel/SQL | Null | Mặc định | Khóa/FK | Index/Unique | Nguồn frontend | Ghi chú |
|---|---|---|---|---|---|---|---|
| `id` | `id()` / `bigint unsigned` | No | AI | PK | - | Tách từ `courts[].subCourts` | - |
| `court_id` | `foreignId` | No | - | FK -> `courts.id` | Unique(`court_id`, `name`) | `courts.id` | `onDelete('cascade')` |
| `name` | `string(100)` | No | - | - | - | `seed.js: subCourts[]` | VD: `Sân 7A1` |
| `is_active` | `boolean` | No | `true` | - | - | - | Cho phép tạm khóa 1 sân con |
| `timestamps` | `timestamp` | Yes | `null` | - | - | - | - |

### 3.4 `court_price_rules` (Bảng giá theo khung giờ)
- **Mục đích:** Lưu giá thuê theo khung giờ (`from` → `to`) của cụm sân.
- **Màn hình dùng:** `frontend/app/court-detail/[id].jsx`, `frontend/app/checkout.jsx`, `frontend/app/court-form.jsx`.

| Tên cột | Kiểu Laravel/SQL | Null | Mặc định | Khóa/FK | Index/Unique | Nguồn frontend | Ghi chú |
|---|---|---|---|---|---|---|---|
| `id` | `id()` / `bigint unsigned` | No | AI | PK | - | Tách từ `courts[].priceRules` | - |
| `court_id` | `foreignId` | No | - | FK -> `courts.id` | Index | `courts.id` | `onDelete('cascade')` |
| `from_time` | `time` | No | - | - | - | `seed.js: priceRules[].from` | VD: `06:00:00` |
| `to_time` | `time` | No | - | - | - | `seed.js: priceRules[].to` | VD: `16:00:00` |
| `price` | `unsignedBigInteger` | No | - | - | - | `seed.js: priceRules[].price` | Đơn vị VND/giờ |
| `label` | `string(100)` | Yes | `null` | - | - | `seed.js: priceRules[].label` | VD: `Giờ vàng buổi tối` |
| `timestamps` | `timestamp` | Yes | `null` | - | - | - | - |

### 3.5 `bookings` (Đơn đặt sân)
- **Mục đích:** Lưu thông tin đơn đặt sân, tiền thuê, trạng thái duyệt/check-in/hoàn thành và thanh toán.
- **Màn hình dùng:** `frontend/app/checkout.jsx`, `frontend/app/(tabs)/bookings.jsx`, `frontend/app/booking-detail/[id].jsx`, `frontend/app/(owner)/bookings-request.jsx`, `frontend/app/(owner)/dashboard.jsx`, `frontend/app/(owner)/revenue.jsx`, `frontend/app/(admin)/finance.jsx`.

| Tên cột | Kiểu Laravel/SQL | Null | Mặc định | Khóa/FK | Index/Unique | Nguồn frontend | Ghi chú |
|---|---|---|---|---|---|---|---|
| `id` | `id()` / `bigint unsigned` | No | AI | PK | - | `seed.js: id` | - |
| `code` | `string(30)` | No | - | - | Unique | `seed.js: code` | VD: `DS-261127-1001` |
| `user_id` | `foreignId` | No | - | FK -> `users.id` | Index | `seed.js: userId` | `onDelete('restrict')` |
| `court_id` | `foreignId` | No | - | FK -> `courts.id` | Index | `seed.js: courtId` | `onDelete('restrict')` |
| `sub_court_id` | `foreignId` | No | - | FK -> `sub_courts.id` | Index | `seed.js: subCourt` | `onDelete('restrict')` |
| `booking_date` | `date` | No | - | - | Index | `seed.js: date` | `YYYY-MM-DD` |
| `start_time` | `time` | No | - | - | - | `seed.js: startTime` | `HH:mm:ss` |
| `end_time` | `time` | No | - | - | - | `seed.js: endTime` | `HH:mm:ss` |
| `selected_slots` | `json` | Yes | `null` | - | - | `checkout.jsx: selectedSlots` | Lưu chi tiết các slot đặt liên tiếp |
| `total_price` | `unsignedBigInteger` | No | `0` | - | - | `seed.js: totalPrice` | Tiền sân gốc (VND) |
| `deposit` | `unsignedBigInteger` | No | `0` | - | - | `seed.js: deposit` | Tiền cọc yêu cầu (VND) |
| `voucher_id` | `foreignId` | Yes | `null` | FK -> `vouchers.id` | - | `seed.js: voucherCode` | `onDelete('set null')` |
| `voucher_code` | `string(50)` | Yes | `null` | - | - | `seed.js: voucherCode` | Snapshot mã voucher đã áp |
| `discount_amount` | `unsignedBigInteger` | No | `0` | - | - | `seed.js: discountAmount` | Tiền giảm giá (VND) |
| `final_amount` | `unsignedBigInteger` | No | `0` | - | - | `seed.js: finalAmount` | Sau giảm giá (VND) |
| `amount_paid` | `unsignedBigInteger` | No | `0` | - | - | `seed.js: amountPaid` | Cache tổng đã thanh toán |
| `remaining` | `unsignedBigInteger` | No | `0` | - | - | `seed.js: remaining` | Cache số tiền còn thiếu |
| `payment_method` | `string(20)` | No | `'cash'` | - | - | `seed.js: paymentMethod` | `cash`, `qr` |
| `payment_status` | `string(20)` | No | `'unpaid'` | - | Index | `seed.js: paymentStatus` | `unpaid`, `partial`, `paid`, `refunded` |
| `status` | `string(20)` | No | `'pending'` | - | Index | `seed.js/sports.js: status` | `pending`, `confirmed`, `checked_in`, `completed`, `cancelled`, `rejected`, `no_show` |
| `note` | `text` | Yes | `null` | - | - | `checkout.jsx: note` | Ghi chú của khách |
| `reject_reason` | `text` | Yes | `null` | - | - | `seed.js: rejectReason` | Lý do từ chối |
| `qr_payload` | `text` | Yes | `null` | - | - | `seed.js: qrPayload` | Chuỗi JSON check-in QR |
| `approved_at` | `timestamp` | Yes | `null` | - | - | `seed.js: approvedAt` | - |
| `checked_in_at` | `timestamp` | Yes | `null` | - | - | `seed.js: checkedInAt` | - |
| `checked_out_at` | `timestamp` | Yes | `null` | - | - | `seed.js: checkedOutAt` | - |
| `completed_at` | `timestamp` | Yes | `null` | - | - | `seed.js: completedAt` | - |
| `cancelled_at` | `timestamp` | Yes | `null` | - | - | `seed.js: cancelledAt` | - |
| `rejected_at` | `timestamp` | Yes | `null` | - | - | `seed.js: rejectedAt` | - |
| `timestamps` | `timestamp` | Yes | `null` | - | - | `seed.js: createdAt` | - |

> **Trường phi chuẩn hóa ở frontend (`userName`, `userPhone`, `ownerId`, `ownerName`, `courtName`, `courtAddress`):** Trong Laravel có thể lấy qua quan hệ `user`, `court`, `court.owner` nên không bắt buộc lưu trùng trên bảng `bookings` (trừ khi muốn snapshot tên lúc đặt).

### 3.6 `booking_payments` (Lịch sử thanh toán đơn)
- **Mục đích:** Lưu chi tiết từng lần thu cọc, thu đủ, thu phát sinh hoặc hoàn tiền.
- **Màn hình dùng:** `frontend/app/checkout.jsx`, `frontend/app/booking-detail/[id].jsx`, `frontend/app/(owner)/revenue.jsx`.

| Tên cột | Kiểu Laravel/SQL | Null | Mặc định | Khóa/FK | Index/Unique | Nguồn frontend | Ghi chú |
|---|---|---|---|---|---|---|---|
| `id` | `id()` / `bigint unsigned` | No | AI | PK | - | Tách từ `bookings[].payments` | - |
| `booking_id` | `foreignId` | No | - | FK -> `bookings.id` | Index | `bookings.id` | `onDelete('cascade')` |
| `type` | `string(20)` | No | - | - | - | `seed.js: payments[].type` | `deposit`, `full`, `extra`, `refund` |
| `method` | `string(20)` | No | - | - | - | `seed.js: payments[].method` | `cash`, `qr` |
| `amount` | `unsignedBigInteger` | No | - | - | - | `seed.js: payments[].amount` | VND |
| `paid_at` | `timestamp` | No | - | - | - | `seed.js: payments[].at` | Thời điểm giao dịch |
| `note` | `string(255)` | Yes | `null` | - | - | `seed.js: payments[].note` | - |
| `recorded_by` | `string(150)` | Yes | `null` | - | - | `seed.js: payments[].recordedBy` | Tên người ghi nhận |
| `timestamps` | `timestamp` | Yes | `null` | - | - | - | - |

### 3.7 `booking_extra_charges` (Phí phát sinh tại sân)
- **Mục đích:** Lưu các khoản phát sinh nước uống, thuê vợt/bóng khi khách check-in/thi đấu.
- **Màn hình dùng:** `frontend/app/booking-detail/[id].jsx`, `frontend/app/(owner)/revenue.jsx`.

| Tên cột | Kiểu Laravel/SQL | Null | Mặc định | Khóa/FK | Index/Unique | Nguồn frontend | Ghi chú |
|---|---|---|---|---|---|---|---|
| `id` | `id()` / `bigint unsigned` | No | AI | PK | - | Tách từ `bookings[].extraCharges` | - |
| `booking_id` | `foreignId` | No | - | FK -> `bookings.id` | Index | `bookings.id` | `onDelete('cascade')` |
| `name` | `string(150)` | No | - | - | - | `seed.js: extraCharges[].name` | VD: `4 chai Pocari Sweat` |
| `amount` | `unsignedBigInteger` | No | - | - | - | `seed.js: extraCharges[].amount` | VND |
| `charged_at` | `timestamp` | No | - | - | - | `seed.js: extraCharges[].at` | Thời điểm phát sinh |
| `timestamps` | `timestamp` | Yes | `null` | - | - | - | - |

### 3.8 `blocked_slots` (Khung giờ bị khóa)
- **Mục đích:** Lưu các khung giờ chủ sân khóa để bảo trì hoặc khách thuê cố định theo tháng.
- **Màn hình dùng:** `frontend/app/schedule.jsx`, `frontend/app/court-detail/[id].jsx`, `frontend/app/checkout.jsx`.

| Tên cột | Kiểu Laravel/SQL | Null | Mặc định | Khóa/FK | Index/Unique | Nguồn frontend | Ghi chú |
|---|---|---|---|---|---|---|---|
| `id` | `id()` / `bigint unsigned` | No | AI | PK | - | `seed.js: blockedSlots` | - |
| `court_id` | `foreignId` | No | - | FK -> `courts.id` | Index | `seed.js: courtId` | `onDelete('cascade')` |
| `sub_court_id` | `foreignId` | No | - | FK -> `sub_courts.id` | Index | `seed.js: subCourt` | `onDelete('cascade')` |
| `owner_id` | `foreignId` | No | - | FK -> `users.id` | - | `seed.js: ownerId` | `onDelete('cascade')` |
| `block_date` | `date` | No | - | - | Index | `seed.js: date` | `YYYY-MM-DD` |
| `from_time` | `time` | No | - | - | - | `seed.js: from` | `HH:mm:ss` |
| `to_time` | `time` | No | - | - | - | `seed.js: to` | `HH:mm:ss` |
| `reason` | `string(255)` | Yes | `null` | - | - | `seed.js: reason` | - |
| `type` | `string(30)` | No | `'maintenance'` | - | - | `seed.js: type` | `maintenance`, `fixed` |
| `timestamps` | `timestamp` | Yes | `null` | - | - | `schedule.jsx: createdAt` | - |

### 3.9 `reviews` (Đánh giá sân)
- **Mục đích:** Lưu đánh giá sao và nhận xét của khách hàng sau khi hoàn thành đơn đặt sân.
- **Màn hình dùng:** `frontend/app/review.jsx`, `frontend/app/court-detail/[id].jsx`, `frontend/app/admin-reviews.jsx`.

| Tên cột | Kiểu Laravel/SQL | Null | Mặc định | Khóa/FK | Index/Unique | Nguồn frontend | Ghi chú |
|---|---|---|---|---|---|---|---|
| `id` | `id()` / `bigint unsigned` | No | AI | PK | - | `seed.js: id` | - |
| `booking_id` | `foreignId` | Yes | `null` | FK -> `bookings.id` | Unique | `review.jsx: bookingId` | Nullable vì `SEED_REVIEWS` chưa gán `bookingId`; mỗi đơn chỉ đánh giá 1 lần |
| `court_id` | `foreignId` | No | - | FK -> `courts.id` | Index | `seed.js: courtId` | `onDelete('cascade')` |
| `user_id` | `foreignId` | No | - | FK -> `users.id` | Index | `seed.js: userId` | `onDelete('cascade')` |
| `rating` | `unsignedTinyInteger` | No | - | - | - | `seed.js: rating` | `1` đến `5` |
| `comment` | `text` | Yes | `null` | - | - | `seed.js: comment` | - |
| `status` | `string(20)` | No | `'approved'` | - | Index | `seed.js: status` | `approved`, `hidden` |
| `timestamps` | `timestamp` | Yes | `null` | - | - | `seed.js: createdAt` | - |

### 3.10 `tournaments` (Giải đấu)
- **Mục đích:** Lưu thông tin giải đấu do chủ sân tạo và admin kiểm duyệt.
- **Màn hình dùng:** `frontend/app/(tabs)/tournaments.jsx`, `frontend/app/tournament-detail/[id].jsx`, `frontend/app/tournaments-post.jsx`, `frontend/app/admin-tournaments.jsx`, `frontend/app/(admin)/moderation.jsx`.

| Tên cột | Kiểu Laravel/SQL | Null | Mặc định | Khóa/FK | Index/Unique | Nguồn frontend | Ghi chú |
|---|---|---|---|---|---|---|---|
| `id` | `id()` / `bigint unsigned` | No | AI | PK | - | `seed.js: id` | - |
| `owner_id` | `foreignId` | No | - | FK -> `users.id` | Index | `seed.js: ownerId` | `onDelete('cascade')` |
| `name` | `string(200)` | No | - | - | - | `seed.js: name` | - |
| `sport` | `string(30)` | No | - | - | Index | `seed.js: sport` | Mã môn thể thao |
| `cover` | `string(500)` | Yes | `null` | - | - | `seed.js: cover` | URL ảnh bìa |
| `prize` | `string(200)` | No | - | - | - | `seed.js: prize` | Chuỗi mô tả giải thưởng |
| `fee` | `unsignedBigInteger` | No | `0` | - | - | `seed.js: fee` | Lệ phí tham gia (VND) |
| `max_teams` | `unsignedSmallInteger` | No | `16` | - | - | `seed.js: maxTeams` | Số đội tối đa |
| `register_from` | `date` | No | - | - | - | `seed.js: registerFrom` | - |
| `register_to` | `date` | No | - | - | - | `seed.js: registerTo` | - |
| `rules` | `text` | Yes | `null` | - | - | `seed.js: rules` | Điều lệ giải |
| `status` | `string(20)` | No | `'pending'` | - | Index | `seed.js`, `moderation.jsx`, `tournament-detail` | `pending`, `open`, `ongoing`, `completed`, `rejected` |
| `approved_at` | `timestamp` | Yes | `null` | - | - | `moderation.jsx: approvedAt` | - |
| `reject_reason` | `text` | Yes | `null` | - | - | `moderation.jsx: rejectReason` | - |
| `timestamps` | `timestamp` | Yes | `null` | - | - | `seed.js: createdAt` | - |

### 3.11 `tournament_teams` (Đội đăng ký giải đấu)
- **Mục đích:** Lưu danh sách đội đăng ký vào từng giải đấu.
- **Màn hình dùng:** `frontend/app/tournament-detail/[id].jsx`.

| Tên cột | Kiểu Laravel/SQL | Null | Mặc định | Khóa/FK | Index/Unique | Nguồn frontend | Ghi chú |
|---|---|---|---|---|---|---|---|
| `id` | `id()` / `bigint unsigned` | No | AI | PK | - | Tách từ `tournaments[].teams` | - |
| `tournament_id` | `foreignId` | No | - | FK -> `tournaments.id` | Index | `tournaments.id` | `onDelete('cascade')` |
| `user_id` | `foreignId` | Yes | `null` | FK -> `users.id` | - | - | Suy đoán gắn tài khoản đội trưởng |
| `name` | `string(150)` | No | - | - | - | `seed.js: teams[].name` | Tên đội |
| `captain` | `string(150)` | No | - | - | - | `seed.js: teams[].captain` | Tên đội trưởng |
| `phone` | `string(20)` | No | - | - | - | `seed.js: teams[].phone` | SĐT liên hệ |
| `status` | `string(20)` | No | `'pending'` | - | - | `seed.js: teams[].status` | `pending`, `approved`, `rejected` |
| `timestamps` | `timestamp` | Yes | `null` | - | - | - | - |

### 3.12 `tournament_matches` & `tournament_standings`
- **Mục đích:** Lưu lịch thi đấu (`matches`) và bảng xếp hạng (`standings`) của giải đấu.
- **Màn hình dùng:** `frontend/app/tournament-detail/[id].jsx` (đọc `matches` và ghi `standings` với các trường `team`, `played`, `won`, `drawn`, `lost`, `points`).

**`tournament_matches`:**

| Tên cột | Kiểu Laravel/SQL | Null | Mặc định | Khóa/FK | Index/Unique | Nguồn frontend | Ghi chú |
|---|---|---|---|---|---|---|---|
| `id` | `id()` / `bigint unsigned` | No | AI | PK | - | `tournaments[].matches` | Trong seed đang là mảng rỗng `[]` |
| `tournament_id` | `foreignId` | No | - | FK -> `tournaments.id` | Index | `tournaments.id` | `onDelete('cascade')` |
| `round` | `string(50)` | Yes | `null` | - | - | Suy đoán | Vòng đấu |
| `home_team_id` | `foreignId` | Yes | `null` | FK -> `tournament_teams.id` | - | Suy đoán | - |
| `away_team_id` | `foreignId` | Yes | `null` | FK -> `tournament_teams.id` | - | Suy đoán | - |
| `home_score` | `unsignedSmallInteger` | Yes | `null` | - | - | Suy đoán | - |
| `away_score` | `unsignedSmallInteger` | Yes | `null` | - | - | Suy đoán | - |
| `match_time` | `dateTime` | Yes | `null` | - | - | Suy đoán | - |
| `status` | `string(20)` | No | `'scheduled'` | - | - | Suy đoán | - |
| `timestamps` | `timestamp` | Yes | `null` | - | - | - | - |

**`tournament_standings`:**

| Tên cột | Kiểu Laravel/SQL | Null | Mặc định | Khóa/FK | Index/Unique | Nguồn frontend | Ghi chú |
|---|---|---|---|---|---|---|---|
| `id` | `id()` / `bigint unsigned` | No | AI | PK | - | `tournament-detail/[id].jsx` | - |
| `tournament_id` | `foreignId` | No | - | FK -> `tournaments.id` | Index | `tournaments.id` | `onDelete('cascade')` |
| `team_id` | `foreignId` | Yes | `null` | FK -> `tournament_teams.id` | - | - | - |
| `team_name` | `string(150)` | No | - | - | - | `tournament-detail: team` | - |
| `played` | `unsignedSmallInteger` | No | `0` | - | - | `tournament-detail: played` | - |
| `won` | `unsignedSmallInteger` | No | `0` | - | - | `tournament-detail: won` | - |
| `drawn` | `unsignedSmallInteger` | No | `0` | - | - | `tournament-detail: drawn` | - |
| `lost` | `unsignedSmallInteger` | No | `0` | - | - | `tournament-detail: lost` | - |
| `points` | `unsignedSmallInteger` | No | `0` | - | - | `tournament-detail: points` | - |
| `timestamps` | `timestamp` | Yes | `null` | - | - | - | - |

### 3.13 `vouchers` (Mã giảm giá)
- **Mục đích:** Lưu mã ưu đãi giảm theo % hoặc số tiền cố định.
- **Màn hình dùng:** `frontend/app/(admin)/vouchers.jsx`, `frontend/app/checkout.jsx`.

| Tên cột | Kiểu Laravel/SQL | Null | Mặc định | Khóa/FK | Index/Unique | Nguồn frontend | Ghi chú |
|---|---|---|---|---|---|---|---|
| `id` | `id()` / `bigint unsigned` | No | AI | PK | - | `seed.js: id` | - |
| `code` | `string(50)` | No | - | - | Unique | `seed.js: code` | VD: `GIAMGIA10` |
| `discount_percent` | `unsignedTinyInteger` | Yes | `null` | - | - | `seed.js: discountPercent` | Null nếu giảm tiền mặt |
| `discount_amount` | `unsignedBigInteger` | Yes | `null` | - | - | `seed.js: discountAmount` | Null nếu giảm theo % |
| `max_discount` | `unsignedBigInteger` | No | `0` | - | - | `seed.js: maxDiscount` | VND |
| `min_order` | `unsignedBigInteger` | No | `0` | - | - | `seed.js: minOrder` | Đơn tối thiểu (VND) |
| `expires_at` | `date` | No | - | - | - | `seed.js: expiresAt` | `YYYY-MM-DD` |
| `title` | `string(150)` | No | - | - | - | `seed.js: title` | - |
| `description` | `text` | Yes | `null` | - | - | `seed.js: description` | - |
| `is_active` | `boolean` | No | `true` | - | Index | `(admin)/vouchers.jsx: isActive` | Bật/tắt mã |
| `timestamps` | `timestamp` | Yes | `null` | - | - | - | - |

### 3.14 `notifications` (Thông báo)
- **Mục đích:** Lưu thông báo gửi tới user, chủ sân hoặc admin.
- **Màn hình dùng:** `frontend/app/notifications.jsx`, `frontend/app/(tabs)/index.jsx`, `frontend/app/checkout.jsx`, `frontend/app/booking-detail/[id].jsx`, `frontend/app/(admin)/moderation.jsx`, `frontend/app/(admin)/finance.jsx`.

| Tên cột | Kiểu Laravel/SQL | Null | Mặc định | Khóa/FK | Index/Unique | Nguồn frontend | Ghi chú |
|---|---|---|---|---|---|---|---|
| `id` | `id()` / `bigint unsigned` | No | AI | PK | - | `seed.js: id` | - |
| `user_id` | `foreignId` | Yes | `null` | FK -> `users.id` | Index | `seed.js: userId` | Null nếu broadcast (`!n.userId`) |
| `booking_id` | `foreignId` | Yes | `null` | FK -> `bookings.id` | - | `notifications.jsx: bookingId` | Điều hướng tới chi tiết đơn |
| `title` | `string(200)` | No | - | - | - | `seed.js: title` | - |
| `body` | `text` | No | - | - | - | `seed.js: body` | - |
| `type` | `string(50)` | No | - | - | Index | `seed.js`, `checkout.jsx`, `moderation.jsx` | `booking_confirmed`, `booking_pending`, `booking_new`, `booking_rejected`, `court_approved`, `tournament_pending`, `tournament_approved`, `settlement_success`... |
| `is_read` | `boolean` | No | `false` | - | Index | `seed.js: read` | Tránh từ khóa `read` của SQL |
| `timestamps` | `timestamp` | Yes | `null` | - | - | `seed.js: createdAt` | - |

### 3.15 `complaints` (Khiếu nại)
- **Mục đích:** Lưu khiếu nại của khách hàng liên quan đến đơn đặt sân.
- **Màn hình dùng:** `frontend/app/booking-detail/[id].jsx`, `frontend/app/(admin)/more.jsx`.

| Tên cột | Kiểu Laravel/SQL | Null | Mặc định | Khóa/FK | Index/Unique | Nguồn frontend | Ghi chú |
|---|---|---|---|---|---|---|---|
| `id` | `id()` / `bigint unsigned` | No | AI | PK | - | `seed.js: id` | - |
| `booking_id` | `foreignId` | No | - | FK -> `bookings.id` | Index | `seed.js: bookingId` | `onDelete('cascade')` |
| `user_id` | `foreignId` | No | - | FK -> `users.id` | Index | `seed.js: userId` | `onDelete('cascade')` |
| `owner_id` | `foreignId` | No | - | FK -> `users.id` | Index | `seed.js: ownerId` | `onDelete('cascade')` |
| `content` | `text` | No | - | - | - | `seed.js: content` | Nội dung khiếu nại |
| `status` | `string(20)` | No | `'new'` | - | Index | `seed.js: status` | `new`, `in_progress`, `resolved` |
| `admin_note` | `text` | Yes | `null` | - | - | `seed.js: adminNote` | Ghi chú xử lý của admin |
| `timestamps` | `timestamp` | Yes | `null` | - | - | `seed.js: createdAt` | - |

### 3.16 `favorites` (Sân yêu thích)
- **Mục đích:** Thay thế lưu danh sách `courtId` cục bộ trong `AsyncStorage` (`@datsan_favorites`).
- **Màn hình dùng:** `frontend/app/(tabs)/index.jsx`, `frontend/app/court-detail/[id].jsx`, `frontend/app/favorites.jsx`.

| Tên cột | Kiểu Laravel/SQL | Null | Mặc định | Khóa/FK | Index/Unique | Nguồn frontend | Ghi chú |
|---|---|---|---|---|---|---|---|
| `id` | `id()` / `bigint unsigned` | No | AI | PK | - | `@datsan_favorites` | - |
| `user_id` | `foreignId` | No | - | FK -> `users.id` | Unique(`user_id`, `court_id`) | - | `onDelete('cascade')` |
| `court_id` | `foreignId` | No | - | FK -> `courts.id` | - | - | `onDelete('cascade')` |
| `timestamps` | `timestamp` | Yes | `null` | - | - | - | - |

---

## 4. Xử lý mảng & đối tượng lồng nhau

| Trường lồng nhau | Quyết định | Lý do |
|---|---|---|
| `courts[].subCourts` | **Tách bảng `sub_courts`** | Cần khóa ngoại `sub_court_id` trên `bookings` và `blocked_slots` để kiểm tra trùng giờ chính xác từng sân con. |
| `courts[].priceRules` | **Tách bảng `court_price_rules`** | Cần truy vấn, lọc giá theo khung giờ và validate chồng chéo ở backend. |
| `bookings[].payments` | **Tách bảng `booking_payments`** | Cần tổng hợp doanh thu theo phương thức (`qr`/`cash`), loại giao dịch (`deposit`/`full`/`extra`/`refund`) và thời gian. |
| `bookings[].extraCharges` | **Tách bảng `booking_extra_charges`** | Cần cộng dồn vào `totalDue` và thống kê doanh thu dịch vụ phụ. |
| `tournaments[].teams`, `matches`, `standings` | **Tách 3 bảng con** | Cần duyệt đội, cập nhật tỷ số trận và sắp xếp bảng xếp hạng theo điểm. |
| `courts[].images`, `courts[].amenities`, `courts[].attrs` | **Giữ cột `json`** | Chỉ dùng để hiển thị chi tiết sân; `attrs` thay đổi cấu trúc tùy theo môn thể thao (`sportForms.js`). |
| `bookings[].selectedSlots` | **Giữ cột `json`** | Chỉ dùng để lưu snapshot các khung giờ khách đã tick trên UI (`checkout.jsx`). |
| `users.bankInfo` | **Gộp cột phẳng trên `users`** *(hoặc tách `owner_bank_accounts`)* | Mỗi chủ sân chỉ có 1 tài khoản ngân hàng trong `seed.js` và `bank-info.jsx`. |

---

## 5. Thứ tự tạo Migration theo phụ thuộc khóa ngoại

1. `users`
2. `vouchers`
3. `courts` (FK `users`)
4. `sub_courts`, `court_price_rules`, `favorites` (FK `courts`, `users`)
5. `bookings` (FK `users`, `courts`, `sub_courts`, `vouchers`)
6. `booking_payments`, `booking_extra_charges`, `blocked_slots`, `reviews`, `complaints`, `notifications` (FK `bookings`, `courts`, `sub_courts`, `users`)
7. `tournaments` (FK `users`)
8. `tournament_teams` (FK `tournaments`, `users`)
9. `tournament_matches`, `tournament_standings` (FK `tournaments`, `tournament_teams`)

---

## 6. Đối chiếu với Backend hiện có (`venues` & `bookings`)

| Tiêu chí | Migration backend hiện có | Nhu cầu thực tế từ Frontend | Đề xuất (chưa áp dụng) |
|---|---|---|---|
| Tên bảng sân | `venues` | Frontend gọi `courts` (`SEED_COURTS`, `CourtCard`, `courtId`) | Giữ `venues` hoặc đổi nhất quán sang `courts` trước khi viết API. |
| Tiền VND | `decimal(10, 2)` (`price_per_hour`, `total_price`) | Tiền VND giá trị nguyên lớn (tối đa `decimal(10,2)` chỉ tới `99.999.999,99` và thừa 2 số thập phân) | Đổi sang `unsignedBigInteger`. |
| Cột của `venues` | Chỉ có `id, name, type, price_per_hour, description, image` | Thiếu `owner_id, sport, surface, address, lat, lng, images (json), amenities (json), attrs (json), deposit_percent, free_cancellation_hours, open_time, close_time, slot_duration_minutes, rating, review_count, status, reject_reason, is_active` và 2 bảng con `sub_courts`, `court_price_rules`. | Mở rộng bảng `venues`/`courts` và tách bảng con. |
| Trạng thái `bookings` | `enum('pending','confirmed','cancelled')` | Frontend có 7 trạng thái: `pending`, `confirmed`, `checked_in`, `completed`, `cancelled`, `rejected`, `no_show`. | Đổi sang `string(20)`. |
| Cột của `bookings` | Chỉ có `user_id, venue_id, start_time, end_time, total_price, status` | Thiếu `code`, `sub_court_id`, `booking_date`, `deposit`, `voucher_id/code`, `discount_amount`, `final_amount`, `amount_paid`, `remaining`, `payment_method`, `payment_status`, `note`, `reject_reason`, `qr_payload`, các mốc thời gian (`approved_at`, `checked_in_at`, `checked_out_at`, `completed_at`, `cancelled_at`, `rejected_at`). | Bổ sung đầy đủ cột và tách `booking_payments`, `booking_extra_charges`. |

---

## 7. Hằng số tĩnh & Dữ liệu Seed Laravel

- **Nên chuyển thành bảng:**
  - `vouchers`: Đã có CRUD trong `frontend/app/(admin)/vouchers.jsx`.
  - `banners`: Hiện hardcode `BANNERS` trong `frontend/app/(tabs)/index.jsx` (nên tạo bảng `banners` nếu muốn Admin quản lý động trên trang chủ).
- **Có thể giữ làm hằng số / config backend (hoặc seed bảng danh mục nếu cần):**
  - `SPORTS`, `COURT_TYPES`, `SURFACES`, `AMENITIES`, `BOOKING_STATUSES` (`frontend/constants/sports.js`) và `SPORT_CONFIGS` (`frontend/constants/sportForms.js`).
- **Dữ liệu Seed Laravel (`DatabaseSeeder`):** Cần chuyển đổi dữ liệu từ `SEED_USERS`, `SEED_COURTS`, `SEED_BOOKINGS`, `SEED_BLOCKED_SLOTS`, `SEED_REVIEWS`, `SEED_TOURNAMENTS`, `SEED_VOUCHERS`, `SEED_NOTIFICATIONS`, `SEED_COMPLAINTS` thành các Seeder Laravel để thay thế Demo Mode.

---

## 8. Ràng buộc nghiệp vụ ở DB & Phân quyền

- **Chống đặt trùng giờ:** Với slot rời rạc theo `sub_court_id`, `booking_date`, `start_time`, kết hợp khóa bi quan (`lockForUpdate()`) trong `DB::transaction()` khi tạo đơn (kiểm tra cả `bookings` có `status NOT IN ('cancelled', 'rejected')` và `blocked_slots`).
- **Mỗi đơn một đánh giá:** `unique('booking_id')` trên bảng `reviews` (khớp logic kiểm tra `r.bookingId === bookingId` ở `frontend/app/review.jsx`).
- **Kiểm tra thời gian hợp lệ:** `CHECK (end_time > start_time)` ở bảng `bookings` và `CHECK (to_time > from_time)` ở `blocked_slots`, `court_price_rules`.
- **Phân quyền (Laravel Sanctum):** Dùng `auth:sanctum` cấp token; kiểm tra `role` (`user`, `owner`, `admin`) và `status === 'active'` (chặn `locked` và `owner` đang `pending` như logic trong `frontend/services/auth.js`).

---

## 9. Chưa chắc chắn / Cần bạn quyết định (Suy đoán cần xác nhận)

1. **Tên bảng `venues` hay `courts`:** Backend đang đặt `venues`, frontend dùng `courts`. Cần chốt giữ `venues` hay đổi toàn bộ sang `courts`.
2. **Bảng `settlements` (Đối soát / Quyết toán):** Hiện tại màn hình `frontend/app/(admin)/finance.jsx` chỉ lưu trạng thái đối soát (`pending` / `settled`, `refCode`, `settledAt`, `note`) trong React state cục bộ, chưa lưu xuống DB. *Suy đoán:* Khi lên backend thật cần thêm bảng `settlements` (`owner_id`, `court_id`, `period`, `gross_amount`, `platform_fee`, `net_payout`, `ref_code`, `status`, `settled_at`, `note`).
3. **Cấu trúc `tournament_matches`:** Trong `SEED_TOURNAMENTS`, mảng `matches` đang rỗng `[]` và không có màn hình tạo/sửa trận đấu chi tiết nên các cột (`round`, `home_team_id`, `away_team_id`, `home_score`, `away_score`, `match_time`) là *suy đoán*.
4. **Thông tin ngân hàng chủ sân:** Hiện lưu 1 object `bankInfo` trong `users`. Cần chốt gộp cột phẳng vào `users` hay tách bảng `owner_bank_accounts`.
5. **Bỏ hẳn tính năng nhắn tin:** Hiện vẫn còn 2 vết nhỏ trong UI (`court-detail/[id].jsx` comment `{/* Contact Bar: Call & Chat */}`, `booking-detail/[id].jsx` dùng icon chat cho `booking.note`). Cần xác nhận có giữ nguyên hay dọn nốt comment/icon ở frontend sau này.


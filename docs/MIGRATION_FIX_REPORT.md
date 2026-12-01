# Báo Cáo Sửa Lỗi Migration & Cơ Sở Dữ Liệu Backend

**Dự án:** DatSanTheThao (`backend/` - Laravel + MySQL `datsanthethao` tại `127.0.0.1:3306`)  
**Ngày thực hiện:** 2026-11-27

---

## 1. Đối chiếu 4 dữ kiện & Nguyên nhân gốc (Root Cause)

| # | Dữ kiện từ log ban đầu | Kết quả xác minh thực tế |
|---|---|---|
| 1 | `php artisan migrate` lần 1: 4 migration mặc định chạy OK; `2026_11_18_045400_create_bookings_table` FAIL (`errno 150` ở `bookings_venue_id_foreign` vì `venues` chưa tồn tại). | **Xác nhận (có chi tiết bổ sung):** Bảng `migrations` chỉ có 4 bản ghi mặc định (batch 1). Nguyên nhân là tại thời điểm chạy, bảng `bookings` được tạo khi bảng `venues` chưa tồn tại nên khóa ngoại `bookings_venue_id_foreign` (`venue_id -> venues.id`) lỗi `errno 150`. |
| 2 | Lần 2: `2026_11_18_040000_create_venues_table` FAIL với `Table 'bookings' already exists` (có 2 migration cùng tạo `bookings` và không migration nào tạo `venues`). | **Xác nhận một phần & đính chính theo file thật trên đĩa:** Khi kiểm tra trực tiếp `backend/database/migrations/`:<br>- `2026_11_18_040000_create_venues_table.php` thực chất chứa định nghĩa bảng `bookings`, đồng thời dòng 13 bị lỗi cú pháp PHP `XPLACEHOLDERX, function (Blueprint $table) {` (không có `Schema::create('bookings'`).<br>- `2026_11_18_045400_create_venues_table.php` (không phải `create_bookings_table.php`) thực chất chứa `Schema::create('venues', ...)`.<br>Như vậy có **2 file cùng mang tên `*_create_venues_table.php`**, file timestamp nhỏ (`040000`) tạo `bookings` (bị lỗi placeholder), còn file timestamp lớn (`045400`) mới tạo `venues`. |
| 3 | Lần 1 để lại bảng `bookings` dở dang trong DB, không có bản ghi trong `migrations`. | **Xác nhận:** `SHOW TABLES` có bảng `bookings` (0 dòng), bảng `migrations` chỉ có 4 dòng mặc định, và `SHOW CREATE TABLE bookings` chỉ có `bookings_user_id_foreign`, thiếu `bookings_venue_id_foreign`. Tất cả các bảng trong `datsanthethao` đều rỗng (0 dòng). |
| 4 | MySQL server tại `127.0.0.1:3306` đang không chạy (`SQLSTATE[HY000] [2002]`). | **Xác nhận & đã khắc phục môi trường:** `Test-NetConnection 127.0.0.1 -Port 3306` trả về `TcpTestSucceeded: False`. Đã tìm thấy XAMPP tại `E:\xampp`. Lưu ý trong `E:\xampp\mysql\bin\my.ini`, `[mysqld]` dùng `port=3306` (khớp `backend/.env`), còn `[client]` ghi `port=3307`. Đã khởi động `E:\xampp\mysql\bin\mysqld.exe --defaults-file=E:\xampp\mysql\bin\my.ini --standalone` và kiểm tra DB `datsanthethao` tồn tại. |

---

## 2. Bản sao lưu trước khi sửa (Backup)

Vì toàn bộ 5 bảng dữ liệu (`users`, `password_reset_tokens`, `failed_jobs`, `personal_access_tokens`, `bookings`) đều có `0` dòng (chỉ bảng `migrations` có 4 dòng mặc định), đã thực hiện sao lưu trước khi chạy `migrate:fresh` bằng `E:\xampp\mysql\bin\mysqldump.exe`:

- **Đường dẫn file backup:** `C:\Users\ASUS VIVIBOOK\.gemini\antigravity\brain\125dca9a-cdca-4e65-8073-56a4734750ee\scratch\datsanthethao_backup.sql`

---

## 3. Danh sách file đã thay đổi (chỉ trong `backend/`)

| Hành động | Đường dẫn file | Chi tiết |
|---|---|---|
| Sửa nội dung | `backend/database/migrations/2026_11_18_040000_create_venues_table.php` | Đặt đúng `Schema::create('venues', ...)` (các cột: `id`, `name`, `type`, `price_per_hour`, `description`, `image`, `timestamps`) và `down()` gọi `Schema::dropIfExists('venues')`. Timestamp `040000` chạy trước `bookings`. |
| Tạo mới (thay tên file sai) | `backend/database/migrations/2026_11_18_045400_create_bookings_table.php` | Sửa `XPLACEHOLDERX` thành `Schema::create('bookings', ...)`, giữ nguyên các cột (`id`, `user_id`, `venue_id`, `start_time`, `end_time`, `total_price`, `status`, `timestamps`) và `down()` gọi `Schema::dropIfExists('bookings')`. |
| Xóa file trùng tên | `backend/database/migrations/2026_11_18_045400_create_venues_table.php` | Xóa file đặt tên sai `create_venues_table` ở timestamp `045400` sau khi đã tách đúng `venues` về `040000` và `bookings` về `045400`. |

> **Xác nhận phạm vi:** Không sửa bất kỳ file frontend nào, không sửa `.env`, không sửa Model/Controller/Route.

---

## 4. Kết quả kiểm chứng (Bước 1.4)

### 4.1 Kiểm tra cú pháp (`php -l`) & `composer dump-autoload`
```text
No syntax errors detected in E:\Học Tập\LTDD\DatSanTheThao\backend\database\migrations\2014_10_12_000000_create_users_table.php
No syntax errors detected in E:\Học Tập\LTDD\DatSanTheThao\backend\database\migrations\2014_10_12_100000_create_password_reset_tokens_table.php
No syntax errors detected in E:\Học Tập\LTDD\DatSanTheThao\backend\database\migrations\2019_08_19_000000_create_failed_jobs_table.php
No syntax errors detected in E:\Học Tập\LTDD\DatSanTheThao\backend\database\migrations\2019_12_14_000001_create_personal_access_tokens_table.php
No syntax errors detected in E:\Học Tập\LTDD\DatSanTheThao\backend\database\migrations\2026_11_18_040000_create_venues_table.php
No syntax errors detected in E:\Học Tập\LTDD\DatSanTheThao\backend\database\migrations\2026_11_18_045400_create_bookings_table.php
```

### 4.2 Chạy `php artisan migrate:fresh`, `migrate:rollback --step=2`, `migrate`, `migrate:status`
```text
  Dropping all tables ..................................................................................... 127ms DONE

   INFO  Preparing database.

  Creating migration table ................................................................................. 72ms DONE

   INFO  Running migrations.

  2014_10_12_000000_create_users_table ..................................................................... 58ms DONE
  2014_10_12_100000_create_password_reset_tokens_table ...................................................... 5ms DONE
  2019_08_19_000000_create_failed_jobs_table ............................................................... 39ms DONE
  2019_12_14_000001_create_personal_access_tokens_table .................................................... 25ms DONE
  2026_11_18_040000_create_venues_table ..................................................................... 5ms DONE
  2026_11_18_045400_create_bookings_table ................................................................. 468ms DONE

   INFO  Rolling back migrations.

  2026_11_18_045400_create_bookings_table .................................................................. 10ms DONE
  2026_11_18_040000_create_venues_table ..................................................................... 5ms DONE

   INFO  Running migrations.

  2026_11_18_040000_create_venues_table ..................................................................... 8ms DONE
  2026_11_18_045400_create_bookings_table .................................................................. 76ms DONE

  Migration name ...................................................................................... Batch / Status
  2014_10_12_000000_create_users_table ....................................................................... [1] Ran
  2014_10_12_100000_create_password_reset_tokens_table ....................................................... [1] Ran
  2019_08_19_000000_create_failed_jobs_table ............................................................... [1] Ran
  2019_12_14_000001_create_personal_access_tokens_table ...................................................... [1] Ran
  2026_11_18_040000_create_venues_table ...................................................................... [2] Ran
  2026_11_18_045400_create_bookings_table .................................................................... [2] Ran
```

### 4.3 Kiểm tra `SHOW TABLES` và `SHOW CREATE TABLE bookings`
```text
Tables_in_datsanthethao
bookings
failed_jobs
migrations
password_reset_tokens
personal_access_tokens
users
venues

CREATE TABLE `bookings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `venue_id` bigint(20) unsigned NOT NULL,
  `start_time` datetime NOT NULL,
  `end_time` datetime NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `status` enum('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bookings_user_id_foreign` (`user_id`),
  KEY `bookings_venue_id_foreign` (`venue_id`),
  CONSTRAINT `bookings_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bookings_venue_id_foreign` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
```

### 4.4 Kiểm tra `php artisan serve`
```text
INFO  Server running on [http://127.0.0.1:8000].
HTTP 200
```

---

## 5. Hướng dẫn tự chạy lại trong PowerShell

1. Đảm bảo MySQL của XAMPP đang bật (mở **XAMPP Control Panel** tại `E:\xampp\xampp-control.exe` → bấm **Start** ở dòng **MySQL**).
2. Mở PowerShell tại thư mục gốc dự án và chạy các lệnh sau trong `backend\`:

```powershell
cd backend
php artisan migrate:status
php artisan migrate
php artisan serve
```

> Lưu ý: Mọi lệnh `php artisan ...` phải chạy bên trong thư mục `backend\`. Nếu dùng CLI `mysql.exe` của XAMPP, truyền thêm `-h 127.0.0.1 -P 3306 -u root` vì `[client]` trong `E:\xampp\mysql\bin\my.ini` đang cấu hình mặc định `port=3307`.


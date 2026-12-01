# Báo cáo Rà soát Chức năng Admin Panel — DatSanTheThao

Tài liệu này liệt kê các trang và chức năng hiện có trong Admin Panel kèm trạng thái hoạt động thực tế.

---

### Trang Tổng quan (Dashboard)
- Hiển thị thẻ thống kê sân (Tổng / Đang mở / Chờ duyệt): Hoạt động
- Hiển thị thẻ thống kê đơn (Hôm nay / Tuần / Tháng): Hoạt động
- Hiển thị doanh thu tháng hiện tại (VND): Hoạt động
- Hiển thị biểu đồ doanh thu 7 ngày gần nhất (Chart.js): Hoạt động
- Danh sách đơn cần duyệt & đơn đặt gần đây: Hoạt động

### Trang Quản lý Đơn đặt sân
- Xem danh sách: Hoạt động
- Tìm kiếm (theo mã đơn, tên khách, SĐT): Hoạt động
- Lọc theo trạng thái & ngày đặt: Hoạt động
- Xem chi tiết đơn: Hoạt động
- Chuyển trạng thái đơn bằng dropdown (có hộp thoại xác nhận): Hoạt động
- Ghi nhận thanh toán (có hộp thoại xác nhận): Hoạt động
- Thêm/Sửa thông tin đơn trực tiếp: Chưa có (chỉ cho phép đổi trạng thái và ghi nhận thanh toán)

### Trang Quản lý Sân thể thao
- Xem danh sách: Hoạt động
- Tìm kiếm (tên sân, địa chỉ): Hoạt động
- Lọc theo trạng thái duyệt: Hoạt động
- Xem chi tiết sân (kèm sân con & bảng giá): Hoạt động
- Duyệt / Từ chối sân: Hoạt động
- Bật / Tắt hoạt động sân: Hoạt động
- Thêm sân con & thêm/xóa bảng giá: Hoạt động
- Sửa thông tin cơ bản của sân / Xóa mềm sân: Chưa có trên giao diện Admin

### Trang Quản lý Người dùng
- Xem danh sách: Hoạt động
- Tìm kiếm (tên, email, SĐT): Hoạt động
- Lọc theo vai trò & trạng thái: Hoạt động
- Xem chi tiết người dùng theo vai trò (User / Owner / Admin): Hoạt động
- Thay đổi trạng thái tài khoản (Đang hoạt động / Chờ duyệt / Đã khóa / Từ chối) có hộp thoại xác nhận: Hoạt động
- Thêm mới / Sửa thông tin cá nhân / Xóa mềm người dùng: Chưa có trên giao diện Admin

### Trang Quản lý Mã giảm giá (Voucher)
- Xem danh sách: Hoạt động
- Tạo mã giảm giá mới: Hoạt động
- Bật / Tắt trạng thái mã giảm giá: Hoạt động
- Xóa mã giảm giá: Hoạt động
- Sửa mã giảm giá / Khôi phục mã đã xóa mềm: Chưa có trên giao diện Admin

### Trang Quản lý Giải đấu (Tournament)
- Xem danh sách: Hoạt động
- Xem chi tiết giải đấu & danh sách đội: Hoạt động
- Duyệt / Từ chối giải đấu: Hoạt động
- Tạo mới / Sửa / Xóa giải đấu: Chưa có trên giao diện Admin (chủ sân tạo qua API)

### Trang Quản lý Đánh giá (Review)
- Xem danh sách: Hoạt động
- Lọc theo số sao: Có hỗ trợ ở Controller, chưa có form lọc trên giao diện
- Xóa đánh giá: Hoạt động

### Trang Quản lý Khiếu nại (Complaint)
- Xem danh sách: Hoạt động (đã sửa lỗi quan hệ `booking.court`)
- Xử lý / Cập nhật trạng thái & phản hồi khiếu nại: Hoạt động
- Bộ lọc theo trạng thái trên giao diện: Chưa có

### Trang Quản lý Đối soát (Settlement)
- Xem danh sách: Hoạt động
- Tạo kỳ đối soát mới: Hoạt động
- Đánh dấu đã chuyển khoản: Hoạt động

### Trang Quản lý Thông báo chung (Announcement)
- Xem danh sách: Hoạt động
- Đăng thông báo mới: Hoạt động
- Xóa thông báo: Hoạt động

### Trang Quản lý Khung giờ bị khóa (Blocked Slot)
- Xem danh sách: Hoạt động
- Khóa khung giờ mới: Hoạt động
- Mở khóa (xóa) khung giờ: Hoạt động


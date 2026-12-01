@extends('admin.layouts.app')
@section('title', 'Chi tiết Người dùng: ' . $user->full_name)

@section('content')
@php
    $roleInfo = \App\Support\AdminLabels::userRole($user->role);
    $statusInfo = \App\Support\AdminLabels::userStatus($user->status);
@endphp

<div class="mb-3">
    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Quay lại danh sách</a>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header card-header-sport fw-semibold">Thông tin cá nhân</div>
            <div class="card-body small">
                <p><strong>Họ tên:</strong> {{ $user->full_name }}</p>
                <p><strong>Email:</strong> {{ $user->email }}</p>
                <p><strong>Số điện thoại:</strong> {{ $user->phone }}</p>
                <p><strong>Vai trò:</strong> <span class="badge {{ $roleInfo['color'] }}">{{ $roleInfo['label'] }}</span></p>
                <p><strong>Trạng thái:</strong> <span class="badge {{ $statusInfo['color'] }}">{{ $statusInfo['label'] }}</span></p>
                <p><strong>Điểm tích lũy:</strong> <span class="fw-bold text-primary">{{ number_format($user->points ?? 0, 0, ',', '.') }} điểm</span></p>
                <p><strong>Ngày tạo:</strong> {{ $user->created_at?->format('d/m/Y H:i') }}</p>

                @if($user->role === 'owner')
                    <hr>
                    <p><strong>Tên cụm sân:</strong> {{ $user->court_cluster_name ?? 'Chưa cập nhật' }}</p>
                    <p><strong>Địa chỉ cụm sân:</strong> {{ $user->court_cluster_address ?? 'Chưa cập nhật' }}</p>
                    <p><strong>Giấy phép KD:</strong> {{ $user->business_license ?? 'Chưa cập nhật' }}</p>
                    <p><strong>Ngân hàng:</strong> {{ $user->bank_name }} - {{ $user->bank_account_number }} ({{ $user->bank_account_name }})</p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        @if($user->role === 'owner')
            <div class="row g-3 mb-3">
                <div class="col-md-4"><div class="card p-3"><div class="text-muted small">Số sân quản lý</div><div class="fs-4 fw-bold text-primary">{{ $user->courts->count() }}</div></div></div>
                <div class="col-md-4"><div class="card p-3"><div class="text-muted small">Tổng đơn đặt</div><div class="fs-4 fw-bold text-info">{{ $extra['totalBookings'] ?? 0 }}</div></div></div>
                <div class="col-md-4"><div class="card p-3"><div class="text-muted small">Tổng doanh thu</div><div class="fs-4 fw-bold text-success">{{ number_format($extra['totalRevenue'] ?? 0, 0, ',', '.') }} đ</div></div></div>
            </div>
            <div class="card">
                <div class="card-header card-header-sport fw-semibold">Danh sách sân đang quản lý</div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 small align-middle">
                        <thead><tr><th>Tên sân</th><th>Môn</th><th>Sân con</th><th>Đánh giá</th><th>Trạng thái</th></tr></thead>
                        <tbody>
                        @forelse($user->courts as $c)
                            @php $cs = \App\Support\AdminLabels::courtStatus($c->status); @endphp
                            <tr>
                                <td class="fw-semibold"><a href="{{ route('admin.courts.show', $c) }}">{{ $c->name }}</a></td>
                                <td>{{ \App\Support\AdminLabels::sport($c->sport) }}</td>
                                <td>{{ $c->subCourts->count() }}</td>
                                <td>{{ $c->rating }} ★ ({{ $c->review_count }})</td>
                                <td><span class="badge {{ $cs['color'] }}">{{ $cs['label'] }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Chưa có sân nào.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @elseif($user->role === 'user')
            <div class="row g-3 mb-3">
                <div class="col-md-4"><div class="card p-3"><div class="text-muted small">Số đơn đã đặt</div><div class="fs-4 fw-bold text-primary">{{ $user->bookings->count() }}</div></div></div>
                <div class="col-md-4"><div class="card p-3"><div class="text-muted small">Tổng chi tiêu</div><div class="fs-4 fw-bold text-success">{{ number_format($extra['totalSpent'] ?? 0, 0, ',', '.') }} đ</div></div></div>
                <div class="col-md-4"><div class="card p-3"><div class="text-muted small">Số đánh giá đã viết</div><div class="fs-4 fw-bold text-warning">{{ $user->reviews->count() }}</div></div></div>
            </div>
            <div class="card mb-3">
                <div class="card-header card-header-sport fw-semibold">Lịch sử đặt sân gần đây</div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 small align-middle">
                        <thead><tr><th>Mã đơn</th><th>Sân</th><th>Ngày</th><th>Số tiền</th><th>Trạng thái</th></tr></thead>
                        <tbody>
                        @forelse($user->bookings->take(10) as $b)
                            @php $bs = \App\Support\AdminLabels::bookingStatus($b->status); @endphp
                            <tr>
                                <td><a href="{{ route('admin.bookings.show', $b) }}">{{ $b->code }}</a></td>
                                <td>{{ $b->court?->name }} ({{ $b->subCourt?->name }})</td>
                                <td>{{ $b->booking_date?->format('d/m/Y') }}</td>
                                <td>{{ number_format($b->final_amount, 0, ',', '.') }} đ</td>
                                <td><span class="badge {{ $bs['color'] }}">{{ $bs['label'] }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Chưa có đơn đặt sân nào.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="card">
                <div class="card-header card-header-sport fw-semibold">Quyền hạn Quản trị viên</div>
                <div class="card-body small">
                    <p class="mb-2">Tài khoản có toàn quyền quản trị hệ thống DatSanTheThao:</p>
                    <ul class="mb-0">
                        <li>Quản lý, khóa/mở khóa người dùng và xét duyệt tài khoản Chủ sân.</li>
                        <li>Kiểm duyệt sân thể thao, quản lý sân con và bảng giá.</li>
                        <li>Theo dõi, can thiệp trạng thái đơn đặt sân và ghi nhận thanh toán.</li>
                        <li>Quản lý mã giảm giá, giải đấu, đánh giá, khiếu nại, đối soát và thông báo chung.</li>
                    </ul>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection


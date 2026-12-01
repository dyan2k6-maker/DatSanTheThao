@extends('admin.layouts.app')
@section('title', 'Chi tiết Đơn: ' . $booking->code)

@section('content')
@php
    $bs = \App\Support\AdminLabels::bookingStatus($booking->status);
    $ps = \App\Support\AdminLabels::paymentStatus($booking->payment_status);
@endphp
<div class="mb-3">
    <a href="{{ route('admin.bookings.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Quay lại danh sách</a>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card mb-3">
            <div class="card-header card-header-sport fw-semibold d-flex justify-content-between align-items-center">
                <span>Thông tin đơn {{ $booking->code }}</span>
                <div class="d-flex gap-2">
                    <span class="badge {{ $ps['color'] }}">{{ $ps['label'] }}</span>
                    <span class="badge {{ $bs['color'] }}">{{ $bs['label'] }}</span>
                </div>
            </div>
            <div class="card-body small">
                <p><strong>Khách hàng:</strong> {{ $booking->user?->full_name }} ({{ $booking->user?->phone }})</p>
                <p><strong>Sân:</strong> {{ $booking->court?->name }} - {{ $booking->subCourt?->name }}</p>
                <p><strong>Ngày đặt:</strong> {{ $booking->booking_date?->format('d/m/Y') }} ({{ substr($booking->start_time, 0, 5) }} - {{ substr($booking->end_time, 0, 5) }})</p>
                <p><strong>Tổng tiền:</strong> {{ number_format($booking->total_price, 0, ',', '.') }} đ | <strong>Giảm giá:</strong> {{ number_format($booking->discount_amount, 0, ',', '.') }} đ</p>
                <p><strong>Thành tiền:</strong> <span class="fw-bold text-primary">{{ number_format($booking->final_amount, 0, ',', '.') }} đ</span></p>
                <p><strong>Đã thanh toán:</strong> <span class="text-success fw-bold">{{ number_format($booking->amount_paid, 0, ',', '.') }} đ</span> | <strong>Còn lại:</strong> <span class="text-danger fw-bold">{{ number_format($booking->remaining, 0, ',', '.') }} đ</span></p>

                <hr>
                <label class="form-label fw-semibold">Chuyển trạng thái đơn (Can thiệp của Quản trị viên)</label>
                <form method="POST" action="{{ route('admin.bookings.status', $booking) }}" class="d-flex gap-2 confirm-sensitive"
                      data-confirm-message="Bạn đang thay đổi trạng thái đơn <strong>{{ $booking->code }}</strong> từ <strong>{{ $bs['label'] }}</strong>.">
                    @csrf
                    <select name="status" class="form-select form-select-sm">
                        @foreach(['pending','confirmed','checked_in','completed','cancelled','rejected','no_show'] as $st)
                            <option value="{{ $st }}" @selected($booking->status === $st)>{{ \App\Support\AdminLabels::bookingStatus($st)['label'] }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-warning btn-sm text-dark">Cập nhật trạng thái</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card mb-3">
            <div class="card-header card-header-sport fw-semibold">Lịch sử thanh toán</div>
            <div class="card-body small">
                <table class="table table-sm">
                    <thead><tr><th>Loại</th><th>Phương thức</th><th>Số tiền</th><th>Thời gian</th></tr></thead>
                    <tbody>
                    @forelse($booking->payments as $p)
                        <tr>
                            <td>{{ \App\Support\AdminLabels::paymentType($p->type) }}</td>
                            <td>{{ \App\Support\AdminLabels::paymentMethod($p->method) }}</td>
                            <td class="fw-semibold">{{ number_format($p->amount, 0, ',', '.') }} đ</td>
                            <td>{{ $p->paid_at?->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted text-center">Chưa có giao dịch.</td></tr>
                    @endforelse
                    </tbody>
                </table>

                <form method="POST" action="{{ route('admin.bookings.payments.store', $booking) }}" class="row g-2 mt-2 confirm-sensitive"
                      data-confirm-message="Bạn đang ghi nhận giao dịch thanh toán mới cho đơn <strong>{{ $booking->code }}</strong> (Tổng đơn: {{ number_format($booking->final_amount, 0, ',', '.') }} đ).">
                    @csrf
                    <div class="col-3">
                        <select name="type" class="form-select form-select-sm">
                            <option value="deposit">Tiền cọc</option>
                            <option value="full">Thanh toán đủ</option>
                            <option value="balance">Thu phần còn lại</option>
                            <option value="extra">Phụ thu</option>
                            <option value="refund">Hoàn tiền</option>
                        </select>
                    </div>
                    <div class="col-3">
                        <select name="method" class="form-select form-select-sm">
                            <option value="cash">Tiền mặt</option>
                            <option value="qr">Chuyển khoản QR</option>
                        </select>
                    </div>
                    <div class="col-3">
                        <input type="number" name="amount" class="form-control form-control-sm" placeholder="Số tiền" required>
                    </div>
                    <div class="col-3">
                        <button class="btn btn-success btn-sm w-100">Ghi nhận</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

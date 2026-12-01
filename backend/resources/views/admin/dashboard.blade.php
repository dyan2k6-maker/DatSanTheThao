@extends('admin.layouts.app')
@section('title', 'Tổng quan hệ thống')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card card-hover h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-3 fs-3"><i class="bi bi-geo-alt-fill"></i></div>
                <div>
                    <div class="text-muted small">Sân (Tổng / Mở / Chờ)</div>
                    <div class="fs-5 fw-bold mt-1">{{ $totalCourts }} / <span class="text-success">{{ $activeCourts }}</span> / <span class="text-warning">{{ $pendingCourts }}</span></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-hover h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="bg-info bg-opacity-10 text-info p-3 rounded-3 fs-3"><i class="bi bi-calendar2-week-fill"></i></div>
                <div>
                    <div class="text-muted small">Đơn (Nay / Tuần / Tháng)</div>
                    <div class="fs-5 fw-bold mt-1">{{ $todayBookings }} / {{ $weekBookings }} / {{ $monthBookings }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-hover h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="bg-success bg-opacity-10 text-success p-3 rounded-3 fs-3"><i class="bi bi-cash-coin"></i></div>
                <div>
                    <div class="text-muted small">Doanh thu tháng {{ now()->month }}/{{ now()->year }}</div>
                    <div class="fs-5 fw-bold text-success mt-1">{{ number_format($monthRevenue, 0, ',', '.') }} đ</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-hover h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-3 fs-3"><i class="bi bi-bell-fill"></i></div>
                <div>
                    <div class="text-muted small">Chờ duyệt / Khiếu nại mới</div>
                    <div class="fs-5 fw-bold mt-1">
                        <span class="text-warning">{{ $pendingBookingsCount }}</span> / <span class="text-danger">{{ $pendingComplaintsCount }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold py-3">
        <i class="bi bi-bar-chart-line-fill text-success me-2"></i>Biểu đồ doanh thu 7 ngày gần nhất (VND)
    </div>
    <div class="card-body">
        <canvas id="revenueChart" height="80"></canvas>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold py-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-hourglass-split text-warning me-2"></i>Đơn cần duyệt ({{ $pendingBookingsCount }})</span>
                <a href="{{ route('admin.bookings.index', ['status' => 'pending']) }}" class="btn btn-sm btn-outline-primary">Xem tất cả</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle small">
                    <thead>
                    <tr><th>Mã đơn</th><th>Khách hàng</th><th>Sân</th><th>Ngày</th><th>Tổng tiền</th><th class="text-end">Thao tác</th></tr>
                    </thead>
                    <tbody>
                    @forelse($pendingBookings as $b)
                        <tr>
                            <td class="fw-semibold text-nowrap">{{ $b->code }}</td>
                            <td>{{ $b->user?->full_name }}</td>
                            <td>{{ $b->court?->name }} ({{ $b->subCourt?->name }})</td>
                            <td class="text-nowrap">{{ $b->booking_date?->format('d/m/Y') }} {{ substr($b->start_time, 0, 5) }}</td>
                            <td class="text-nowrap fw-semibold">{{ number_format($b->final_amount, 0, ',', '.') }} đ</td>
                            <td class="text-end"><a href="{{ route('admin.bookings.show', $b) }}" class="btn btn-sm btn-success text-nowrap">Xử lý</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Không có đơn chờ duyệt.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold py-3 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history text-primary me-2"></i>Đơn đặt gần đây</span>
                <a href="{{ route('admin.bookings.index') }}" class="btn btn-sm btn-outline-primary">Xem tất cả</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle small">
                    <thead>
                    <tr><th>Mã đơn</th><th>Khách</th><th>Ngày</th><th>Trạng thái</th><th>Thanh toán</th></tr>
                    </thead>
                    <tbody>
                    @foreach($recentBookings as $b)
                        @php $bs = \App\Support\AdminLabels::bookingStatus($b->status); @endphp
                        <tr>
                            <td class="text-nowrap"><a href="{{ route('admin.bookings.show', $b) }}" class="fw-semibold text-decoration-none">{{ $b->code }}</a></td>
                            <td>{{ $b->user?->full_name }}</td>
                            <td class="text-nowrap">{{ $b->booking_date?->format('d/m/Y') }}</td>
                            <td><span class="badge {{ $bs['color'] }}">{{ $bs['label'] }}</span></td>
                            <td class="text-nowrap">{{ number_format($b->amount_paid, 0, ',', '.') }} / {{ number_format($b->final_amount, 0, ',', '.') }} đ</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    new Chart(document.getElementById('revenueChart'), {
        type: 'bar',
        data: {
            labels: @json($chartLabels),
            datasets: [{
                label: 'Doanh thu (VND)',
                data: @json($chartData),
                backgroundColor: 'rgba(16, 185, 129, 0.75)',
                borderColor: '#059669',
                borderWidth: 1,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });
</script>
@endpush

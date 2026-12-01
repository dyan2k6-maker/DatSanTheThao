@extends('admin.layouts.app')
@section('title', 'Quản lý Đơn đặt sân')

@section('content')
<div class="card mb-3">
    <div class="card-header card-header-sport fw-semibold py-2"><i class="bi bi-funnel me-1"></i> Bộ lọc đơn đặt sân</div>
    <div class="card-body">
        <form class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Tìm kiếm</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Mã đơn, tên khách, số điện thoại...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Trạng thái</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Tất cả trạng thái</option>
                    @foreach(['pending','confirmed','checked_in','completed','cancelled','rejected','no_show'] as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ \App\Support\AdminLabels::bookingStatus($st)['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Ngày đặt</label>
                <input type="date" name="date" value="{{ request('date') }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary btn-sm w-100"><i class="bi bi-search me-1"></i>Lọc</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle small">
            <thead>
            <tr>
                <th>Mã đơn</th>
                <th>Khách hàng</th>
                <th>Sân</th>
                <th>Ngày & Giờ</th>
                <th>Tổng / Đã thu</th>
                <th>Trạng thái</th>
                <th class="text-end">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            @foreach($bookings as $b)
                @php $bs = \App\Support\AdminLabels::bookingStatus($b->status); @endphp
                <tr>
                    <td class="fw-semibold text-nowrap">{{ $b->code }}</td>
                    <td>{{ $b->user?->full_name }}<br><span class="text-muted">{{ $b->user?->phone }}</span></td>
                    <td>{{ $b->court?->name }}<br><span class="text-muted">{{ $b->subCourt?->name }}</span></td>
                    <td class="text-nowrap">{{ $b->booking_date?->format('d/m/Y') }}<br>{{ substr($b->start_time, 0, 5) }} - {{ substr($b->end_time, 0, 5) }}</td>
                    <td class="text-nowrap">
                        <strong>{{ number_format($b->final_amount, 0, ',', '.') }} đ</strong><br>
                        <span class="text-success">Đã thu: {{ number_format($b->amount_paid, 0, ',', '.') }} đ</span>
                    </td>
                    <td><span class="badge {{ $bs['color'] }}">{{ $bs['label'] }}</span></td>
                    <td class="text-end">
                        <a href="{{ route('admin.bookings.show', $b) }}" class="btn btn-sm btn-outline-primary">Chi tiết</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $bookings->links('pagination::bootstrap-5') }}</div>
</div>
@endsection

@extends('admin.layouts.app')
@section('title', 'Quản lý Sân thể thao')

@section('content')
<div class="card mb-3">
    <div class="card-header card-header-sport fw-semibold py-2"><i class="bi bi-funnel me-1"></i> Bộ lọc sân thể thao</div>
    <div class="card-body">
        <form class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Tìm kiếm</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Tên sân, địa chỉ...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Trạng thái duyệt</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Tất cả trạng thái</option>
                    <option value="approved" @selected(request('status') === 'approved')>Đã duyệt</option>
                    <option value="pending" @selected(request('status') === 'pending')>Chờ duyệt</option>
                    <option value="rejected" @selected(request('status') === 'rejected')>Từ chối</option>
                </select>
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
            <tr><th>ID</th><th>Tên sân</th><th>Môn</th><th>Chủ sân</th><th>Sân con</th><th>Trạng thái</th><th>Hoạt động</th><th class="text-end">Thao tác</th></tr>
            </thead>
            <tbody>
            @foreach($courts as $c)
                @php $cs = \App\Support\AdminLabels::courtStatus($c->status); @endphp
                <tr>
                    <td>{{ $c->id }}</td>
                    <td class="fw-semibold">{{ $c->name }}<br><span class="text-muted fw-normal">{{ $c->address }}</span></td>
                    <td>{{ \App\Support\AdminLabels::sport($c->sport) }}</td>
                    <td>{{ $c->owner?->full_name }}</td>
                    <td>{{ $c->subCourts->count() }}</td>
                    <td><span class="badge {{ $cs['color'] }}">{{ $cs['label'] }}</span></td>
                    <td>{!! $c->is_active ? '<span class="badge bg-success">Đang mở</span>' : '<span class="badge bg-secondary">Đang ẩn</span>' !!}</td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1">
                            <a href="{{ route('admin.courts.show', $c) }}" class="btn btn-sm btn-outline-primary">Chi tiết</a>
                            @if($c->status === 'pending')
                                <form method="POST" action="{{ route('admin.courts.approve', $c) }}" class="confirm-sensitive"
                                      data-confirm-message="Bạn đang phê duyệt sân <strong>{{ $c->name }}</strong> để hiển thị công khai.">
                                    @csrf
                                    <button class="btn btn-sm btn-success">Duyệt</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $courts->links('pagination::bootstrap-5') }}</div>
</div>
@endsection

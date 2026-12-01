@extends('admin.layouts.app')
@section('title', 'Quản lý Người dùng')

@section('content')
<div class="card mb-3">
    <div class="card-header card-header-sport fw-semibold py-2"><i class="bi bi-funnel me-1"></i> Bộ lọc tìm kiếm</div>
    <div class="card-body">
        <form class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Tìm kiếm</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Tên, email, số điện thoại...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Vai trò</label>
                <select name="role" class="form-select form-select-sm">
                    <option value="">Tất cả vai trò</option>
                    <option value="user" @selected(request('role') === 'user')>Người chơi</option>
                    <option value="owner" @selected(request('role') === 'owner')>Chủ sân</option>
                    <option value="admin" @selected(request('role') === 'admin')>Quản trị viên</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Trạng thái</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Tất cả trạng thái</option>
                    <option value="active" @selected(request('status') === 'active')>Đang hoạt động</option>
                    <option value="pending" @selected(request('status') === 'pending')>Chờ duyệt chủ sân</option>
                    <option value="locked" @selected(request('status') === 'locked')>Đã khóa</option>
                    <option value="rejected" @selected(request('status') === 'rejected')>Đã từ chối</option>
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
            <tr>
                <th>ID</th>
                <th>Họ tên</th>
                <th>Email / Số điện thoại</th>
                <th>Vai trò</th>
                <th>Trạng thái</th>
                <th class="text-end">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            @foreach($users as $u)
                @php
                    $roleInfo = \App\Support\AdminLabels::userRole($u->role);
                    $statusInfo = \App\Support\AdminLabels::userStatus($u->status);
                @endphp
                <tr>
                    <td>{{ $u->id }}</td>
                    <td class="fw-semibold">{{ $u->full_name }}</td>
                    <td>{{ $u->email }}<br><span class="text-muted">{{ $u->phone }}</span></td>
                    <td><span class="badge {{ $roleInfo['color'] }}">{{ $roleInfo['label'] }}</span></td>
                    <td><span class="badge {{ $statusInfo['color'] }}">{{ $statusInfo['label'] }}</span></td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1 align-items-center">
                            <a href="{{ route('admin.users.show', $u) }}" class="btn btn-sm btn-outline-primary">Xem chi tiết</a>
                            @if($u->role !== 'admin')
                                <form method="POST" action="{{ route('admin.users.status', $u) }}" class="d-inline-flex gap-1 confirm-sensitive"
                                      data-confirm-message="Bạn đang thay đổi trạng thái tài khoản <strong>{{ $u->full_name }}</strong> ({{ $u->email }}).">
                                    @csrf
                                    <select name="status" class="form-select form-select-sm" style="width: 155px;">
                                        <option value="active" @selected($u->status === 'active')>Đang hoạt động</option>
                                        <option value="pending" @selected($u->status === 'pending')>Chờ duyệt chủ sân</option>
                                        <option value="locked" @selected($u->status === 'locked')>Đã khóa</option>
                                        <option value="rejected" @selected($u->status === 'rejected')>Đã từ chối</option>
                                    </select>
                                    <button class="btn btn-sm btn-warning text-dark">Lưu</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $users->links('pagination::bootstrap-5') }}</div>
</div>
@endsection

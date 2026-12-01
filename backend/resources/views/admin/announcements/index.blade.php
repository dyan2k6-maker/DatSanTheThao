@extends('admin.layouts.app')
@section('title', 'Quản lý Thông báo chung')

@section('content')
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white fw-semibold">Đăng thông báo mới</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.announcements.store') }}" class="row g-2">
            @csrf
            <div class="col-md-3"><input type="text" name="title" class="form-control form-control-sm" placeholder="Tiêu đề" required></div>
            <div class="col-md-5"><input type="text" name="content" class="form-control form-control-sm" placeholder="Nội dung thông báo" required></div>
            <div class="col-md-2">
                <select name="target_role" class="form-select form-select-sm">
                    <option value="all">Tất cả</option>
                    <option value="user">Người chơi</option>
                    <option value="owner">Chủ sân</option>
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-success btn-sm w-100">Đăng thông báo</button></div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle small">
            <thead class="table-light"><tr><th>ID</th><th>Tiêu đề</th><th>Nội dung</th><th>Đối tượng</th><th></th></tr></thead>
            <tbody>
            @foreach($announcements as $a)
                <tr>
                    <td>{{ $a->id }}</td>
                    <td class="fw-semibold">{{ $a->title }}</td>
                    <td>{{ $a->content }}</td>
                    <td><span class="badge bg-info text-dark">{{ $a->target_role }}</span></td>
                    <td>
                        <form method="POST" action="{{ route('admin.announcements.destroy', $a) }}">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Xóa</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $announcements->links('pagination::bootstrap-5') }}</div>
</div>
@endsection


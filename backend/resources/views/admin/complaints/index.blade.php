@extends('admin.layouts.app')
@section('title', 'Quản lý Khiếu nại')

@section('content')
<div class="card">
    <div class="card-header card-header-sport fw-semibold py-2"><i class="bi bi-exclamation-triangle me-1"></i> Danh sách khiếu nại từ người dùng</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle small">
            <thead><tr><th>ID</th><th>Người gửi</th><th>Sân liên quan</th><th>Nội dung</th><th>Trạng thái</th><th class="text-end">Xử lý</th></tr></thead>
            <tbody>
            @foreach($complaints as $c)
                @php $cs = \App\Support\AdminLabels::complaintStatus($c->status); @endphp
                <tr>
                    <td>{{ $c->id }}</td>
                    <td class="fw-semibold">{{ $c->user?->full_name }}</td>
                    <td>{{ $c->booking?->court?->name ?? 'Không xác định' }}</td>
                    <td>{{ $c->content }}<br><span class="text-success">{{ $c->admin_note }}</span></td>
                    <td><span class="badge {{ $cs['color'] }}">{{ $cs['label'] }}</span></td>
                    <td style="min-width: 300px;" class="text-end">
                        <form method="POST" action="{{ route('admin.complaints.resolve', $c) }}" class="d-inline-flex gap-1">
                            @csrf
                            <select name="status" class="form-select form-select-sm" style="width: 130px;">
                                <option value="in_progress" @selected($c->status === 'in_progress')>Đang xử lý</option>
                                <option value="resolved" @selected($c->status === 'resolved')>Đã giải quyết</option>
                                <option value="rejected" @selected($c->status === 'rejected')>Từ chối</option>
                            </select>
                            <input type="text" name="resolution" class="form-control form-control-sm" placeholder="Phản hồi..." required>
                            <button class="btn btn-sm btn-primary">Lưu</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $complaints->links('pagination::bootstrap-5') }}</div>
</div>
@endsection

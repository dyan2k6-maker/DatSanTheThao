@extends('admin.layouts.app')
@section('title', 'Quản lý Giải đấu')

@section('content')
<div class="card">
    <div class="card-header card-header-sport fw-semibold py-2"><i class="bi bi-award me-1"></i> Danh sách giải đấu</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle small">
            <thead><tr><th>ID</th><th>Tên giải</th><th>Môn</th><th>Chủ sân</th><th>Lệ phí</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
            <tbody>
            @foreach($tournaments as $t)
                @php $ts = \App\Support\AdminLabels::courtStatus($t->status); @endphp
                <tr>
                    <td>{{ $t->id }}</td>
                    <td class="fw-semibold">{{ $t->name }}</td>
                    <td>{{ \App\Support\AdminLabels::sport($t->sport) }}</td>
                    <td>{{ $t->owner?->full_name }}</td>
                    <td class="text-nowrap fw-semibold">{{ number_format($t->fee, 0, ',', '.') }} đ</td>
                    <td><span class="badge {{ $ts['color'] }}">{{ $ts['label'] }}</span></td>
                    <td class="text-end"><a href="{{ route('admin.tournaments.show', $t) }}" class="btn btn-sm btn-outline-primary">Chi tiết</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $tournaments->links('pagination::bootstrap-5') }}</div>
</div>
@endsection

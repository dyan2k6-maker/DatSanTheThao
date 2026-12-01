@extends('admin.layouts.app')
@section('title', 'Quản lý Khung giờ bị khóa')

@section('content')
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white fw-semibold">Khóa khung giờ mới</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.blocked-slots.store') }}" class="row g-2">
            @csrf
            <div class="col-md-3">
                <select name="court_id" class="form-select form-select-sm" required>
                    <option value="">-- Chọn sân --</option>
                    @foreach($courts as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><input type="date" name="block_date" class="form-control form-control-sm" required></div>
            <div class="col-md-1"><input type="time" name="from_time" class="form-control form-control-sm" required></div>
            <div class="col-md-1"><input type="time" name="to_time" class="form-control form-control-sm" required></div>
            <div class="col-md-2">
                <select name="type" class="form-select form-select-sm">
                    <option value="maintenance">Bảo trì</option>
                    <option value="fixed_customer">Khách cố định</option>
                    <option value="offline_booking">Đặt ngoài app</option>
                </select>
            </div>
            <div class="col-md-2"><input type="text" name="reason" class="form-control form-control-sm" placeholder="Lý do"></div>
            <div class="col-md-1"><button class="btn btn-danger btn-sm w-100">Khóa</button></div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle small">
            <thead class="table-light"><tr><th>Sân</th><th>Ngày</th><th>Giờ</th><th>Loại</th><th>Lý do</th><th></th></tr></thead>
            <tbody>
            @foreach($blockedSlots as $bs)
                <tr>
                    <td>{{ $bs->court?->name }} ({{ $bs->subCourt?->name ?? 'Cả cụm' }})</td>
                    <td>{{ $bs->block_date?->format('d/m/Y') }}</td>
                    <td>{{ substr($bs->from_time, 0, 5) }} - {{ substr($bs->to_time, 0, 5) }}</td>
                    <td><span class="badge bg-secondary">{{ $bs->type }}</span></td>
                    <td>{{ $bs->reason }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.blocked-slots.destroy', $bs) }}">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-success">Mở khóa</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $blockedSlots->links('pagination::bootstrap-5') }}</div>
</div>
@endsection


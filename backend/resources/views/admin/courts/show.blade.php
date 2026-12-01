@extends('admin.layouts.app')
@section('title', 'Chi tiết Sân: ' . $court->name)

@section('content')
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Thông tin chung</div>
            <div class="card-body small">
                <p><strong>Tên sân:</strong> {{ $court->name }}</p>
                <p><strong>Chủ sân:</strong> {{ $court->owner?->full_name }} ({{ $court->owner?->phone }})</p>
                <p><strong>Môn:</strong> {{ $court->sport }} | <strong>Loại:</strong> {{ $court->type }} | <strong>Mặt sân:</strong> {{ $court->surface }}</p>
                <p><strong>Địa chỉ:</strong> {{ $court->address }}</p>
                <p><strong>Giờ mở cửa:</strong> {{ substr($court->open_time, 0, 5) }} - {{ substr($court->close_time, 0, 5) }}</p>
                <p><strong>Trạng thái:</strong> {{ $court->status }} | <strong>Hoạt động:</strong> {{ $court->is_active ? 'Đang mở' : 'Đang ẩn' }}</p>

                <div class="d-flex gap-2 mt-3">
                    @if($court->status !== 'approved')
                        <form method="POST" action="{{ route('admin.courts.approve', $court) }}">@csrf
                            <button class="btn btn-success btn-sm">Duyệt sân</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.courts.toggle-active', $court) }}">@csrf
                        <button class="btn btn-warning btn-sm">{{ $court->is_active ? 'Tạm ẩn' : 'Mở hoạt động' }}</button>
                    </form>
                </div>

                @if($court->status === 'pending')
                    <form method="POST" action="{{ route('admin.courts.reject', $court) }}" class="mt-3 d-flex gap-2">
                        @csrf
                        <input type="text" name="reject_reason" class="form-control form-control-sm" placeholder="Lý do từ chối..." required>
                        <button class="btn btn-danger btn-sm">Từ chối</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Danh sách Sân con ({{ $court->subCourts->count() }})</div>
            <div class="card-body small">
                <ul class="list-group list-group-flush mb-3">
                    @foreach($court->subCourts as $sc)
                        <li class="list-group-item d-flex justify-content-between">
                            <span>{{ $sc->name }}</span>
                            <span class="badge bg-{{ $sc->is_active ? 'success' : 'secondary' }}">{{ $sc->is_active ? 'Hoạt động' : 'Ẩn' }}</span>
                        </li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ route('admin.courts.sub-courts.store', $court) }}" class="d-flex gap-2">
                    @csrf
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="Tên sân con mới (vd: Sân 5)" required>
                    <button class="btn btn-primary btn-sm">Thêm</button>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Bảng giá</div>
            <div class="card-body small">
                <table class="table table-sm">
                    <thead><tr><th>Khung giờ</th><th>Giá (VND)</th><th>Nhãn</th><th></th></tr></thead>
                    <tbody>
                    @foreach($court->priceRules as $r)
                        <tr>
                            <td>{{ substr($r->from_time, 0, 5) }} - {{ substr($r->to_time, 0, 5) }}</td>
                            <td class="fw-semibold">{{ number_format($r->price, 0, ',', '.') }} đ</td>
                            <td>{{ $r->label }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.courts.price-rules.destroy', [$court, $r]) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-outline-danger btn-sm py-0">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <form method="POST" action="{{ route('admin.courts.price-rules.store', $court) }}" class="row g-2">
                    @csrf
                    <div class="col-3"><input type="time" name="from_time" class="form-control form-control-sm" required></div>
                    <div class="col-3"><input type="time" name="to_time" class="form-control form-control-sm" required></div>
                    <div class="col-3"><input type="number" name="price" class="form-control form-control-sm" placeholder="Giá VND" required></div>
                    <div class="col-3"><button class="btn btn-primary btn-sm w-100">Thêm giá</button></div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection


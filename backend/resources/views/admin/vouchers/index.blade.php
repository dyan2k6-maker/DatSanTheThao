@extends('admin.layouts.app')
@section('title', 'Quản lý Mã giảm giá')

@section('content')
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white fw-semibold">Tạo mã giảm giá mới</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.vouchers.store') }}" class="row g-2">
            @csrf
            <div class="col-md-2"><input type="text" name="code" class="form-control form-control-sm" placeholder="Mã (vd: HE2026)" required></div>
            <div class="col-md-3"><input type="text" name="title" class="form-control form-control-sm" placeholder="Tiêu đề" required></div>
            <div class="col-md-2"><input type="number" name="discount_percent" class="form-control form-control-sm" placeholder="Giảm %"></div>
            <div class="col-md-2"><input type="number" name="discount_amount" class="form-control form-control-sm" placeholder="Hoặc giảm VND"></div>
            <div class="col-md-2"><input type="date" name="expires_at" class="form-control form-control-sm" required></div>
            <div class="col-md-1"><button class="btn btn-success btn-sm w-100">Thêm</button></div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle small">
            <thead class="table-light"><tr><th>Mã</th><th>Tiêu đề</th><th>Mức giảm</th><th>Hạn dùng</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
            @foreach($vouchers as $v)
                <tr>
                    <td class="fw-bold">{{ $v->code }}</td>
                    <td>{{ $v->title }}</td>
                    <td>{{ $v->discount_percent ? $v->discount_percent.'%' : number_format($v->discount_amount, 0, ',', '.').' đ' }}</td>
                    <td>{{ $v->expires_at?->format('d/m/Y') }}</td>
                    <td><span class="badge bg-{{ $v->is_active ? 'success' : 'secondary' }}">{{ $v->is_active ? 'Hoạt động' : 'Tắt' }}</span></td>
                    <td class="d-flex gap-1">
                        <form method="POST" action="{{ route('admin.vouchers.toggle', $v) }}">@csrf
                            <button class="btn btn-sm btn-outline-warning">{{ $v->is_active ? 'Tắt' : 'Bật' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.vouchers.destroy', $v) }}">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Xóa</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $vouchers->links('pagination::bootstrap-5') }}</div>
</div>
@endsection


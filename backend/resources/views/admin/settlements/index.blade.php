@extends('admin.layouts.app')
@section('title', 'Quản lý Đối soát')

@section('content')
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white fw-semibold">Tạo kỳ đối soát mới</div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.settlements.store') }}" class="row g-2">
            @csrf
            <div class="col-md-3">
                <select name="owner_id" class="form-select form-select-sm" required>
                    <option value="">-- Chọn chủ sân --</option>
                    @foreach($owners as $o)
                        <option value="{{ $o->id }}">{{ $o->full_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><input type="date" name="period_from" class="form-control form-control-sm" required></div>
            <div class="col-md-2"><input type="date" name="period_to" class="form-control form-control-sm" required></div>
            <div class="col-md-2"><input type="number" name="gross_amount" class="form-control form-control-sm" placeholder="Tổng thu" required></div>
            <div class="col-md-2"><input type="number" name="fee_amount" class="form-control form-control-sm" placeholder="Phí sàn" required></div>
            <div class="col-md-1"><button class="btn btn-success btn-sm w-100">Tạo</button></div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle small">
            <thead class="table-light"><tr><th>ID</th><th>Chủ sân</th><th>Kỳ</th><th>Tổng thu</th><th>Phí</th><th>Thực nhận</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
            @foreach($settlements as $s)
                <tr>
                    <td>{{ $s->id }}</td>
                    <td>{{ $s->owner?->full_name }}</td>
                    <td>{{ $s->period_from }} → {{ $s->period_to }}</td>
                    <td>{{ number_format($s->gross_amount, 0, ',', '.') }} đ</td>
                    <td>{{ number_format($s->fee_amount, 0, ',', '.') }} đ</td>
                    <td class="fw-bold text-success">{{ number_format($s->net_amount, 0, ',', '.') }} đ</td>
                    <td><span class="badge bg-{{ $s->status === 'paid' ? 'success' : 'warning text-dark' }}">{{ $s->status }}</span></td>
                    <td>
                        @if($s->status !== 'paid')
                            <form method="POST" action="{{ route('admin.settlements.paid', $s) }}">@csrf
                                <button class="btn btn-sm btn-success">Đã chuyển</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $settlements->links('pagination::bootstrap-5') }}</div>
</div>
@endsection


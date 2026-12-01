@extends('admin.layouts.app')
@section('title', 'Chi tiết Giải đấu: ' . $tournament->name)

@section('content')
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body small">
        <p><strong>Tên giải:</strong> {{ $tournament->name }} | <strong>Môn:</strong> {{ $tournament->sport }}</p>
        <p><strong>Giải thưởng:</strong> {{ $tournament->prize }} | <strong>Lệ phí:</strong> {{ number_format($tournament->fee, 0, ',', '.') }} đ | <strong>Số đội tối đa:</strong> {{ $tournament->max_teams }}</p>
        <p><strong>Trạng thái:</strong> <span class="badge bg-primary">{{ $tournament->status }}</span></p>
        @if($tournament->status === 'pending')
            <div class="d-flex gap-2">
                <form method="POST" action="{{ route('admin.tournaments.approve', $tournament) }}">@csrf
                    <button class="btn btn-success btn-sm">Duyệt giải đấu</button>
                </form>
                <form method="POST" action="{{ route('admin.tournaments.reject', $tournament) }}" class="d-flex gap-2">
                    @csrf
                    <input type="text" name="reject_reason" class="form-control form-control-sm" placeholder="Lý do từ chối..." required>
                    <button class="btn btn-danger btn-sm">Từ chối</button>
                </form>
            </div>
        @endif
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Đội tham gia ({{ $tournament->teams->count() }})</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0 small">
            <thead><tr><th>Tên đội</th><th>Đội trưởng</th><th>SĐT</th><th>Trạng thái</th></tr></thead>
            <tbody>
            @foreach($tournament->teams as $team)
                <tr><td>{{ $team->name }}</td><td>{{ $team->captain_name }}</td><td>{{ $team->captain_phone }}</td><td>{{ $team->status }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection


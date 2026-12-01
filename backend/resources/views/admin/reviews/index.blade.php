@extends('admin.layouts.app')
@section('title', 'Quản lý Đánh giá')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle small">
            <thead class="table-light"><tr><th>ID</th><th>Người đánh giá</th><th>Sân</th><th>Sao</th><th>Nội dung</th><th></th></tr></thead>
            <tbody>
            @foreach($reviews as $r)
                <tr>
                    <td>{{ $r->id }}</td>
                    <td>{{ $r->user?->full_name }}</td>
                    <td>{{ $r->court?->name }}</td>
                    <td class="text-warning fw-bold">{{ $r->rating }} ★</td>
                    <td>{{ $r->comment }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.reviews.destroy', $r) }}">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger">Xóa</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $reviews->links('pagination::bootstrap-5') }}</div>
</div>
@endsection


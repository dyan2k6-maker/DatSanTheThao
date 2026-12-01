<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Quản trị') - DatSanTheThao</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --sport-primary: #10b981;
            --sport-primary-dark: #059669;
            --sport-blue: #0ea5e9;
            --sport-bg: #f1f5f9;
        }
        body { background-color: var(--sport-bg); font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; color: #1e293b; }
        .sidebar {
            width: 265px; min-height: 100vh;
            background: linear-gradient(180deg, #0f172a 0%, #064e3b 100%);
            color: #cbd5e1; box-shadow: 4px 0 20px rgba(15, 23, 42, 0.12);
        }
        .sidebar .nav-link {
            color: #cbd5e1; padding: 10px 16px; border-radius: 10px; margin: 3px 12px;
            font-size: 0.93rem; transition: all 0.2s ease; display: flex; align-items: center; gap: 10px;
        }
        .sidebar .nav-link:hover { background: rgba(16, 185, 129, 0.18); color: #fff; transform: translateX(3px); }
        .sidebar .nav-link.active { background: linear-gradient(90deg, #10b981, #0ea5e9); color: #fff; font-weight: 600; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35); }
        .main-content { flex: 1; min-width: 0; }
        .topbar { background: #fff; border-bottom: 1px solid #e2e8f0; padding: 14px 28px; box-shadow: 0 1px 4px rgba(15,23,42,0.04); }
        .card { border: none; border-radius: 14px; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05); transition: transform 0.2s ease, box-shadow 0.2s ease; overflow: hidden; }
        .card-hover:hover { transform: translateY(-3px); box-shadow: 0 8px 24px rgba(15, 23, 42, 0.1); }
        .table thead th { background-color: #f8fafc; color: #475569; font-weight: 600; border-bottom: 2px solid #e2e8f0; white-space: nowrap; }
        .table tbody tr { transition: background-color 0.15s ease; }
        .table tbody tr:hover { background-color: #f0fdf4; }
        .btn { border-radius: 8px; transition: all 0.18s ease; white-space: nowrap; }
        .btn:hover { transform: translateY(-1px); }
        .page-fade { animation: fadeSlideIn 0.28s ease-out; }
        @keyframes fadeSlideIn {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        #page-loader {
            position: fixed; top: 0; left: 0; height: 3px; width: 0;
            background: linear-gradient(90deg, #10b981, #0ea5e9);
            z-index: 9999; transition: width 0.3s ease;
        }
        .bg-purple { background-color: #6f42c1 !important; }
        .bg-orange { background-color: #fd7e14 !important; }
        .card-header-sport {
            background: linear-gradient(90deg, #f0fdf4 0%, #eff6ff 100%);
            border-bottom: 1px solid #e2e8f0;
            color: #0f172a;
        }
    </style>
</head>
<body>
<div id="page-loader"></div>
<div class="d-flex">
    <aside class="sidebar d-flex flex-column py-3">
        <div class="px-4 mb-4 d-flex align-items-center gap-2">
            <div class="bg-success bg-opacity-25 p-2 rounded-3">
                <i class="bi bi-trophy-fill text-success fs-4"></i>
            </div>
            <div>
                <div class="fs-5 fw-bold text-white lh-1">DatSan</div>
                <small class="text-success fw-semibold">Admin Panel</small>
            </div>
        </div>
        <nav class="nav flex-column flex-grow-1">
            <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> Tổng quan
            </a>
            <a href="{{ route('admin.bookings.index') }}" class="nav-link {{ request()->routeIs('admin.bookings.*') ? 'active' : '' }}">
                <i class="bi bi-calendar-check"></i> Đơn đặt sân
            </a>
            <a href="{{ route('admin.courts.index') }}" class="nav-link {{ request()->routeIs('admin.courts.*') ? 'active' : '' }}">
                <i class="bi bi-geo-alt"></i> Sân thể thao
            </a>
            <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <i class="bi bi-people"></i> Người dùng
            </a>
            <a href="{{ route('admin.vouchers.index') }}" class="nav-link {{ request()->routeIs('admin.vouchers.*') ? 'active' : '' }}">
                <i class="bi bi-ticket-perforated"></i> Mã giảm giá
            </a>
            <a href="{{ route('admin.tournaments.index') }}" class="nav-link {{ request()->routeIs('admin.tournaments.*') ? 'active' : '' }}">
                <i class="bi bi-award"></i> Giải đấu
            </a>
            <a href="{{ route('admin.reviews.index') }}" class="nav-link {{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}">
                <i class="bi bi-star"></i> Đánh giá
            </a>
            <a href="{{ route('admin.complaints.index') }}" class="nav-link {{ request()->routeIs('admin.complaints.*') ? 'active' : '' }}">
                <i class="bi bi-exclamation-triangle"></i> Khiếu nại
            </a>
            <a href="{{ route('admin.settlements.index') }}" class="nav-link {{ request()->routeIs('admin.settlements.*') ? 'active' : '' }}">
                <i class="bi bi-cash-stack"></i> Đối soát
            </a>
            <a href="{{ route('admin.announcements.index') }}" class="nav-link {{ request()->routeIs('admin.announcements.*') ? 'active' : '' }}">
                <i class="bi bi-megaphone"></i> Thông báo
            </a>
            <a href="{{ route('admin.blocked-slots.index') }}" class="nav-link {{ request()->routeIs('admin.blocked-slots.*') ? 'active' : '' }}">
                <i class="bi bi-lock"></i> Khung giờ khóa
            </a>
        </nav>
    </aside>

    <div class="main-content d-flex flex-column">
        <header class="topbar d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold text-dark">@yield('title', 'Tổng quan')</h5>
            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill">
                    <i class="bi bi-person-circle me-1"></i>{{ auth()->user()->full_name }}
                </span>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-box-arrow-right"></i> Đăng xuất
                    </button>
                </form>
            </div>
        </header>

        <main class="p-4 page-fade">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm">
                    <i class="bi bi-exclamation-circle-fill me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger border-0 shadow-sm">
                    <ul class="mb-0">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
<!-- Modal Xác nhận Hành động Nhạy cảm -->
<div class="modal fade" id="confirmActionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-warning bg-opacity-10 border-bottom">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-shield-exclamation text-warning me-2"></i>Xác nhận thao tác</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="confirmModalMessage" class="mb-3 text-dark"></p>
                <div class="form-check p-3 bg-light rounded border">
                    <input class="form-check-input ms-0 me-2" type="checkbox" id="confirmModalCheckbox">
                    <label class="form-check-label fw-semibold text-danger" for="confirmModalCheckbox">
                        Tôi xác nhận muốn thực hiện thay đổi này
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy bỏ</button>
                <button type="button" class="btn btn-danger" id="confirmModalSubmitBtn" disabled>Xác nhận</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.querySelectorAll('a.nav-link, form').forEach(el => {
        el.addEventListener('click', () => {
            if (el.tagName === 'A') document.getElementById('page-loader').style.width = '75%';
        });
        el.addEventListener('submit', () => {
            document.getElementById('page-loader').style.width = '85%';
        });
    });

    // Xử lý hộp thoại xác nhận cho các form có class .confirm-sensitive
    let pendingForm = null;
    const modalEl = document.getElementById('confirmActionModal');
    const confirmModal = new bootstrap.Modal(modalEl);
    const checkboxEl = document.getElementById('confirmModalCheckbox');
    const submitBtnEl = document.getElementById('confirmModalSubmitBtn');
    const messageEl = document.getElementById('confirmModalMessage');

    checkboxEl.addEventListener('change', () => {
        submitBtnEl.disabled = !checkboxEl.checked;
    });

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (form.classList.contains('confirm-sensitive') && !form.dataset.confirmed) {
            e.preventDefault();
            pendingForm = form;
            messageEl.innerHTML = form.dataset.confirmMessage || 'Bạn có chắc chắn muốn thực hiện thay đổi này?';
            checkboxEl.checked = false;
            submitBtnEl.disabled = true;
            confirmModal.show();
        }
    });

    submitBtnEl.addEventListener('click', () => {
        if (pendingForm && checkboxEl.checked) {
            pendingForm.dataset.confirmed = 'true';
            confirmModal.hide();
            pendingForm.submit();
        }
    });
</script>
@stack('scripts')
</body>
</html>

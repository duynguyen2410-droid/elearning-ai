<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'EduMind AI - Nền tảng Học tập & Đánh giá Thông minh')</title>

    {{-- Font Inter còn được các trang dashboard cũ gọi trực tiếp; sẽ gỡ khi các trang đó được đồng bộ (Prompt 2–3). --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="preload" href="{{ asset('fonts/be-vietnam-pro-400-vietnamese.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/source-serif-4-vietnamese.woff2') }}" as="font" type="font/woff2" crossorigin>

    <!-- Bootstrap 5.3 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Font Awesome 6 CDN (các dashboard vẫn dùng cả hai bộ icon) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    {{-- Giao diện dùng chung: phải nạp SAU Bootstrap --}}
    <link href="{{ asset('css/edumind-ui.css') }}?v={{ filemtime(public_path('css/edumind-ui.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="em-app">
    <a class="em-skip" href="#noi-dung">Bỏ qua đến nội dung</a>

    @php
        $nguoiDung = Auth::user();
        $vaiTro = $nguoiDung ? (int) $nguoiDung->id_phan_quyen : null;
        $tenVaiTro = [1 => 'Quản trị viên', 2 => 'Giảng viên', 3 => 'Học viên'][$vaiTro] ?? '';
    @endphp

    <nav class="navbar navbar-expand-lg em-nav" aria-label="Điều hướng chính">
        <div class="container">
            <a class="em-logo" href="{{ url('/') }}" aria-label="EduMind AI, về trang chủ">EduMind <span class="em-logo-tag">AI</span></a>

            <button class="navbar-toggler em-nav-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Mở menu">
                <i class="bi bi-list fs-5"></i>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                    <li class="nav-item">
                        <a class="em-nav-link {{ request()->is('/') ? 'active' : '' }}" href="{{ url('/') }}" @if(request()->is('/')) aria-current="page" @endif>Trang chủ</a>
                    </li>
                    @auth
                        @if($vaiTro === 1)
                        <li class="nav-item">
                            <a class="em-nav-link {{ request()->is('quan-tri*') ? 'active' : '' }}" href="{{ route('quan_tri.tong_quan') }}" @if(request()->is('quan-tri*')) aria-current="page" @endif>Quản trị hệ thống</a>
                        </li>
                        @elseif($vaiTro === 2)
                        <li class="nav-item">
                            <a class="em-nav-link {{ request()->is('giang-vien*') ? 'active' : '' }}" href="{{ route('giang_vien.tong_quan') }}" @if(request()->is('giang-vien*')) aria-current="page" @endif>Bàn làm việc Giảng viên</a>
                        </li>
                        @elseif($vaiTro === 3)
                        <li class="nav-item">
                            <a class="em-nav-link {{ request()->is('hoc-vien*') ? 'active' : '' }}" href="{{ route('hoc_vien.tong_quan') }}" @if(request()->is('hoc-vien*')) aria-current="page" @endif>Khóa học của tôi</a>
                        </li>
                        @endif
                    @endauth
                </ul>

                <div class="d-flex align-items-center gap-2">
                    @auth
                        <div class="dropdown">
                            <button class="em-user-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu tài khoản của {{ $nguoiDung->ho_va_ten }}">
                                <span class="em-avatar" aria-hidden="true">{{ mb_substr($nguoiDung->ho_va_ten ?? 'U', 0, 1) }}</span>
                                <span class="em-user-name">{{ $nguoiDung->ho_va_ten ?? 'Người dùng' }}</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end em-user-menu">
                                <li class="em-user-head">
                                    <div class="name">{{ $nguoiDung->ho_va_ten }}</div>
                                    <div class="mail">{{ $nguoiDung->dia_chi_email }}</div>
                                    <span class="em-role em-role--{{ $vaiTro }}">{{ $tenVaiTro }}</span>
                                </li>
                                @if ($vaiTro === 1)
                                    <li><a class="dropdown-item" href="{{ route('quan_tri.tong_quan') }}">Quản trị hệ thống</a></li>
                                    <li><a class="dropdown-item" href="{{ route('quan_tri.tong_quan', ['tab' => 'tai-khoan']) }}">Quản lý tài khoản</a></li>
                                    <li><a class="dropdown-item" href="{{ route('quan_tri.tong_quan', ['tab' => 'khoa-hoc']) }}">Quản lý khóa học</a></li>
                                    <li><a class="dropdown-item" href="{{ route('quan_tri.tong_quan', ['tab' => 'de-thi']) }}">Giám sát đề thi AI</a></li>
                                @elseif ($vaiTro === 2)
                                    <li><a class="dropdown-item" href="{{ route('giang_vien.tong_quan') }}">Bàn làm việc Giảng viên</a></li>
                                @elseif ($vaiTro === 3)
                                    <li><a class="dropdown-item" href="{{ route('hoc_vien.tong_quan') }}">Khóa học của tôi</a></li>
                                @endif
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modalDoiMatKhauCaNhan">Đổi mật khẩu</button>
                                </li>
                                <li>
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="dropdown-item is-danger">Đăng xuất</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-outline-secondary">Đăng nhập</a>
                        <a href="{{ route('register') }}" class="btn btn-primary">Đăng ký</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    @auth
    {{-- Modal Đổi mật khẩu cá nhân dành cho cả 3 vai trò --}}
    <div class="modal fade" id="modalDoiMatKhauCaNhan" tabindex="-1" aria-labelledby="modalDoiMatKhauCaNhanLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="modalDoiMatKhauCaNhanLabel">Đổi mật khẩu cá nhân</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <form action="{{ route('tai_khoan.doi_mat_khau') }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="p-3 rounded-2 bg-light mb-3">
                            <div class="fw-semibold">{{ $nguoiDung->ho_va_ten }}</div>
                            <div class="small text-muted">{{ $nguoiDung->dia_chi_email }}</div>
                            <span class="em-role em-role--{{ $vaiTro }}">{{ $tenVaiTro }}</span>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="mat_khau_hien_tai">Mật khẩu hiện tại <span class="text-danger">*</span></label>
                            <input type="password" id="mat_khau_hien_tai" name="mat_khau_hien_tai" class="form-control" autocomplete="current-password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="mat_khau_moi">Mật khẩu mới <span class="text-danger">*</span></label>
                            <input type="password" id="mat_khau_moi" name="mat_khau_moi" class="form-control" autocomplete="new-password" placeholder="Tối thiểu 6 ký tự" minlength="6" required>
                        </div>
                        <div class="mb-1">
                            <label class="form-label" for="mat_khau_moi_confirmation">Xác nhận mật khẩu mới <span class="text-danger">*</span></label>
                            <input type="password" id="mat_khau_moi_confirmation" name="mat_khau_moi_confirmation" class="form-control" autocomplete="new-password" minlength="6" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary">Cập nhật mật khẩu</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endauth

    {{-- Thông báo flash (success / error / warning / info và lỗi validate) --}}
    <div class="container em-flash" aria-live="polite">
        @include('partials.flash')
    </div>

    <main class="em-main py-4" id="noi-dung">
        @yield('content')
    </main>

    <footer class="em-footer">
        <div class="container">&copy; {{ date('Y') }} EduMind AI</div>
    </footer>

    <!-- Bootstrap 5.3 JS Bundle CDN -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')

    {{-- Trợ lý học tập AI Gemini (Floating Chatbot Widget - Chỉ hiển thị riêng cho Học viên) --}}
    @if($vaiTro === 3)
        @include('components.chatbot-widget')
    @endif
</body>
</html>

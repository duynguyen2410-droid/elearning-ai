<header class="lp-header">
    <div class="lp-container lp-header-row">
        <a class="lp-logo" href="{{ url('/') }}">EduMind <span class="lp-logo-tag">AI</span></a>

        <button class="lp-toggler d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#lp-menu" aria-controls="lp-menu">Menu</button>

        {{-- offcanvas-lg: dưới 992px là ngăn trượt, từ 992px trở lên hiển thị như thanh menu thường --}}
        <div class="offcanvas-lg offcanvas-end lp-offcanvas" tabindex="-1" id="lp-menu" aria-labelledby="lp-menu-title">
            <div class="offcanvas-header d-lg-none">
                <p class="lp-offcanvas-title" id="lp-menu-title">EduMind AI</p>
                <button type="button" class="lp-close" data-bs-dismiss="offcanvas" data-bs-target="#lp-menu" aria-label="Đóng menu">Đóng</button>
            </div>
            <div class="offcanvas-body">
                <nav aria-label="Điều hướng chính">
                    <ul class="lp-nav">
                        @if ($danhMuc->isNotEmpty())
                            <li class="dropdown">
                                <button class="lp-nav-link dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Danh mục</button>
                                <ul class="dropdown-menu lp-dropdown">
                                    @foreach ($danhMuc as $dm)
                                        <li>
                                            <a class="dropdown-item" href="#danh-muc-{{ $dm->duong_dan_than_thien_slug }}">
                                                <span>{{ $dm->ten_danh_muc }}</span><span>{{ $dm->khoaHocXuatBan->count() }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </li>
                        @endif
                        <li><a class="lp-nav-link" href="#khoa-hoc">Khóa học</a></li>
                        <li><a class="lp-nav-link" href="#giang-vien">Giảng viên</a></li>
                        <li><a class="lp-nav-link" href="#ghi-danh">Ghi danh</a></li>
                        <li><a class="lp-nav-link" href="#hoi-dap">Hỏi đáp</a></li>
                    </ul>
                </nav>

                <div class="lp-actions">
                    @auth
                        {{-- Route dashboard tự chuyển tới đúng bảng điều khiển theo vai trò --}}
                        <a class="lp-btn" href="{{ route('dashboard') }}">Vào bảng điều khiển</a>
                    @else
                        <a class="lp-btn lp-btn--ghost" href="{{ route('login') }}">Đăng nhập</a>
                        <a class="lp-btn" href="{{ route('register') }}">Đăng ký</a>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</header>

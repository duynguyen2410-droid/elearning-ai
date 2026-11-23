<footer class="lp-footer">
    <div class="lp-container">
        <div class="lp-footer-grid">
            <div>
                <a class="lp-logo" href="{{ url('/') }}">EduMind <span class="lp-logo-tag">AI</span></a>
                <p>Nền tảng học trực tuyến: giảng viên soạn khóa học, học viên học kèm trợ lý AI và đề luyện tập theo từng bài.</p>
            </div>
            <nav aria-labelledby="lp-ft-kham-pha">
                <h2 id="lp-ft-kham-pha">Khám phá</h2>
                <ul>
                    <li><a href="{{ url('/') }}#khoa-hoc">Khóa học</a></li>
                    <li><a href="{{ url('/') }}#giang-vien">Giảng viên</a></li>
                    <li><a href="{{ url('/') }}#ghi-danh">Ghi danh</a></li>
                    <li><a href="{{ url('/') }}#hoi-dap">Hỏi đáp</a></li>
                </ul>
            </nav>
            <nav aria-labelledby="lp-ft-tai-khoan">
                <h2 id="lp-ft-tai-khoan">Tài khoản</h2>
                <ul>
                    @auth
                        <li><a href="{{ route('dashboard') }}">Bảng điều khiển</a></li>
                    @else
                        <li><a href="{{ route('login') }}">Đăng nhập</a></li>
                        <li><a href="{{ route('register') }}">Đăng ký</a></li>
                    @endauth
                </ul>
            </nav>
        </div>
        <p class="lp-footer-bottom">© {{ date('Y') }} EduMind AI · Đồ án tốt nghiệp · Xây dựng bằng Laravel và Google Gemini API</p>
    </div>
</footer>

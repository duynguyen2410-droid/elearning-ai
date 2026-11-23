<section class="lp-band" aria-labelledby="lp-cta-title">
    <div class="lp-container">
        <h2 class="visually-hidden" id="lp-cta-title">Bắt đầu sử dụng EduMind AI</h2>
        <div class="lp-cta">
            <article class="lp-cta-box lp-cta-box--accent rv" data-i="0">
                <p class="lp-cta-who">Học viên</p>
                <h3>Học theo lộ trình của giảng viên</h3>
                <ul class="lp-ticks">
                    <li>Gửi yêu cầu ghi danh vào khóa học đang mở.</li>
                    <li>Hỏi trợ lý AI ngay trong từng bài học.</li>
                    <li>Tự tạo đề luyện tập theo nội dung bài.</li>
                </ul>
                @auth
                    <a class="lp-btn" href="{{ route('dashboard') }}">Vào bảng điều khiển</a>
                @else
                    <a class="lp-btn" href="{{ route('register') }}">Đăng ký tài khoản</a>
                @endauth
            </article>

            {{-- Đăng ký công khai chỉ tạo tài khoản học viên (XacThucController@register); tài khoản giảng viên do quản trị viên tạo --}}
            <article class="lp-cta-box rv" data-i="1">
                <p class="lp-cta-who">Giảng viên</p>
                <h3>Soạn khóa học và duyệt học viên</h3>
                <p>Tài khoản giảng viên do quản trị viên hệ thống cấp. Sau khi đăng nhập, giảng viên tạo khóa học, soạn đề hoặc sinh đề bằng AI và duyệt yêu cầu ghi danh.</p>
                @guest
                    <a class="lp-btn lp-btn--ghost" href="{{ route('login') }}">Đăng nhập</a>
                @endguest
            </article>
        </div>
    </div>
</section>

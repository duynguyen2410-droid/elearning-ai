<section class="lp-hero" aria-labelledby="lp-hero-title">
    <div class="lp-container lp-hero-grid">
        <div>
            <h1 id="lp-hero-title" class="rv" data-i="0">Tìm khóa học phù hợp với bạn.</h1>
            <p class="lp-hero-lead rv" data-i="1">Khóa học do giảng viên biên soạn, có trợ lý AI giải đáp và đề luyện tập tự sinh theo từng bài học.</p>

            <form class="lp-search rv" data-i="2" method="get" action="{{ url('/') }}#ket-qua" role="search">
                <label class="visually-hidden" for="lp-q">Tìm khóa học</label>
                <input id="lp-q" type="search" name="q" value="{{ $tuKhoa }}" maxlength="80" placeholder="Tên khóa học, chủ đề hoặc danh mục" autocomplete="off">
                <button class="lp-btn" type="submit">Tìm khóa học</button>
            </form>

            @if ($danhMuc->isNotEmpty())
                <p class="lp-suggest rv" data-i="3">
                    <span>Gợi ý:</span>
                    @foreach ($danhMuc->take(4) as $dm)
                        <a class="lp-link lp-link--u" href="#danh-muc-{{ $dm->duong_dan_than_thien_slug }}">{{ $dm->ten_danh_muc }}</a>
                    @endforeach
                </p>
            @endif
        </div>

        @if ($khoaHocMoi->count() >= 3)
            <div class="lp-hero-art" aria-label="Khóa học mới nhất">
                @foreach ($khoaHocMoi as $kh)
                    <figure class="lp-hero-card rv" data-i="{{ $loop->index + 2 }}">
                        @if (!empty($kh->hinh_anh) && file_exists(public_path($kh->hinh_anh)))
                            <img src="{{ asset($kh->hinh_anh) }}" width="360" height="480" alt="Ảnh bìa khóa học {{ $kh->tieu_de_khoa_hoc }}">
                        @else
                            <div class="lp-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($kh->tieu_de_khoa_hoc, 0, 1)) }}</div>
                        @endif
                        <figcaption><p>{{ $kh->tieu_de_khoa_hoc }}</p></figcaption>
                    </figure>
                @endforeach
            </div>
        @endif
    </div>
</section>

@if ($ketQuaTimKiem !== null)
    <section class="lp-band" id="ket-qua" aria-labelledby="lp-results-title">
        <div class="lp-container">
            <div class="lp-head">
                <div>
                    <h2 class="lp-h2" id="lp-results-title">Kết quả cho “{{ $tuKhoa }}”</h2>
                    <p class="lp-lead">{{ $ketQuaTimKiem->count() }} khóa học · <a class="lp-link" href="{{ url('/') }}">Xóa tìm kiếm</a></p>
                </div>
            </div>

            @if ($ketQuaTimKiem->isEmpty())
                <p class="lp-empty">Không tìm thấy khóa học nào khớp. Bạn có thể xem <a class="lp-link" href="#danh-muc">danh mục đào tạo</a>.</p>
            @else
                <ul class="lp-results-grid">
                    @foreach ($ketQuaTimKiem as $khoaHoc)
                        <li>@include('trang_chu._the_khoa_hoc', ['khoaHoc' => $khoaHoc, 'the' => 'h3'])</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
@endif

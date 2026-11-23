<section class="lp-band lp-band--alt" id="khoa-hoc" aria-labelledby="lp-courses-title">
    <div class="lp-container">
        <div class="lp-head">
            <div>
                <h2 class="lp-h2" id="lp-courses-title">Khóa học theo danh mục</h2>
                <p class="lp-lead">Mỗi khóa gồm bài học văn bản hoặc video, phần tóm tắt cho trợ lý AI và đề kiểm tra của giảng viên.</p>
            </div>
        </div>

        @if ($danhMuc->isEmpty())
            <p class="lp-empty">Chưa có khóa học nào được xuất bản.</p>
        @else
            @foreach ($danhMuc as $dm)
                <div class="lp-row" id="danh-muc-{{ $dm->duong_dan_than_thien_slug }}" data-scroller>
                    <div class="lp-row-head">
                        <div>
                            <h3 class="lp-row-title">{{ $dm->ten_danh_muc }}</h3>
                            <p class="lp-row-count">{{ $dm->khoaHocXuatBan->count() }} khóa học</p>
                        </div>
                        <div class="lp-row-nav">
                            <button type="button" data-prev aria-label="Cuộn danh sách {{ $dm->ten_danh_muc }} sang trái" aria-controls="track-{{ $dm->id_danh_muc }}">‹</button>
                            <button type="button" data-next aria-label="Cuộn danh sách {{ $dm->ten_danh_muc }} sang phải" aria-controls="track-{{ $dm->id_danh_muc }}">›</button>
                        </div>
                    </div>
                    {{-- tabindex để dải cuộn ngang dùng được bằng phím mũi tên --}}
                    <ul class="lp-track" id="track-{{ $dm->id_danh_muc }}" data-track tabindex="0" aria-label="Khóa học {{ $dm->ten_danh_muc }}">
                        @foreach ($dm->khoaHocXuatBan as $khoaHoc)
                            <li>@include('trang_chu._the_khoa_hoc', ['khoaHoc' => $khoaHoc, 'the' => 'h4'])</li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        @endif
    </div>
</section>

@if ($danhMuc->isNotEmpty())
    <section class="lp-band" id="danh-muc" aria-labelledby="lp-cats-title">
        <div class="lp-container">
            <div class="lp-head">
                <div>
                    <h2 class="lp-h2" id="lp-cats-title">Danh mục đào tạo</h2>
                    <p class="lp-lead">Chọn một lĩnh vực để xem các khóa học đang mở.</p>
                </div>
            </div>

            <ul class="lp-cats">
                @foreach ($danhMuc as $dm)
                    <li class="rv" data-i="{{ $loop->index % 3 }}">
                        <a class="lp-cat" href="#danh-muc-{{ $dm->duong_dan_than_thien_slug }}">
                            <div class="lp-cat-media">
                                @if (!empty($dm->hinh_anh) && file_exists(public_path($dm->hinh_anh)))
                                    <img src="{{ asset($dm->hinh_anh) }}" width="640" height="480" alt="" loading="lazy">
                                @else
                                    <div class="lp-fallback" aria-hidden="true">{{ mb_strtoupper(mb_substr($dm->ten_danh_muc, 0, 1)) }}</div>
                                @endif
                            </div>
                            <div class="lp-cat-body">
                                <h3 class="lp-cat-name">{{ $dm->ten_danh_muc }}</h3>
                                <p class="lp-cat-count">{{ $dm->khoaHocXuatBan->count() }} khóa học</p>
                                @if ($dm->mo_ta_danh_muc)
                                    <p class="lp-cat-desc">{{ $dm->mo_ta_danh_muc }}</p>
                                @endif
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif

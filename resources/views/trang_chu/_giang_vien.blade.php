@if ($giangVien->isNotEmpty())
    <section class="lp-band" id="giang-vien" aria-labelledby="lp-teachers-title">
        <div class="lp-container">
            <div class="lp-head">
                <div>
                    <h2 class="lp-h2" id="lp-teachers-title">Giảng viên</h2>
                    <p class="lp-lead">Những người đang phụ trách các khóa học đã xuất bản.</p>
                </div>
            </div>

            <ul class="lp-teachers">
                @foreach ($giangVien as $gv)
                    <li class="rv" data-i="{{ $loop->index % 3 }}">
                        <article class="lp-teacher">
                            <div class="lp-avatar">
                                @if (!empty($gv->duong_dan_anh_dai_dien) && file_exists(public_path($gv->duong_dan_anh_dai_dien)))
                                    <img src="{{ asset($gv->duong_dan_anh_dai_dien) }}" width="112" height="112" alt="Ảnh đại diện {{ $gv->ho_va_ten }}" loading="lazy">
                                @else
                                    <span aria-hidden="true">{{ mb_strtoupper(mb_substr(\Illuminate\Support\Str::afterLast(trim($gv->ho_va_ten), ' '), 0, 1)) }}</span>
                                @endif
                            </div>
                            <div>
                                <h3 class="lp-teacher-name">{{ $gv->ho_va_ten }}</h3>
                                @if ($gv->gioi_thieu_ban_than)
                                    <p class="lp-teacher-bio">{{ $gv->gioi_thieu_ban_than }}</p>
                                @endif
                                <p class="lp-teacher-count">{{ $gv->so_khoa_hoc }} khóa học</p>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif

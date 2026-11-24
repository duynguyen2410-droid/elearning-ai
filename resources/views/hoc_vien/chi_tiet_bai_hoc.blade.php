@extends('layouts.khung')

@section('title', ($baiHoc->tieu_de_bai_hoc ?? 'Chi tiết bài học') . ' - EduMind AI')
@section('container_class', 'container container-hv')

@push('styles')
<link href="{{ asset('css/hoc-vien-bai-hoc.css') }}?v={{ filemtime(public_path('css/hoc-vien-bai-hoc.css')) }}" rel="stylesheet">
@endpush

@section('content')

{{-- Ngữ cảnh bài học cho Trợ lý AI (chatbot đọc id; tiêu đề chỉ để hiển thị dòng "Đang xem") --}}
<meta name="lesson-id" content="{{ $baiHoc->id_bai_hoc }}">
<meta name="lesson-title" content="{{ $baiHoc->tieu_de_bai_hoc }}">

@php
    $nguoiXem = Auth::user();
    $laGiangVien = $nguoiXem && (int) $nguoiXem->id_phan_quyen === 2;
    $laHocVien = $nguoiXem && (int) $nguoiXem->id_phan_quyen === 3;
    $routeXemBai = $laGiangVien ? 'giang_vien.bai_hoc.xem' : 'student.lesson.show';
    $tenKhoa = $khoaHoc->tieu_de_khoa_hoc ?? $khoaHoc->ten_khoa_hoc ?? 'Khóa học';
    $bhId = $baiHoc->id_chi_tiet_bai_hoc ?? $baiHoc->id_bai_hoc;

    // Quyền xem toàn bộ danh sách bài học (giữ nguyên logic cũ)
    $canViewAll = ($isOwnerOrAdmin ?? false) || ($daDangKy ?? false);
    if (!isset($isOwnerOrAdmin) && $nguoiXem) {
        $isOwnerOrAdmin = ((int) $nguoiXem->id_phan_quyen === 1) ||
            ($khoaHoc && ((int) $khoaHoc->id_giang_vien_phu_trach === (int) $nguoiXem->id_nguoi_dung || (int) ($khoaHoc->id_nguoi_tao ?? 0) === (int) $nguoiXem->id_nguoi_dung));
        $daDangKy = $khoaHoc ? \App\Models\GhiDanhKhoaHoc::where('id_hoc_vien', $nguoiXem->id_nguoi_dung)->where('id_khoa_hoc', $khoaHoc->id_khoa_hoc)->exists() : false;
        $canViewAll = $isOwnerOrAdmin || $daDangKy;
    }

    // Danh sách bài theo thứ tự khóa học → bài trước / bài sau
    $tatCaBai = collect();
    if (isset($khoaHoc->danhSachChuongMuc)) {
        foreach ($khoaHoc->danhSachChuongMuc as $ch) {
            foreach (($ch->danhSachBaiHoc ?? collect()) as $b) {
                $tatCaBai->push($b);
            }
        }
    }
    $viTri = $tatCaBai->search(fn ($b) => $b->id_bai_hoc == $baiHoc->id_bai_hoc);
    $baiTruoc = ($viTri !== false && $viTri > 0) ? $tatCaBai[$viTri - 1] : null;
    $baiSau = ($viTri !== false && $viTri < $tatCaBai->count() - 1) ? $tatCaBai[$viTri + 1] : null;
    $tongBai = $tatCaBai->count() ?: ($danhSachBaiHoc ? $danhSachBaiHoc->count() : 0);

    $dinhDangGiay = function ($giay) {
        $giay = (int) $giay;
        if ($giay <= 0) {
            return null;
        }
        $p = intdiv($giay, 60);
        $s = $giay % 60;
        return trim(($p > 0 ? $p . ' phút' : '') . ($p > 0 && $s > 0 ? ' ' : '') . ($s > 0 ? $s . ' giây' : ''));
    };

    $quizChinhThuc = $baiHoc->deThiChinhThuc ?? ($baiHoc->deThi && ($baiHoc->deThi->loai_de_thi ?? 'chinh_thuc') === 'chinh_thuc' ? $baiHoc->deThi : null);
    $cacDeOnTap = $baiHoc->danhSachDeOnTap ? $baiHoc->danhSachDeOnTap->where('id_nguoi_tao', Auth::id()) : collect();

    // Tiến độ hoàn thành bài học
    $daHoanThanhBai = false;
    if (Auth::check() && isset($khoaHoc) && $khoaHoc) {
        $gd = \App\Models\GhiDanhKhoaHoc::where('id_hoc_vien', Auth::id())->where('id_khoa_hoc', $khoaHoc->id_khoa_hoc)->first();
        if ($gd) {
            $daHoanThanhBai = \App\Models\TienDoBaiHoc::where('id_ghi_danh', $gd->id_ghi_danh)->where('id_bai_hoc', $baiHoc->id_bai_hoc)->where('da_hoan_thanh', 1)->exists();
        }
    }

    // Lượt tạo đề bằng AI
    $soLanDaTao = 0;
    if (Auth::check()) {
        $soLanDaTao = \App\Models\DeThiTracNghiem::where(function ($q) use ($bhId) {
            $q->where('id_chi_tiet_bai_hoc', $bhId)->orWhere('id_bai_hoc', $bhId);
        })->where('id_nguoi_tao', Auth::id())->count();
    }
    $isHocVien = $laHocVien;
    $isHetLuot = ($isHocVien && $soLanDaTao >= 3);

    $videoUrl = $baiHoc->duong_dan_video_bai_giang ?? '';
    $isYoutube = str_contains($videoUrl, 'youtube.com') || str_contains($videoUrl, 'youtu.be');
    $isDirectVideo = str_ends_with(strtolower($videoUrl), '.mp4') || str_ends_with(strtolower($videoUrl), '.webm');
    $youtubeId = '';
    if ($isYoutube) {
        preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?|shorts)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $videoUrl, $match);
        $youtubeId = $match[1] ?? '';
    }
@endphp

<div class="lesson-page container container-hv">

    {{-- Breadcrumb --}}
    <nav class="lesson-crumbs" aria-label="Đường dẫn">
        <ol>
            @if ($laGiangVien)
                <li><a href="{{ route('giang_vien.tong_quan') }}">Bàn làm việc Giảng viên</a></li>
            @else
                <li><a href="{{ route('hoc_vien.tong_quan') }}">Khóa học của tôi</a></li>
            @endif
            <li><span>{{ $tenKhoa }}</span></li>
            <li><span aria-current="page" title="{{ $baiHoc->tieu_de_bai_hoc }}">{{ $baiHoc->tieu_de_bai_hoc }}</span></li>
            @if ($laGiangVien)
                <li class="lesson-preview-tag">Chế độ xem trước của Giảng viên</li>
            @endif
        </ol>
    </nav>

    <div class="lesson-grid">
        {{-- ═══ Cột trái: nội dung ═══ --}}
        <div class="lesson-main">

            <div class="lesson-media">
                @if ($isYoutube && $youtubeId)
                    <iframe src="https://www.youtube.com/embed/{{ $youtubeId }}?autoplay=0&rel=0"
                            title="Video bài giảng: {{ $baiHoc->tieu_de_bai_hoc }}"
                            loading="lazy"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen></iframe>
                @elseif ($isDirectVideo)
                    <video controls preload="metadata" title="Video bài giảng: {{ $baiHoc->tieu_de_bai_hoc }}">
                        <source src="{{ str_starts_with($videoUrl, 'http') ? $videoUrl : asset($videoUrl) }}" type="video/mp4">
                        Trình duyệt của bạn không hỗ trợ thẻ video HTML5.
                    </video>
                @else
                    <div class="lesson-media-empty">
                        <i class="bi bi-play-circle" aria-hidden="true"></i>
                        @if ($videoUrl)
                            <strong>Bài giảng nằm ở đường dẫn ngoài</strong>
                            <a href="{{ $videoUrl }}" target="_blank" rel="noopener noreferrer">{{ $videoUrl }}</a>
                        @else
                            <strong>Bài học này chưa có video</strong>
                            <span>Hãy đọc nội dung bên dưới.</span>
                        @endif
                    </div>
                @endif
            </div>

            <header class="lesson-head">
                <h1 class="lesson-title">{{ $baiHoc->tieu_de_bai_hoc }}</h1>
                <p class="lesson-meta">
                    <span>Giảng viên: {{ $khoaHoc->giangVien->ho_va_ten ?? 'Chưa phân công' }}</span>
                    @php $thoiLuong = $dinhDangGiay($baiHoc->thoi_luong_video_giay ?? $baiHoc->thoi_luong ?? 0); @endphp
                    <span class="dash-sep" aria-hidden="true">·</span>
                    <span>{{ $thoiLuong ?? ($baiHoc->thoi_luong_hien_thi ?? 'Chưa đặt thời lượng') }}</span>
                    @if (!empty($baiHoc->loai_bai_hoc))
                        <span class="dash-sep" aria-hidden="true">·</span>
                        <span>{{ ucfirst(str_replace('_', ' ', $baiHoc->loai_bai_hoc)) }}</span>
                    @endif
                </p>
            </header>

            @if (!empty($baiHoc->tom_tat_kien_thuc_cho_ai))
                <section class="lesson-summary" aria-labelledby="tomTatKienThuc">
                    <h2 id="tomTatKienThuc">Tóm tắt kiến thức</h2>
                    <p>{{ $baiHoc->tom_tat_kien_thuc_cho_ai }}</p>
                </section>
            @endif

            <section class="lesson-content" aria-labelledby="noiDungBai">
                <h2 id="noiDungBai">Nội dung bài học</h2>
                @if (!empty($baiHoc->noi_dung_bai_hoc_chi_tiet))
                    <div class="lesson-body">{{ $baiHoc->noi_dung_bai_hoc_chi_tiet }}</div>
                @elseif (!empty($baiHoc->mo_ta_bai_hoc))
                    <div class="lesson-body">{{ $baiHoc->mo_ta_bai_hoc }}</div>
                @else
                    <p class="lesson-body-empty">Bài học này tập trung vào video hướng dẫn ở trên. Xem xong, bạn có thể làm bài kiểm tra để đánh giá mức độ nắm bài.</p>
                @endif

                @if (!empty($baiHoc->duong_dan_tai_lieu_dinh_kem) && $laHocVien && Route::has('bai_hoc.tai_tai_lieu'))
                    <a class="lesson-attach" href="{{ route('bai_hoc.tai_tai_lieu', $bhId) }}">
                        <i class="bi bi-paperclip" aria-hidden="true"></i> Tải tài liệu đính kèm
                    </a>
                @endif
            </section>

            {{-- Dải hành động --}}
            <section class="lesson-actions" aria-label="Làm bài kiểm tra">
                <div class="lesson-actions-row">
                    @if ($laGiangVien)
                        <a href="{{ route('giang_vien.tong_quan', ['tab' => 'de-thi']) }}" class="btn btn-primary">
                            <i class="bi bi-ui-checks" aria-hidden="true"></i> Quản lý đề thi của bài này
                        </a>
                    @else
                        @if ($quizChinhThuc)
                            <a href="{{ route('quiz.take', $quizChinhThuc->id_de_thi) }}" class="btn btn-primary" title="Làm bài kiểm tra chính thức của giảng viên">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i> Bài kiểm tra chính thức
                            </a>
                        @else
                            <button type="button" class="btn btn-primary" disabled aria-describedby="ghiChuChinhThuc">
                                <i class="bi bi-pencil-square" aria-hidden="true"></i> Bài kiểm tra chính thức
                            </button>
                        @endif

                        @if ($cacDeOnTap->isNotEmpty())
                            <div class="dropdown">
                                <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-journal-check" aria-hidden="true"></i> Đề ôn tập AI ({{ $cacDeOnTap->count() }})
                                </button>
                                <ul class="dropdown-menu">
                                    <li><h3 class="dropdown-header">Đề ôn tập do bạn tạo</h3></li>
                                    @foreach ($cacDeOnTap as $dot)
                                        <li>
                                            <a class="dropdown-item d-flex align-items-center justify-content-between gap-3" href="{{ route('quiz.take', $dot->id_de_thi) }}">
                                                <span>{{ $dot->tieu_de_de_thi }}</span>
                                                <span class="text-muted small">{{ $dot->thoi_luong_lam_bai_phut }} phút</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @else
                            <button type="button" class="btn btn-outline-primary" disabled aria-describedby="ghiChuOnTap">
                                <i class="bi bi-journal-check" aria-hidden="true"></i> Đề ôn tập AI
                            </button>
                        @endif

                        @if ($isHetLuot)
                            <button type="button" class="btn btn-outline-primary" disabled aria-describedby="ghiChuTaoDe">
                                <i class="bi bi-stars" aria-hidden="true"></i> Tạo đề bằng AI
                            </button>
                        @else
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalHocVienTaoDeAi_{{ $bhId }}">
                                <i class="bi bi-stars" aria-hidden="true"></i> Tạo đề bằng AI
                            </button>
                        @endif
                    @endif
                </div>

                @if ($laHocVien && (!$quizChinhThuc || $cacDeOnTap->isEmpty() || $isHetLuot))
                    <ul class="lesson-actions-note">
                        @if (!$quizChinhThuc)
                            <li id="ghiChuChinhThuc">Bài kiểm tra chính thức: giảng viên chưa tạo đề cho bài học này.</li>
                        @endif
                        @if ($cacDeOnTap->isEmpty())
                            <li id="ghiChuOnTap">Đề ôn tập AI: bạn chưa tạo đề nào cho bài học này.</li>
                        @endif
                        @if ($isHetLuot)
                            <li id="ghiChuTaoDe">Tạo đề bằng AI: bạn đã dùng hết {{ $soLanDaTao }}/3 lượt cho bài học này.</li>
                        @endif
                    </ul>
                @endif
            </section>

            {{-- Điều hướng bài --}}
            <nav class="lesson-pager" aria-label="Chuyển bài học">
                @if ($baiTruoc)
                    <a class="btn btn-outline-secondary" href="{{ route($routeXemBai, $baiTruoc->id_bai_hoc) }}" rel="prev">
                        <span aria-hidden="true">←</span> Bài trước
                    </a>
                @else
                    <span></span>
                @endif

                @if ($laHocVien)
                    @if ($daHoanThanhBai)
                        <span class="lesson-pager-done"><i class="bi bi-check-circle" aria-hidden="true"></i> Đã hoàn thành bài học</span>
                    @else
                        <form action="{{ route('hoc_vien.bai_hoc.hoan_thanh', $bhId) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-outline-success">
                                <i class="bi bi-check2" aria-hidden="true"></i> Đánh dấu hoàn thành
                            </button>
                        </form>
                    @endif
                @endif

                @if ($baiSau)
                    <a class="btn btn-outline-secondary" href="{{ route($routeXemBai, $baiSau->id_bai_hoc) }}" rel="next">
                        Bài sau <span aria-hidden="true">→</span>
                    </a>
                @else
                    <span></span>
                @endif
            </nav>
        </div>

        {{-- ═══ Cột phải: danh sách bài học ═══ --}}
        <aside class="lesson-side" aria-labelledby="tieuDeDanhSachBai">
            <div class="lesson-side-head">
                <div>
                    <h2 class="lesson-side-title" id="tieuDeDanhSachBai">Nội dung khóa học</h2>
                    <span class="lesson-side-count">{{ $tongBai }} bài học</span>
                </div>
                <button class="btn btn-sm btn-link lesson-side-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#danhSachBai" aria-expanded="false" aria-controls="danhSachBai">
                    Mở danh sách <i class="bi bi-chevron-down" aria-hidden="true"></i>
                </button>
            </div>

            <div class="collapse d-lg-block" id="danhSachBai">
                <div class="lesson-side-body">
                    @php
                        $chuongHienThi = (isset($khoaHoc->danhSachChuongMuc) && $khoaHoc->danhSachChuongMuc->count())
                            ? $khoaHoc->danhSachChuongMuc
                            : collect();
                    @endphp

                    @forelse ($chuongHienThi as $idxChuong => $chapter)
                        @php $baiTrongChuong = $chapter->danhSachBaiHoc ? $chapter->danhSachBaiHoc->values() : collect(); @endphp
                        @if ($baiTrongChuong->count())
                            <p class="lesson-chapter">{{ $chapter->tieu_de_chuong_muc ?? ('Chương ' . ($idxChuong + 1)) }}</p>
                            @foreach ($baiTrongChuong as $idxBai => $item)
                                @php
                                    $dangXem = $item->id_bai_hoc == $baiHoc->id_bai_hoc;
                                    $tg = $dinhDangGiay($item->thoi_luong_video_giay ?? $item->thoi_luong ?? 0);
                                @endphp
                                @if ($canViewAll)
                                    <a href="{{ route($routeXemBai, $item->id_bai_hoc) }}" class="lesson-item {{ $dangXem ? 'is-active' : '' }}" @if ($dangXem) aria-current="page" @endif>
                                        <span class="lesson-item-no">{{ $idxBai + 1 }}</span>
                                        <span class="lesson-item-title">{{ $item->tieu_de_bai_hoc }}</span>
                                        @if ($tg)<span class="lesson-item-time">{{ $tg }}</span>@endif
                                    </a>
                                @else
                                    <span class="lesson-item is-locked" title="Bài học chưa mở">
                                        <span class="lesson-item-no"><i class="bi bi-lock" aria-hidden="true"></i></span>
                                        <span class="lesson-item-title">{{ $item->tieu_de_bai_hoc }}</span>
                                    </span>
                                @endif
                            @endforeach
                        @endif
                    @empty
                        @if ($danhSachBaiHoc && $danhSachBaiHoc->count())
                            @foreach ($danhSachBaiHoc->values() as $idxBai => $item)
                                @php $dangXem = $item->id_bai_hoc == $baiHoc->id_bai_hoc; @endphp
                                <a href="{{ route($routeXemBai, $item->id_bai_hoc) }}" class="lesson-item {{ $dangXem ? 'is-active' : '' }}" @if ($dangXem) aria-current="page" @endif>
                                    <span class="lesson-item-no">{{ $idxBai + 1 }}</span>
                                    <span class="lesson-item-title">{{ $item->tieu_de_bai_hoc }}</span>
                                </a>
                            @endforeach
                        @else
                            <p class="lesson-body-empty p-3 mb-0">Khóa học chưa có bài học nào.</p>
                        @endif
                    @endforelse
                </div>
            </div>
        </aside>
    </div>

    {{-- Hộp thoại: tạo đề thi bằng AI cho bài học này --}}
    <div class="modal fade" id="modalHocVienTaoDeAi_{{ $bhId }}" tabindex="-1" aria-labelledby="modalLabel_{{ $bhId }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title" id="modalLabel_{{ $bhId }}">Tạo đề thi bằng AI</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>

                <form action="{{ route('baihoc.ai-tao-cau-hoi', $baiHoc->id_bai_hoc) }}" method="POST" id="formTaoDeAi_{{ $bhId }}">
                    @csrf
                    <div class="modal-body">
                        <div class="lesson-ai-lesson">
                            <small>Bài học áp dụng</small>
                            <strong>{{ $baiHoc->tieu_de_bai_hoc }}</strong>
                        </div>

                        @if ($isHocVien)
                            @if ($isHetLuot)
                                <div class="alert alert-danger" role="alert">
                                    <strong>Bạn đã hết lượt tạo đề.</strong> Đã dùng {{ $soLanDaTao }}/3 lượt cho bài học này.
                                </div>
                            @else
                                <div class="alert alert-info" role="status">
                                    Đã dùng {{ $soLanDaTao }}/3 lượt tạo đề cho bài học này. Còn {{ 3 - $soLanDaTao }} lượt.
                                </div>
                            @endif
                        @else
                            <div class="alert alert-success" role="status">
                                Tài khoản Quản trị / Giảng viên không giới hạn số lần tạo đề.
                            </div>
                        @endif

                        <label class="form-label" for="soLuongCau_{{ $bhId }}">Số câu hỏi</label>
                        <select id="soLuongCau_{{ $bhId }}" name="so_luong_cau_hoi" class="form-select" {{ $isHetLuot ? 'disabled' : '' }}>
                            <option value="3">3 câu (kiểm tra nhanh)</option>
                            <option value="5" selected>5 câu (đầy đủ)</option>
                            <option value="10">10 câu (nâng cao)</option>
                        </select>
                        <div class="form-text">AI tự kiểm tra để không trùng với các câu hỏi đã có của bài học.</div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Đóng</button>
                        @if ($isHetLuot)
                            <button type="button" class="btn btn-secondary" disabled>Đã hết lượt tạo đề</button>
                        @else
                            <button type="submit" class="btn btn-primary" id="nutTaoDeAi_{{ $bhId }}">
                                <i class="bi bi-stars" aria-hidden="true"></i> Bắt đầu tạo đề
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Chặn bấm đúp khi gửi yêu cầu tạo đề; giữ nguyên việc gửi form như cũ
    (function () {
        var form = document.getElementById('formTaoDeAi_{{ $bhId }}');
        var nut = document.getElementById('nutTaoDeAi_{{ $bhId }}');
        if (!form || !nut) { return; }
        form.addEventListener('submit', function () {
            nut.disabled = true;
            nut.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> AI đang tạo đề...';
        });
    })();
</script>
@endpush

@endsection

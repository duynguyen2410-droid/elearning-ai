@extends('layouts.khung')

@section('title', 'Bảng Điều Khiển Học Viên - EduMind AI')

@section('content')

@push('styles')
<link href="{{ asset('css/dashboard.css') }}?v={{ filemtime(public_path('css/dashboard.css')) }}" rel="stylesheet">
<link href="{{ asset('css/dashboard-hoc-vien.css') }}?v={{ filemtime(public_path('css/dashboard-hoc-vien.css')) }}" rel="stylesheet">
@endpush

<div class="dashboard-page">

    {{-- ════════════════════════════════════════════════════════════
         SECTION 1 — WELCOME HEADER
    ════════════════════════════════════════════════════════════ --}}
    <section class="dash-hv-head">
        <div class="dashboard-container">
            <x-dash.page-header
                :title="'Xin chào, ' . (Auth::user()->ho_va_ten ?? 'Học viên')"
                text="Tiếp tục các khóa học đã được duyệt, hoặc tìm khóa học mới và gửi yêu cầu ghi danh." />
        </div>
    </section>

    {{-- ════════════════════════════════════════════════════════════
         SECTION 2 — COURSE LIST & CURRICULUM (2 TABS)
    ════════════════════════════════════════════════════════════ --}}
    @php
        $isExploreTab = request('tab') === 'kham_pha' || request()->filled('tu_khoa') || request()->filled('danh_muc');
    @endphp

    <section class="courses-section" id="courses">
        <div class="dashboard-container">

            {{-- ── Nav Pills Switching between My Courses & Explore ── --}}
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
                <ul class="nav nav-pills custom-pills gap-2" id="coursePillsTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ !$isExploreTab ? 'active' : '' }} px-4 py-2 fw-semibold d-flex align-items-center gap-2" id="pills-my-courses-tab" data-bs-toggle="pill" data-bs-target="#pills-my-courses" type="button" role="tab" aria-controls="pills-my-courses" aria-selected="{{ !$isExploreTab ? 'true' : 'false' }}">
                            <i class="fa-solid fa-graduation-cap"></i>
                            <span>Khóa học của tôi</span>
                            <span class="badge {{ !$isExploreTab ? 'bg-white text-primary' : 'bg-secondary-subtle text-secondary' }}">
                                {{ isset($khoaHocCuaToi) ? $khoaHocCuaToi->count() : 0 }}
                            </span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $isExploreTab ? 'active' : '' }} px-4 py-2 fw-semibold d-flex align-items-center gap-2" id="pills-explore-tab" data-bs-toggle="pill" data-bs-target="#pills-explore" type="button" role="tab" aria-controls="pills-explore" aria-selected="{{ $isExploreTab ? 'true' : 'false' }}">
                            <i class="fa-solid fa-compass"></i>
                            <span>Khám phá khóa học mới</span>
                            <span class="badge {{ $isExploreTab ? 'bg-white text-primary' : 'bg-secondary-subtle text-secondary' }}">
                                {{ isset($khoaHocKhamPha) ? $khoaHocKhamPha->count() : 0 }}
                            </span>
                        </button>
                    </li>
                </ul>
            </div>

            <div class="tab-content" id="coursePillsTabContent">

                {{-- ════════════════════════════════════════════════════
                     TAB 1: KHÓA HỌC CỦA TÔI
                ════════════════════════════════════════════════════ --}}
                <div class="tab-pane fade {{ !$isExploreTab ? 'show active' : '' }}" id="pills-my-courses" role="tabpanel" aria-labelledby="pills-my-courses-tab">
                    <div class="section-bar mb-3">
                        <div class="section-title-group">
                            <div class="section-heading-wrap">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <h2 class="section-heading">Khóa học đã đăng ký</h2>
                                    @if (isset($khoaHocCuaToi) && $khoaHocCuaToi->count())
                                        <span class="dash-num">{{ $khoaHocCuaToi->count() }} khóa học</span>
                                    @endif
                                </div>
                                <p class="section-subtext mb-0">Theo dõi tiến độ học tập và ôn luyện bài thi các khóa học của bạn</p>
                            </div>
                        </div>
                    </div>

                    @forelse ($khoaHocCuaToi as $indexKhoaHoc => $khoaHoc)
                        @php
                            $daDangKyKhoaHoc = $khoaHoc->da_dang_ky ?? (isset($idKhoaHocDaDangKy) && in_array($khoaHoc->id_khoa_hoc, $idKhoaHocDaDangKy));
                            $trangThaiDuyet = $khoaHoc->trang_thai_duyet ?? null;
                            $baiHocDauTien = $khoaHoc->bai_hoc_dau_tien ?? ($khoaHoc->danhSachChuongMuc ? $khoaHoc->danhSachChuongMuc->pluck('danhSachBaiHoc')->flatten()->first() : null);
                            $phanTram = (float)($khoaHoc->phan_tram_hoan_thanh ?? 0);
                        @endphp

                        <div class="course-block">
                            {{-- Course header --}}
                            <div class="course-header">
                                <div class="course-thumb">
                                    @if ($daDangKyKhoaHoc && $baiHocDauTien)
                                        <a href="{{ route('student.lesson.show', $baiHocDauTien->id_chi_tiet_bai_hoc ?? $baiHocDauTien->id_bai_hoc) }}" class="d-block w-100 h-100" title="Vào học ngay">
                                            @if($khoaHoc->hinh_anh && file_exists(public_path($khoaHoc->hinh_anh)))
                                                <img src="{{ asset($khoaHoc->hinh_anh) }}" alt="{{ $khoaHoc->ten_khoa_hoc ?? $khoaHoc->tieu_de_khoa_hoc }}" class="w-100 h-100 rounded-3" style="object-fit: cover;" loading="lazy">
                                            @elseif ($khoaHoc->hinh_anh_dai_dien && file_exists(public_path('storage/' . $khoaHoc->hinh_anh_dai_dien)))
                                                <img src="{{ asset('storage/' . $khoaHoc->hinh_anh_dai_dien) }}" alt="{{ $khoaHoc->ten_khoa_hoc ?? $khoaHoc->tieu_de_khoa_hoc }}" class="w-100 h-100 rounded-3" style="object-fit: cover;" loading="lazy">
                                            @else
                                                <div class="d-flex align-items-center justify-content-center h-100 text-primary">
                                                    <i class="bi bi-book fs-1"></i>
                                                </div>
                                            @endif
                                        </a>
                                    @else
                                        @if($khoaHoc->hinh_anh && file_exists(public_path($khoaHoc->hinh_anh)))
                                            <img src="{{ asset($khoaHoc->hinh_anh) }}" alt="{{ $khoaHoc->ten_khoa_hoc ?? $khoaHoc->tieu_de_khoa_hoc }}" class="w-100 h-100 rounded-3" style="object-fit: cover;" loading="lazy">
                                        @elseif ($khoaHoc->hinh_anh_dai_dien && file_exists(public_path('storage/' . $khoaHoc->hinh_anh_dai_dien)))
                                            <img src="{{ asset('storage/' . $khoaHoc->hinh_anh_dai_dien) }}" alt="{{ $khoaHoc->ten_khoa_hoc ?? $khoaHoc->tieu_de_khoa_hoc }}" class="w-100 h-100 rounded-3" style="object-fit: cover;" loading="lazy">
                                        @else
                                            <div class="d-flex align-items-center justify-content-center h-100 text-primary">
                                                <i class="bi bi-book fs-1"></i>
                                            </div>
                                        @endif
                                    @endif
                                </div>

                                <div class="course-info">
                                    <div class="course-info-top">
                                        @php
                                            $levelClass = match($khoaHoc->muc_do ?? 'beginner') {
                                                'intermediate' => 'intermediate',
                                                'advanced'     => 'advanced',
                                                default        => 'beginner',
                                            };
                                            $levelLabel = match($khoaHoc->muc_do ?? 'beginner') {
                                                'intermediate' => 'Trung cấp',
                                                'advanced'     => 'Nâng cao',
                                                default        => 'Cơ bản',
                                            };
                                        @endphp
                                        <span class="pill pill-level {{ $levelClass }}">{{ $levelLabel }}</span>

                                        @if ($khoaHoc->danhMuc)
                                            <span class="pill pill-category">{{ $khoaHoc->danhMuc->ten_danh_muc }}</span>
                                        @endif

                                        @if ($daDangKyKhoaHoc || $trangThaiDuyet === 1)
                                            <span class="pill" style="background: var(--accent-weak); color: var(--accent); font-weight: 600;">
                                                <i class="fa-solid fa-circle-check me-1"></i> Đã tham gia
                                            </span>
                                            @if ($khoaHoc->trang_thai_xuat_ban !== 'xuat_ban' || !$khoaHoc->trang_thai_mo_dang_ky)
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1 text-xs ms-1" title="Khóa học đang tạm bảo trì/chờ cập nhật nhưng bạn vẫn được bảo lưu quyền học">
                                                    <i class="fa-solid fa-wrench me-1"></i> Tạm đóng / Bảo trì
                                                </span>
                                            @endif
                                        @elseif ($trangThaiDuyet === 0)
                                            <span class="pill" style="background: var(--warning-weak); color: var(--warning); font-weight: 600;">
                                                <i class="fa-solid fa-hourglass-half me-1"></i> Đang chờ duyệt
                                            </span>
                                        @elseif ($trangThaiDuyet === 2)
                                            <span class="pill" style="background: var(--danger-weak); color: var(--danger); font-weight: 600;">
                                                <i class="fa-solid fa-circle-xmark me-1"></i> Yêu cầu bị từ chối
                                            </span>
                                        @endif
                                    </div>

                                    <h3>
                                        @if ($daDangKyKhoaHoc && $baiHocDauTien)
                                            <a href="{{ route('student.lesson.show', $baiHocDauTien->id_chi_tiet_bai_hoc ?? $baiHocDauTien->id_bai_hoc) }}" class="text-decoration-none text-dark hover-primary" title="Vào học ngay">
                                                {{ $khoaHoc->tieu_de_khoa_hoc ?? $khoaHoc->ten_khoa_hoc }}
                                            </a>
                                        @else
                                            <span class="text-dark">{{ $khoaHoc->tieu_de_khoa_hoc ?? $khoaHoc->ten_khoa_hoc }}</span>
                                        @endif
                                    </h3>

                                    @if ($khoaHoc->mo_ta_ngan_gon ?? $khoaHoc->mo_ta_khoa_hoc)
                                        <p class="course-desc">{{ $khoaHoc->mo_ta_ngan_gon ?? $khoaHoc->mo_ta_khoa_hoc }}</p>
                                    @endif

                                    {{-- Thanh tiến độ học tập (chỉ hiển thị khi đã được duyệt) --}}
                                    @if ($daDangKyKhoaHoc || $trangThaiDuyet === 1)
                                        <div class="course-progress-wrap">
                                            <div class="d-flex justify-content-between align-items-center mb-1 text-xs">
                                                <span class="text-secondary fw-semibold">
                                                    <i class="fa-solid fa-chart-line text-secondary me-1"></i> Tiến độ hoàn thành:
                                                </span>
                                                <span class="fw-bold {{ $phanTram >= 100 ? 'text-success' : 'text-primary' }}">
                                                    {{ round($phanTram, 1) }}% {{ $phanTram >= 100 ? ' Hoàn thành' : '' }}
                                                </span>
                                            </div>
                                            <div class="progress" style="height: 6px; border-radius: 10px; background-color: var(--line);">
                                                <div class="progress-bar {{ $phanTram >= 100 ? 'bg-success' : 'bg-primary' }}" role="progressbar" style="width: {{ min(100, max(0, $phanTram)) }}%;" aria-valuenow="{{ $phanTram }}" aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>
                                        </div>
                                    @endif

                                    <div class="course-meta-row">
                                        @if ($khoaHoc->giangVien)
                                            <span class="course-meta-item instructor">
                                                <i class="fas fa-chalkboard-user"></i>
                                                {{ $khoaHoc->giangVien->ho_va_ten }}
                                            </span>
                                        @endif

                                        @if ($khoaHoc->thoi_luong_phut)
                                            <span class="course-meta-item">
                                                <i class="fas fa-clock"></i>
                                                {{ floor($khoaHoc->thoi_luong_phut / 60) > 0 ? floor($khoaHoc->thoi_luong_phut / 60) . ' giờ ' : '' }}{{ $khoaHoc->thoi_luong_phut % 60 > 0 ? ($khoaHoc->thoi_luong_phut % 60) . ' phút' : '' }}
                                            </span>
                                        @endif

                                        @if ($khoaHoc->danhSachChuongMuc)
                                            <span class="course-meta-item">
                                                <i class="fas fa-layer-group"></i>
                                                {{ $khoaHoc->danhSachChuongMuc->count() }} chương
                                            </span>
                                        @endif

                                        {{-- Nút hành động --}}
                                        <div class="ms-auto d-flex align-items-center gap-2 flex-wrap">
                                            @if ($daDangKyKhoaHoc || $trangThaiDuyet === 1)
                                                @if ($baiHocDauTien)
                                                    <a href="{{ route('student.lesson.show', $baiHocDauTien->id_chi_tiet_bai_hoc ?? $baiHocDauTien->id_bai_hoc) }}" class="btn btn-sm btn-primary px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5">
                                                        <i class="fas fa-play text-xs"></i> Vào học ngay
                                                    </a>
                                                @else
                                                    <span class="badge bg-light text-muted border px-3 py-2 text-xs">
                                                        Chưa có bài học
                                                    </span>
                                                @endif
                                            @elseif ($trangThaiDuyet === 0)
                                                <button type="button" class="btn btn-sm btn-secondary disabled px-3.5 py-1.5 text-xs fw-semibold opacity-75" disabled title="Yêu cầu đang chờ giảng viên xét duyệt">
                                                    <i class="fa-solid fa-hourglass-half me-1"></i> Đang chờ duyệt
                                                </button>
                                            @elseif ($trangThaiDuyet === 2)
                                                <form action="{{ route('hoc_vien.dang_ky_khoa_hoc', $khoaHoc->id_khoa_hoc) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-danger px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 text-xs">
                                                        <i class="fa-solid fa-rotate-right text-xs"></i> Gửi lại yêu cầu
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Curriculum accordion --}}
                            @if ($khoaHoc->danhSachChuongMuc && $khoaHoc->danhSachChuongMuc->count())
                                <div class="curriculum-wrapper">
                                    <div
                                        class="curriculum-toggle-bar"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#curriculum-my-{{ $khoaHoc->id_khoa_hoc }}"
                                        aria-expanded="{{ $indexKhoaHoc === 0 ? 'true' : 'false' }}"
                                        aria-controls="curriculum-my-{{ $khoaHoc->id_khoa_hoc }}"
                                        role="button"
                                    >
                                        <h4>
                                            <i class="fas fa-list-check"></i>
                                            Nội dung khóa học
                                            <span style="font-weight:500; color: var(--text-muted); font-size:.78rem;">
                                                — {{ $khoaHoc->danhSachChuongMuc->count() }} chương
                                                @php
                                                    $totalLessons = $khoaHoc->danhSachChuongMuc->sum(function($ch) {
                                                        $lessons = $ch->danhSachBaiHoc ?? $ch->chiTietBaiHoc;
                                                        return $lessons ? $lessons->count() : 0;
                                                    });
                                                @endphp
                                                • {{ $totalLessons }} bài học
                                            </span>
                                        </h4>
                                        <i class="fas fa-chevron-down toggle-chevron"></i>
                                    </div>

                                    <div
                                        class="collapse {{ $indexKhoaHoc === 0 ? 'show' : '' }}"
                                        id="curriculum-my-{{ $khoaHoc->id_khoa_hoc }}"
                                    >
                                        <div class="accordion accordion-flush" id="chapters-my-{{ $khoaHoc->id_khoa_hoc }}">
                                            @foreach ($khoaHoc->danhSachChuongMuc as $indexChuong => $chuongMuc)
                                                @php
                                                    $danhSachBaiHocHienThi = ($chuongMuc->danhSachBaiHoc ?? $chuongMuc->chiTietBaiHoc ?? collect())->values();
                                                @endphp
                                                <div class="chapter-item">
                                                    <button
                                                        class="chapter-btn {{ $indexKhoaHoc === 0 && $indexChuong === 0 ? '' : 'collapsed' }}"
                                                        type="button"
                                                        data-bs-toggle="collapse"
                                                        data-bs-target="#chapter-my-{{ $khoaHoc->id_khoa_hoc }}-{{ $indexChuong }}"
                                                        aria-expanded="{{ $indexKhoaHoc === 0 && $indexChuong === 0 ? 'true' : 'false' }}"
                                                    >
                                                        <div class="chapter-left">
                                                            <span class="chapter-number">{{ $indexChuong + 1 }}</span>
                                                            <span class="chapter-name">{{ $chuongMuc->tieu_de_chuong_muc ?? $chuongMuc->ten_chuong_muc }}</span>
                                                        </div>
                                                        <div class="chapter-right">
                                                            <span class="chapter-lesson-count">
                                                                {{ $danhSachBaiHocHienThi->count() }} bài học
                                                            </span>
                                                            <i class="fas fa-chevron-down chapter-chevron"></i>
                                                        </div>
                                                    </button>

                                                    <div
                                                        class="collapse {{ $indexKhoaHoc === 0 && $indexChuong === 0 ? 'show' : '' }}"
                                                        id="chapter-my-{{ $khoaHoc->id_khoa_hoc }}-{{ $indexChuong }}"
                                                        data-bs-parent="#chapters-my-{{ $khoaHoc->id_khoa_hoc }}"
                                                    >
                                                        @if ($danhSachBaiHocHienThi->isNotEmpty())
                                                            <ul class="lesson-list">
                                                                @foreach ($danhSachBaiHocHienThi as $baiHoc)
                                                                    @php
                                                                        $officialQuiz = $baiHoc->deThiChinhThuc ?? ($baiHoc->danhSachDeThi ? $baiHoc->danhSachDeThi->first(fn($d) => ($d->loai_de_thi === 'chinh_thuc' || is_null($d->loai_de_thi))) : null);
                                                                        $aiQuizzes = $baiHoc->danhSachDeThi ? $baiHoc->danhSachDeThi->filter(fn($d) => $d->loai_de_thi === 'on_tap_ca_nhan' && $d->id_nguoi_tao === Auth::id()) : collect();
                                                                    @endphp
                                                                    <li class="lesson-item {{ !$daDangKyKhoaHoc ? 'opacity-75 bg-light-subtle' : '' }}">
                                                                        <div class="lesson-left">
                                                                            @if ($daDangKyKhoaHoc)
                                                                                <span class="lesson-icon" title="Bấm vào để học bài">
                                                                                    <i class="fas fa-play"></i>
                                                                                </span>
                                                                            @else
                                                                                <span class="lesson-icon" style="background: var(--paper-2); color: var(--ink-muted);" title="Bài học bị khóa">
                                                                                    <i class="fa-solid fa-lock text-secondary"></i>
                                                                                </span>
                                                                            @endif

                                                                            <div class="lesson-info-wrap">
                                                                                @if ($daDangKyKhoaHoc)
                                                                                    <a href="{{ route('student.lesson.show', $baiHoc->id_chi_tiet_bai_hoc ?? $baiHoc->id_bai_hoc) }}" class="lesson-title-link" title="{{ $baiHoc->tieu_de_bai_hoc }}">
                                                                                        <span class="lesson-title">{{ $baiHoc->tieu_de_bai_hoc }}</span>
                                                                                        <i class="fa-solid fa-arrow-up-right-from-square lesson-link-icon"></i>
                                                                                    </a>
                                                                                @else
                                                                                    <span class="lesson-title text-muted" style="cursor: not-allowed;" title="{{ $baiHoc->tieu_de_bai_hoc }}">
                                                                                        {{ $baiHoc->tieu_de_bai_hoc }}
                                                                                    </span>
                                                                                @endif

                                                                                <div class="lesson-badges-row">
                                                                                    @php
                                                                                        $sec = (int) ($baiHoc->thoi_luong_video_giay ?? $baiHoc->thoi_luong_video ?? $baiHoc->thoi_luong ?? 0);
                                                                                        $p = floor($sec / 60);
                                                                                        $s = $sec % 60;
                                                                                    @endphp
                                                                                    <span class="badge-lesson-meta badge-duration">
                                                                                        <i class="fa-regular fa-clock"></i>
                                                                                        @if ($sec > 0)
                                                                                            {{ $p > 0 ? $p . ' phút ' : '' }}{{ $s > 0 ? $s . ' giây' : ($p == 0 ? '0s' : '') }}
                                                                                        @else
                                                                                            {{ $baiHoc->thoi_luong_hien_thi ?? 'Chưa đặt' }}
                                                                                        @endif
                                                                                    </span>

                                                                                    @if ($officialQuiz)
                                                                                        <span class="badge-lesson-status completed" title="Đề thi chính thức của giảng viên">
                                                                                            <i class="fa-solid fa-circle-check"></i> Đề chính thức
                                                                                        </span>
                                                                                    @else
                                                                                        <span class="badge-lesson-status pending">
                                                                                            <i class="fa-regular fa-circle-dot"></i> Chưa có đề thi
                                                                                        </span>
                                                                                    @endif

                                                                                    @if ($aiQuizzes->isNotEmpty())
                                                                                        <span class="badge-lesson-status" style="background: var(--accent-weak); color: var(--accent); border-color: var(--accent-weak);" title="Bạn đã tạo {{ $aiQuizzes->count() }} đề ôn tập AI">
                                                                                            <i class="fa-solid fa-robot"></i> {{ $aiQuizzes->count() }} đề AI tự ôn
                                                                                        </span>
                                                                                    @endif
                                                                                </div>
                                                                            </div>
                                                                        </div>

                                                                        <div class="lesson-right">
                                                                            @if ($daDangKyKhoaHoc)
                                                                                {{-- Đề thi chính thức --}}
                                                                                @if ($officialQuiz)
                                                                                    <a
                                                                                        href="{{ route('quiz.take', $officialQuiz->id_de_thi) }}"
                                                                                        class="btn-quiz-primary"
                                                                                        title="Bài kiểm tra chính thức: {{ $officialQuiz->tieu_de_de_thi }}"
                                                                                    >
                                                                                        <i class="fa-solid fa-file-pen"></i>
                                                                                        Bài kiểm tra chính thức
                                                                                    </a>
                                                                                @else
                                                                                    <button
                                                                                        type="button"
                                                                                        class="btn-quiz-primary disabled"
                                                                                        disabled
                                                                                        title="Chưa có đề thi chính thức cho bài học này"
                                                                                    >
                                                                                        <i class="fa-solid fa-file-pen"></i>
                                                                                        Chưa có đề thi
                                                                                    </button>
                                                                                @endif

                                                                                {{-- Dropdown đề ôn tập AI --}}
                                                                                @if ($aiQuizzes->isNotEmpty())
                                                                                    <div class="dropdown d-inline-block">
                                                                                        <button class="btn btn-sm btn-outline-warning dropdown-toggle px-3 py-1 text-xs fw-semibold" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                                                            <i class="fa-solid fa-robot me-1"></i> Đề ôn tập AI ({{ $aiQuizzes->count() }})
                                                                                        </button>
                                                                                        <ul class="dropdown-menu dropdown-menu-end border-0 rounded-3">
                                                                                            <li class="dropdown-header text-xs text-uppercase fw-bold text-muted">Đề ôn tập do bạn tạo</li>
                                                                                            @foreach ($aiQuizzes as $dot)
                                                                                                <li>
                                                                                                    <a class="dropdown-item py-2 px-3 small d-flex align-items-center justify-content-between gap-3" href="{{ route('quiz.take', $dot->id_de_thi) }}">
                                                                                                        <span><i class="fa-solid fa-file-lines me-2 text-secondary"></i>{{ Str::limit($dot->tieu_de_de_thi, 28) }}</span>
                                                                                                        <span class="badge bg-light text-dark border">{{ $dot->thoi_luong_lam_bai_phut }}p</span>
                                                                                                    </a>
                                                                                                </li>
                                                                                            @endforeach
                                                                                        </ul>
                                                                                    </div>
                                                                                @endif

                                                                                {{-- Nút AI Tạo Đề Thi --}}
                                                                                <button
                                                                                    type="button"
                                                                                    class="btn-quiz-ai"
                                                                                    data-bs-toggle="modal"
                                                                                    data-bs-target="#modalHocVienTaoDeAi_{{ $baiHoc->id_chi_tiet_bai_hoc ?? $baiHoc->id_bai_hoc }}"
                                                                                    title="Tùy chọn tạo đề thi AI bằng Gemini"
                                                                                >
                                                                                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                                                                                    AI Tạo Đề Thi
                                                                                </button>
                                                                            @else
                                                                                <button
                                                                                    type="button"
                                                                                    class="btn-quiz-primary disabled"
                                                                                    disabled
                                                                                    style="opacity: 0.5; cursor: not-allowed;"
                                                                                >
                                                                                    <i class="fa-solid fa-lock text-xs"></i>
                                                                                    Làm bài thi
                                                                                </button>
                                                                                <button
                                                                                    type="button"
                                                                                    class="btn-quiz-ai disabled"
                                                                                    disabled
                                                                                    style="opacity: 0.5; cursor: not-allowed;"
                                                                                >
                                                                                    <i class="fa-solid fa-lock text-xs"></i>
                                                                                    AI Tạo Đề Thi
                                                                                </button>
                                                                            @endif
                                                                        </div>
                                                                    </li>
                                                                @endforeach
                                                            </ul>
                                                        @else
                                                            <div style="padding: 1rem 1.5rem 1rem 3.5rem;">
                                                                <p style="font-size:.82rem; color:var(--text-muted); margin:0;">
                                                                    <i class="fas fa-info-circle" style="margin-right:.3rem;"></i>
                                                                    Chưa có bài học nào trong chương này.
                                                                </p>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <i class="fas fa-book-open-reader"></i>
                            </div>
                            <h3>Bạn chưa tham gia khóa học nào</h3>
                            <p>
                                Khám phá hàng trăm khóa học chất lượng cao với sự hỗ trợ của AI —
                                bắt đầu hành trình học tập ngay hôm nay!
                            </p>
                            <button type="button" class="btn-explore" onclick="document.getElementById('pills-explore-tab').click()">
                                <i class="fas fa-compass"></i>
                                Khám phá khóa học ngay
                            </button>
                        </div>
                    @endforelse
                </div>

                {{-- ════════════════════════════════════════════════════
                     TAB 2: KHÁM PHÁ KHÓA HỌC MỚI
                ════════════════════════════════════════════════════ --}}
                <div class="tab-pane fade {{ $isExploreTab ? 'show active' : '' }}" id="pills-explore" role="tabpanel" aria-labelledby="pills-explore-tab">

                    {{-- Form Tìm kiếm & Lọc --}}
                    <div class="card border-0 rounded-4 mb-4 bg-white">
                        <div class="card-body p-3 p-md-4">
                            <form action="{{ route('student.dashboard') }}" method="GET" class="row g-2 align-items-center">
                                <input type="hidden" name="tab" value="kham_pha">
                                <div class="col-md-5">
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                                        <input type="text" name="tu_khoa" class="form-control bg-light border-start-0" placeholder="Tìm kiếm tên khóa học, mô tả..." value="{{ $tuKhoa ?? '' }}">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <select name="danh_muc" class="form-select bg-light">
                                        <option value="">-- Tất cả danh mục --</option>
                                        @if (isset($danhSachDanhMuc))
                                            @foreach ($danhSachDanhMuc as $dm)
                                                <option value="{{ $dm->id_danh_muc }}" {{ (isset($danhMucId) && $danhMucId == $dm->id_danh_muc) ? 'selected' : '' }}>
                                                    {{ $dm->ten_danh_muc }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                                <div class="col-md-3 d-flex gap-2">
                                    <button type="submit" class="btn btn-primary rounded-3 px-3 py-2 flex-grow-1 fw-semibold text-sm">
                                        <i class="fa-solid fa-filter me-1"></i> Tìm & Lọc
                                    </button>
                                    @if (!empty($tuKhoa) || !empty($danhMucId))
                                        <a href="{{ route('student.dashboard', ['tab' => 'kham_pha']) }}" class="btn btn-outline-secondary rounded-3 px-3 py-2 text-sm" title="Đặt lại bộ lọc">
                                            <i class="fa-solid fa-rotate-left"></i>
                                        </a>
                                    @endif
                                </div>
                            </form>
                        </div>
                    </div>

                    @forelse ($khoaHocKhamPha as $indexKhoaHoc => $khoaHoc)
                        <div class="course-block">
                            <div class="course-header">
                                <div class="course-thumb">
                                    @if($khoaHoc->hinh_anh && file_exists(public_path($khoaHoc->hinh_anh)))
                                        <img src="{{ asset($khoaHoc->hinh_anh) }}" alt="{{ $khoaHoc->ten_khoa_hoc ?? $khoaHoc->tieu_de_khoa_hoc }}" class="w-100 h-100 rounded-3" style="object-fit: cover;" loading="lazy">
                                    @elseif ($khoaHoc->hinh_anh_dai_dien && file_exists(public_path('storage/' . $khoaHoc->hinh_anh_dai_dien)))
                                        <img src="{{ asset('storage/' . $khoaHoc->hinh_anh_dai_dien) }}" alt="{{ $khoaHoc->ten_khoa_hoc ?? $khoaHoc->tieu_de_khoa_hoc }}" class="w-100 h-100 rounded-3" style="object-fit: cover;" loading="lazy">
                                    @else
                                        <div class="d-flex align-items-center justify-content-center h-100 text-primary">
                                            <i class="bi bi-book fs-1"></i>
                                        </div>
                                    @endif
                                </div>

                                <div class="course-info">
                                    <div class="course-info-top">
                                        @php
                                            $levelClass = match($khoaHoc->muc_do ?? 'beginner') {
                                                'intermediate' => 'intermediate',
                                                'advanced'     => 'advanced',
                                                default        => 'beginner',
                                            };
                                            $levelLabel = match($khoaHoc->muc_do ?? 'beginner') {
                                                'intermediate' => 'Trung cấp',
                                                'advanced'     => 'Nâng cao',
                                                default        => 'Cơ bản',
                                            };
                                        @endphp
                                        <span class="pill pill-level {{ $levelClass }}">{{ $levelLabel }}</span>

                                        @if ($khoaHoc->danhMuc)
                                            <span class="pill pill-category">{{ $khoaHoc->danhMuc->ten_danh_muc }}</span>
                                        @endif

                                        <span class="pill" style="background: var(--accent-weak); color: var(--accent); font-weight: 600;">
                                            <i class="fa-solid fa-book-open me-1"></i> Đang mở đăng ký
                                        </span>
                                    </div>

                                    <h3>
                                        <span class="text-dark">{{ $khoaHoc->tieu_de_khoa_hoc ?? $khoaHoc->ten_khoa_hoc }}</span>
                                    </h3>

                                    @if ($khoaHoc->mo_ta_ngan_gon ?? $khoaHoc->mo_ta_khoa_hoc)
                                        <p class="course-desc">{{ $khoaHoc->mo_ta_ngan_gon ?? $khoaHoc->mo_ta_khoa_hoc }}</p>
                                    @endif

                                    <div class="course-meta-row">
                                        @if ($khoaHoc->giangVien)
                                            <span class="course-meta-item instructor">
                                                <i class="fas fa-chalkboard-user"></i>
                                                {{ $khoaHoc->giangVien->ho_va_ten }}
                                            </span>
                                        @endif

                                        @if ($khoaHoc->thoi_luong_phut)
                                            <span class="course-meta-item">
                                                <i class="fas fa-clock"></i>
                                                {{ floor($khoaHoc->thoi_luong_phut / 60) > 0 ? floor($khoaHoc->thoi_luong_phut / 60) . ' giờ ' : '' }}{{ $khoaHoc->thoi_luong_phut % 60 > 0 ? ($khoaHoc->thoi_luong_phut % 60) . ' phút' : '' }}
                                            </span>
                                        @endif

                                        @if ($khoaHoc->danhSachChuongMuc)
                                            <span class="course-meta-item">
                                                <i class="fas fa-layer-group"></i>
                                                {{ $khoaHoc->danhSachChuongMuc->count() }} chương
                                            </span>
                                        @endif

                                        <div class="ms-auto d-flex align-items-center gap-2">
                                            <form action="{{ route('hoc_vien.dang_ky_khoa_hoc', $khoaHoc->id_khoa_hoc) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-primary px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 text-xs">
                                                    <i class="fa-solid fa-file-pen text-xs"></i> Gửi yêu cầu đăng ký
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <i class="fas fa-magnifying-glass"></i>
                            </div>
                            <h3>Không tìm thấy khóa học mới phù hợp</h3>
                            <p>
                                Hiện chưa có khóa học mới nào phù hợp với bộ lọc của bạn hoặc bạn đã đăng ký tất cả khóa học có sẵn.
                            </p>
                            @if (!empty($tuKhoa) || !empty($danhMucId))
                                <a href="{{ route('student.dashboard', ['tab' => 'kham_pha']) }}" class="btn-explore">
                                    <i class="fa-solid fa-rotate-left"></i>
                                    Xóa bộ lọc tìm kiếm
                                </a>
                            @endif
                        </div>
                    @endforelse
                </div>

            </div>

            {{-- ════════════════════════════════════════════════════════
                 MODALS: AI TẠO ĐỀ THI CHO HỌC VIÊN
            ════════════════════════════════════════════════════════ --}}
            @if (isset($danhSachKhoaHoc))
                @foreach ($danhSachKhoaHoc as $kh)
                    @if ($kh->danhSachChuongMuc)
                        @foreach ($kh->danhSachChuongMuc as $ch)
                            @if ($ch->danhSachBaiHoc)
                                @foreach ($ch->danhSachBaiHoc as $baiHoc)
                                    @php
                                        $bhId = $baiHoc->id_chi_tiet_bai_hoc ?? $baiHoc->id_bai_hoc;
                                        $soLanDaTao = $soLanTaoDeTheoBaiHoc[$baiHoc->id_bai_hoc] ?? ($soLanTaoDeTheoBaiHoc[$baiHoc->id_chi_tiet_bai_hoc] ?? null);
                                        if ($soLanDaTao === null && Auth::check()) {
                                            $soLanDaTao = \App\Models\DeThiTracNghiem::where(function($q) use ($bhId) {
                                                $q->where('id_chi_tiet_bai_hoc', $bhId)->orWhere('id_bai_hoc', $bhId);
                                            })->where('id_nguoi_tao', Auth::id())->count();
                                        }
                                        $soLanDaTao = $soLanDaTao ?? 0;
                                        $isHocVien = (Auth::check() && (int)Auth::user()->id_phan_quyen === 3);
                                        $isHetLuot = ($isHocVien && $soLanDaTao >= 3);
                                    @endphp
                                    <div class="modal fade" id="modalHocVienTaoDeAi_{{ $bhId }}" tabindex="-1" aria-labelledby="modalLabel_{{ $bhId }}" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 rounded-4 overflow-hidden">
                                                <div class="modal-header border-0 pb-0 pt-4 px-4">
                                                    <div class="d-flex align-items-center gap-2.5">
                                                        <div class="modal-ai-icon-box">
                                                            <i class="fa-solid fa-wand-magic-sparkles"></i>
                                                        </div>
                                                        <div>
                                                            <h5 class="modal-title fw-bold text-dark mb-0 fs-6" id="modalLabel_{{ $bhId }}">
                                                                Khởi tạo Đề thi AI - Gemini 1.5
                                                            </h5>
                                                            <span class="text-xs text-muted">Cố vấn đề thi trắc nghiệm thông minh</span>
                                                        </div>
                                                    </div>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>

                                                <form action="{{ route('baihoc.ai-tao-cau-hoi', $baiHoc->id_bai_hoc) }}" method="POST" id="formTaoDeAi_{{ $bhId }}">
                                                    @csrf
                                                    <div class="modal-body px-4 py-3">
                                                        {{-- Tên bài học muốn tạo đề --}}
                                                        <div class="p-3 mb-3 rounded-3 bg-light border border-light-subtle">
                                                            <div class="text-xs text-muted fw-semibold text-uppercase mb-1 d-flex align-items-center gap-1.5">
                                                                <i class="fa-solid fa-book-open text-secondary"></i>
                                                                <span>Bài học áp dụng</span>
                                                            </div>
                                                            <div class="fw-bold text-dark fs-6">
                                                                {{ $baiHoc->tieu_de_bai_hoc }}
                                                            </div>
                                                        </div>

                                                        {{-- Thông tin lượt dùng --}}
                                                        @if ($isHocVien)
                                                            @if ($isHetLuot)
                                                                <div class="alert alert-danger d-flex align-items-center gap-2.5 py-2.5 px-3 mb-3 rounded-3 border-danger-subtle" role="alert">
                                                                    <i class="fa-solid fa-circle-exclamation fs-5 text-danger flex-shrink-0"></i>
                                                                    <div>
                                                                        <div class="fw-bold text-danger">Bạn đã hết lượt tạo đề thi AI!</div>
                                                                        <div class="text-xs text-danger-emphasis">
                                                                            Bạn đã sử dụng <strong>{{ $soLanDaTao }} / 3</strong> lượt tạo đề thi AI cho bài học này.
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @else
                                                                <div class="alert alert-info d-flex align-items-center justify-content-between py-2.5 px-3 mb-3 rounded-3 border-info-subtle" role="alert">
                                                                    <div class="d-flex align-items-center gap-2">
                                                                        <i class="fa-solid fa-circle-info fs-5 text-secondary flex-shrink-0"></i>
                                                                        <div>
                                                                            <div class="text-xs text-secondary mb-0.5">Giới hạn phát sinh đề thi:</div>
                                                                            <div class="text-xs text-dark">
                                                                                Bạn đã sử dụng <strong>{{ $soLanDaTao }} / 3</strong> lượt tạo đề thi AI cho bài học này.
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    <span class="badge bg-primary text-white px-2.5 py-1 text-xs fw-semibold">
                                                                        Còn {{ 3 - $soLanDaTao }} lượt
                                                                    </span>
                                                                </div>
                                                            @endif
                                                        @else
                                                            <div class="alert alert-success d-flex align-items-center gap-2 py-2 px-3 mb-3 rounded-3 border-success-subtle text-xs" role="alert">
                                                                <i class="fa-solid fa-infinity fs-6 text-secondary flex-shrink-0"></i>
                                                                <div>
                                                                    <span class="fw-semibold">Tài khoản Quản trị / Giảng viên:</span> Không giới hạn số lần phát sinh đề thi AI.
                                                                </div>
                                                            </div>
                                                        @endif

                                                        {{-- Dropdown chọn số lượng câu hỏi mong muốn --}}
                                                        <div class="mb-2">
                                                            <label class="form-label fw-semibold text-dark small mb-1.5 d-flex align-items-center gap-1.5">
                                                                <i class="fa-solid fa-list-ol text-secondary"></i>
                                                                <span>Chọn số lượng câu hỏi mong muốn</span>
                                                            </label>
                                                            <select name="so_luong_cau_hoi" class="form-select form-select-sm py-2 rounded-3" {{ $isHetLuot ? 'disabled' : '' }}>
                                                                <option value="3">3 câu hỏi (Kiểm tra nhanh)</option>
                                                                <option value="5" selected>5 câu hỏi (Đầy đủ tiêu chuẩn)</option>
                                                                <option value="10">10 câu hỏi (Nâng cao & Toàn diện)</option>
                                                            </select>
                                                            <div class="form-text text-muted text-xs mt-1.5 d-flex align-items-start gap-1">
                                                                <i class="fa-solid fa-shield-halved text-secondary mt-0.5"></i>
                                                                <span>Gemini tự động kiểm tra chống trùng lặp với các câu hỏi đã có của bài học.</span>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="modal-footer bg-light px-4 py-3 border-top-0 d-flex justify-content-between">
                                                        <button type="button" class="btn btn-sm btn-outline-secondary px-3.5 py-1.5 text-xs" data-bs-dismiss="modal">
                                                            Đóng
                                                        </button>

                                                        @if ($isHetLuot)
                                                            <button type="button" class="btn btn-sm btn-secondary px-4 py-1.5 text-xs fw-semibold" disabled>
                                                                <i class="fa-solid fa-ban me-1"></i> Đã hết lượt tạo đề thi AI
                                                            </button>
                                                        @else
                                                            <button
                                                                type="submit"
                                                                class="btn btn-sm btn-primary px-4 py-1.5 text-xs fw-semibold d-inline-flex align-items-center gap-1.5"
                                                                onclick="this.innerHTML='<i class=\'fa-solid fa-spinner fa-spin\'></i> AI đang khởi tạo đề thi...'; this.classList.add('disabled'); this.form.submit();"
                                                            >
                                                                <i class="fa-solid fa-wand-magic-sparkles"></i>
                                                                Bắt đầu tạo đề thi AI
                                                            </button>
                                                        @endif
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            @endif
                        @endforeach
                    @endif
                @endforeach
            @endif

        </div>
    </section>

</div>

@endsection
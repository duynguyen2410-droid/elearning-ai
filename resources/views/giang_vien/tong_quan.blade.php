@extends('layouts.khung')

@section('title', 'Bàn Làm Việc Giảng Viên - EduMind AI')
@section('container_class', 'container-fluid px-4')

@section('content')

@push('styles')
<link href="{{ asset('css/dashboard.css') }}?v={{ filemtime(public_path('css/dashboard.css')) }}" rel="stylesheet">
@endpush

<div class="dash-wrap">
    <div class="container-fluid px-4">
        <div class="dash-grid">

            @php
                $menuGiangVien = [
                    ['id' => 'tong-quan', 'label' => 'Tổng quan giảng dạy', 'icon' => 'fa-solid fa-chart-pie'],
                    ['id' => 'khoa-hoc', 'label' => 'Khóa học', 'icon' => 'fa-solid fa-book-open', 'count' => $tongKhoaHoc],
                    ['id' => 'de-thi', 'label' => 'Đề thi', 'icon' => 'fa-solid fa-wand-magic-sparkles', 'count' => $tongDeThi],
                    ['id' => 'ket-qua', 'label' => 'Kết quả thi', 'icon' => 'fa-solid fa-square-poll-vertical', 'count' => $tongLuotThi],
                    ['id' => 'duyet-hoc-vien', 'label' => 'Duyệt đăng ký', 'icon' => 'fa-solid fa-user-check', 'count' => $soLuongChoDuyet ?? 0, 'alert' => ($soLuongChoDuyet ?? 0) > 0],
                ];
            @endphp
            <x-dash.sidebar :items="$menuGiangVien" :active="$activeTab" role="Giảng viên" label="Bàn làm việc" menu-id="instructorMenuTab" />

            <div class="dash-main">
                <div class="tab-content" id="instructorMenuTabContent">


                    {{-- ══════════════════════════════════════════════════════
                         TAB 1: TỔNG QUAN GIẢNG DẠY
                    ══════════════════════════════════════════════════════ --}}
                    <div class="tab-pane fade {{ $activeTab === 'tong-quan' ? 'show active' : '' }}" 
                         id="pane-tab-tong-quan" 
                         role="tabpanel" 
                         aria-labelledby="btn-tab-tong-quan">

                        {{-- 1. Tiêu đề trang --}}
                        <x-dash.page-header
                            :title="'Xin chào, ' . (Auth::user()->ho_va_ten ?? 'Giảng viên')"
                            text="Soạn giáo trình, tạo đề trắc nghiệm bằng AI và theo dõi kết quả thi của học viên." />

                        @php
                            // Đề được tính là "có câu hỏi do AI sinh" khi ít nhất một câu có nguồn ai_tao (Giảng viên sinh) hoặc ai_sinh (Học viên sinh)
                            $soDeCoCauAi = $danhSachDeThi->filter(function ($de) {
                                return $de->danhSachCauHoi->contains(fn ($c) => in_array($c->nguon_goc_cau_hoi, ['ai_tao', 'ai_sinh'], true));
                            })->count();
                        @endphp

                        {{-- 2. Bộ 4 thẻ thống kê --}}
                        <div class="row g-3 mb-4">
                            <div class="col-sm-6 col-xl-3">
                                <x-dash.stat label="Khóa học của tôi" :value="number_format($tongKhoaHoc)" hint="Đang phụ trách" action="Quản lý" tab="khoa-hoc" />
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <x-dash.stat label="Bài học" :value="number_format($tongBaiHoc)" hint="Trong các khóa của tôi" action="Chi tiết" tab="khoa-hoc" />
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <x-dash.stat label="Đề thi" :value="number_format($tongDeThi)"
                                    :hint="'Trong đó ' . number_format($soDeCoCauAi) . ' đề có câu hỏi do AI sinh'" action="Soạn đề" tab="de-thi" />
                            </div>
                            <div class="col-sm-6 col-xl-3">
                                <x-dash.stat label="Lượt làm bài của học viên" :value="number_format($tongLuotThi)" hint="Trên các đề thi của tôi" action="Xem điểm" tab="ket-qua" />
                            </div>
                        </div>

                        {{-- 3. Bảng Kết quả thi gần nhất của học viên --}}
                        <div class="card-panel">
                            <div class="card-panel-header">
                                <h2 class="dash-panel-title">Học viên nộp bài thi gần đây</h2>
                                <button type="button" class="dash-link" onclick="switchToTab('ket-qua')">Xem tất cả kết quả <span aria-hidden="true">→</span></button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-4">Học viên</th>
                                            <th>Bài thi & Khóa học</th>
                                            <th>Điểm số</th>
                                            <th>Số câu đúng</th>
                                            <th>Xếp loại</th>
                                            <th class="text-end pe-4">Thời gian nộp</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($luotThiGanDay as $lt)
                                            <tr>
                                                <td class="ps-4">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="dash-avatar" style="width: 32px; height: 32px;">
                                                            {{ mb_substr($lt->hocVien->ho_va_ten ?? 'H', 0, 1) }}
                                                        </div>
                                                        <div>
                                                            <div class="fw-semibold text-dark text-xs">{{ $lt->hocVien->ho_va_ten ?? 'Học viên' }}</div>
                                                            <div class="text-muted text-xs">{{ $lt->hocVien->dia_chi_email ?? '' }}</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-dark text-xs text-break text-wrap">
                                                        {{ $lt->deThi->tieu_de_de_thi ?? 'Đề kiểm tra' }}
                                                    </div>
                                                    <div class="text-muted text-xs">
                                                        {{ $lt->deThi->baiHoc->chuongMuc->khoaHoc->tieu_de_khoa_hoc ?? '' }}
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="fs-6 fw-bold {{ $lt->tong_diem_dat_duoc >= 5 ? 'text-success' : 'text-danger' }}">
                                                        {{ $lt->tong_diem_dat_duoc }}/10
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge-quiz-stat">
                                                        <i class="fa-solid fa-list-check text-secondary"></i> {{ $lt->so_cau_tra_loi_dung }}/{{ $lt->tong_so_cau_hoi }} câu
                                                    </span>
                                                </td>
                                                <td>
                                                    @if ($lt->tong_diem_dat_duoc >= 8.5)
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 text-xs fw-semibold">Xuất sắc</span>
                                                    @elseif ($lt->tong_diem_dat_duoc >= 7.0)
                                                        <span class="badge bg-info-subtle text-info border border-info-subtle px-2.5 py-1 text-xs fw-semibold">Khá giỏi</span>
                                                    @elseif ($lt->tong_diem_dat_duoc >= 5.0)
                                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2.5 py-1 text-xs fw-semibold">Đạt môn</span>
                                                    @else
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1 text-xs fw-semibold">Chưa đạt</span>
                                                    @endif
                                                </td>
                                                <td class="text-end pe-4 text-xs text-muted">
                                                    {{ $lt->thoi_diem_nop_bai ? \Carbon\Carbon::parse($lt->thoi_diem_nop_bai)->format('H:i - d/m/Y') : 'Vừa xong' }}
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-4 text-muted small">
                                                    Chưa có lượt học viên nào nộp bài thi cho các khóa học của Thầy/Cô.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- 4. Yêu cầu ghi danh đang chờ duyệt (tối đa 5 dòng; dùng cùng route/form với tab Duyệt đăng ký) --}}
                        <div class="card-panel mt-4">
                            <div class="card-panel-header">
                                <h2 class="dash-panel-title">Yêu cầu ghi danh đang chờ duyệt</h2>
                                <button type="button" class="dash-link" onclick="switchToTab('duyet-hoc-vien')">Xem tất cả <span aria-hidden="true">→</span></button>
                            </div>
                            @if ($yeuCauChoDuyetGanDay->isEmpty())
                                <p class="dash-empty mb-0">Không có yêu cầu nào đang chờ duyệt.</p>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="ps-4">Học viên</th>
                                                <th>Khóa học</th>
                                                <th>Ngày gửi</th>
                                                <th class="text-end pe-4">Thao tác</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($yeuCauChoDuyetGanDay as $yc)
                                                <tr>
                                                    <td class="ps-4">{{ $yc->hocVien->ho_va_ten ?? 'Học viên' }}</td>
                                                    <td>{{ $yc->khoaHoc->tieu_de_khoa_hoc ?? 'Khóa học' }}</td>
                                                    <td class="text-muted">{{ $yc->ngay_ghi_danh ? \Carbon\Carbon::parse($yc->ngay_ghi_danh)->format('d/m/Y') : 'Chưa xác định' }}</td>
                                                    <td class="text-end pe-4">
                                                        <div class="d-inline-flex gap-2">
                                                            <form action="{{ route('giang_vien.duyet_hoc_vien', $yc->id_ghi_danh) }}" method="POST">
                                                                @csrf
                                                                <button type="submit" class="btn btn-sm btn-primary" title="Phê duyệt cho học viên vào học">Duyệt</button>
                                                            </form>
                                                            <form action="{{ route('giang_vien.tu_choi_hoc_vien', $yc->id_ghi_danh) }}" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn từ chối yêu cầu đăng ký của học viên này không?');">
                                                                @csrf
                                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Từ chối yêu cầu đăng ký">Từ chối</button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>

                    </div>


                    {{-- ══════════════════════════════════════════════════════
                         TAB 2: KHÓA HỌC & BÀI GIẢNG
                    ══════════════════════════════════════════════════════ --}}
                    <div class="tab-pane fade {{ $activeTab === 'khoa-hoc' ? 'show active' : '' }}" 
                         id="pane-tab-khoa-hoc" 
                         role="tabpanel" 
                         aria-labelledby="btn-tab-khoa-hoc">

                        {{-- Tiêu đề Tab & Nút thêm khóa học --}}
                        <x-dash.page-header tag="h2" title="Quản lý khóa học và giáo trình bài giảng" text="Biên soạn nội dung bài giảng, thêm chương mục và cập nhật video học tập cho học viên.">
<button type="button" class="btn btn-primary px-3.5 py-2 btn-sm fw-semibold d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalThemKhoaHoc">
                            <i class="fa-solid fa-plus"></i>
                            <span>Tạo khóa học mới</span>
                            </button>
                        </x-dash.page-header>

                        {{-- Danh sách Khóa học & Giáo trình dạng Accordion --}}
                        @forelse ($danhSachKhoaHoc as $kh)
                            <div class="card border-0 rounded-4 mb-4 overflow-hidden">
                                <div class="card-header bg-white p-3.5 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 border-bottom">
                                    <div class="d-flex align-items-start gap-3">
                                        @if($kh->hinh_anh && file_exists(public_path($kh->hinh_anh)))
                                            <img src="{{ asset($kh->hinh_anh) }}" alt="{{ $kh->tieu_de_khoa_hoc }}" class="rounded-3 flex-shrink-0 border" style="width: 52px; height: 52px; object-fit: cover;">
                                        @else
                                            <div class="rounded-3 p-3 bg-primary-subtle text-primary fs-4 flex-shrink-0 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                                                <i class="fa-solid fa-graduation-cap"></i>
                                            </div>
                                        @endif
                                        <div>
                                            <h5 class="fw-bold text-dark text-break text-wrap mb-1">
                                                {{ $kh->tieu_de_khoa_hoc }}
                                            </h5>
                                            <div class="d-flex align-items-center flex-wrap gap-2 text-xs">
                                                <span class="badge bg-light text-primary border">
                                                    {{ $kh->danhMuc->ten_danh_muc ?? 'Chung' }}
                                                </span>
                                                <span class="text-muted">
                                                    <i class="fa-regular fa-clock me-1"></i>{{ $kh->tong_thoi_luong_phut ?? 60 }} phút
                                                </span>
                                                <span class="text-muted">
                                                    <i class="fa-solid fa-folder me-1"></i>{{ $kh->danh_sach_chuong_muc_count ?? 0 }} chương
                                                </span>
                                                <span class="text-muted">
                                                    <i class="fa-regular fa-file-video me-1"></i>{{ $kh->danh_sach_bai_hoc_count ?? 0 }} bài giảng
                                                </span>
                                                <span class="badge {{ ($kh->trang_thai_xuat_ban === 'tam_an' || $kh->trang_thai_xuat_ban === 'ban_nhap') ? 'bg-secondary-subtle text-secondary border border-secondary-subtle' : 'bg-success-subtle text-success border border-success-subtle' }}">
                                                    {{ ($kh->trang_thai_xuat_ban === 'tam_an' || $kh->trang_thai_xuat_ban === 'ban_nhap') ? 'Tạm ẩn' : 'Đang mở lớp' }}
                                                </span>
                                                @if((int)($kh->trang_thai_mo_dang_ky ?? 1) === 1)
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                        <i class="fa-solid fa-door-open me-1"></i> Mở đăng ký
                                                    </span>
                                                @else
                                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                                        <i class="fa-solid fa-lock me-1"></i> Đóng đăng ký
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                        {{-- Nút Sửa khóa học --}}
                                        <button type="button" class="btn btn-sm btn-outline-secondary px-3 py-1.5 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalSuaKhoaHoc{{ $kh->id_khoa_hoc }}">
                                            <i class="fa-solid fa-pen-to-square me-1"></i> Sửa khóa học
                                        </button>
                                        {{-- Nút Thêm chương mục mới --}}
                                        <button type="button" class="btn btn-sm btn-outline-primary px-3 py-1.5 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalThemChuong{{ $kh->id_khoa_hoc }}">
                                            <i class="fa-solid fa-folder-plus me-1"></i> + Thêm chương
                                        </button>
                                    </div>
                                </div>

                                {{-- Danh sách các chương mục trong khóa --}}
                                <div class="card-body p-3.5 bg-light-subtle">
                                    @forelse ($kh->danhSachChuongMuc as $chIndex => $ch)
                                        <div class="card border rounded-3 mb-3 bg-white">
                                            <div class="card-header bg-white py-2.5 px-3 d-flex justify-content-between align-items-center border-bottom">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="badge bg-dark text-white text-xs px-2 py-0.5">
                                                        Chương {{ $chIndex + 1 }}
                                                    </span>
                                                    <span class="fw-bold text-dark text-sm text-break text-wrap">
                                                        {{ $ch->tieu_de_chuong_muc }}
                                                    </span>
                                                </div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="badge bg-light text-muted border text-xs">
                                                        {{ $ch->danhSachBaiHoc->count() }} bài
                                                    </span>
                                                    {{-- Nút thêm bài học vào chương này --}}
                                                    <button type="button" class="btn btn-sm btn-outline-success px-2.5 py-1 text-xs fw-semibold" data-bs-toggle="modal" data-bs-target="#modalThemBaiHoc{{ $ch->id_chuong_muc }}">
                                                        <i class="fa-solid fa-plus me-0.5"></i> Thêm bài học
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="table-responsive">
                                                <table class="table table-hover align-middle mb-0 text-xs">
                                                    <thead class="table-light text-muted fw-semibold">
                                                        <tr>
                                                            <th class="ps-3" style="width: 50px;">STT</th>
                                                            <th>Tiêu đề bài học</th>
                                                            <th>Thời lượng</th>
                                                            <th>Đề trắc nghiệm</th>
                                                            <th class="text-center" style="width: 140px;">Thao tác</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse ($ch->danhSachBaiHoc as $bIndex => $bh)
                                                            <tr>
                                                                <td class="ps-3 text-muted fw-semibold">{{ $bIndex + 1 }}</td>
                                                                <td>
                                                                    <div class="fw-bold text-break text-wrap mb-0.5">
                                                                        <a href="javascript:void(0)" class="text-dark text-decoration-none hover-primary d-inline-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#modalXemChiTietBaiHoc_{{ $bh->id_chi_tiet_bai_hoc }}" title="Xem chi tiết bài học">
                                                                            <span>{{ $bh->tieu_de_bai_hoc }}</span>
                                                                            <i class="fa-solid fa-arrow-up-right-from-square text-xs text-secondary opacity-75"></i>
                                                                        </a>
                                                                    </div>
                                                                    @if (!empty($bh->tom_tat_kien_thuc_cho_ai))
                                                                        <div class="text-muted text-xs text-truncate" style="max-width: 320px;" title="{{ $bh->tom_tat_kien_thuc_cho_ai }}">
                                                                            <i class="fa-solid fa-wand-magic-sparkles text-amber-500 me-1"></i> {{ $bh->tom_tat_kien_thuc_cho_ai }}
                                                                        </div>
                                                                    @endif
                                                                </td>
                                                                <td>
                                                                    <span class="badge-quiz-stat">
                                                                        <i class="fa-regular fa-clock text-muted"></i> {{ $bh->thoi_luong_hien_thi }}
                                                                    </span>
                                                                </td>
                                                                <td>
                                                                    @if ($bh->deThi)
                                                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-0.5 fw-semibold">
                                                                            <i class="fa-solid fa-circle-check me-1"></i> Có đề thi ({{ $bh->deThi->danhSachCauHoi->count() }} câu)
                                                                        </span>
                                                                    @else
                                                                        <div class="d-inline-flex align-items-center gap-1">
                                                                            {{-- Nút tự soạn đề --}}
                                                                            <button type="button" class="btn btn-sm btn-outline-secondary px-2 py-0.5 text-xs fw-semibold" onclick="moModalSoanThuCong({{ $bh->id_bai_hoc }}, '{{ addslashes($bh->tieu_de_bai_hoc) }}')" title="Tự soạn đề thi thủ công cho bài học này">
                                                                                <i class="fa-solid fa-pen me-0.5"></i> Soạn đề
                                                                            </button>
                                                                            {{-- Nút AI sinh đề thông minh --}}
                                                                            <button type="button" class="btn btn-sm btn-outline-warning px-2 py-0.5 text-xs fw-semibold" onclick="moModalSinhDeAi({{ $bh->id_bai_hoc }}, '{{ addslashes($bh->tieu_de_bai_hoc) }}')" title="AI sinh đề thông minh chống trùng">
                                                                                <i class="fa-solid fa-wand-magic-sparkles me-0.5"></i> AI sinh đề
                                                                            </button>
                                                                        </div>
                                                                    @endif
                                                                </td>
                                                                <td class="text-center">
                                                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                                                        {{-- Nút xem bài học / video qua Modal --}}
                                                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-2 px-2 py-1" data-bs-toggle="modal" data-bs-target="#modalXemChiTietBaiHoc_{{ $bh->id_chi_tiet_bai_hoc }}" title="Xem bài học / video">
                                                                            <i class="fa-solid fa-circle-play text-xs"></i>
                                                                        </button>

                                                                        {{-- Nút sửa bài học --}}
                                                                        <button type="button" class="btn btn-sm btn-outline-warning rounded-2 px-2 py-1 text-dark" data-bs-toggle="modal" data-bs-target="#modalSuaBaiHoc_{{ $bh->id_chi_tiet_bai_hoc }}" title="Chỉnh sửa bài học">
                                                                            <i class="fa-solid fa-pen-to-square text-xs"></i>
                                                                        </button>

                                                                        {{-- Nút xóa bài học --}}
                                                                        <form action="{{ route('giang_vien.bai_hoc.xoa', $bh->id_bai_hoc) }}" method="POST" onsubmit="return confirm('Bạn có chắc muốn xóa bài học \'{{ $bh->tieu_de_bai_hoc }}\'?');" class="m-0 d-inline-block">
                                                                            @csrf
                                                                            @method('DELETE')
                                                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-2 px-2 py-1" title="Xóa bài học">
                                                                                <i class="fa-solid fa-trash-can text-xs"></i>
                                                                            </button>
                                                                        </form>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="5" class="text-center py-3 text-muted">
                                                                    Chương này chưa có bài học nào. Hãy bấm "+ Thêm bài học" ở trên.
                                                                </td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="text-center py-4 text-muted small bg-white rounded-3 border">
                                            Khóa học này chưa có chương mục nào. Hãy bấm nút <strong>"+ Thêm chương"</strong> ở trên để bắt đầu xây dựng giáo trình.
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        @empty
                            <div class="card border-0 rounded-4 p-5 text-center bg-white">
                                <i class="fa-solid fa-book-open text-secondary d-block mb-3" aria-hidden="true"></i>
                                <h5 class="fw-bold text-dark">Thầy/Cô chưa có khóa học nào</h5>
                                <p class="text-muted small mx-auto mb-3" style="max-width: 450px;">
                                    Bắt đầu tạo khóa học trực tuyến đầu tiên để chia sẻ kiến thức đến hàng nghìn học viên trên hệ thống EduMind AI.
                                </p>
                                <div>
                                    <button type="button" class="btn btn-primary px-4 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalThemKhoaHoc">
                                        <i class="fa-solid fa-plus me-1"></i> Tạo khóa học mới ngay
                                    </button>
                                </div>
                            </div>
                        @endforelse

                    </div>


                    {{-- ══════════════════════════════════════════════════════
                         TAB 3: SOẠN & DUYỆT ĐỀ THI AI
                    ══════════════════════════════════════════════════════ --}}
                    <div class="tab-pane fade {{ $activeTab === 'de-thi' ? 'show active' : '' }}" 
                         id="pane-tab-de-thi" 
                         role="tabpanel" 
                         aria-labelledby="btn-tab-de-thi">

                        {{-- Tiêu đề tab và hai nút hành động --}}
                        <x-dash.page-header tag="h2" title="Soạn và duyệt đề thi trắc nghiệm AI" text="Tự soạn câu hỏi thủ công hoặc dùng Gemini AI sinh đề, có chống trùng lặp với các câu đã có.">
                                {{-- NÚT 1: Tự soạn đề thi thủ công --}}
                                <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalTaoDeThuCong">
                                    <i class="fa-solid fa-pen-nib text-secondary"></i>
                                    <span> Tự soạn đề thủ công</span>
                                </button>
                                {{-- NÚT 2: AI tạo đề thi thông minh --}}
                                <button type="button" class="btn btn-primary px-3.5 py-2 btn-sm fw-semibold d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalSinhDeAiThongMinh">
                                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                                    <span> AI tạo đề</span>
                                </button>
                        </x-dash.page-header>

                        {{-- 1. Mục Gợi ý: Bài học chưa có đề thi --}}
                        @if ($baiHocChuaCoDe->isNotEmpty())
                            <div class="card border-0 rounded-4 mb-4 border-start border-4 border-warning">
                                <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center border-bottom">
                                    <div>
                                        <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                                            <i class="fa-solid fa-bolt text-secondary"></i> Bài học cần tạo đề thi trắc nghiệm
                                        </h6>
                                        <span class="text-muted text-xs">Các bài học này chưa có đề trắc nghiệm. Thầy/Cô có thể tự soạn thủ công hoặc để Gemini AI tự động sinh đề.</span>
                                    </div>
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle text-xs px-2.5 py-1">
                                        {{ $baiHocChuaCoDe->count() }} bài chưa có đề
                                    </span>
                                </div>
                                <div class="card-body p-3">
                                    <div class="row g-2">
                                        @foreach ($baiHocChuaCoDe as $bhChua)
                                            <div class="col-md-6">
                                                <div class="p-3 rounded-3 border bg-light d-flex align-items-center justify-content-between gap-2">
                                                    <div class="overflow-hidden">
                                                        <div class="fw-bold text-dark text-xs text-break text-wrap mb-0.5">
                                                            {{ $bhChua->tieu_de_bai_hoc }}
                                                        </div>
                                                        <div class="text-muted text-xs text-truncate">
                                                            {{ $bhChua->chuongMuc->khoaHoc->tieu_de_khoa_hoc ?? '' }}
                                                        </div>
                                                    </div>
                                                    <div class="d-flex align-items-center gap-1.5 flex-shrink-0">
                                                        {{-- Cách 1: Tự soạn thủ công --}}
                                                        <button type="button" class="btn btn-sm btn-outline-secondary px-2.5 py-1 text-xs fw-semibold" onclick="moModalSoanThuCong({{ $bhChua->id_bai_hoc }}, '{{ addslashes($bhChua->tieu_de_bai_hoc) }}')" title="Tự soạn đề cho bài này">
                                                            <i class="fa-solid fa-pen me-1"></i> Tự soạn
                                                        </button>
                                                        {{-- Cách 2: AI sinh đề thông minh --}}
                                                        <button type="button" class="btn btn-sm btn-primary px-2.5 py-1 text-xs fw-semibold" onclick="moModalSinhDeAi({{ $bhChua->id_bai_hoc }}, '{{ addslashes($bhChua->tieu_de_bai_hoc) }}')" title="AI sinh đề thông minh chống trùng">
                                                            <i class="fa-solid fa-wand-magic-sparkles me-1"></i> AI sinh đề
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- 2. Bảng Danh sách Đề thi trắc nghiệm đã tạo --}}
                        <div class="card border-0 rounded-4 overflow-hidden mb-4">
                            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                                        <i class="fa-solid fa-list-ol text-secondary"></i> Đề thi của các khóa học thuộc quyền quản lý
                                    </h6>
                                    <span class="text-muted text-xs">Thầy/Cô có quyền chỉnh sửa chi tiết từng câu hỏi, điều chỉnh phương án A/B/C/D hoặc đổi đáp án đúng.</span>
                                </div>
                                <span class="badge bg-light text-muted border px-2.5 py-1 text-xs">{{ $danhSachDeThi->count() }} đề</span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-4" style="width: 70px;">ID</th>
                                            <th>Đề thi trắc nghiệm</th>
                                            <th>Bài học liên kết</th>
                                            <th>Thời lượng</th>
                                            <th>Số câu</th>
                                            <th>Lượt thi</th>
                                            <th class="text-center" style="width: 170px;">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($danhSachDeThi as $dt)
                                            <tr>
                                                <td class="ps-4 fw-semibold text-muted text-xs">#{{ $dt->id_de_thi }}</td>
                                                <td>
                                                    <div class="fw-bold text-dark text-break text-wrap mb-0.5">
                                                        {{ $dt->tieu_de_de_thi }}
                                                    </div>
                                                    <div class="text-muted text-xs">
                                                        Điểm đạt: <strong class="text-dark">{{ $dt->diem_so_qua_mon ?? 5 }}/{{ $dt->diem_so_toi_da ?? 10 }}</strong>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-dark text-xs text-break text-wrap">
                                                        {{ $dt->baiHoc->tieu_de_bai_hoc ?? 'Bài học' }}
                                                    </div>
                                                    <div class="text-muted text-xs">
                                                        {{ $dt->baiHoc->chuongMuc->khoaHoc->tieu_de_khoa_hoc ?? '' }}
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge-quiz-stat">
                                                        <i class="fa-regular fa-clock text-muted"></i> {{ $dt->thoi_gian_lam_bai ?? $dt->thoi_luong_lam_bai_phut ?? 15 }} phút
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge-quiz-stat">
                                                        <i class="fa-solid fa-list-check text-secondary"></i> {{ $dt->danh_sach_cau_hoi_count ?? $dt->danhSachCauHoi->count() }} câu
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge-quiz-stat">
                                                        <i class="fa-solid fa-user-check text-secondary"></i> {{ $dt->danh_sach_luot_lam_bai_count ?? $dt->danhSachLuotLamBai->count() }} lượt
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                                        {{-- Nút Chỉnh sửa đề thi (Modal) --}}
                                                        <button type="button" class="btn btn-sm btn-outline-warning rounded-2 px-2 py-1 text-dark" data-bs-toggle="modal" data-bs-target="#modalSuaDeThi{{ $dt->id_de_thi }}" title="Chỉnh sửa đề thi">
                                                            <i class="fa-solid fa-pen-to-square text-xs"></i>
                                                        </button>

                                                        {{-- Nút Thi thử --}}
                                                        <a href="{{ route('hoc_vien.lam_bai_thi', $dt->id_de_thi_trac_nghiem) }}" target="_blank" class="btn btn-sm btn-outline-success rounded-2 px-2 py-1" title="Thi thử đề này">
                                                            <i class="fa-solid fa-play text-xs"></i>
                                                        </a>

                                                        {{-- Nút Xóa đề thi --}}
                                                        <form action="{{ route('giang_vien.de_thi.xoa', $dt->id_de_thi) }}" method="POST" onsubmit="return confirm('CẢNH BÁO: Xóa đề thi này sẽ xóa toàn bộ câu hỏi và kết quả thi của học viên. Bạn có chắc chắn?');" class="m-0 d-inline-block">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-2 px-2 py-1" title="Xóa đề thi">
                                                                <i class="fa-solid fa-trash-can text-xs"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7" class="text-center py-4 text-muted small">
                                                    Chưa có đề thi nào. Hãy bấm "AI tạo đề" hoặc "Tự soạn đề thủ công" ở đầu trang.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>


                    {{-- ══════════════════════════════════════════════════════
                         TAB 4: KẾT QUẢ THI CỦA HỌC VIÊN
                    ══════════════════════════════════════════════════════ --}}
                    <div class="tab-pane fade {{ $activeTab === 'ket-qua' ? 'show active' : '' }}" 
                         id="pane-tab-ket-qua" 
                         role="tabpanel" 
                         aria-labelledby="btn-tab-ket-qua">

                        {{-- Tiêu đề Tab --}}
                        <x-dash.page-header tag="h2" title="Thống kê điểm số và kết quả học viên" text="Theo dõi tiến độ, phổ điểm và đánh giá mức độ tiếp thu bài học của học viên qua các đề kiểm tra.">
<span class="dash-num">Tổng số: {{ $danhSachLuotThi->count() }} lượt nộp bài</span>
                        </x-dash.page-header>

                        {{-- Bảng chi tiết toàn bộ lượt làm bài thi --}}
                        <div class="card border-0 rounded-4 overflow-hidden mb-4">
                            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                                <h6 class="fw-bold text-dark mb-0">Danh sách học viên đã thi</h6>
                                <span class="badge bg-light text-muted border text-xs">{{ $danhSachLuotThi->count() }} kết quả</span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-4">Học viên</th>
                                            <th>Bài thi trắc nghiệm</th>
                                            <th>Khóa học</th>
                                            <th>Điểm số</th>
                                            <th>Số câu đúng</th>
                                            <th>Xếp loại</th>
                                            <th class="text-end pe-4">Thời gian nộp</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($danhSachLuotThi as $lt)
                                            <tr>
                                                <td class="ps-4">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="dash-avatar" style="width: 34px; height: 34px;">
                                                            {{ mb_substr($lt->hocVien->ho_va_ten ?? 'H', 0, 1) }}
                                                        </div>
                                                        <div>
                                                            <div class="fw-bold text-dark text-xs">{{ $lt->hocVien->ho_va_ten ?? 'Học viên' }}</div>
                                                            <div class="text-muted text-xs">{{ $lt->hocVien->dia_chi_email ?? '' }}</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-dark text-xs text-break text-wrap">
                                                        {{ $lt->deThi->tieu_de_de_thi ?? 'Đề thi' }}
                                                    </div>
                                                    <div class="text-muted text-xs">
                                                        Lần thi thứ: {{ $lt->lan_thi_thu ?? 1 }}
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="text-xs text-dark fw-medium">
                                                        {{ $lt->deThi->baiHoc->chuongMuc->khoaHoc->tieu_de_khoa_hoc ?? 'Chung' }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="fs-6 fw-bold {{ $lt->tong_diem_dat_duoc >= 5 ? 'text-success' : 'text-danger' }}">
                                                        {{ $lt->tong_diem_dat_duoc }}/10
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge-quiz-stat">
                                                        <i class="fa-solid fa-list-check text-secondary"></i> {{ $lt->so_cau_tra_loi_dung }}/{{ $lt->tong_so_cau_hoi }} câu
                                                    </span>
                                                </td>
                                                <td>
                                                    @if ($lt->tong_diem_dat_duoc >= 8.5)
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 text-xs fw-semibold">Xuất sắc</span>
                                                    @elseif ($lt->tong_diem_dat_duoc >= 7.0)
                                                        <span class="badge bg-info-subtle text-info border border-info-subtle px-2.5 py-1 text-xs fw-semibold">Khá giỏi</span>
                                                    @elseif ($lt->tong_diem_dat_duoc >= 5.0)
                                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2.5 py-1 text-xs fw-semibold">Đạt môn</span>
                                                    @else
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1 text-xs fw-semibold">Chưa đạt</span>
                                                    @endif
                                                </td>
                                                <td class="text-end pe-4 text-xs text-muted">
                                                    {{ $lt->thoi_diem_nop_bai ? \Carbon\Carbon::parse($lt->thoi_diem_nop_bai)->format('H:i - d/m/Y') : 'Vừa xong' }}
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7" class="text-center py-4 text-muted small">
                                                    Chưa có kết quả làm bài thi nào của học viên.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>

                    {{-- ══════════════════════════════════════════════════════
                         TAB 5: DUYỆT ĐĂNG KÝ HỌC VIÊN
                    ══════════════════════════════════════════════════════ --}}
                    <div class="tab-pane fade {{ $activeTab === 'duyet-hoc-vien' ? 'show active' : '' }}" 
                         id="pane-tab-duyet-hoc-vien" 
                         role="tabpanel" 
                         aria-labelledby="btn-tab-duyet-hoc-vien">

                        <x-dash.page-header tag="h2" title="Duyệt đăng ký khóa học" text="Kiểm duyệt danh sách học viên đăng ký tham gia các khóa học do bạn phụ trách giảng dạy.">
                            <span class="dash-num">Chờ duyệt: {{ $soLuongChoDuyet ?? 0 }}</span>
                            <span class="dash-num">Tổng yêu cầu: {{ isset($danhSachYeuCauDangKy) ? $danhSachYeuCauDangKy->count() : 0 }}</span>
                        </x-dash.page-header>

                        {{-- Bảng danh sách yêu cầu đăng ký --}}
                        <div class="card-panel">
                            <div class="card-panel-header">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fa-solid fa-clipboard-check text-secondary" aria-hidden="true"></i>
                                    <h6 class="fw-bold text-dark mb-0">Danh sách yêu cầu ghi danh khóa học</h6>
                                </div>
                                <span class="badge bg-light text-muted border text-xs">
                                    Tự động làm mới khi phê duyệt
                                </span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-4" style="width: 50px;">STT</th>
                                            <th>Học viên</th>
                                            <th>Khóa học đăng ký</th>
                                            <th>Ngày gửi yêu cầu</th>
                                            <th class="text-center">Trạng thái</th>
                                            <th class="text-center pe-4" style="width: 220px;">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($danhSachYeuCauDangKy ?? [] as $indexYc => $yc)
                                            <tr>
                                                <td class="ps-4 text-muted fw-semibold text-xs">{{ $indexYc + 1 }}</td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2.5">
                                                        <div class="dash-avatar" style="width: 34px; height: 34px;">
                                                            {{ mb_substr($yc->hocVien->ho_va_ten ?? 'H', 0, 1) }}
                                                        </div>
                                                        <div>
                                                            <div class="fw-bold text-dark text-xs">{{ $yc->hocVien->ho_va_ten ?? 'Học viên' }}</div>
                                                            <div class="text-muted text-xs">{{ $yc->hocVien->dia_chi_email ?? '' }}</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-dark text-xs text-break text-wrap">
                                                        {{ $yc->khoaHoc->tieu_de_khoa_hoc ?? 'Khóa học' }}
                                                    </div>
                                                    <div class="text-muted text-xs">
                                                        Mã khóa học: #{{ $yc->khoaHoc->id_khoa_hoc ?? '' }}
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="text-xs text-muted">
                                                        <i class="fa-regular fa-clock me-1"></i>
                                                        {{ $yc->ngay_ghi_danh ? \Carbon\Carbon::parse($yc->ngay_ghi_danh)->format('H:i - d/m/Y') : 'Chưa xác định' }}
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    @if ((int)$yc->trang_thai_duyet === 1)
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 text-xs fw-semibold">
                                                            <i class="fa-solid fa-circle-check me-1"></i> Đã phê duyệt
                                                        </span>
                                                    @elseif ((int)$yc->trang_thai_duyet === 2)
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1 text-xs fw-semibold">
                                                            <i class="fa-solid fa-circle-xmark me-1"></i> Đã từ chối
                                                        </span>
                                                    @else
                                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2.5 py-1 text-xs fw-semibold">
                                                            <i class="fa-solid fa-hourglass-half me-1"></i> Chờ duyệt
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="text-center pe-4">
                                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                                        @if ((int)$yc->trang_thai_duyet !== 1)
                                                            <form action="{{ route('giang_vien.duyet_hoc_vien', $yc->id_ghi_danh) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                <button type="submit" class="btn btn-sm btn-success rounded-2 px-2.5 py-1 fw-semibold text-xs" title="Phê duyệt cho học viên vào học">
                                                                    <i class="fa-solid fa-check me-1"></i> Phê duyệt
                                                                </button>
                                                            </form>
                                                        @endif

                                                        @if ((int)$yc->trang_thai_duyet !== 2)
                                                            <form action="{{ route('giang_vien.tu_choi_hoc_vien', $yc->id_ghi_danh) }}" method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn từ chối yêu cầu đăng ký của học viên này không?');">
                                                                @csrf
                                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2 px-2.5 py-1 text-xs" title="Từ chối yêu cầu đăng ký">
                                                                    <i class="fa-solid fa-xmark me-1"></i> Từ chối
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-5 text-muted">
                                                    <i class="fa-regular fa-folder-open fs-2 text-secondary mb-2 d-block opacity-50"></i>
                                                    <span class="small">Hiện chưa có yêu cầu đăng ký khóa học nào từ học viên.</span>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════
     MODALS HỆ THỐNG GIẢNG VIÊN (Tạo khóa học, thêm chương, thêm bài, sửa câu hỏi)
══════════════════════════════════════════════════════════════ --}}

{{-- 1. Modal Tạo khóa học mới --}}
<div class="modal fade" id="modalThemKhoaHoc" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-bottom py-3">
                <h6 class="modal-title fw-bold text-dark">
                    <i class="fa-solid fa-graduation-cap text-secondary me-2"></i> Tạo khóa học mới
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('giang_vien.khoa_hoc.them') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark text-sm">Tên khóa học <span class="text-danger">*</span></label>
                        <input type="text" name="tieu_de_khoa_hoc" class="form-control rounded-3" placeholder="Ví dụ: Khóa học Lập trình Flutter & AI Assistant" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Hình ảnh đại diện khóa học</label>
                        <input type="file" name="hinh_anh" class="form-control" accept="image/*">
                        <small class="text-muted">Hỗ trợ file: JPG, PNG, WEBP (tối đa 2MB)</small>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-dark text-sm">Danh mục đào tạo <span class="text-danger">*</span></label>
                            <select name="id_danh_muc" class="form-select rounded-3" required>
                                <option value="">-- Chọn danh mục --</option>
                                @foreach ($danhSachDanhMuc as $dm)
                                    <option value="{{ $dm->id_danh_muc }}">{{ $dm->ten_danh_muc }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-dark text-sm">Tổng thời lượng dự kiến (phút)</label>
                            <input type="number" name="tong_thoi_luong_phut" class="form-control rounded-3" value="120" min="10">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark text-sm">Mô tả ngắn gọn</label>
                        <textarea name="mo_ta_ngan_gon" rows="2" class="form-control rounded-3" placeholder="Tóm tắt nội dung chính học viên sẽ đạt được sau khóa học..."></textarea>
                    </div>
                    <div class="mb-1">
                        <label class="form-label fw-semibold text-dark text-sm">Cấp độ đào tạo</label>
                        <select name="cap_do_khoa_hoc" class="form-select rounded-3">
                            <option value="co_ban" selected>Cơ bản (Người mới bắt đầu)</option>
                            <option value="trung_binh">Trung bình (Đã có kiến thức nền)</option>
                            <option value="chuyen_sau">Nâng cao / Chuyên sâu</option>
                        </select>
                    </div>
                    <div class="mt-3 p-3 bg-light rounded-3 border">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" role="switch" id="switchMoDangKyThem" name="trang_thai_mo_dang_ky" value="1" checked>
                            <label class="form-check-label fw-semibold text-dark text-sm" for="switchMoDangKyThem">
                                Cho phép học viên đăng ký khóa học này
                            </label>
                        </div>
                        <div class="text-muted text-xs ms-1">Khi bật, khóa học sẽ xuất hiện trên danh sách của Học viên và cho phép gửi yêu cầu tham gia lớp học.</div>
                    </div>
                </div>
                <div class="modal-footer border-top py-2.5 px-4 bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-outline-secondary px-3 py-1.5 text-sm" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary px-4 py-1.5 text-sm fw-semibold">
                        <i class="fa-solid fa-check me-1"></i> Lưu và Mở lớp
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 1.1 Modals Chỉnh Sửa Khóa Học Cho Giảng Viên --}}
@foreach ($danhSachKhoaHoc as $kh)
    <div class="modal fade" id="modalSuaKhoaHoc{{ $kh->id_khoa_hoc }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content rounded-4 border-0">
                <div class="modal-header border-bottom py-3">
                    <h6 class="modal-title fw-bold text-dark">
                        <i class="fa-solid fa-pen-to-square text-secondary me-2"></i> Chỉnh sửa khóa học: {{ $kh->tieu_de_khoa_hoc }}
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('giang_vien.khoa_hoc.cap_nhat', $kh->id_khoa_hoc) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark text-sm">Tên khóa học <span class="text-danger">*</span></label>
                            <input type="text" name="ten_khoa_hoc" class="form-control rounded-3" value="{{ $kh->tieu_de_khoa_hoc }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Hình ảnh đại diện khóa học</label>
                            @if($kh->hinh_anh && file_exists(public_path($kh->hinh_anh)))
                                <div class="mb-2">
                                    <img src="{{ asset($kh->hinh_anh) }}" alt="{{ $kh->tieu_de_khoa_hoc }}" class="rounded-3 border" style="width: 140px; height: 80px; object-fit: cover;">
                                </div>
                            @endif
                            <input type="file" name="hinh_anh" class="form-control" accept="image/*">
                            <small class="text-muted">Hỗ trợ file: JPG, PNG, WEBP (tối đa 2MB). Để trống nếu không muốn đổi ảnh.</small>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark text-sm">Danh mục đào tạo <span class="text-danger">*</span></label>
                                <select name="id_danh_muc" class="form-select rounded-3" required>
                                    @foreach ($danhSachDanhMuc as $dm)
                                        <option value="{{ $dm->id_danh_muc }}" {{ $kh->id_danh_muc == $dm->id_danh_muc ? 'selected' : '' }}>
                                            {{ $dm->ten_danh_muc }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark text-sm">Tổng thời lượng (phút)</label>
                                <input type="number" name="thoi_luong" class="form-control rounded-3" value="{{ $kh->tong_thoi_luong_phut ?? 60 }}" min="10">
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark text-sm">Trạng thái khóa học</label>
                                <select name="trang_thai_xuat_ban" class="form-select rounded-3">
                                    <option value="xuat_ban" {{ ($kh->trang_thai_xuat_ban !== 'tam_an' && $kh->trang_thai_xuat_ban !== 'ban_nhap') ? 'selected' : '' }}> Đang mở lớp (Học viên thấy và đăng ký học)</option>
                                    <option value="tam_an" {{ ($kh->trang_thai_xuat_ban === 'tam_an' || $kh->trang_thai_xuat_ban === 'ban_nhap') ? 'selected' : '' }}>⏸ Tạm ẩn (Bản nháp / Chưa mở đăng ký)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark text-sm">Cấp độ đào tạo</label>
                                <select name="cap_do_khoa_hoc" class="form-select rounded-3">
                                    <option value="co_ban" {{ $kh->cap_do_khoa_hoc == 'co_ban' ? 'selected' : '' }}>Cơ bản (Người mới bắt đầu)</option>
                                    <option value="trung_binh" {{ $kh->cap_do_khoa_hoc == 'trung_binh' ? 'selected' : '' }}>Trung bình (Đã có kiến thức nền)</option>
                                    <option value="chuyen_sau" {{ $kh->cap_do_khoa_hoc == 'chuyen_sau' ? 'selected' : '' }}>Nâng cao / Chuyên sâu</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark text-sm">Mô tả ngắn gọn</label>
                            <textarea name="mo_ta_ngan_gon" rows="2" class="form-control rounded-3">{{ $kh->mo_ta_ngan_gon }}</textarea>
                        </div>
                        <div class="mb-1">
                            <label class="form-label fw-semibold text-dark text-sm">Nội dung giới thiệu chi tiết</label>
                            <textarea name="noi_dung_gioi_thieu_chi_tiet" rows="3" class="form-control rounded-3">{{ $kh->noi_dung_gioi_thieu_chi_tiet }}</textarea>
                        </div>
                        <div class="mt-3 p-3 bg-light rounded-3 border">
                            <div class="form-check form-switch mb-1">
                                <input class="form-check-input" type="checkbox" role="switch" id="switchMoDangKySua{{ $kh->id_khoa_hoc }}" name="trang_thai_mo_dang_ky" value="1" {{ (int)($kh->trang_thai_mo_dang_ky ?? 1) === 1 ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold text-dark text-sm" for="switchMoDangKySua{{ $kh->id_khoa_hoc }}">
                                    Cho phép học viên đăng ký khóa học này
                                </label>
                            </div>
                            <div class="text-muted text-xs ms-1">Khi tắt, học viên sẽ không nhìn thấy khóa học này trên bảng điều khiển.</div>
                        </div>
                    </div>
                    <div class="modal-footer border-top py-2.5 px-4 bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-outline-secondary px-3 py-1.5 text-sm" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary px-4 py-1.5 text-sm fw-semibold">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Cập nhật khóa học
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

{{-- 2. Modals Thêm Chương Mục Cho Từng Khóa Học --}}
@foreach ($danhSachKhoaHoc as $kh)
    <div class="modal fade" id="modalThemChuong{{ $kh->id_khoa_hoc }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0">
                <div class="modal-header border-bottom py-3">
                    <h6 class="modal-title fw-bold text-dark">
                        <i class="fa-solid fa-folder-plus text-secondary me-2"></i> Thêm chương mới
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('giang_vien.chuong.them', $kh->id_khoa_hoc) }}" method="POST">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="p-2.5 rounded-3 bg-light mb-3 text-xs">
                            Khóa học: <strong>{{ $kh->tieu_de_khoa_hoc }}</strong>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark text-sm">Tiêu đề chương mục <span class="text-danger">*</span></label>
                            <input type="text" name="tieu_de_chuong_muc" class="form-control rounded-3" placeholder="Ví dụ: Chương 1: Kiến trúc hệ thống và Cài đặt" required>
                        </div>
                        <div class="mb-1">
                            <label class="form-label fw-semibold text-dark text-sm">Mô tả ngắn của chương</label>
                            <textarea name="mo_ta_chuong_muc" rows="2" class="form-control rounded-3" placeholder="Tóm tắt kiến thức trong chương này..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top py-2.5 px-4 bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-outline-secondary px-3 py-1.5 text-sm" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary px-4 py-1.5 text-sm fw-semibold">
                            <i class="fa-solid fa-check me-1"></i> Lưu chương mục
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

{{-- 3. Modals Thêm Bài Học Mới Cho Từng Chương Mục --}}
@foreach ($danhSachKhoaHoc as $kh)
    @foreach ($kh->danhSachChuongMuc as $ch)
        <div class="modal fade" id="modalThemBaiHoc{{ $ch->id_chuong_muc }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content rounded-4 border-0">
                    <div class="modal-header border-bottom py-3">
                        <h6 class="modal-title fw-bold text-dark">
                            <i class="fa-solid fa-plus-circle text-secondary me-2"></i> Thêm bài học vào: {{ $ch->tieu_de_chuong_muc }}
                        </h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="{{ route('giang_vien.bai_hoc.them', $ch->id_chuong_muc) }}" method="POST">
                        @csrf
                        <div class="modal-body p-4">
                            <div class="mb-3">
                                <label class="form-label fw-semibold text-dark text-sm">Tiêu đề bài học <span class="text-danger">*</span></label>
                                <input type="text" name="tieu_de_bai_hoc" class="form-control rounded-3" placeholder="Ví dụ: Bài 1: Cấu trúc cơ bản và Thiết lập môi trường" required>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold text-dark text-sm">Đường dẫn Video bài giảng (URL / YouTube)</label>
                                    <input type="text" name="duong_dan_video_bai_giang" class="form-control rounded-3" placeholder="https://www.youtube.com/embed/...">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold text-dark text-sm">Thời lượng video (Phút & Giây)</label>
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <div class="input-group">
                                                <input type="number" name="thoi_luong_phut" class="form-control rounded-start-3" min="0" placeholder="0" value="10">
                                                <span class="input-group-text rounded-end-3 text-xs bg-light">phút</span>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="input-group">
                                                <input type="number" name="thoi_luong_giay" class="form-control rounded-start-3" min="0" max="59" placeholder="0" value="0">
                                                <span class="input-group-text rounded-end-3 text-xs bg-light">giây</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold text-dark text-sm">Tóm tắt kiến thức (cho Trợ lý AI tạo đề trắc nghiệm)</label>
                                <textarea name="tom_tat_kien_thuc_cho_ai" rows="3" class="form-control rounded-3" placeholder="Nhập các ý chính trọng tâm để AI dựa vào đây tạo các câu hỏi trắc nghiệm kiểm tra..."></textarea>
                            </div>
                            <div class="mb-2">
                                <label class="form-label fw-semibold text-dark text-sm">Nội dung chi tiết bài giảng</label>
                                <textarea name="noi_dung_bai_hoc_chi_tiet" rows="4" class="form-control rounded-3" placeholder="Nội dung giáo trình, bài tập, hướng dẫn học tập..."></textarea>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="cho_phep_hoc_thu" value="1" id="hocThu{{ $ch->id_chuong_muc }}" checked>
                                <label class="form-check-label text-sm text-dark" for="hocThu{{ $ch->id_chuong_muc }}">
                                    Cho phép học viên học thử bài này
                                </label>
                            </div>
                        </div>
                        <div class="modal-footer border-top py-2.5 px-4 bg-light rounded-bottom-4">
                            <button type="button" class="btn btn-outline-secondary px-3 py-1.5 text-sm" data-bs-dismiss="modal">Hủy</button>
                            <button type="submit" class="btn btn-success px-4 py-1.5 text-sm fw-semibold">
                                <i class="fa-solid fa-check me-1"></i> Lưu bài học
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
@endforeach

{{-- 3b. Modals Xem Chi Tiết Bài Học & Video Bài Giảng Trực Tiếp Trên Bàn Làm Việc --}}
@foreach ($danhSachKhoaHoc as $kh)
    @foreach ($kh->danhSachChuongMuc as $ch)
        @foreach ($ch->danhSachBaiHoc as $bh)
            <div class="modal fade modal-preview-video" id="modalXemChiTietBaiHoc_{{ $bh->id_chi_tiet_bai_hoc }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content rounded-4 border-0 overflow-hidden">
                        {{-- Modal Header --}}
                        <div class="modal-header border-bottom py-3 px-4 bg-light">
                            <div class="d-flex align-items-center gap-2 overflow-hidden pe-2">
                                <h6 class="modal-title fw-bold text-dark mb-0 text-truncate" title=" Chi tiết bài học: {{ $bh->tieu_de_bai_hoc }}">
 Chi tiết bài học: {{ $bh->tieu_de_bai_hoc }}
                                </h6>
                            </div>
                            <button type="button" class="btn-close flex-shrink-0" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <div class="modal-body p-0">
                            {{-- Khung phát video bài giảng --}}
                            @php
                                $vUrl = $bh->duong_dan_video_bai_giang ?? '';
                                $isYt = str_contains($vUrl, 'youtube.com') || str_contains($vUrl, 'youtu.be');
                                $isDirect = str_ends_with(strtolower($vUrl), '.mp4') || str_ends_with(strtolower($vUrl), '.webm');
                                $ytId = '';
                                if ($isYt) {
                                    preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?|shorts)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $vUrl, $m);
                                    $ytId = $m[1] ?? '';
                                }
                            @endphp

                            <div class="bg-dark text-center" style="aspect-ratio: 16/9; max-height: 400px; display: flex; align-items: center; justify-content: center; position: relative;">
                                @if ($isYt && $ytId)
                                    <iframe
                                        style="width: 100%; height: 100%; border: 0;"
                                        src="https://www.youtube.com/embed/{{ $ytId }}?autoplay=0&rel=0"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                        allowfullscreen
                                    ></iframe>
                                @elseif ($isDirect)
                                    <video style="width: 100%; height: 100%; object-fit: contain;" controls preload="metadata">
                                        <source src="{{ str_starts_with($vUrl, 'http') ? $vUrl : asset($vUrl) }}" type="video/mp4">
                                        Trình duyệt không hỗ trợ thẻ video HTML5.
                                    </video>
                                @elseif ($vUrl)
                                    <div class="p-4 text-white">
                                        <i class="fa-solid fa-play-circle fs-1 text-secondary mb-2"></i>
                                        <h6 class="fw-bold text-white mb-2">{{ $bh->tieu_de_bai_hoc }}</h6>
                                        <p class="text-white-50 small mb-3">Đường dẫn video ngoài:</p>
                                        <a href="{{ $vUrl }}" target="_blank" class="btn btn-sm btn-light px-3">
                                            <i class="fa-solid fa-up-right-from-square me-1"></i> Mở video trong tab mới
                                        </a>
                                    </div>
                                @else
                                    <div class="p-4 text-white text-center">
                                        <i class="fa-solid fa-video-slash fs-1 text-secondary mb-2"></i>
                                        <p class="text-white-50 small mb-0">Bài học này chưa được cấu hình đường dẫn video bài giảng.</p>
                                    </div>
                                @endif
                            </div>

                            {{-- Chi tiết bài học & Thông tin tổng quan --}}
                            <div class="p-4">
                                {{-- Thanh thông tin tổng quan (Thời lượng & Học thử) --}}
                                @php
                                    $bhSec = (int) ($bh->thoi_luong_video_giay ?? $bh->thoi_luong ?? 0);
                                    $bhPhut = floor($bhSec / 60);
                                    $bhGiay = $bhSec % 60;
                                @endphp
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2.5 rounded-3 bg-light border mb-3">
                                    <div class="d-flex flex-wrap align-items-center gap-3">
                                        {{-- Thời lượng bài học dạng [Phút] phút [Giây] giây --}}
                                        <div class="d-flex align-items-center gap-1.5 text-xs text-dark fw-semibold">
                                            <i class="fa-regular fa-clock text-secondary fs-6"></i>
                                            <span>Thời lượng:</span>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1">
                                                @if ($bhSec > 0)
                                                    {{ $bhPhut }} phút {{ $bhGiay }} giây
                                                @else
                                                    {{ $bh->thoi_luong_hien_thi ?? '0 phút' }}
                                                @endif
                                            </span>
                                        </div>

                                        {{-- Trạng thái học thử --}}
                                        <div>
                                            @if ($bh->cho_phep_hoc_thu)
                                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 text-xs fw-semibold">
                                                    <i class="fa-solid fa-circle-check me-1"></i> Cho phép học thử
                                                </span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1 text-xs fw-semibold">
                                                    <i class="fa-solid fa-lock me-1"></i> Nội dung nội bộ (cần đăng ký)
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Đề kiểm tra --}}
                                    <div>
                                        @if ($bh->deThiTracNghiem || $bh->deThi)
                                            <span class="badge bg-info-subtle text-info border border-info-subtle px-2.5 py-1 text-xs fw-semibold">
                                                <i class="fa-solid fa-list-check me-1"></i> Có đề thi ({{ ($bh->deThiTracNghiem ?? $bh->deThi)->danhSachCauHoi->count() }} câu)
                                            </span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2.5 py-1 text-xs fw-semibold">
                                                <i class="fa-solid fa-circle-exclamation me-1"></i> Chưa có đề thi
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                {{-- Khung tóm tắt nội dung AI --}}
                                <div class="p-3 bg-warning-subtle border border-warning-subtle rounded-3 mb-3">
                                    <div class="fw-bold text-dark text-xs mb-1.5 d-flex align-items-center gap-1.5">
                                        <i class="fa-solid fa-wand-magic-sparkles text-secondary"></i> Tóm tắt nội dung AI:
                                    </div>
                                    <div class="text-xs text-dark" style="white-space: pre-line; line-height: 1.6;">
                                        {{ !empty($bh->tom_tat_kien_thuc_cho_ai) ? $bh->tom_tat_kien_thuc_cho_ai : 'Chưa có dữ liệu tóm tắt kiến thức cho AI trợ giảng.' }}
                                    </div>
                                </div>

                                {{-- Nội dung chi tiết bài học --}}
                                <div class="card border rounded-3 p-3 bg-light-subtle">
                                    <div class="fw-bold text-dark text-xs mb-2 d-flex align-items-center gap-1.5">
                                        <i class="fa-solid fa-book-open text-secondary"></i> Nội dung chi tiết bài giảng:
                                    </div>
                                    <div class="text-xs text-secondary" style="max-height: 180px; overflow-y: auto; white-space: pre-line; line-height: 1.6;">
                                        {{ !empty($bh->noi_dung_bai_hoc_chi_tiet) ? $bh->noi_dung_bai_hoc_chi_tiet : 'Chưa có nội dung chi tiết cho bài học này.' }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Modal Footer --}}
                        <div class="modal-footer border-top py-2.5 px-4 bg-light d-flex justify-content-between align-items-center">
                            <div>
                                <a href="{{ route('student.lesson.show', $bh->id_bai_hoc) }}" target="_blank" class="btn btn-sm btn-outline-primary px-3 py-1.5 text-xs fw-semibold">
                                    <i class="fa-solid fa-up-right-from-square me-1"></i> Mở toàn màn hình
                                </a>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary px-3 py-1.5 text-xs" data-bs-dismiss="modal">Đóng</button>
                                <button type="button" class="btn btn-sm btn-warning px-3.5 py-1.5 text-xs fw-semibold text-dark" data-bs-toggle="modal" data-bs-target="#modalSuaBaiHoc_{{ $bh->id_chi_tiet_bai_hoc }}">
                                    <i class="fa-solid fa-pen-to-square me-1"></i> Chỉnh sửa bài học
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    @endforeach
@endforeach

{{-- 3c. Modals Chỉnh Sửa Bài Học Cho Giảng Viên --}}
@foreach ($danhSachKhoaHoc as $kh)
    @foreach ($kh->danhSachChuongMuc as $ch)
        @foreach ($ch->danhSachBaiHoc as $bh)
            <div class="modal fade" id="modalSuaBaiHoc_{{ $bh->id_chi_tiet_bai_hoc }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content rounded-4 border-0">
                        <div class="modal-header border-bottom py-3">
                            <h6 class="modal-title fw-bold text-dark mb-0">
                                <i class="fa-solid fa-pen-to-square text-secondary me-2"></i> Chỉnh sửa bài học: {{ $bh->tieu_de_bai_hoc }}
                            </h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form action="{{ route('giang_vien.bai_hoc.cap_nhat', $bh->id_bai_hoc) }}" method="POST">
                            @csrf
                            <div class="modal-body p-4">
                                <div class="p-2.5 rounded-3 bg-light mb-3 text-xs text-muted">
                                    Chương mục: <strong class="text-dark">{{ $ch->tieu_de_chuong_muc }}</strong> • Khóa học: <strong class="text-dark">{{ $kh->tieu_de_khoa_hoc }}</strong>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold text-dark text-sm">Tiêu đề bài học <span class="text-danger">*</span></label>
                                    <input type="text" name="tieu_de_bai_hoc" class="form-control rounded-3" value="{{ $bh->tieu_de_bai_hoc }}" required>
                                </div>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold text-dark text-sm">Đường dẫn Video bài học (YouTube / URL)</label>
                                        <input type="text" name="duong_dan_video" class="form-control rounded-3" value="{{ $bh->duong_dan_video_bai_giang }}" placeholder="https://www.youtube.com/embed/...">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold text-dark text-sm">Thời lượng video (Phút & Giây)</label>
                                        <div class="row g-2">
                                            <div class="col-6">
                                                <div class="input-group">
                                                    <input type="number" name="thoi_luong_phut" class="form-control rounded-start-3" min="0" placeholder="0" value="{{ $bh->thoi_luong_phut }}">
                                                    <span class="input-group-text rounded-end-3 text-xs bg-light">phút</span>
                                                </div>
                                            </div>
                                            <div class="col-6">
                                                <div class="input-group">
                                                    <input type="number" name="thoi_luong_giay" class="form-control rounded-start-3" min="0" max="59" placeholder="0" value="{{ $bh->thoi_luong_giay }}">
                                                    <span class="input-group-text rounded-end-3 text-xs bg-light">giây</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold text-dark text-sm">Tóm tắt kiến thức (cho Trợ lý AI tạo đề trắc nghiệm)</label>
                                    <textarea name="tom_tat_kien_thuc_cho_ai" rows="3" class="form-control rounded-3" placeholder="Tóm tắt các ý chính trọng tâm để AI sinh đề trắc nghiệm...">{{ $bh->tom_tat_kien_thuc_cho_ai }}</textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold text-dark text-sm">Nội dung chi tiết bài giảng</label>
                                    <textarea name="noi_dung_bai_hoc" rows="4" class="form-control rounded-3" placeholder="Nội dung giáo trình, tài liệu học tập...">{{ $bh->noi_dung_bai_hoc_chi_tiet }}</textarea>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="cho_phep_hoc_thu" value="1" id="suaHocThu{{ $bh->id_bai_hoc }}" {{ $bh->cho_phep_hoc_thu ? 'checked' : '' }}>
                                    <label class="form-check-label text-sm text-dark" for="suaHocThu{{ $bh->id_bai_hoc }}">
                                        Cho phép học viên học thử bài này
                                    </label>
                                </div>
                            </div>
                            <div class="modal-footer border-top py-2.5 px-4 bg-light rounded-bottom-4">
                                <button type="button" class="btn btn-outline-secondary px-3 py-1.5 text-sm" data-bs-dismiss="modal">Hủy</button>
                                <button type="submit" class="btn btn-warning px-4 py-1.5 text-sm fw-semibold text-dark">
                                    <i class="fa-solid fa-check me-1"></i> Lưu thay đổi
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    @endforeach
@endforeach

{{-- 4. Modals Xem & Sửa Câu Hỏi Đề Thi Cho Giảng Viên --}}
@foreach ($danhSachDeThi as $dt)
    <div class="modal fade" id="modalSuaDeThi{{ $dt->id_de_thi }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0">
                <div class="modal-header border-bottom py-3">
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0.5">
                            <i class="fa-solid fa-pen-to-square text-secondary me-2"></i> Soạn và chỉnh sửa câu hỏi: {{ $dt->tieu_de_de_thi }}
                        </h6>
                        <span class="text-muted text-xs">
                            {{ $dt->baiHoc->tieu_de_bai_hoc ?? 'Bài học' }} • {{ $dt->danhSachCauHoi->count() }} câu hỏi
                        </span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    @forelse ($dt->danhSachCauHoi as $cIndex => $ch)
                        <div class="card border rounded-3 p-3.5 mb-3 bg-light-subtle">
                            <form action="{{ route('giang_vien.cau_hoi.cap_nhat', $ch->id_cau_hoi) }}" method="POST">
                                @csrf
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="badge bg-primary text-white px-2.5 py-1 text-xs fw-semibold">
                                        Câu {{ $cIndex + 1 }}
                                    </span>
                                    <span class="badge bg-light text-muted border text-xs">
                                        {{ $ch->muc_do_kho ?? 'Trung bình' }}
                                    </span>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-xs fw-bold text-dark mb-1">Nội dung câu hỏi</label>
                                    <textarea name="noi_dung_cau_hoi" rows="2" class="form-control form-control-sm rounded-3" required>{{ $ch->noi_dung_cau_hoi }}</textarea>
                                </div>

                                {{-- Danh sách 4 phương án lựa chọn và nút chọn đáp án đúng --}}
                                <label class="form-label text-xs fw-bold text-dark mb-1">Phương án lựa chọn (chọn nút tròn để đánh dấu đáp án đúng)</label>
                                <div class="row g-2 mb-2">
                                    @foreach ($ch->danhSachPhuongAn as $pa)
                                        <div class="col-md-6">
                                            <div class="input-group input-group-sm">
                                                <div class="input-group-text bg-white">
                                                    <input class="form-check-input mt-0" type="radio" name="dap_an_dung" value="{{ $pa->id_phuong_an }}" {{ $pa->la_dap_an_chinh_xac ? 'checked' : '' }} title="Chọn làm đáp án đúng" required>
                                                    <span class="ms-1.5 fw-bold text-dark text-xs">{{ $pa->ky_tu_phuong_an }}.</span>
                                                </div>
                                                <input type="text" name="phuong_an[{{ $pa->id_phuong_an }}]" class="form-control {{ $pa->la_dap_an_chinh_xac ? 'border-success text-success fw-semibold' : '' }}" value="{{ $pa->noi_dung_phuong_an }}" required>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="mb-2">
                                    <label class="form-label text-xs fw-bold text-dark mb-1">Giải thích đáp án</label>
                                    <input type="text" name="giai_thich_chi_tiet_dap_an" class="form-control form-control-sm rounded-3 text-xs" value="{{ $ch->giai_thich_chi_tiet_dap_an }}" placeholder="Giải thích vì sao đáp án này đúng...">
                                </div>

                                <div class="text-end">
                                    <button type="submit" class="btn btn-sm btn-outline-primary px-3 py-1 text-xs fw-semibold">
                                        <i class="fa-solid fa-floppy-disk me-1"></i> Lưu câu này
                                    </button>
                                </div>
                            </form>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted small">
                            Đề thi này chưa có câu hỏi nào.
                        </div>
                    @endforelse
                </div>
                <div class="modal-footer border-top py-2.5 px-4 bg-light rounded-bottom-4">
                    <a href="{{ route('hoc_vien.lam_bai_thi', $dt->id_de_thi_trac_nghiem) }}" target="_blank" class="btn btn-outline-success px-3 py-1.5 text-sm fw-medium">
                        <i class="fa-solid fa-play me-1"></i> Thi thử đề này
                    </a>
                    <button type="button" class="btn btn-secondary px-3 py-1.5 text-sm" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>
@endforeach

{{-- ══════════════════════════════════════════════════════════════
     5. MODAL TỰ SOẠN ĐỀ THI THỦ CÔNG
══════════════════════════════════════════════════════════════ --}}
<div class="modal fade" id="modalTaoDeThuCong" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-pen-nib fs-5 text-secondary" aria-hidden="true"></i>
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0">Tự soạn đề thi trắc nghiệm thủ công</h6>
                        <span class="text-muted text-xs">Biên soạn nội dung câu hỏi, định nghĩa 4 phương án trả lời và đánh dấu đáp án chính xác.</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('giang_vien.de_thi.tao_thu_cong') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    {{-- 1. Cấu hình chung của Đề thi --}}
                    <div class="card border rounded-3 p-3.5 mb-4 bg-light">
                        <h6 class="fw-bold text-dark text-sm mb-3 d-flex align-items-center gap-1.5">
                            <i class="fa-solid fa-sliders text-secondary"></i> 1. Cấu hình chung cho Đề thi
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark text-xs">Gán cho bài học <span class="text-danger">*</span></label>
                                <select name="id_bai_hoc" id="selectBaiHocThuCong" class="form-select form-select-sm rounded-3" required>
                                    <option value="">-- Chọn bài học gán đề thi --</option>
                                    @foreach ($tatCaBaiHoc as $bh)
                                        <option value="{{ $bh->id_bai_hoc }}">
                                            [{{ $bh->chuongMuc->khoaHoc->tieu_de_khoa_hoc ?? 'Khóa học' }}] {{ $bh->tieu_de_bai_hoc }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark text-xs">Tên đề thi trắc nghiệm <span class="text-danger">*</span></label>
                                <input type="text" name="tieu_de_de_thi" id="inputTieuDeThuCong" class="form-control form-control-sm rounded-3" placeholder="Ví dụ: Đề kiểm tra đánh giá kiến thức bài học" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark text-xs">Thời gian làm bài (phút)</label>
                                <input type="number" name="thoi_luong_lam_bai_phut" class="form-control form-control-sm rounded-3" value="15" min="1" max="180">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark text-xs">Điểm số đạt yêu cầu (/10)</label>
                                <input type="number" step="0.5" name="diem_so_qua_mon" class="form-control form-control-sm rounded-3" value="5.0" min="0" max="10">
                            </div>
                        </div>
                    </div>

                    {{-- 2. Danh sách câu hỏi trắc nghiệm (Hỗ trợ thêm nhiều câu) --}}
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h6 class="fw-bold text-dark text-sm mb-0 d-flex align-items-center gap-1.5">
                            <i class="fa-solid fa-list-ol text-secondary"></i> 2. Danh sách câu hỏi & 4 phương án lựa chọn
                        </h6>
                        <button type="button" class="btn btn-sm btn-outline-primary px-3 py-1 fw-semibold text-xs" onclick="themCauHoiThuCong()">
                            <i class="fa-solid fa-plus me-1"></i> + Thêm câu hỏi khác
                        </button>
                    </div>

                    <div id="containerCauHoiThuCong">
                        {{-- Mẫu câu hỏi đầu tiên (Index 0) --}}
                        <div class="card border rounded-3 p-3.5 mb-3 bg-light-subtle cau-hoi-block" id="cauHoiBlock_0">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge bg-primary text-white px-2.5 py-1 text-xs fw-semibold">
                                    Câu hỏi 1
                                </span>
                                <span class="text-muted text-xs">Bắt buộc nhập đủ 4 phương án</span>
                            </div>
                            <div class="mb-2.5">
                                <label class="form-label text-xs fw-bold text-dark mb-1">Nội dung câu hỏi <span class="text-danger">*</span></label>
                                <textarea name="cau_hoi[0][noi_dung]" rows="2" class="form-control form-control-sm rounded-3" placeholder="Ví dụ: Framework Laravel sử dụng mô hình kiến trúc nào sau đây?" required></textarea>
                            </div>
                            <label class="form-label text-xs fw-bold text-dark mb-1">4 Phương án (Tích chọn nút tròn để đánh dấu đáp án đúng) <span class="text-danger">*</span></label>
                            <div class="row g-2 mb-2">
                                <div class="col-md-6">
                                    <div class="input-group input-group-sm">
                                        <div class="input-group-text bg-white">
                                            <input class="form-check-input mt-0" type="radio" name="cau_hoi[0][dap_an_dung]" value="A" checked required title="Chọn làm đáp án đúng">
                                            <span class="ms-1.5 fw-bold text-dark text-xs">A.</span>
                                        </div>
                                        <input type="text" name="cau_hoi[0][phuong_an][A]" class="form-control" placeholder="Phương án A..." required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-group input-group-sm">
                                        <div class="input-group-text bg-white">
                                            <input class="form-check-input mt-0" type="radio" name="cau_hoi[0][dap_an_dung]" value="B" required title="Chọn làm đáp án đúng">
                                            <span class="ms-1.5 fw-bold text-dark text-xs">B.</span>
                                        </div>
                                        <input type="text" name="cau_hoi[0][phuong_an][B]" class="form-control" placeholder="Phương án B..." required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-group input-group-sm">
                                        <div class="input-group-text bg-white">
                                            <input class="form-check-input mt-0" type="radio" name="cau_hoi[0][dap_an_dung]" value="C" required title="Chọn làm đáp án đúng">
                                            <span class="ms-1.5 fw-bold text-dark text-xs">C.</span>
                                        </div>
                                        <input type="text" name="cau_hoi[0][phuong_an][C]" class="form-control" placeholder="Phương án C..." required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="input-group input-group-sm">
                                        <div class="input-group-text bg-white">
                                            <input class="form-check-input mt-0" type="radio" name="cau_hoi[0][dap_an_dung]" value="D" required title="Chọn làm đáp án đúng">
                                            <span class="ms-1.5 fw-bold text-dark text-xs">D.</span>
                                        </div>
                                        <input type="text" name="cau_hoi[0][phuong_an][D]" class="form-control" placeholder="Phương án D..." required>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <label class="form-label text-xs fw-bold text-dark mb-1">Mức độ khó</label>
                                    <select name="cau_hoi[0][muc_do_kho]" class="form-select form-select-sm rounded-3">
                                        <option value="de">Dễ (Nhận biết)</option>
                                        <option value="trung_binh" selected>Trung bình (Thông hiểu)</option>
                                        <option value="kho">Khó (Vận dụng)</option>
                                    </select>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label text-xs fw-bold text-dark mb-1">Giải thích đáp án</label>
                                    <input type="text" name="cau_hoi[0][giai_thich]" class="form-control form-control-sm rounded-3" placeholder="Giải thích vì sao đáp án này đúng...">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Nút Thêm câu hỏi phía dưới --}}
                    <div class="text-center my-3">
                        <button type="button" class="btn btn-outline-secondary px-4 py-1.5 text-xs fw-semibold" onclick="themCauHoiThuCong()">
                            <i class="fa-solid fa-plus me-1 text-secondary"></i> + Thêm câu hỏi khác
                        </button>
                    </div>

                </div>
                <div class="modal-footer border-top py-2.5 px-4 bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-outline-secondary px-3 py-1.5 text-sm" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary px-4 py-1.5 text-sm fw-semibold">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Lưu Đề Thi & Danh Sách Câu Hỏi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


{{-- ══════════════════════════════════════════════════════════════
     6. MODAL AI TẠO ĐỀ THI THÔNG MINH (CHỐNG TRÙNG LẶP)
══════════════════════════════════════════════════════════════ --}}
<div class="modal fade" id="modalSinhDeAiThongMinh" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-wand-magic-sparkles fs-5 text-secondary" aria-hidden="true"></i>
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0">AI tạo đề thi</h6>
                        <span class="text-muted text-xs">Sử dụng Google Gemini AI để sinh câu hỏi trắc nghiệm tự động</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('giang_vien.de_thi.sinh_ai_modal') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    {{-- 1. Chọn bài học --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark text-sm">Chọn bài học cần sinh đề thi <span class="text-danger">*</span></label>
                        <select name="id_bai_hoc" id="selectBaiHocAi" class="form-select rounded-3" required>
                            <option value="">-- Chọn bài học --</option>
                            @foreach ($tatCaBaiHoc as $bh)
                                <option value="{{ $bh->id_bai_hoc }}">
                                    {{ !$bh->deThi ? ' [Chưa có đề] ' : ' [Đã có đề] ' }} [{{ $bh->chuongMuc->khoaHoc->tieu_de_khoa_hoc ?? 'Khóa' }}] {{ $bh->tieu_de_bai_hoc }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- 2. Chọn số lượng câu hỏi --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark text-sm">Số lượng câu hỏi mong muốn</label>
                        <select name="so_luong_cau_hoi" class="form-select rounded-3">
                            <option value="3">3 câu hỏi trắc nghiệm</option>
                            <option value="4">4 câu hỏi trắc nghiệm (Tiêu chuẩn)</option>
                            <option value="5" selected>5 câu hỏi trắc nghiệm</option>
                            <option value="10">10 câu hỏi trắc nghiệm (Chuyên sâu)</option>
                        </select>
                    </div>

                    {{-- 3. Chọn độ khó ưu tiên --}}
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark text-sm">Độ khó ưu tiên</label>
                        <select name="do_kho" class="form-select rounded-3">
                            <option value="hon_hop" selected> Hỗn hợp (Cân đối Dễ, Trung bình, Khó)</option>
                            <option value="de"> Dễ (Nhận biết kiến thức căn bản)</option>
                            <option value="trung_binh"> Trung bình (Thông hiểu và áp dụng)</option>
                            <option value="kho"> Khó (Vận dụng thực tiễn & Phân tích chuyên sâu)</option>
                        </select>
                    </div>

                    {{-- 4. Thông báo tính năng Chống trùng lặp --}}
                    <div class="alert alert-primary bg-primary-subtle border-primary-subtle rounded-3 p-3 mb-0 text-xs">
                        <div class="d-flex gap-2.5">
                            <i class="fa-solid fa-shield-halved text-secondary fs-5 mt-0.5"></i>
                            <div>
                                <strong class="text-primary d-block mb-1">Cơ chế Tự động Chống Trùng Lặp 100%</strong>
                                <span>Hệ thống tự động trích xuất toàn bộ câu hỏi đã có của bài học này và chuyển vào Prompt yêu cầu Gemini AI không được tạo trùng hoặc tương tự về nội dung. Các câu hỏi mới sẽ được nối thêm vào đề thi hiện tại.</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top py-2.5 px-4 bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-outline-secondary px-3 py-1.5 text-sm" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-warning px-4 py-1.5 text-sm fw-semibold">
                        <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Bắt đầu sinh đề AI ngay
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


{{-- ══════════════════════════════════════════════════════════════
     JAVASCRIPT: TABS ĐIỀU HƯỚNG & HỖ TRỢ MODALS
══════════════════════════════════════════════════════════════ --}}
@push('scripts')
<script>
    /**
     * Cập nhật URL khi chuyển tab mà không reload trang
     */
    function updateTabUrl(tabKey) {
        const url = new URL(window.location);
        url.searchParams.set('tab', tabKey);
        window.history.replaceState({}, '', url);
    }

    /**
     * Chuyển tab từ nút bấm nội dung (vd: bấm thẻ thống kê KPI)
     */
    function switchToTab(tabKey) {
        const targetBtn = document.getElementById('btn-tab-' + tabKey);
        if (targetBtn) {
            const tabInstance = new bootstrap.Tab(targetBtn);
            tabInstance.show();
            updateTabUrl(tabKey);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }

    /**
     * Mở Modal Soạn Đề Thủ Công và gán bài học được chọn
     */
    function moModalSoanThuCong(idBaiHoc, tenBaiHoc) {
        const select = document.getElementById('selectBaiHocThuCong');
        if (select) {
            select.value = idBaiHoc;
        }
        const inputTieuDe = document.getElementById('inputTieuDeThuCong');
        if (inputTieuDe && (!inputTieuDe.value || inputTieuDe.value.includes('Đề kiểm tra trắc nghiệm:'))) {
            inputTieuDe.value = 'Đề kiểm tra trắc nghiệm: ' + tenBaiHoc;
        }
        const modalEl = document.getElementById('modalTaoDeThuCong');
        if (modalEl) {
            const modal = new bootstrap.Modal(modalEl);
            modal.show();
        }
    }

    /**
     * Mở Modal Sinh Đề AI và gán bài học được chọn
     */
    function moModalSinhDeAi(idBaiHoc, tenBaiHoc) {
        const select = document.getElementById('selectBaiHocAi');
        if (select) {
            select.value = idBaiHoc;
        }
        const modalEl = document.getElementById('modalSinhDeAiThongMinh');
        if (modalEl) {
            const modal = new bootstrap.Modal(modalEl);
            modal.show();
        }
    }

    /**
     * Động hóa thêm câu hỏi thủ công
     */
    let cauHoiIndex = 1;

    function themCauHoiThuCong() {
        const container = document.getElementById('containerCauHoiThuCong');
        if (!container) return;

        const idx = cauHoiIndex++;
        const questionHtml = `
            <div class="card border rounded-3 p-3.5 mb-3 bg-light-subtle cau-hoi-block" id="cauHoiBlock_${idx}">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="badge bg-primary text-white px-2.5 py-1 text-xs fw-semibold">
                        Câu hỏi ${idx + 1}
                    </span>
                    <button type="button" class="btn btn-sm btn-outline-danger border-0 px-2 py-0.5 text-xs" onclick="xoaCauHoiThuCong(${idx})" title="Xóa câu hỏi này">
                        <i class="fa-solid fa-trash-can me-1"></i> Xóa
                    </button>
                </div>
                <div class="mb-2.5">
                    <label class="form-label text-xs fw-bold text-dark mb-1">Nội dung câu hỏi <span class="text-danger">*</span></label>
                    <textarea name="cau_hoi[${idx}][noi_dung]" rows="2" class="form-control form-control-sm rounded-3" placeholder="Nhập nội dung câu hỏi..." required></textarea>
                </div>
                <label class="form-label text-xs fw-bold text-dark mb-1">4 Phương án (Tích chọn nút tròn để đánh dấu đáp án đúng) <span class="text-danger">*</span></label>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <div class="input-group input-group-sm">
                            <div class="input-group-text bg-white">
                                <input class="form-check-input mt-0" type="radio" name="cau_hoi[${idx}][dap_an_dung]" value="A" checked required title="Chọn làm đáp án đúng">
                                <span class="ms-1.5 fw-bold text-dark text-xs">A.</span>
                            </div>
                            <input type="text" name="cau_hoi[${idx}][phuong_an][A]" class="form-control" placeholder="Phương án A..." required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="input-group input-group-sm">
                            <div class="input-group-text bg-white">
                                <input class="form-check-input mt-0" type="radio" name="cau_hoi[${idx}][dap_an_dung]" value="B" required title="Chọn làm đáp án đúng">
                                <span class="ms-1.5 fw-bold text-dark text-xs">B.</span>
                            </div>
                            <input type="text" name="cau_hoi[${idx}][phuong_an][B]" class="form-control" placeholder="Phương án B..." required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="input-group input-group-sm">
                            <div class="input-group-text bg-white">
                                <input class="form-check-input mt-0" type="radio" name="cau_hoi[${idx}][dap_an_dung]" value="C" required title="Chọn làm đáp án đúng">
                                <span class="ms-1.5 fw-bold text-dark text-xs">C.</span>
                            </div>
                            <input type="text" name="cau_hoi[${idx}][phuong_an][C]" class="form-control" placeholder="Phương án C..." required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="input-group input-group-sm">
                            <div class="input-group-text bg-white">
                                <input class="form-check-input mt-0" type="radio" name="cau_hoi[${idx}][dap_an_dung]" value="D" required title="Chọn làm đáp án đúng">
                                <span class="ms-1.5 fw-bold text-dark text-xs">D.</span>
                            </div>
                            <input type="text" name="cau_hoi[${idx}][phuong_an][D]" class="form-control" placeholder="Phương án D..." required>
                        </div>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label text-xs fw-bold text-dark mb-1">Mức độ khó</label>
                        <select name="cau_hoi[${idx}][muc_do_kho]" class="form-select form-select-sm rounded-3">
                            <option value="de">Dễ (Nhận biết)</option>
                            <option value="trung_binh" selected>Trung bình (Thông hiểu)</option>
                            <option value="kho">Khó (Vận dụng)</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label text-xs fw-bold text-dark mb-1">Giải thích đáp án</label>
                        <input type="text" name="cau_hoi[${idx}][giai_thich]" class="form-control form-control-sm rounded-3" placeholder="Giải thích vì sao đáp án này đúng...">
                    </div>
                </div>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', questionHtml);
    }

    function xoaCauHoiThuCong(idx) {
        const el = document.getElementById('cauHoiBlock_' + idx);
        if (el) {
            el.remove();
        }
    }

    // Tự động kiểm tra URL khi tải trang
    document.addEventListener('DOMContentLoaded', function () {
        const urlParams = new URLSearchParams(window.location.search);
        const tabParam = urlParams.get('tab');
        if (tabParam && ['tong-quan', 'khoa-hoc', 'de-thi', 'ket-qua', 'duyet-hoc-vien'].includes(tabParam)) {
            const targetBtn = document.getElementById('btn-tab-' + tabParam);
            if (targetBtn && !targetBtn.classList.contains('active')) {
                const tabInstance = new bootstrap.Tab(targetBtn);
                tabInstance.show();
            }
        }

        // Dừng video khi đóng modal xem trước video
        document.querySelectorAll('.modal-preview-video').forEach(function (modal) {
            modal.addEventListener('hidden.bs.modal', function () {
                const iframe = this.querySelector('iframe');
                if (iframe) {
                    const temp = iframe.src;
                    iframe.src = '';
                    iframe.src = temp;
                }
                const video = this.querySelector('video');
                if (video) {
                    video.pause();
                }
            });
        });
    });
</script>
@endpush

@endsection

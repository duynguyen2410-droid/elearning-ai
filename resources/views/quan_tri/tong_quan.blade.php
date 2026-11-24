@extends('layouts.khung')

@section('title', 'Trung Tâm Quản Trị Hệ Thống - EduMind AI')
@section('container_class', 'container-fluid px-4')

@section('content')

@push('styles')
<link href="{{ asset('css/dashboard.css') }}?v={{ filemtime(public_path('css/dashboard.css')) }}" rel="stylesheet">
@endpush


<div class="dash-wrap">
    <div class="container-fluid px-4">
        <div class="dash-grid">

            @php
                $menuQuanTri = [
                    ['id' => 'tong-quan', 'label' => 'Tổng quan hệ thống', 'icon' => 'fa-solid fa-chart-pie'],
                    ['id' => 'khoa-hoc', 'label' => 'Khóa học', 'icon' => 'fa-solid fa-book-open', 'count' => $danhSachKhoaHoc->count()],
                    ['id' => 'de-thi', 'label' => 'Giám sát đề thi', 'icon' => 'fa-solid fa-wand-magic-sparkles', 'count' => $tatCaDeThi->count()],
                    ['id' => 'tai-khoan', 'label' => 'Người dùng', 'icon' => 'fa-solid fa-users-gear', 'count' => $tongTaiKhoan],
                ];
            @endphp
            <x-dash.sidebar :items="$menuQuanTri" :active="$activeTab" role="Quản trị viên" label="Bảng điều khiển" menu-id="adminMenuTab" />

            <div class="dash-main">
                <div class="tab-content" id="adminMenuTabContent">


                    {{-- ══════════════════════════════════════════════════════
                         TAB 1: TỔNG QUAN HỆ THỐNG
                    ══════════════════════════════════════════════════════ --}}
                    <div class="tab-pane fade {{ $activeTab === 'tong-quan' ? 'show active' : '' }}" 
                         id="pane-tab-tong-quan" 
                         role="tabpanel" 
                         aria-labelledby="btn-tab-tong-quan">

                        {{-- 1. Tiêu đề trang --}}
                        <x-dash.page-header
                            :title="'Xin chào, ' . (Auth::user()->ho_va_ten ?? 'Quản trị viên')"
                            text="Theo dõi số liệu toàn hệ thống, quản lý danh mục, khóa học, tài khoản và giám sát đề thi do AI sinh." />

                        @php
                            // Đề được tính là "có câu hỏi do AI sinh" khi ít nhất một câu có nguồn ai_tao (Giảng viên sinh) hoặc ai_sinh (Học viên sinh)
                            $soDeCoCauAi = $tatCaDeThi->filter(function ($de) {
                                return $de->danhSachCauHoi->contains(fn ($c) => in_array($c->nguon_goc_cau_hoi, ['ai_tao', 'ai_sinh'], true));
                            })->count();
                            $soKhoaXuatBan = $danhSachKhoaHoc->where('trang_thai_xuat_ban', 'xuat_ban')->count();
                        @endphp

                        {{-- 2. Bộ 3 thẻ thống kê --}}
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <x-dash.stat label="Khóa học" :value="number_format($tongKhoaHoc)"
                                    :hint="$soKhoaXuatBan . ' đã xuất bản'" action="Quản lý" tab="khoa-hoc" />
                            </div>
                            <div class="col-md-4">
                                <x-dash.stat label="Tài khoản học viên" :value="number_format($tongHocVien)"
                                    :hint="'Trên tổng ' . number_format($tongTaiKhoan) . ' tài khoản'" action="Xem danh sách" tab="tai-khoan" />
                            </div>
                            <div class="col-md-4">
                                <x-dash.stat label="Đề thi" :value="number_format($tongDeThi)"
                                    :hint="'Trong đó ' . number_format($soDeCoCauAi) . ' đề có câu hỏi do AI sinh'" action="Giám sát" tab="de-thi" />
                            </div>
                        </div>

                        {{-- 3. Bảng Đề thi gần đây & Học viên mới nhất --}}
                        <div class="row g-4">
                            {{-- Cột trái: Đề thi gần đây --}}
                            <div class="col-xl-7">
                                <div class="card-panel h-100">
                                    <div class="card-panel-header">
                                        <h2 class="dash-panel-title">Đề thi gần đây</h2>
                                        <button type="button" class="dash-link" onclick="switchToTab('de-thi')">Xem tất cả <span aria-hidden="true">→</span></button>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th class="ps-3">Đề thi</th>
                                                    <th>Bài học</th>
                                                    <th>Số câu</th>
                                                    <th class="text-end pe-3">Lượt thi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse ($deThiGanDay as $dt)
                                                    <tr>
                                                        <td class="ps-3">
                                                            <div class="fw-semibold text-dark mb-0.5 d-flex align-items-center gap-1.5 flex-wrap">
                                                                <span>{{ $dt->tieu_de_de_thi }}</span>
                                                                @if(($dt->loai_de_thi ?? 'chinh_thuc') === 'chinh_thuc')
                                                                    <span class="dash-tag">
                                                                        Đề chính thức
                                                                    </span>
                                                                @else
                                                                    <span class="dash-tag dash-tag--warn">
                                                                        Đề học viên tự ôn
                                                                    </span>
                                                                @endif
                                                            </div>
                                                            <span class="text-xs text-muted">
                                                                <i class="fa-regular fa-clock me-1"></i>{{ $dt->thoi_luong_lam_bai_phut ?? 15 }}p
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <div class="text-xs text-dark fw-medium">
                                                                {{ $dt->baiHoc->tieu_de_bai_hoc ?? 'Bài học chung' }}
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span class="badge-quiz-stat">
                                                                <i class="fa-solid fa-list-check text-secondary"></i> {{ $dt->danh_sach_cau_hoi_count ?? $dt->cau_hoi_count ?? ($dt->danhSachCauHoi ? $dt->danhSachCauHoi->count() : 0) }} câu
                                                            </span>
                                                        </td>
                                                        <td class="text-end pe-3">
                                                            <span class="badge-quiz-stat">
                                                                <i class="fa-solid fa-user-check text-secondary"></i> {{ $dt->danh_sach_luot_lam_bai_count ?? $dt->luot_lam_bai_thi_count ?? $dt->luot_lam_bai_count ?? ($dt->danhSachLuotLamBai ? $dt->danhSachLuotLamBai->count() : 0) }} lượt
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="4" class="text-center py-4 text-muted small">
                                                            Chưa có đề thi nào. Đề thi xuất hiện khi giảng viên soạn hoặc sinh đề cho một bài học.
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            {{-- Cột phải: Học viên mới đăng ký --}}
                            <div class="col-xl-5">
                                <div class="card-panel">
                                    <div class="card-panel-header">
                                        <h2 class="dash-panel-title">Học viên mới nhất</h2>
                                        <button type="button" class="dash-link" onclick="switchToTab('tai-khoan')">Xem tất cả <span aria-hidden="true">→</span></button>
                                    </div>
                                    <div class="p-3">
                                        @forelse ($hocVienMoiNhat as $hv)
                                            <div class="d-flex align-items-center justify-content-between p-2 rounded-3 hover-bg mb-1">
                                                <div class="d-flex align-items-center gap-2.5 overflow-hidden">
                                                    <div class="dash-avatar" style="width: 36px; height: 36px;">
                                                        {{ mb_substr($hv->ho_va_ten ?? 'H', 0, 1) }}
                                                    </div>
                                                    <div class="overflow-hidden">
                                                        <div class="fw-semibold text-dark text-truncate small" title="{{ $hv->ho_va_ten }}">
                                                            {{ $hv->ho_va_ten ?? 'Học viên' }}
                                                        </div>
                                                        <div class="text-muted text-xs text-truncate" title="{{ $hv->dia_chi_email }}">
                                                            {{ $hv->dia_chi_email }}
                                                        </div>
                                                    </div>
                                                </div>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle text-xs flex-shrink-0 ms-2">
                                                    Học viên
                                                </span>
                                            </div>
                                        @empty
                                            <div class="text-center py-4 text-muted small">
                                                <p class="mb-1">Chưa có học viên nào đăng ký.</p>
                                                <button type="button" class="dash-link" onclick="switchToTab('tai-khoan')">Thêm tài khoản học viên <span aria-hidden="true">→</span></button>
                                            </div>
                                        @endforelse
                                    </div>
                                </div>

                                {{-- Trạng thái trợ lý AI: chỉ đọc từ cấu hình, tuyệt đối không hiển thị giá trị khóa API --}}
                                <x-dash.panel title="Trợ lý AI" class="mt-4">
                                    <dl class="dash-ai mb-0">
                                        <div class="dash-ai-row">
                                            <dt>Mô hình mặc định</dt>
                                            <dd>{{ config('services.gemini.model') }}</dd>
                                        </div>
                                        <div class="dash-ai-row">
                                            <dt>Khóa API</dt>
                                            <dd>{{ filled(config('services.gemini.key')) ? 'Đã cấu hình' : 'Chưa cấu hình' }}</dd>
                                        </div>
                                    </dl>
                                </x-dash.panel>
                            </div>
                        </div>

                    </div>


                    {{-- ══════════════════════════════════════════════════════
                         TAB 2: DANH MỤC & KHÓA HỌC
                    ══════════════════════════════════════════════════════ --}}
                    <div class="tab-pane fade {{ $activeTab === 'khoa-hoc' ? 'show active' : '' }}" 
                         id="pane-tab-khoa-hoc" 
                         role="tabpanel" 
                         aria-labelledby="btn-tab-khoa-hoc">

                        {{-- Tiêu đề Tab & Nút thêm danh mục --}}
                        <x-dash.page-header tag="h2" title="Quản lý danh mục và khóa học" text="Quản lý các danh mục phân loại và kiểm duyệt xuất bản các khóa học trong hệ thống.">
<button type="button" class="btn btn-primary px-3.5 py-2 btn-sm fw-semibold d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalThemDanhMuc">
                            <i class="fa-solid fa-folder-plus"></i>
                            <span>Thêm danh mục mới</span>
                            </button>
                        </x-dash.page-header>

                        {{-- 1. Lưới Thẻ Danh Mục (ĐÃ SỬA LỖI - Gọn đẹp, không còn thanh / và icon khóa) --}}
                        <div class="card border-0 rounded-4 mb-4">
                            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                                <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                                    <i class="fa-solid fa-layer-group text-secondary"></i> Danh mục khóa học trong hệ thống
                                </h6>
                                <span class="badge bg-light text-muted border px-2.5 py-1 text-xs">{{ $danhSachDanhMuc->count() }} danh mục</span>
                            </div>
                            <div class="card-body p-4">
                                <div class="row g-3">
                                    @forelse ($danhSachDanhMuc as $dm)
                                        <div class="col-md-6 col-xl-4">
                                            <div class="category-box-card">
                                                <div class="d-flex align-items-start gap-3">
                                                    @if($dm->hinh_anh && file_exists(public_path($dm->hinh_anh)))
                                                        <img src="{{ asset($dm->hinh_anh) }}" alt="{{ $dm->ten_danh_muc }}" class="rounded-3 border flex-shrink-0" style="width: 44px; height: 44px; object-fit: cover;">
                                                    @else
                                                        <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                                                            <i class="fa-solid fa-layer-group"></i>
                                                        </div>
                                                    @endif
                                                    <div class="flex-grow-1 overflow-hidden">
                                                        <div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-1.5">
                                                            <h6 class="flex-grow-1 fw-bold text-dark text-break text-wrap category-name-full mb-0" style="font-size: 0.96rem; line-height: 1.45; word-break: break-word; overflow-wrap: break-word; white-space: normal;">
                                                                {{ $dm->ten_danh_muc }}
                                                            </h6>
                                                            <div class="d-flex align-items-center gap-2 flex-shrink-0 ms-auto">
                                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle text-xs px-2.5 py-1 fw-semibold">
                                                                    {{ $dm->danh_sach_khoa_hoc_count ?? $dm->khoa_hoc_count ?? 0 }} khóa học
                                                                </span>

                                                                {{-- Nút Chỉnh sửa danh mục --}}
                                                                <button type="button" class="btn btn-sm btn-outline-warning rounded-2 px-2 py-1" data-bs-toggle="modal" data-bs-target="#modalSuaDanhMuc_{{ $dm->id_danh_muc }}" title="Chỉnh sửa danh mục">
                                                                    <i class="bi bi-pencil-square"></i>
                                                                </button>

                                                                {{-- Nút Xóa danh mục --}}
                                                                <form action="{{ route('quan_tri.danh_muc.xoa', $dm->id_danh_muc) }}" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn xóa danh mục này?');" class="d-inline m-0">
                                                                    @csrf
                                                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-2 px-2 py-1" title="Xóa danh mục">
                                                                        <i class="bi bi-trash"></i>
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </div>
                                                        <p class="text-muted text-xs mb-0" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.5;">
                                                            {{ $dm->mo_ta_danh_muc ?: 'Chưa có mô tả cho danh mục này.' }}
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="col-12 text-center py-4 text-muted small">
                                            Chưa có danh mục nào. Hãy bấm "Thêm danh mục mới" ở đầu trang để bắt đầu.
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        {{-- 2. Bảng Danh sách khóa học Trong Hệ Thống --}}
                        <div class="card border-0 rounded-4 overflow-hidden mb-4">
                            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                                        <i class="fa-solid fa-graduation-cap text-secondary"></i> Danh sách khóa học
                                    </h6>
                                    <span class="text-muted text-xs">Kiểm duyệt công khai hoặc tạm ẩn khóa học (Giảng viên chịu trách nhiệm nội dung).</span>
                                </div>
                                <span class="badge bg-light text-muted border px-2.5 py-1 text-xs">{{ $danhSachKhoaHoc->count() }} khóa</span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-4" style="width: 70px;">ID</th>
                                            <th>Khóa học & Danh mục</th>
                                            <th>Giảng viên</th>
                                            <th>Chương / Bài</th>
                                            <th>Trạng thái xuất bản</th>
                                            <th class="text-center" style="width: 230px;">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($danhSachKhoaHoc as $kh)
                                            <tr>
                                                <td class="ps-4 fw-semibold text-muted text-xs">#{{ $kh->id_khoa_hoc }}</td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2.5">
                                                        @if($kh->hinh_anh && file_exists(public_path($kh->hinh_anh)))
                                                            <img src="{{ asset($kh->hinh_anh) }}" alt="{{ $kh->tieu_de_khoa_hoc }}" class="rounded-2 flex-shrink-0 border" style="width: 44px; height: 44px; object-fit: cover;">
                                                        @else
                                                            <div class="rounded-2 bg-light text-primary border d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px;">
                                                                <i class="fa-solid fa-graduation-cap fs-6"></i>
                                                            </div>
                                                        @endif
                                                        <div>
                                                            <div class="fw-bold text-dark mb-0.5" title="{{ $kh->tieu_de_khoa_hoc }}">
                                                                {{ $kh->tieu_de_khoa_hoc }}
                                                            </div>
                                                            <div class="d-flex align-items-center gap-2 text-xs">
                                                                <span class="badge bg-light text-primary border">
                                                                    {{ $kh->danhMuc->ten_danh_muc ?? 'Chung' }}
                                                                </span>
                                                                <span class="text-muted">
                                                                    <i class="fa-regular fa-clock me-1"></i>{{ $kh->tong_thoi_luong_phut ?? 120 }}p
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="dash-avatar" style="width: 30px; height: 30px;">
                                                            {{ mb_substr($kh->giangVien->ho_va_ten ?? 'G', 0, 1) }}
                                                        </div>
                                                        <div class="overflow-hidden">
                                                            <div class="fw-semibold text-dark text-xs text-truncate" style="max-width: 140px;">
                                                                {{ $kh->giangVien->ho_va_ten ?? 'Chưa gán' }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="text-xs text-dark fw-medium">{{ $kh->danh_sach_chuong_muc_count ?? 0 }} chương</span>
                                                    <span class="text-muted text-xs"> • {{ $kh->danh_sach_bai_hoc_count ?? 0 }} bài</span>
                                                </td>
                                                <td>
                                                    @if (($kh->trang_thai_xuat_ban ?? '') === 'xuat_ban' || ($kh->trang_thai_xuat_ban ?? '') === 'cong_khai' || ($kh->trang_thai_xuat_ban ?? '') === '1')
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 text-xs fw-semibold">
                                                            <i class="fa-solid fa-circle-check me-1"></i> Đã xuất bản
                                                        </span>
                                                    @else
                                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2.5 py-1 text-xs fw-semibold">
                                                            <i class="fa-solid fa-clock-rotate-left me-1"></i> Chờ duyệt
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                                        {{-- Nút Sửa khóa học & ảnh thumbnail --}}
                                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-2 px-2 py-1 text-nowrap" data-bs-toggle="modal" data-bs-target="#modalSuaKhoaHocAdmin_{{ $kh->id_khoa_hoc }}" title="Sửa thông tin và ảnh khóa học">
                                                            <i class="fa-solid fa-pen-to-square text-xs me-1"></i> Sửa
                                                        </button>

                                                        {{-- Nút Phân công Giảng viên --}}
                                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-2 px-2 py-1 text-nowrap" data-bs-toggle="modal" data-bs-target="#modalPhanCongGiangVien_{{ $kh->id_khoa_hoc }}" title="Phân công Giảng viên phụ trách">
                                                            <i class="fa-solid fa-user-gear text-xs me-1"></i> Phân công GV
                                                        </button>

                                                        {{-- Nút bật / tắt duyệt xuất bản --}}
                                                        <form action="{{ route('quan_tri.khoa_hoc.duyet', $kh->id_khoa_hoc) }}" method="POST" class="m-0">
                                                            @csrf
                                                            @if (($kh->trang_thai_xuat_ban ?? '') === 'xuat_ban' || ($kh->trang_thai_xuat_ban ?? '') === 'cong_khai' || ($kh->trang_thai_xuat_ban ?? '') === '1')
                                                                <input type="hidden" name="trang_thai" value="cho_duyet">
                                                                <button type="submit" class="btn btn-sm btn-outline-warning rounded-2 px-2 py-1 text-nowrap" title="Tạm ẩn khóa học khỏi công khai">
                                                                    <i class="fa-solid fa-eye-slash text-xs"></i> Ẩn
                                                                </button>
                                                            @else
                                                                <input type="hidden" name="trang_thai" value="xuat_ban">
                                                                <button type="submit" class="btn btn-sm btn-outline-success rounded-2 px-2 py-1 text-nowrap" title="Duyệt xuất bản công khai">
                                                                    <i class="fa-solid fa-check text-xs"></i> Duyệt
                                                                </button>
                                                            @endif
                                                        </form>

                                                        {{-- Nút Xóa khóa học --}}
                                                        <form action="{{ route('quan_tri.khoa_hoc.xoa', $kh->id_khoa_hoc) }}" method="POST" onsubmit="return confirm('CẢNH BÁO: Xóa khóa học \'{{ $kh->tieu_de_khoa_hoc }}\' sẽ xóa toàn bộ chương mục, bài học và đề thi liên quan. Bạn có chắc chắn?');" class="m-0">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-2 px-2 py-1" title="Xóa khóa học">
                                                                <i class="fa-solid fa-trash-can text-xs"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-4 text-muted small">
                                                    Chưa có khóa học nào được đăng ký trong hệ thống.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>


                    {{-- ══════════════════════════════════════════════════════
                         TAB 3: GIÁM SÁT ĐỀ THI AI
                    ══════════════════════════════════════════════════════ --}}
                    <div class="tab-pane fade {{ $activeTab === 'de-thi' ? 'show active' : '' }}" 
                         id="pane-tab-de-thi" 
                         role="tabpanel" 
                         aria-labelledby="btn-tab-de-thi">

                        {{-- Tiêu đề Tab --}}
                        <x-dash.page-header tag="h2" title="Giám sát đề thi" text="Quản lý chất lượng câu hỏi sinh tự động từ Gemini AI, thi thử nghiệm và xóa đề thi lỗi.">
<span class="dash-num">{{ number_format($tongSoCauHoi) }} câu hỏi</span>
                            <span class="dash-num">{{ number_format($tongSoLuotThi) }} lượt thi</span>
                        </x-dash.page-header>

                        {{-- Bảng Toàn Bộ Đề Thi AI --}}
                        <div class="card border-0 rounded-4 overflow-hidden mb-4">
                            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                                        <i class="fa-solid fa-list-ol text-secondary"></i> Toàn bộ đề thi trong hệ thống
                                    </h6>
                                    <span class="text-muted text-xs">Soi chi tiết từng phương án câu hỏi hoặc dọn dẹp các đề thi trùng lặp.</span>
                                </div>
                                <span class="badge bg-light text-muted border px-2.5 py-1 text-xs">{{ $tatCaDeThi->count() }} đề thi</span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-4" style="width: 70px;">ID</th>
                                            <th>Tên đề thi trắc nghiệm</th>
                                            <th>Bài học & Khóa học</th>
                                            <th>Thời lượng</th>
                                            <th>Số câu</th>
                                            <th>Lượt thi</th>
                                            <th class="text-center" style="width: 150px;">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($tatCaDeThi as $dt)
                                            <tr>
                                                <td class="ps-4 fw-semibold text-muted text-xs">#{{ $dt->id_de_thi }}</td>
                                                <td>
                                                    <div class="fw-bold text-dark mb-0.5 d-flex align-items-center gap-1.5 flex-wrap">
                                                        <span>{{ $dt->tieu_de_de_thi }}</span>
                                                        @if(($dt->loai_de_thi ?? 'chinh_thuc') === 'chinh_thuc')
                                                            <span class="dash-tag">
                                                                <i class="fa-solid fa-award me-1"></i>Đề chính thức
                                                            </span>
                                                        @else
                                                            <span class="dash-tag dash-tag--warn">
                                                                <i class="fa-solid fa-brain me-1"></i>Đề học viên tự ôn
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="text-muted text-xs">
                                                        Điểm đạt: <strong class="text-dark">{{ $dt->diem_so_qua_mon ?? 5 }}/{{ $dt->diem_so_toi_da ?? 10 }}</strong>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-dark text-xs mb-0.5">
                                                        <i class="fa-solid fa-book-bookmark text-secondary me-1"></i>
                                                        {{ $dt->baiHoc->tieu_de_bai_hoc ?? 'Bài học liên kết' }}
                                                    </div>
                                                    <div class="text-muted text-xs">
                                                        {{ $dt->baiHoc->chuongMuc->khoaHoc->tieu_de_khoa_hoc ?? '' }}
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge-quiz-stat">
                                                        <i class="fa-regular fa-clock text-muted"></i> {{ $dt->thoi_luong_lam_bai_phut ?? 15 }} phút
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge-quiz-stat">
                                                        <i class="fa-solid fa-list-check text-secondary"></i> {{ $dt->danh_sach_cau_hoi_count ?? $dt->cau_hoi_count ?? ($dt->danhSachCauHoi ? $dt->danhSachCauHoi->count() : 0) }} câu
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge-quiz-stat">
                                                        <i class="fa-solid fa-user-check text-secondary"></i> {{ $dt->danh_sach_luot_lam_bai_count ?? $dt->luot_lam_bai_thi_count ?? $dt->luot_lam_bai_count ?? ($dt->danhSachLuotLamBai ? $dt->danhSachLuotLamBai->count() : 0) }} lượt
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                                        {{-- Nút Soi câu hỏi trong modal --}}
                                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-2 px-2 py-1" data-bs-toggle="modal" data-bs-target="#modalDetailQuiz{{ $dt->id_de_thi }}" title="Xem chi tiết câu hỏi">
                                                            <i class="fa-solid fa-eye text-xs"></i>
                                                        </button>

                                                        {{-- Nút Thi thử --}}
                                                        <a href="{{ route('quiz.take', $dt->id_de_thi) }}" target="_blank" class="btn btn-sm btn-outline-success rounded-2 px-2 py-1" title="Vào thi thử nghiệm">
                                                            <i class="fa-solid fa-play text-xs"></i>
                                                        </a>

                                                        {{-- Nút Xóa đề thi --}}
                                                        <form action="{{ route('quan_tri.de_thi.xoa', $dt->id_de_thi) }}" method="POST" onsubmit="return confirm('CẢNH BÁO: Xóa đề thi \'{{ $dt->tieu_de_de_thi }}\' sẽ xóa toàn bộ câu hỏi và kết quả thi của học viên. Bạn có chắc chắn?');" class="m-0">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-2 px-2 py-1" title="Xóa đề thi này">
                                                                <i class="fa-solid fa-trash-can text-xs"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7" class="text-center py-4 text-muted small">
                                                    Chưa có đề thi nào. Đề thi xuất hiện khi giảng viên soạn hoặc sinh đề cho một bài học.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>


                    {{-- ══════════════════════════════════════════════════════
                         TAB 4: QUẢN LÝ TÀI KHOẢN
                    ══════════════════════════════════════════════════════ --}}
                    <div class="tab-pane fade {{ $activeTab === 'tai-khoan' ? 'show active' : '' }}" 
                         id="pane-tab-tai-khoan" 
                         role="tabpanel" 
                         aria-labelledby="btn-tab-tai-khoan">

                        {{-- Tiêu đề Tab & Nút thêm người dùng --}}
                        <x-dash.page-header tag="h2" title="Người dùng" text="Tìm, xem và quản lý tài khoản học viên, giảng viên và quản trị viên.">
                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalThemTaiKhoan">
                                <i class="fa-solid fa-user-plus" aria-hidden="true"></i> Thêm tài khoản
                            </button>
                        </x-dash.page-header>

                        {{-- 4 thẻ đếm tài khoản theo vai trò --}}
                        <div class="row g-3 mb-4">
                            <div class="col-sm-6 col-md-3"><x-dash.stat label="Tổng người dùng" :value="number_format($tongTaiKhoan)" /></div>
                            <div class="col-sm-6 col-md-3"><x-dash.stat label="Học viên" :value="number_format($soLuongHocVien)" /></div>
                            <div class="col-sm-6 col-md-3"><x-dash.stat label="Giảng viên" :value="number_format($soLuongGiangVien)" /></div>
                            <div class="col-sm-6 col-md-3"><x-dash.stat label="Quản trị viên" :value="number_format($soLuongAdmin)" /></div>
                        </div>

                        {{-- Bộ lọc chạy ở máy chủ (GET): tìm theo tên/email, lọc vai trò và trạng thái --}}
                        <form method="GET" action="{{ route('quan_tri.tong_quan') }}" class="dash-filter" role="search" aria-label="Tìm và lọc người dùng">
                            <input type="hidden" name="tab" value="tai-khoan">
                            <div class="dash-filter-field dash-filter-field--grow">
                                <label for="nguoiDungTuKhoa" class="form-label">Tìm theo tên hoặc email</label>
                                <input type="search" id="nguoiDungTuKhoa" name="q" value="{{ $locNguoiDung['q'] }}" maxlength="100" class="form-control" placeholder="Ví dụ: Nguyễn hoặc @gmail.com">
                            </div>
                            <div class="dash-filter-field">
                                <label for="nguoiDungVaiTro" class="form-label">Vai trò</label>
                                <select id="nguoiDungVaiTro" name="vai_tro" class="form-select">
                                    <option value="">Tất cả vai trò</option>
                                    @foreach (\App\Models\User::VAI_TRO as $ma => $ten)
                                        <option value="{{ $ma }}" @selected($locNguoiDung['vai_tro'] === $ma)>{{ $ten }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="dash-filter-field">
                                <label for="nguoiDungTrangThai" class="form-label">Trạng thái</label>
                                <select id="nguoiDungTrangThai" name="trang_thai" class="form-select">
                                    <option value="">Tất cả trạng thái</option>
                                    @foreach (\App\Models\User::TRANG_THAI as $ma => $ten)
                                        <option value="{{ $ma }}" @selected($locNguoiDung['trang_thai'] === $ma)>{{ $ten }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="dash-filter-actions">
                                <button type="submit" class="btn btn-primary">Lọc</button>
                                @if ($locNguoiDung['q'] !== '' || $locNguoiDung['vai_tro'] !== null || $locNguoiDung['trang_thai'] !== null)
                                    <a href="{{ route('quan_tri.tong_quan', ['tab' => 'tai-khoan']) }}" class="btn btn-outline-secondary">Xóa bộ lọc</a>
                                @endif
                            </div>
                        </form>

                        {{-- Bảng người dùng --}}
                        <x-dash.panel title="Danh sách người dùng" icon="fa-solid fa-address-book" flush>
                            <p class="dash-panel-sub" id="nguoiDungDem" role="status">
                                @if ($danhSachTaiKhoan->total() > 0)
                                    Hiển thị {{ $danhSachTaiKhoan->firstItem() }}–{{ $danhSachTaiKhoan->lastItem() }} trên {{ number_format($danhSachTaiKhoan->total()) }} tài khoản
                                @else
                                    Không có tài khoản nào khớp
                                @endif
                            </p>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th scope="col" class="ps-4">Họ tên</th>
                                            <th scope="col">Email</th>
                                            <th scope="col">Vai trò</th>
                                            <th scope="col">Trạng thái</th>
                                            <th scope="col">Đăng nhập cuối</th>
                                            <th scope="col" class="text-end pe-4">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($danhSachTaiKhoan as $u)
                                            <tr>
                                                <td class="ps-4">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <span class="dash-avatar" aria-hidden="true">{{ mb_substr($u->ho_va_ten ?? 'U', 0, 1) }}</span>
                                                        <div class="min-w-0">
                                                            <a href="{{ route('quan_tri.nguoi_dung.chi_tiet', $u->id_nguoi_dung) }}" class="dash-name-link">{{ $u->ho_va_ten ?? 'Chưa cập nhật' }}</a>
                                                            @if ((int) $u->id_nguoi_dung === (int) Auth::id())
                                                                <span class="dash-sub d-block">Tài khoản của bạn</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="dash-meta-mail">{{ $u->dia_chi_email }}</td>
                                                <td>{{ $u->tenVaiTro() }}</td>
                                                <td>
                                                    @php $ma = $u->trang_thai_tai_khoan ?? 'kich_hoat' @endphp
                                                    <span class="dash-tag {{ $ma === 'kich_hoat' ? '' : ($ma === 'tam_khoa' ? 'dash-tag--warn' : 'dash-tag--danger') }}">{{ $u->tenTrangThai() }}</span>
                                                </td>
                                                <td class="dash-meta-mail">
                                                    {{ $u->thoi_diem_dang_nhap_cuoi ? \Carbon\Carbon::parse($u->thoi_diem_dang_nhap_cuoi)->format('H:i d/m/Y') : 'Chưa đăng nhập' }}
                                                </td>
                                                <td class="text-end pe-4">
                                                    <div class="d-inline-flex gap-2">
                                                        <a href="{{ route('quan_tri.nguoi_dung.chi_tiet', $u->id_nguoi_dung) }}" class="btn btn-sm btn-outline-secondary" aria-label="Xem chi tiết {{ $u->ho_va_ten }}">Chi tiết</a>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="dash-empty">
                                                    <p>Không có người dùng nào khớp bộ lọc.</p>
                                                    @if ($locNguoiDung['q'] !== '' || $locNguoiDung['vai_tro'] !== null || $locNguoiDung['trang_thai'] !== null)
                                                        <a class="dash-link" href="{{ route('quan_tri.tong_quan', ['tab' => 'tai-khoan']) }}">Xóa bộ lọc</a>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            @if ($danhSachTaiKhoan->hasPages())
                                <div class="dash-pager">{{ $danhSachTaiKhoan->links('pagination::bootstrap-4') }}</div>
                            @endif
                        </x-dash.panel>

                        {{-- Nhật ký quản trị: 20 thao tác gần nhất --}}
                        <x-dash.panel title="Nhật ký quản trị" icon="fa-solid fa-clock-rotate-left" flush class="mt-4">
                            <p class="dash-panel-sub">20 thao tác gần nhất lên tài khoản. Nhật ký không lưu mật khẩu.</p>
                            @if ($nhatKy->isEmpty())
                                <p class="dash-empty"><span>Chưa có thao tác nào được ghi lại.</span></p>
                            @else
                                <div class="table-responsive">
                                    <table class="table align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th scope="col" class="ps-4">Thời điểm</th>
                                                <th scope="col">Quản trị viên</th>
                                                <th scope="col">Hành động</th>
                                                <th scope="col">Tài khoản bị tác động</th>
                                                <th scope="col" class="pe-4">Thay đổi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($nhatKy as $dong)
                                                @php
                                                    $cu = json_decode((string) $dong->gia_tri_cu, true) ?: [];
                                                    $tenMuc = $tenTheoId[$dong->id_nguoi_bi_tac_dong] ?? ($cu['ho_va_ten'] ?? null);
                                                @endphp
                                                <tr>
                                                    <td class="ps-4 dash-meta-mail">{{ \Carbon\Carbon::parse($dong->thoi_diem)->format('H:i d/m/Y') }}</td>
                                                    <td>{{ $tenTheoId[$dong->id_quan_tri] ?? ('Tài khoản #' . $dong->id_quan_tri) }}</td>
                                                    <td>{{ $dong->nhanHanhDong() }}</td>
                                                    <td>
                                                        @if (isset($tenTheoId[$dong->id_nguoi_bi_tac_dong]))
                                                            <a class="dash-name-link" href="{{ route('quan_tri.nguoi_dung.chi_tiet', $dong->id_nguoi_bi_tac_dong) }}">{{ $tenMuc }}</a>
                                                        @else
                                                            {{ $tenMuc ?? 'Không rõ' }}@if ($dong->hanh_dong === 'xoa_tai_khoan') <span class="dash-sub">(đã xóa)</span>@endif
                                                        @endif
                                                    </td>
                                                    <td class="pe-4 dash-meta-mail">{{ $dong->moTaThayDoi() ?: '—' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </x-dash.panel>

                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════════
     MODALS HỆ THỐNG (Được render sẵn để thao tác ngay trên trang)
══════════════════════════════════════════════════════════════ --}}

{{-- 1. Modal Thêm danh mục mới --}}
<div class="modal fade" id="modalThemDanhMuc" tabindex="-1" aria-labelledby="modalThemDanhMucLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-bottom py-3">
                <h6 class="modal-title fw-bold text-dark" id="modalThemDanhMucLabel">
                    <i class="fa-solid fa-folder-plus text-secondary me-2"></i> Thêm danh mục khóa học mới
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('quan_tri.danh_muc.them') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark text-sm">Tên danh mục <span class="text-danger">*</span></label>
                        <input type="text" name="ten_danh_muc" class="form-control rounded-3" placeholder="Ví dụ: Trí tuệ nhân tạo, Lập trình Web..." required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Hình ảnh đại diện danh mục</label>
                        <input type="file" name="hinh_anh" class="form-control" accept="image/*">
                        <small class="text-muted">Hỗ trợ file: JPG, PNG, WEBP (tối đa 2MB)</small>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold text-dark text-sm">Mô tả danh mục</label>
                        <textarea name="mo_ta_danh_muc" rows="3" class="form-control rounded-3" placeholder="Nhập tóm tắt mô tả về nhóm khóa học này..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top py-2.5 px-4 bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-outline-secondary px-3 py-1.5 text-sm" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary px-4 py-1.5 text-sm fw-semibold">
                        <i class="fa-solid fa-check me-1"></i> Lưu danh mục
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 1.1 Modals Chỉnh sửa danh mục khóa học --}}
@foreach ($danhSachDanhMuc as $dm)
    <div class="modal fade" id="modalSuaDanhMuc_{{ $dm->id_danh_muc }}" tabindex="-1" aria-labelledby="modalSuaDanhMucLabel_{{ $dm->id_danh_muc }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0">
                <div class="modal-header border-bottom py-3">
                    <h6 class="modal-title fw-bold text-dark text-truncate pe-2" id="modalSuaDanhMucLabel_{{ $dm->id_danh_muc }}">
                        <i class="bi bi-pencil-square text-warning me-2"></i> Chỉnh sửa danh mục: {{ $dm->ten_danh_muc }}
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('quan_tri.danh_muc.cap_nhat', $dm->id_danh_muc) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark text-sm">Tên danh mục <span class="text-danger">*</span></label>
                            <input type="text" name="ten_danh_muc" class="form-control rounded-3" value="{{ $dm->ten_danh_muc }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Hình ảnh đại diện danh mục</label>
                            @if($dm->hinh_anh && file_exists(public_path($dm->hinh_anh)))
                                <div class="mb-2">
                                    <img src="{{ asset($dm->hinh_anh) }}" alt="{{ $dm->ten_danh_muc }}" class="rounded-3 border" style="width: 80px; height: 80px; object-fit: cover;">
                                </div>
                            @endif
                            <input type="file" name="hinh_anh" class="form-control" accept="image/*">
                            <small class="text-muted">Hỗ trợ file: JPG, PNG, WEBP (tối đa 2MB). Để trống nếu không muốn đổi ảnh.</small>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-semibold text-dark text-sm">Mô tả danh mục</label>
                            <textarea name="mo_ta_danh_muc" rows="3" class="form-control rounded-3" placeholder="Nhập tóm tắt mô tả về nhóm khóa học này...">{{ $dm->mo_ta_danh_muc }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top py-2.5 px-4 bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-outline-secondary px-3 py-1.5 text-sm" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary px-4 py-1.5 text-sm fw-semibold">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Lưu thay đổi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

{{-- 2. Modal Thêm tài khoản mới (mật khẩu tạm do hệ thống tạo, hiện một lần ở trang chi tiết) --}}
@php
    $moLaiThem = old('_form') === 'them_tai_khoan';
    $vaiTroThem = $moLaiThem ? (int) old('id_phan_quyen', 3) : 3;
@endphp
<div class="modal fade" id="modalThemTaiKhoan" tabindex="-1" aria-labelledby="modalThemTaiKhoanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" action="{{ route('quan_tri.tai_khoan.them') }}" method="POST" novalidate>
            @csrf
            <input type="hidden" name="_form" value="them_tai_khoan">
            <div class="modal-header">
                <h2 class="modal-title" id="modalThemTaiKhoanLabel">Thêm tài khoản</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="themHoTen" class="form-label">Họ và tên</label>
                    <input type="text" id="themHoTen" name="ho_va_ten" value="{{ $moLaiThem ? old('ho_va_ten') : '' }}" maxlength="150" class="form-control {{ $moLaiThem && $errors->has('ho_va_ten') ? 'is-invalid' : '' }}" placeholder="Ví dụ: Nguyễn Văn A" required>
                    @if ($moLaiThem && $errors->has('ho_va_ten'))<div class="invalid-feedback">{{ $errors->first('ho_va_ten') }}</div>@endif
                </div>
                <div class="mb-3">
                    <label for="themEmail" class="form-label">Email</label>
                    <input type="email" id="themEmail" name="dia_chi_email" value="{{ $moLaiThem ? old('dia_chi_email') : '' }}" maxlength="150" class="form-control {{ $moLaiThem && $errors->has('dia_chi_email') ? 'is-invalid' : '' }}" placeholder="ten@example.com" required>
                    @if ($moLaiThem && $errors->has('dia_chi_email'))<div class="invalid-feedback">{{ $errors->first('dia_chi_email') }}</div>@endif
                </div>
                <div class="mb-3">
                    <label for="themVaiTro" class="form-label">Vai trò</label>
                    <select id="themVaiTro" name="id_phan_quyen" class="form-select" required>
                        <option value="3" {{ $vaiTroThem === 3 ? 'selected' : '' }}>Học viên</option>
                        <option value="2" {{ $vaiTroThem === 2 ? 'selected' : '' }}>Giảng viên</option>
                    </select>
                </div>
                <p class="dash-note mb-0">Hệ thống tạo mật khẩu tạm và chỉ hiện một lần sau khi tạo. Tài khoản quản trị viên không tạo ở đây.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-primary">Tạo tài khoản</button>
            </div>
        </form>
    </div>
</div>
@if ($moLaiThem && $errors->any())
    @push('scripts')
    <script>document.addEventListener('DOMContentLoaded', function () { bootstrap.Modal.getOrCreateInstance(document.getElementById('modalThemTaiKhoan')).show(); });</script>
    @endpush
@endif

{{-- 4. Modals Xem chi tiết câu hỏi cho từng đề thi AI --}}
@foreach ($tatCaDeThi as $dt)
    <div class="modal fade" id="modalDetailQuiz{{ $dt->id_de_thi }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content rounded-4 border-0">
                <div class="modal-header border-bottom py-3">
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0.5">
                            <i class="fa-solid fa-list-check text-secondary me-2"></i> {{ $dt->tieu_de_de_thi }}
                        </h6>
                        <span class="text-muted text-xs">
                            {{ $dt->baiHoc->tieu_de_bai_hoc ?? 'Bài học' }} • {{ $dt->danhSachCauHoi->count() }} câu hỏi
                        </span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    @forelse ($dt->danhSachCauHoi as $index => $cauHoi)
                        <div class="p-3.5 rounded-3 border bg-light-subtle mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge bg-primary text-white px-2.5 py-1 text-xs fw-semibold">
                                    Câu {{ $index + 1 }}
                                </span>
                                <span class="badge bg-light text-muted border text-xs">
                                    {{ $cauHoi->muc_do_kho ?? 'Trung bình' }}
                                </span>
                            </div>
                            <div class="fw-semibold text-dark mb-3 text-sm">
                                {{ $cauHoi->noi_dung_cau_hoi }}
                            </div>

                            {{-- Danh sách phương án lựa chọn --}}
                            <div class="row g-2">
                                @forelse ($cauHoi->danhSachPhuongAn as $pa)
                                    <div class="col-sm-6">
                                        <div class="p-2.5 rounded-3 border {{ $pa->la_dap_an_dung ? 'bg-success-subtle border-success text-success fw-bold' : 'bg-white text-dark' }} text-xs d-flex align-items-center justify-content-between">
                                            <span>{{ $pa->noi_dung_phuong_an }}</span>
                                            @if ($pa->la_dap_an_dung)
                                                <i class="fa-solid fa-circle-check text-secondary"></i>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12 text-muted text-xs">Chưa có phương án nào.</div>
                                @endforelse
                            </div>

                            @if (!empty($cauHoi->giai_thich_dap_an))
                                <div class="mt-2.5 pt-2 border-top text-xs text-muted">
                                    <i class="fa-regular fa-lightbulb text-secondary me-1"></i>
                                    <strong>Giải thích:</strong> {{ $cauHoi->giai_thich_dap_an }}
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted small">
                            Đề thi này chưa có câu hỏi nào.
                        </div>
                    @endforelse
                </div>
                <div class="modal-footer border-top py-2.5 px-4 bg-light rounded-bottom-4">
                    <a href="{{ route('quiz.take', $dt->id_de_thi) }}" target="_blank" class="btn btn-outline-success px-3 py-1.5 text-sm fw-medium">
                        <i class="fa-solid fa-play me-1"></i> Thi thử đề này
                    </a>
                    <button type="button" class="btn btn-secondary px-3 py-1.5 text-sm" data-bs-dismiss="modal">Đóng</button>
                </div>
            </div>
        </div>
    </div>
@endforeach

{{-- 5. Modals Phân công / Đổi Giảng viên phụ trách khóa học --}}
@foreach ($danhSachKhoaHoc as $kh)
    <div class="modal fade" id="modalPhanCongGiangVien_{{ $kh->id_khoa_hoc }}" tabindex="-1" aria-labelledby="modalPhanCongLabel_{{ $kh->id_khoa_hoc }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0">
                <div class="modal-header border-bottom py-3">
                    <h6 class="modal-title fw-bold text-dark text-truncate pe-2" id="modalPhanCongLabel_{{ $kh->id_khoa_hoc }}">
                        <i class="fa-solid fa-user-tie text-secondary me-2"></i> Phân công Giảng viên phụ trách: {{ $kh->tieu_de_khoa_hoc }}
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('quan_tri.khoa_hoc.phan_cong', $kh->id_khoa_hoc) }}" method="POST">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark text-sm">Khóa học</label>
                            <input type="text" class="form-control rounded-3 bg-light text-dark fw-semibold" value="{{ $kh->tieu_de_khoa_hoc }}" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark text-sm">
                                Chọn Giảng viên phụ trách <span class="text-danger">*</span>
                            </label>
                            <select name="id_giang_vien" class="form-select rounded-3" required>
                                <option value="">-- Chọn Giảng viên phụ trách --</option>
                                @foreach ($danhSachGiangVien as $gv)
                                    <option value="{{ $gv->id_nguoi_dung }}" 
                                        {{ (int)($kh->id_giang_vien_phu_trach ?? $kh->id_nguoi_tao ?? 0) === (int)$gv->id_nguoi_dung ? 'selected' : '' }}>
                                        {{ $gv->ho_va_ten }} ({{ $gv->dia_chi_email }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="alert alert-info-subtle border border-info-subtle rounded-3 p-2.5 text-xs text-dark d-flex align-items-start gap-2 mb-0">
                            <i class="fa-solid fa-circle-info text-secondary mt-0.5"></i>
                            <div>
                                Giảng viên được phân công sẽ có đầy đủ quyền quản lý nội dung giáo trình, chương mục bài học và sinh đề thi AI cho khóa học này.
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top py-2.5 px-4 bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-outline-secondary px-3 py-1.5 text-sm" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary px-4 py-1.5 text-sm fw-semibold">
                            <i class="fa-solid fa-check me-1"></i> Lưu phân công
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

{{-- 6. Modals Chỉnh sửa thông tin và hình ảnh khóa học dành cho Quản trị viên --}}
@foreach ($danhSachKhoaHoc as $kh)
    <div class="modal fade" id="modalSuaKhoaHocAdmin_{{ $kh->id_khoa_hoc }}" tabindex="-1" aria-labelledby="modalSuaKhoaHocAdminLabel_{{ $kh->id_khoa_hoc }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content rounded-4 border-0">
                <div class="modal-header border-bottom py-3">
                    <h6 class="modal-title fw-bold text-dark text-truncate pe-2" id="modalSuaKhoaHocAdminLabel_{{ $kh->id_khoa_hoc }}">
                        <i class="fa-solid fa-pen-to-square text-secondary me-2"></i> Chỉnh sửa khóa học: {{ $kh->tieu_de_khoa_hoc }}
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('quan_tri.khoa_hoc.cap_nhat', $kh->id_khoa_hoc) }}" method="POST" enctype="multipart/form-data">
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
                                        <option value="{{ $dm->id_danh_muc }}" {{ (int)$kh->id_danh_muc === (int)$dm->id_danh_muc ? 'selected' : '' }}>
                                            {{ $dm->ten_danh_muc }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark text-sm">Tổng thời lượng (phút)</label>
                                <input type="number" name="tong_thoi_luong_phut" class="form-control rounded-3" value="{{ $kh->tong_thoi_luong_phut ?? 60 }}" min="10">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark text-sm">Mô tả ngắn gọn</label>
                            <textarea name="mo_ta_ngan_gon" rows="3" class="form-control rounded-3">{{ $kh->mo_ta_ngan_gon }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top py-2.5 px-4 bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-outline-secondary px-3 py-1.5 text-sm" data-bs-dismiss="modal">Hủy</button>
                        <button type="submit" class="btn btn-primary px-4 py-1.5 text-sm fw-semibold">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Lưu thay đổi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

{{-- ══════════════════════════════════════════════════════════════
     JAVASCRIPT: TABS ĐIỀU HƯỚNG & LỌC TỨC THÌ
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

    // Tự động kiểm tra URL khi tải trang
    document.addEventListener('DOMContentLoaded', function () {
        const urlParams = new URLSearchParams(window.location.search);
        const tabParam = urlParams.get('tab');
        if (tabParam && ['tong-quan', 'khoa-hoc', 'de-thi', 'tai-khoan'].includes(tabParam)) {
            const targetBtn = document.getElementById('btn-tab-' + tabParam);
            if (targetBtn && !targetBtn.classList.contains('active')) {
                const tabInstance = new bootstrap.Tab(targetBtn);
                tabInstance.show();
            }
        }
    });
</script>
@endpush

@endsection

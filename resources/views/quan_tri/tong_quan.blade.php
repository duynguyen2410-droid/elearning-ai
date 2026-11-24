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
                    ['id' => 'tai-khoan', 'label' => 'Quản lý tài khoản', 'icon' => 'fa-solid fa-users-gear', 'count' => $danhSachTaiKhoan->count()],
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
                                    :hint="'Trên tổng ' . number_format($danhSachTaiKhoan->count()) . ' tài khoản'" action="Xem danh sách" tab="tai-khoan" />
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
                        <x-dash.page-header tag="h2" title="Quản lý tài khoản và phân quyền" text="Quản trị người dùng, phân quyền vai trò (Admin / Giảng viên / Học viên) và giám sát trạng thái tài khoản.">
<button type="button" class="btn btn-primary px-3.5 py-2 btn-sm fw-semibold d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalThemTaiKhoan">
                            <i class="fa-solid fa-user-plus"></i>
                            <span>Thêm tài khoản mới</span>
                            </button>
                        </x-dash.page-header>

                        {{-- 4 thẻ đếm tài khoản theo vai trò --}}
                        <div class="row g-3 mb-4">
                            <div class="col-sm-6 col-md-3"><x-dash.stat label="Tổng người dùng" :value="number_format($danhSachTaiKhoan->count())" /></div>
                            <div class="col-sm-6 col-md-3"><x-dash.stat label="Học viên" :value="number_format($soLuongHocVien)" /></div>
                            <div class="col-sm-6 col-md-3"><x-dash.stat label="Giảng viên" :value="number_format($soLuongGiangVien)" /></div>
                            <div class="col-sm-6 col-md-3"><x-dash.stat label="Quản trị viên" :value="number_format($soLuongAdmin)" /></div>
                        </div>

                        {{-- Bộ lọc & Tìm kiếm tức thì qua JS (Client-side instant filter) --}}
                        <div class="card border-0 rounded-4 mb-4">
                            <div class="card-body p-3">
                                <div class="row g-2 align-items-center">
                                    <div class="col-md-7">
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0 text-muted ps-3">
                                                <i class="fa-solid fa-magnifying-glass"></i>
                                            </span>
                                            <input type="text" id="userFilterInput" onkeyup="filterUserList()" class="form-control bg-light border-start-0 py-2 text-sm" placeholder="Tìm nhanh học viên, giảng viên theo họ tên hoặc email...">
                                        </div>
                                    </div>
                                    <div class="col-md-5">
                                        <select id="userRoleFilterSelect" onchange="filterUserList()" class="form-select py-2 text-sm">
                                            <option value="">-- Lọc theo tất cả vai trò --</option>
                                            <option value="1">Quản trị viên (Admin)</option>
                                            <option value="2">Giảng viên</option>
                                            <option value="3">Học viên</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Bảng Danh sách toàn bộ người dùng --}}
                        <div class="card border-0 rounded-4 overflow-hidden mb-4">
                            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                                <h6 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                                    <i class="fa-solid fa-address-book text-secondary"></i> Danh sách toàn bộ người dùng
                                </h6>
                                <span class="badge bg-light text-muted border px-2.5 py-1 text-xs" id="visibleUsersCount">
                                    {{ $danhSachTaiKhoan->count() }} tài khoản
                                </span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-4" style="width: 70px;">ID</th>
                                            <th>Người dùng</th>
                                            <th>Email</th>
                                            <th>Vai trò phân quyền</th>
                                            <th>Trạng thái</th>
                                            <th class="text-center" style="width: 150px;">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody id="userTableBody">
                                        @forelse ($danhSachTaiKhoan as $u)
                                            <tr class="user-item-row" 
                                                data-name="{{ Str::lower($u->ho_va_ten) }}" 
                                                data-email="{{ Str::lower($u->dia_chi_email) }}" 
                                                data-role="{{ $u->id_phan_quyen }}">
                                                <td class="ps-4 fw-semibold text-muted text-xs">#{{ $u->id_nguoi_dung }}</td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2.5">
                                                        <div class="dash-avatar" style="width: 36px; height: 36px;">
                                                            {{ mb_substr($u->ho_va_ten ?? 'U', 0, 1) }}
                                                        </div>
                                                        <div class="overflow-hidden">
                                                            <div class="fw-bold text-dark text-sm text-truncate" style="max-width: 180px;">
                                                                {{ $u->ho_va_ten ?? 'Chưa cập nhật' }}
                                                            </div>
                                                            @if ($u->id_nguoi_dung === Auth::id())
                                                                <span class="badge bg-primary-subtle text-primary text-xs">Bạn (Đang đăng nhập)</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="text-muted text-xs">{{ $u->dia_chi_email }}</span>
                                                </td>
                                                <td>
                                                    @if ($u->id_phan_quyen == 1)
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1 text-xs fw-semibold">
                                                            <i class="fa-solid fa-shield-halved me-1"></i> Quản trị viên
                                                        </span>
                                                    @elseif ($u->id_phan_quyen == 2)
                                                        <span class="badge bg-info-subtle text-info border border-info-subtle px-2.5 py-1 text-xs fw-semibold">
                                                            <i class="fa-solid fa-chalkboard-user me-1"></i> Giảng viên
                                                        </span>
                                                    @else
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 text-xs fw-semibold">
                                                            <i class="fa-solid fa-graduation-cap me-1"></i> Học viên
                                                        </span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if (($u->trang_thai_tai_khoan ?? 'kich_hoat') === 'kich_hoat')
                                                        <span class="badge bg-success text-white px-2 py-0.5 text-xs">Kích hoạt</span>
                                                    @else
                                                        <span class="badge bg-secondary text-white px-2 py-0.5 text-xs">Tạm khóa</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                                        {{-- Nút Đổi vai trò (Modal) --}}
                                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-2 px-2 py-1" data-bs-toggle="modal" data-bs-target="#modalEditRole{{ $u->id_nguoi_dung }}" title="Phân quyền vai trò">
                                                            <i class="fa-solid fa-user-pen text-xs"></i>
                                                        </button>

                                                        {{-- Nút Cấp lại mật khẩu (Dành cho Giảng viên và Học viên) --}}
                                                        @if ($u->id_phan_quyen != 1)
                                                            <button type="button" class="btn btn-sm btn-outline-warning text-dark rounded-2 px-2 py-1" data-bs-toggle="modal" data-bs-target="#modalResetPassword{{ $u->id_nguoi_dung }}" title="Cấp lại mật khẩu">
                                                                <i class="fa-solid fa-key text-xs"></i>
                                                            </button>
                                                        @endif

                                                        {{-- Nút Xóa tài khoản --}}
                                                        @if ($u->id_nguoi_dung !== Auth::id())
                                                            <form action="{{ route('quan_tri.tai_khoan.xoa', $u->id_nguoi_dung) }}" method="POST" onsubmit="return confirm('CẢNH BÁO: Xóa tài khoản \'{{ $u->ho_va_ten }}\' sẽ xóa toàn bộ tiến độ và kết quả làm bài thi liên quan. Bạn có chắc chắn?');" class="m-0">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2 px-2 py-1" title="Xóa tài khoản này">
                                                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-4 text-muted small">
                                                    Chưa có người dùng nào.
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

{{-- 2. Modal Thêm tài khoản mới --}}
<div class="modal fade" id="modalThemTaiKhoan" tabindex="-1" aria-labelledby="modalThemTaiKhoanLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-bottom py-3">
                <h6 class="modal-title fw-bold text-dark" id="modalThemTaiKhoanLabel">
                    <i class="fa-solid fa-user-plus text-secondary me-2"></i> Thêm tài khoản người dùng mới
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('quan_tri.tai_khoan.them') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark text-sm">Họ và tên <span class="text-danger">*</span></label>
                        <input type="text" name="ho_va_ten" class="form-control rounded-3" placeholder="Ví dụ: Nguyễn Văn A" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark text-sm">Địa chỉ Email <span class="text-danger">*</span></label>
                        <input type="email" name="dia_chi_email" class="form-control rounded-3" placeholder="user@gmail.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark text-sm">Mật khẩu khởi tạo <span class="text-danger">*</span></label>
                        <input type="password" name="mat_khau" class="form-control rounded-3" placeholder="Tối thiểu 6 ký tự" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark text-sm">Vai trò phân quyền <span class="text-danger">*</span></label>
                        <select name="id_phan_quyen" class="form-select rounded-3" required>
                            <option value="3" selected>Học viên (Học tập & Làm bài kiểm tra)</option>
                            <option value="2">Giảng viên (Biên soạn bài học & khóa học)</option>
                            <option value="1">Quản trị viên (Toàn quyền hệ thống)</option>
                        </select>
                    </div>
                    <div class="mb-1">
                        <label class="form-label fw-semibold text-dark text-sm">Trạng thái tài khoản</label>
                        <select name="trang_thai_tai_khoan" class="form-select rounded-3">
                            <option value="kich_hoat" selected>Kích hoạt ngay</option>
                            <option value="khoa">Tạm khóa</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top py-2.5 px-4 bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-outline-secondary px-3 py-1.5 text-sm" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary px-4 py-1.5 text-sm fw-semibold">
                        <i class="fa-solid fa-user-check me-1"></i> Tạo tài khoản
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- 3. Modals Sửa vai trò phân quyền cho từng tài khoản --}}
@foreach ($danhSachTaiKhoan as $u)
    <div class="modal fade" id="modalEditRole{{ $u->id_nguoi_dung }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0">
                <div class="modal-header border-bottom py-3">
                    <h6 class="modal-title fw-bold text-dark">
                        <i class="fa-solid fa-user-pen text-secondary me-2"></i> Phân quyền: {{ $u->ho_va_ten }}
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('quan_tri.tai_khoan.cap_nhat_quyen', $u->id_nguoi_dung) }}" method="POST">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="p-3 rounded-3 bg-light mb-3">
                            <div class="small fw-semibold text-dark">{{ $u->ho_va_ten }}</div>
                            <div class="text-xs text-muted">{{ $u->dia_chi_email }}</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-dark text-sm">Vai trò phân quyền</label>
                            <select name="id_phan_quyen" class="form-select rounded-3" {{ $u->id_nguoi_dung === Auth::id() ? 'disabled' : '' }}>
                                <option value="1" {{ $u->id_phan_quyen == 1 ? 'selected' : '' }}>1 - Quản trị viên (Admin)</option>
                                <option value="2" {{ $u->id_phan_quyen == 2 ? 'selected' : '' }}>2 - Giảng viên (Giảng dạy / Soạn bài)</option>
                                <option value="3" {{ $u->id_phan_quyen == 3 ? 'selected' : '' }}>3 - Học viên (Tham gia học & Thi)</option>
                            </select>
                            @if ($u->id_nguoi_dung === Auth::id())
                                <small class="text-muted text-xs mt-1 d-block">
                                    <i class="fa-solid fa-circle-info text-secondary me-1"></i> Bạn không thể tự thay đổi vai trò của chính mình.
                                </small>
                            @endif
                        </div>
                        <div class="mb-1">
                            <label class="form-label fw-semibold text-dark text-sm">Trạng thái tài khoản</label>
                            <select name="trang_thai_tai_khoan" class="form-select rounded-3">
                                <option value="kich_hoat" {{ ($u->trang_thai_tai_khoan ?? 'kich_hoat') === 'kich_hoat' ? 'selected' : '' }}>Kích hoạt</option>
                                <option value="khoa" {{ ($u->trang_thai_tai_khoan ?? '') === 'khoa' ? 'selected' : '' }}>Tạm khóa</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-top py-2.5 px-4 bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-outline-secondary px-3 py-1.5 text-sm" data-bs-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-primary px-4 py-1.5 text-sm fw-semibold">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Lưu thay đổi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

{{-- 3b. Modals Cấp lại mật khẩu cho Giảng viên / Học viên bởi Admin --}}
@foreach ($danhSachTaiKhoan as $u)
    @if ($u->id_phan_quyen != 1)
        <div class="modal fade" id="modalResetPassword{{ $u->id_nguoi_dung }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0">
                    <div class="modal-header border-bottom py-3 px-4">
                        <h6 class="modal-title fw-bold text-dark d-flex align-items-center gap-2">
                            <i class="fa-solid fa-key text-secondary"></i> Cấp lại mật khẩu
                        </h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form action="{{ route('quan_tri.tai_khoan.dat_lai_mat_khau', $u->id_nguoi_dung) }}" method="POST">
                        @csrf
                        <div class="modal-body p-4">
                            <div class="p-3 rounded-3 bg-light mb-3">
                                <div class="small fw-semibold text-dark">{{ $u->ho_va_ten }}</div>
                                <div class="text-xs text-muted">{{ $u->dia_chi_email }}</div>
                                <div class="mt-1">
                                    <span class="badge {{ $u->id_phan_quyen == 2 ? 'bg-info-subtle text-info' : 'bg-success-subtle text-success' }} text-xs">
                                        {{ $u->id_phan_quyen == 2 ? 'Giảng viên' : 'Học viên' }}
                                    </span>
                                </div>
                            </div>

                            <div class="alert alert-warning-subtle border border-warning-subtle text-dark p-2.5 rounded-3 mb-3 small d-flex align-items-start gap-2">
                                <i class="fa-solid fa-shield-halved text-secondary mt-0.5"></i>
                                <div>Là Quản trị viên, bạn có quyền cấp lại mật khẩu mới trực tiếp mà không cần nhập mật khẩu cũ của người dùng.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold text-dark text-sm">Mật khẩu mới <span class="text-danger">*</span></label>
                                <input type="password" name="mat_khau_moi" class="form-control rounded-3" placeholder="Tối thiểu 6 ký tự" minlength="6" required>
                            </div>

                            <div class="mb-1">
                                <label class="form-label fw-semibold text-dark text-sm">Xác nhận mật khẩu mới <span class="text-danger">*</span></label>
                                <input type="password" name="mat_khau_moi_confirmation" class="form-control rounded-3" placeholder="Nhập lại mật khẩu mới" minlength="6" required>
                            </div>
                        </div>
                        <div class="modal-footer border-top py-2.5 px-4 bg-light rounded-bottom-4">
                            <button type="button" class="btn btn-outline-secondary px-3 py-1.5 text-sm" data-bs-dismiss="modal">Đóng</button>
                            <button type="submit" class="btn btn-warning text-dark px-4 py-1.5 text-sm fw-semibold">
                                <i class="fa-solid fa-key me-1"></i> Cấp lại mật khẩu
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endforeach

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

    /**
     * Lọc danh sách người dùng tức thì qua JavaScript (Tab 4)
     */
    function filterUserList() {
        const query = (document.getElementById('userFilterInput')?.value || '').trim().toLowerCase();
        const role = document.getElementById('userRoleFilterSelect')?.value || '';
        const rows = document.querySelectorAll('.user-item-row');
        let visibleCount = 0;

        rows.forEach(row => {
            const name = row.getAttribute('data-name') || '';
            const email = row.getAttribute('data-email') || '';
            const userRole = row.getAttribute('data-role') || '';

            const matchQuery = !query || name.includes(query) || email.includes(query);
            const matchRole = !role || userRole === role;

            if (matchQuery && matchRole) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const countBadge = document.getElementById('visibleUsersCount');
        if (countBadge) {
            countBadge.textContent = visibleCount + ' tài khoản';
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

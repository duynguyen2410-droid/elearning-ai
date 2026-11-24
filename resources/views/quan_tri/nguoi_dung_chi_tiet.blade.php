@extends('layouts.khung')

@section('title', $nguoiDung->ho_va_ten . ' - Người dùng - EduMind AI')
@section('container_class', 'container-fluid px-4')

@push('styles')
<link href="{{ asset('css/dashboard.css') }}?v={{ filemtime(public_path('css/dashboard.css')) }}" rel="stylesheet">
@endpush

@section('content')
@php
    $maTrangThai = $nguoiDung->trang_thai_tai_khoan ?? 'kich_hoat';
    $lopTrangThai = $maTrangThai === 'kich_hoat' ? '' : ($maTrangThai === 'tam_khoa' ? 'dash-tag--warn' : 'dash-tag--danger');
    $anhDaiDien = null;
    if (!empty($nguoiDung->duong_dan_anh_dai_dien)) {
        $duongDan = ltrim($nguoiDung->duong_dan_anh_dai_dien, '/');
        if (preg_match('#^https?://#i', $duongDan)) {
            $anhDaiDien = $duongDan;
        } elseif (file_exists(public_path($duongDan))) {
            $anhDaiDien = asset($duongDan);
        } elseif (file_exists(public_path('storage/' . $duongDan))) {
            $anhDaiDien = asset('storage/' . $duongDan);
        }
    }
    $dinhDangGio = fn ($v) => $v && !str_starts_with((string) $v, '0000') ? \Carbon\Carbon::parse($v)->format('H:i d/m/Y') : null;
    $nhanLuot = fn ($l) => ($l->thoi_diem_nop_bai && !str_starts_with((string) $l->thoi_diem_nop_bai, '0000')) ? 'Đã nộp' : 'Chưa nộp';
@endphp

<div class="dash-wrap">
    <div class="container-fluid px-4">

        <nav class="dash-crumbs" aria-label="Đường dẫn">
            <a href="{{ route('quan_tri.tong_quan') }}">Quản trị hệ thống</a><span aria-hidden="true">›</span>
            <a href="{{ route('quan_tri.tong_quan', ['tab' => 'tai-khoan']) }}">Người dùng</a><span aria-hidden="true">›</span>
            <span aria-current="page">{{ $nguoiDung->ho_va_ten }}</span>
        </nav>

        <x-dash.page-header :title="$nguoiDung->ho_va_ten" :text="$nguoiDung->dia_chi_email">
            <a href="{{ route('quan_tri.tong_quan', ['tab' => 'tai-khoan']) }}" class="btn btn-outline-secondary btn-sm">
                <span aria-hidden="true">←</span> Về danh sách
            </a>
        </x-dash.page-header>

        <div class="row g-4">
            {{-- Thông tin cơ bản (form sửa; KHÔNG chứa vai trò hay trạng thái) --}}
            <div class="col-lg-8">
                <x-dash.panel title="Thông tin cơ bản" icon="fa-solid fa-id-card">
                    <form action="{{ route('quan_tri.nguoi_dung.cap_nhat', $nguoiDung->id_nguoi_dung) }}" method="POST" novalidate>
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="ndHoTen" class="form-label">Họ và tên</label>
                                <input type="text" id="ndHoTen" name="ho_va_ten" value="{{ old('ho_va_ten', $nguoiDung->ho_va_ten) }}" maxlength="150" required class="form-control @error('ho_va_ten') is-invalid @enderror">
                                @error('ho_va_ten')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="ndEmail" class="form-label">Email</label>
                                <input type="email" id="ndEmail" name="dia_chi_email" value="{{ old('dia_chi_email', $nguoiDung->dia_chi_email) }}" maxlength="150" required class="form-control @error('dia_chi_email') is-invalid @enderror">
                                @error('dia_chi_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="ndSdt" class="form-label">Số điện thoại</label>
                                <input type="tel" id="ndSdt" name="so_dien_thoai" value="{{ old('so_dien_thoai', $nguoiDung->so_dien_thoai) }}" maxlength="20" class="form-control @error('so_dien_thoai') is-invalid @enderror">
                                @error('so_dien_thoai')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label for="ndGioiThieu" class="form-label">Giới thiệu</label>
                                <textarea id="ndGioiThieu" name="gioi_thieu_ban_than" rows="4" maxlength="2000" class="form-control @error('gioi_thieu_ban_than') is-invalid @enderror">{{ old('gioi_thieu_ban_than', $nguoiDung->gioi_thieu_ban_than) }}</textarea>
                                @error('gioi_thieu_ban_than')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-primary">Lưu thông tin</button>
                            <a href="{{ route('quan_tri.nguoi_dung.chi_tiet', $nguoiDung->id_nguoi_dung) }}" class="btn btn-outline-secondary">Hoàn tác</a>
                        </div>
                        <p class="dash-note">Vai trò, trạng thái và mật khẩu không sửa ở đây.</p>
                    </form>
                </x-dash.panel>
            </div>

            {{-- Tóm tắt tài khoản --}}
            <div class="col-lg-4">
                <x-dash.panel title="Tài khoản" icon="fa-solid fa-user-shield">
                    <div class="dash-profile">
                        @if ($anhDaiDien)
                            <img src="{{ $anhDaiDien }}" alt="Ảnh đại diện của {{ $nguoiDung->ho_va_ten }}" loading="lazy">
                        @else
                            <span class="dash-avatar dash-avatar--xl" aria-hidden="true">{{ mb_substr($nguoiDung->ho_va_ten ?? 'U', 0, 1) }}</span>
                        @endif
                        <div>
                            <div class="fw-semibold">{{ $nguoiDung->ho_va_ten }}</div>
                            <div class="dash-sub">Ảnh đại diện chỉ xem</div>
                        </div>
                    </div>
                    <dl class="dash-dl">
                        <dt>Mã người dùng</dt><dd>#{{ $nguoiDung->id_nguoi_dung }}</dd>
                        <dt>Vai trò</dt><dd>{{ $nguoiDung->tenVaiTro() }}</dd>
                        <dt>Trạng thái</dt><dd><span class="dash-tag {{ $lopTrangThai }}">{{ $nguoiDung->tenTrangThai() }}</span></dd>
                        <dt>Đăng nhập cuối</dt><dd>{{ $dinhDangGio($nguoiDung->thoi_diem_dang_nhap_cuoi) ?? 'Chưa đăng nhập' }}</dd>
                        <dt>Ngày tạo</dt><dd>{{ $dinhDangGio($nguoiDung->thoi_diem_tao) ?? 'Không rõ' }}</dd>
                    </dl>
                    @if ($laChinhMinh)
                        <p class="dash-note">Đây là tài khoản của bạn.</p>
                    @endif
                </x-dash.panel>
            </div>

            {{-- Học viên: khóa đã ghi danh, lượt thi, sinh đề AI --}}
            @if ((int) $nguoiDung->id_phan_quyen === 3)
                <div class="col-lg-6">
                    <x-dash.panel title="Khóa học đã ghi danh" icon="fa-solid fa-book-open" flush>
                        @if ($khoaDaGhiDanh->isEmpty())
                            <p class="dash-empty"><span>Học viên chưa ghi danh khóa học nào.</span></p>
                        @else
                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead class="table-light"><tr><th scope="col" class="ps-4">Khóa học</th><th scope="col">Duyệt</th><th scope="col" class="text-end pe-4">Tiến độ</th></tr></thead>
                                    <tbody>
                                    @foreach ($khoaDaGhiDanh as $gd)
                                        <tr>
                                            <td class="ps-4">{{ $gd->khoaHoc->tieu_de_khoa_hoc ?? 'Khóa học đã xóa' }}</td>
                                            <td>
                                                @php($tt = (int) $gd->trang_thai_duyet)
                                                <span class="dash-tag {{ $tt === 1 ? '' : ($tt === 2 ? 'dash-tag--danger' : 'dash-tag--warn') }}">{{ $tt === 1 ? 'Đã duyệt' : ($tt === 2 ? 'Từ chối' : 'Chờ duyệt') }}</span>
                                            </td>
                                            <td class="text-end pe-4 dash-num">{{ round((float) $gd->phan_tram_hoan_thanh) }}%</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </x-dash.panel>
                </div>
                <div class="col-lg-6">
                    <x-dash.panel title="10 lượt thi gần nhất" icon="fa-solid fa-pen-to-square" flush>
                        <p class="dash-panel-sub">Đã tạo {{ $soDeAi }} đề ôn tập bằng AI</p>
                        @if ($luotThiGanDay->isEmpty())
                            <p class="dash-empty"><span>Học viên chưa làm bài thi nào.</span></p>
                        @else
                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead class="table-light"><tr><th scope="col" class="ps-4">Đề thi</th><th scope="col">Điểm</th><th scope="col">Số câu đúng</th><th scope="col" class="text-end pe-4">Trạng thái</th></tr></thead>
                                    <tbody>
                                    @foreach ($luotThiGanDay as $lt)
                                        <tr>
                                            <td class="ps-4">{{ $lt->deThi->tieu_de_de_thi ?? 'Đề đã xóa' }}</td>
                                            <td class="dash-num">{{ rtrim(rtrim(number_format((float) $lt->tong_diem_dat_duoc, 1, '.', ''), '0'), '.') ?: '0' }}/10</td>
                                            <td class="dash-num">{{ $lt->so_cau_tra_loi_dung }}/{{ $lt->tong_so_cau_hoi }}</td>
                                            <td class="text-end pe-4">{{ $nhanLuot($lt) }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </x-dash.panel>
                </div>
            @endif

            {{-- Giảng viên: khóa phụ trách, số học viên mỗi khóa, số đề đã tạo --}}
            @if ((int) $nguoiDung->id_phan_quyen === 2)
                <div class="col-12">
                    <x-dash.panel title="Khóa học phụ trách" icon="fa-solid fa-chalkboard-user" flush>
                        <p class="dash-panel-sub">Đã tạo {{ $soDeDaTao }} đề thi</p>
                        @if ($khoaPhuTrach->isEmpty())
                            <p class="dash-empty"><span>Giảng viên chưa phụ trách khóa học nào.</span></p>
                        @else
                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead class="table-light"><tr><th scope="col" class="ps-4">Khóa học</th><th scope="col">Xuất bản</th><th scope="col" class="text-end pe-4">Học viên đã duyệt</th></tr></thead>
                                    <tbody>
                                    @foreach ($khoaPhuTrach as $kh)
                                        <tr>
                                            <td class="ps-4">{{ $kh->tieu_de_khoa_hoc }}</td>
                                            <td>{{ $kh->trang_thai_xuat_ban === 'xuat_ban' ? 'Đã xuất bản' : 'Bản nháp' }}</td>
                                            <td class="text-end pe-4 dash-num">{{ (int) ($soHocVienMoiKhoa[$kh->id_khoa_hoc] ?? 0) }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </x-dash.panel>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

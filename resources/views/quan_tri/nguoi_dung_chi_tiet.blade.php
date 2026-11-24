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
    $khoaDatLaiMk = $laChinhMinh || $nguoiDung->laQuanTri();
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

        @if (session('mat_khau_tam'))
            <div class="alert alert-warning" role="alert" id="khungMatKhauTam">
                <strong>Mật khẩu tạm của {{ $nguoiDung->ho_va_ten }}</strong>
                <code class="dash-secret" id="giaTriMatKhauTam">{{ session('mat_khau_tam') }}</code>
                <p class="mb-2">Mật khẩu này chỉ hiện một lần. Hãy gửi cho người dùng ngay; tải lại trang sẽ không xem lại được.</p>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="nutSaoChepMatKhau">Sao chép</button>
                <span class="small ms-2" id="ketQuaSaoChep" role="status"></span>
            </div>
        @endif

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

            {{-- Vai trò, trạng thái, mật khẩu: mỗi việc là một action riêng, có hộp xác nhận --}}
            <div class="col-12">
                <x-dash.panel title="Vai trò, trạng thái và mật khẩu" icon="fa-solid fa-user-lock" flush>
                    <ul class="dash-actions">
                        <li>
                            <div>
                                <strong>Vai trò</strong>
                                <p class="dash-sub mb-0">Hiện là {{ $nguoiDung->tenVaiTro() }}.</p>
                            </div>
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalDoiVaiTro" @disabled($laChinhMinh)>Đổi vai trò</button>
                        </li>
                        <li>
                            <div>
                                <strong>Trạng thái</strong>
                                <p class="dash-sub mb-0">Hiện là {{ $nguoiDung->tenTrangThai() }}. Tài khoản bị khóa không đăng nhập được.</p>
                            </div>
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalDoiTrangThai" @disabled($laChinhMinh)>Đổi trạng thái</button>
                        </li>
                        <li>
                            <div>
                                <strong>Mật khẩu</strong>
                                <p class="dash-sub mb-0">Tạo mật khẩu tạm; mật khẩu cũ mất hiệu lực ngay.</p>
                            </div>
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalDatLaiMatKhau" @disabled($khoaDatLaiMk)>Đặt lại mật khẩu</button>
                        </li>
                    </ul>
                    @if ($laChinhMinh)
                        <p class="dash-note px-4 pb-3 mb-0">Bạn không thể tự đổi vai trò, khóa hoặc đặt lại mật khẩu của chính mình.</p>
                    @elseif ($nguoiDung->laQuanTri())
                        <p class="dash-note px-4 pb-3 mb-0">Mật khẩu của quản trị viên khác chỉ chính họ đổi được.</p>
                    @endif
                </x-dash.panel>
            </div>

            {{-- Xóa tài khoản: chỉ khi không có dữ liệu liên quan --}}
            <div class="col-12">
                <x-dash.panel title="Xóa tài khoản" icon="fa-solid fa-trash-can" class="dash-danger-zone">
                    @if ($laChinhMinh)
                        <p class="mb-0 text-muted">Bạn không thể tự xóa tài khoản của chính mình.</p>
                    @elseif (count($duLieuLienQuan) > 0)
                        <p class="mb-2"><strong>Không thể xóa tài khoản này</strong> vì đã có dữ liệu liên quan:</p>
                        <ul class="mb-2">
                            @foreach ($duLieuLienQuan as $nhan => $so)
                                <li>{{ number_format($so) }} {{ $nhan }}</li>
                            @endforeach
                        </ul>
                        <p class="mb-0 text-muted">Hãy khóa tài khoản để người dùng không đăng nhập được mà vẫn giữ nguyên lịch sử học tập.</p>
                    @else
                        <p class="mb-3">Tài khoản chưa có dữ liệu liên quan nên có thể xóa. Thao tác này xóa vĩnh viễn và không hoàn tác được.</p>
                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalXoaTaiKhoan">Xóa tài khoản</button>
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
                                                @php $tt = (int) $gd->trang_thai_duyet @endphp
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

{{-- Hộp thoại xác nhận --}}
<div class="modal fade" id="modalDoiVaiTro" tabindex="-1" aria-labelledby="modalDoiVaiTroTieuDe" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('quan_tri.nguoi_dung.doi_vai_tro', $nguoiDung->id_nguoi_dung) }}">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title" id="modalDoiVaiTroTieuDe">Đổi vai trò</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p>Đổi vai trò của <strong>{{ $nguoiDung->ho_va_ten }}</strong> thay đổi ngay các trang người này được phép mở.</p>
                <label for="vaiTroMoi" class="form-label">Vai trò mới</label>
                <select id="vaiTroMoi" name="id_phan_quyen" class="form-select" required>
                    @foreach (\App\Models\User::VAI_TRO as $ma => $ten)
                        <option value="{{ $ma }}" @selected((int) $nguoiDung->id_phan_quyen === $ma)>{{ $ten }}</option>
                    @endforeach
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-primary">Xác nhận đổi vai trò</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalDoiTrangThai" tabindex="-1" aria-labelledby="modalDoiTrangThaiTieuDe" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('quan_tri.nguoi_dung.doi_trang_thai', $nguoiDung->id_nguoi_dung) }}">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title" id="modalDoiTrangThaiTieuDe">Đổi trạng thái tài khoản</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <label for="trangThaiMoi" class="form-label">Trạng thái mới</label>
                <select id="trangThaiMoi" name="trang_thai_tai_khoan" class="form-select" required>
                    @foreach (\App\Models\User::TRANG_THAI as $ma => $ten)
                        <option value="{{ $ma }}" @selected(($nguoiDung->trang_thai_tai_khoan ?? 'kich_hoat') === $ma)>{{ $ten }}</option>
                    @endforeach
                </select>
                <div class="mt-3" id="khungLyDo">
                    <label for="lyDoKhoa" class="form-label">Lý do khóa <span class="text-danger" aria-hidden="true">*</span></label>
                    <textarea id="lyDoKhoa" name="ly_do" rows="3" maxlength="500" class="form-control" placeholder="Ví dụ: vi phạm quy chế thi">{{ old('ly_do') }}</textarea>
                    <div class="form-text">Bắt buộc khi chọn Tạm khóa hoặc Khóa. Người dùng sẽ bị đăng xuất ở lần thao tác kế tiếp.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-primary" id="nutXacNhanTrangThai">Xác nhận</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalDatLaiMatKhau" tabindex="-1" aria-labelledby="modalDatLaiMatKhauTieuDe" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('quan_tri.nguoi_dung.dat_lai_mat_khau', $nguoiDung->id_nguoi_dung) }}">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title" id="modalDatLaiMatKhauTieuDe">Đặt lại mật khẩu</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">Hệ thống tạo mật khẩu tạm cho <strong>{{ $nguoiDung->ho_va_ten }}</strong> và chỉ hiện nó một lần trên màn hình. Mật khẩu hiện tại sẽ không dùng được nữa.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-primary">Tạo mật khẩu tạm</button>
            </div>
        </form>
    </div>
</div>

@if (!$laChinhMinh && count($duLieuLienQuan) === 0)
<div class="modal fade" id="modalXoaTaiKhoan" tabindex="-1" aria-labelledby="modalXoaTaiKhoanTieuDe" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('quan_tri.tai_khoan.xoa', $nguoiDung->id_nguoi_dung) }}">
            @csrf
            @method('DELETE')
            <div class="modal-header">
                <h2 class="modal-title" id="modalXoaTaiKhoanTieuDe">Xóa tài khoản</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">Bạn sắp xóa vĩnh viễn tài khoản <strong>{{ $nguoiDung->ho_va_ten }}</strong> ({{ $nguoiDung->dia_chi_email }}). Không thể hoàn tác.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-danger">Xóa tài khoản</button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
(function () {
    var chon = document.getElementById('trangThaiMoi');
    var khung = document.getElementById('khungLyDo');
    var lyDo = document.getElementById('lyDoKhoa');
    if (chon && khung && lyDo) {
        var capNhat = function () {
            var can = chon.value !== 'kich_hoat';
            khung.hidden = !can;
            lyDo.required = can;
        };
        chon.addEventListener('change', capNhat);
        capNhat();
    }
    var nut = document.getElementById('nutSaoChepMatKhau');
    if (nut) {
        nut.addEventListener('click', function () {
            var ketQua = document.getElementById('ketQuaSaoChep');
            var text = document.getElementById('giaTriMatKhauTam').textContent.trim();
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(function () { ketQua.textContent = 'Đã sao chép.'; }, function () { ketQua.textContent = 'Không sao chép được, hãy bôi đen và sao chép thủ công.'; });
            } else {
                ketQua.textContent = 'Trình duyệt không hỗ trợ sao chép, hãy bôi đen và sao chép thủ công.';
            }
        });
    }
    // Nếu form có lỗi (ví dụ thiếu lý do) thì mở lại hộp thoại tương ứng
    @if ($errors->has('ly_do') || $errors->has('trang_thai_tai_khoan'))
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDoiTrangThai')).show();
    @endif
})();
</script>
@endpush
@endsection

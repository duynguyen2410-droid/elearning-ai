<?php

namespace App\Http\Controllers;

use App\Http\Requests\CapNhatNguoiDungRequest;
use App\Models\DeThiTracNghiem;
use App\Models\GhiDanhKhoaHoc;
use App\Models\KhoaHoc;
use App\Models\LuotLamBaiThi;
use App\Models\User;
use App\Services\RangBuocQuanTri;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Quản lý người dùng của Quản trị viên: chi tiết và sửa thông tin cơ bản.
 * Mọi route đã nằm trong nhóm middleware ['auth', 'quan_tri'].
 */
class QuanTriNguoiDungController extends Controller
{
    private function veTabNguoiDung(array $tham = [])
    {
        return redirect()->route('quan_tri.tong_quan', ['tab' => 'tai-khoan'] + $tham)->with('active_tab', 'tai-khoan');
    }

    public function chiTiet($id)
    {
        $nguoiDung = User::with('phanQuyen')->findOrFail($id);
        $uid = (int) $nguoiDung->id_nguoi_dung;

        $du = ['khoaDaGhiDanh' => collect(), 'luotThiGanDay' => collect(), 'soDeAi' => 0, 'khoaPhuTrach' => collect(), 'soHocVienMoiKhoa' => collect(), 'soDeDaTao' => 0];

        if ((int) $nguoiDung->id_phan_quyen === 3) {
            $du['khoaDaGhiDanh'] = GhiDanhKhoaHoc::where('id_hoc_vien', $uid)
                ->with('khoaHoc:id_khoa_hoc,tieu_de_khoa_hoc')
                ->orderByDesc('id_ghi_danh')
                ->get();
            $du['luotThiGanDay'] = LuotLamBaiThi::where('id_hoc_vien', $uid)
                ->with('deThi:id_de_thi,tieu_de_de_thi')
                ->orderByDesc('id_luot_lam_bai')
                ->limit(10)
                ->get();
            // Lượt sinh đề AI của học viên = số đề ôn tập cá nhân mà học viên đã tạo
            $du['soDeAi'] = DeThiTracNghiem::where('id_nguoi_tao', $uid)->where('loai_de_thi', 'on_tap_ca_nhan')->count();
        } elseif ((int) $nguoiDung->id_phan_quyen === 2) {
            $du['khoaPhuTrach'] = KhoaHoc::where('id_giang_vien_phu_trach', $uid)
                ->orderByDesc('id_khoa_hoc')
                ->get(['id_khoa_hoc', 'tieu_de_khoa_hoc', 'trang_thai_xuat_ban']);
            $du['soHocVienMoiKhoa'] = GhiDanhKhoaHoc::whereIn('id_khoa_hoc', $du['khoaPhuTrach']->pluck('id_khoa_hoc'))
                ->where('trang_thai_duyet', 1)
                ->selectRaw('id_khoa_hoc, count(*) as so')
                ->groupBy('id_khoa_hoc')
                ->pluck('so', 'id_khoa_hoc');
            $du['soDeDaTao'] = DeThiTracNghiem::where('id_nguoi_tao', $uid)->count();
        }

        return view('quan_tri.nguoi_dung_chi_tiet', $du + [
            'nguoiDung' => $nguoiDung,
            'laChinhMinh' => $uid === (int) Auth::id(),
        ]);
    }

    public function capNhat(CapNhatNguoiDungRequest $request, $id)
    {
        $nguoiDung = User::findOrFail($id);

        // Chỉ 4 trường được phép; vai trò, trạng thái, mật khẩu không đi qua đây
        $nguoiDung->capNhatGiuDangNhapCuoi($request->duLieuChoPhep());

        return redirect()->route('quan_tri.nguoi_dung.chi_tiet', $nguoiDung->id_nguoi_dung)
            ->with('success', 'Đã lưu thông tin của "' . $nguoiDung->ho_va_ten . '".');
    }

    private function tuChoi(string $thongBao, $id)
    {
        return redirect()->route('quan_tri.nguoi_dung.chi_tiet', $id)->with('error', $thongBao);
    }

    private function laChinhMinh(User $nguoiDung): bool
    {
        return (int) $nguoiDung->id_nguoi_dung === (int) Auth::id();
    }

    /**
     * Đổi vai trò (1/2/3). Action riêng, không đi qua form sửa thông tin.
     */
    public function doiVaiTro(Request $request, $id)
    {
        $du = $request->validate(['id_phan_quyen' => ['required', 'integer', 'in:1,2,3']], [
            'id_phan_quyen.required' => 'Vui lòng chọn vai trò.',
            'id_phan_quyen.in'       => 'Vai trò không hợp lệ.',
        ]);
        $vaiTroMoi = (int) $du['id_phan_quyen'];
        $nguoiDung = User::findOrFail($id);

        if ($this->laChinhMinh($nguoiDung)) {
            return $this->tuChoi('Bạn không thể tự đổi vai trò của chính mình.', $id);
        }
        if ($vaiTroMoi === (int) $nguoiDung->id_phan_quyen) {
            return $this->tuChoi('Tài khoản đã có vai trò này.', $id);
        }
        if ($vaiTroMoi !== 1 && !RangBuocQuanTri::conQuanTriKhacNeuMatNguoiNay($nguoiDung)) {
            return $this->tuChoi('Không thể hạ quyền quản trị viên cuối cùng đang hoạt động.', $id);
        }

        $cu = (int) $nguoiDung->id_phan_quyen;
        $nguoiDung->capNhatGiuDangNhapCuoi(['id_phan_quyen' => $vaiTroMoi]);

        return redirect()->route('quan_tri.nguoi_dung.chi_tiet', $id)
            ->with('success', 'Đã đổi vai trò của "' . $nguoiDung->ho_va_ten . '" từ ' . (User::VAI_TRO[$cu] ?? $cu) . ' sang ' . User::VAI_TRO[$vaiTroMoi] . '.');
    }

    /**
     * Đổi trạng thái (kich_hoat / tam_khoa / khoa). Khóa bắt buộc có lý do.
     */
    public function doiTrangThai(Request $request, $id)
    {
        $du = $request->validate([
            'trang_thai_tai_khoan' => ['required', 'string', 'in:kich_hoat,tam_khoa,khoa'],
            'ly_do'                => ['nullable', 'string', 'max:500', 'required_if:trang_thai_tai_khoan,tam_khoa,khoa'],
        ], [
            'trang_thai_tai_khoan.required' => 'Vui lòng chọn trạng thái.',
            'trang_thai_tai_khoan.in'       => 'Trạng thái không hợp lệ.',
            'ly_do.required_if'             => 'Vui lòng nhập lý do khi khóa tài khoản.',
            'ly_do.max'                     => 'Lý do không được vượt quá 500 ký tự.',
        ]);
        $nguoiDung = User::findOrFail($id);
        $moi = $du['trang_thai_tai_khoan'];

        if ($this->laChinhMinh($nguoiDung)) {
            return $this->tuChoi('Bạn không thể tự khóa hoặc đổi trạng thái của chính mình.', $id);
        }
        if ($moi === ($nguoiDung->trang_thai_tai_khoan ?? 'kich_hoat')) {
            return $this->tuChoi('Tài khoản đã ở trạng thái này.', $id);
        }
        if ($moi !== 'kich_hoat' && !RangBuocQuanTri::conQuanTriKhacNeuMatNguoiNay($nguoiDung)) {
            return $this->tuChoi('Không thể khóa quản trị viên cuối cùng đang hoạt động.', $id);
        }

        $nguoiDung->capNhatGiuDangNhapCuoi(['trang_thai_tai_khoan' => $moi]);

        return redirect()->route('quan_tri.nguoi_dung.chi_tiet', $id)
            ->with('success', 'Đã chuyển "' . $nguoiDung->ho_va_ten . '" sang trạng thái ' . User::TRANG_THAI[$moi] . '.');
    }

    /**
     * Đặt lại mật khẩu: sinh mật khẩu tạm, chỉ hiện MỘT LẦN (flash), không ghi vào log.
     */
    public function datLaiMatKhau(Request $request, $id)
    {
        $nguoiDung = User::findOrFail($id);

        if ($this->laChinhMinh($nguoiDung)) {
            return $this->tuChoi('Hãy dùng "Đổi mật khẩu" trong menu tài khoản để đổi mật khẩu của chính bạn.', $id);
        }
        if ($nguoiDung->laQuanTri()) {
            return $this->tuChoi('Không đặt lại mật khẩu của quản trị viên khác tại đây.', $id);
        }

        $matKhauTam = RangBuocQuanTri::taoMatKhauTam();
        $nguoiDung->capNhatGiuDangNhapCuoi(['mat_khau_ma_hoa' => Hash::make($matKhauTam)]);

        return redirect()->route('quan_tri.nguoi_dung.chi_tiet', $id)
            ->with('success', 'Đã đặt lại mật khẩu cho "' . $nguoiDung->ho_va_ten . '".')
            ->with('mat_khau_tam', $matKhauTam);
    }
}

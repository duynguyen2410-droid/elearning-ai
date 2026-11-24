<?php

namespace App\Http\Controllers;

use App\Http\Requests\CapNhatNguoiDungRequest;
use App\Models\DeThiTracNghiem;
use App\Models\GhiDanhKhoaHoc;
use App\Models\KhoaHoc;
use App\Models\LuotLamBaiThi;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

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
}

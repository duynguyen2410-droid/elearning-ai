<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DeThiTracNghiem;
use App\Models\LuotLamBaiThi;
use App\Models\User;
use App\Traits\KiemTraTruyCapKhoaHoc;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ThiTracNghiemController extends Controller
{
    use KiemTraTruyCapKhoaHoc;

    /**
     * Hiển thị giao diện làm bài thi trắc nghiệm cho học viên
     */
    public function take($id)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login')->with('error', 'Vui lòng đăng nhập để tiếp tục.');
        }

        // Eager load câu hỏi và các phương án lựa chọn
        $deThi = DeThiTracNghiem::with([
            'danhSachCauHoi.danhSachPhuongAn',
            'baiHoc.chuongMuc.khoaHoc',
            'nguoiTao',
        ])->findOrFail($id);

        // 1. Kiểm tra phân quyền truy cập đề thi & khóa học
        if (!$this->kiemTraQuyenDeThi($user, $deThi)) {
            return redirect()->route('hoc_vien.tong_quan')
                ->with('error', 'Bạn không có quyền truy cập đề thi này hoặc chưa được phê duyệt tham gia khóa học.');
        }

        // 2. Kiểm tra trạng thái mở đề thi (trang_thai_mo_de)
        if ((int)$deThi->trang_thai_mo_de !== 1) {
            return redirect()->route('hoc_vien.tong_quan')
                ->with('error', 'Đề thi hiện đang tạm đóng.');
        }

        // 3. Kiểm tra số lần làm lại tối đa của học viên (chỉ áp dụng với học viên id_phan_quyen = 3)
        $soLanDaLam = LuotLamBaiThi::where('id_de_thi', $deThi->id_de_thi)
            ->where('id_hoc_vien', $user->id_nguoi_dung)
            ->whereNotNull('thoi_diem_nop_bai')
            ->where('thoi_diem_nop_bai', '!=', '0000-00-00 00:00:00')
            ->whereNotIn('ket_qua_xep_loai', ['chua_xong', 'Chua_nop'])
            ->count();

        if ((int)$user->id_phan_quyen === 3 && $deThi->so_lan_lam_lai_toi_da > 0 && $soLanDaLam >= $deThi->so_lan_lam_lai_toi_da) {
            return redirect()->route('hoc_vien.tong_quan')
                ->with('error', "Bạn đã sử dụng hết số lần làm bài tối đa ({$deThi->so_lan_lam_lai_toi_da} lần) cho đề thi này.");
        }

        // 4. Khởi tạo hoặc lấy lượt thi đang diễn ra (In-Progress Attempt)
        $luotLamBai = LuotLamBaiThi::where('id_de_thi', $deThi->id_de_thi)
            ->where('id_hoc_vien', $user->id_nguoi_dung)
            ->where(function ($q) {
                $q->whereNull('thoi_diem_nop_bai')
                  ->orWhere('thoi_diem_nop_bai', '0000-00-00 00:00:00')
                  ->orWhereIn('ket_qua_xep_loai', ['chua_xong', 'Chua_nop']);
            })
            ->first();

        if (!$luotLamBai) {
            $luotLamBai = LuotLamBaiThi::create([
                'id_de_thi'             => $deThi->id_de_thi,
                'id_hoc_vien'           => $user->id_nguoi_dung,
                'lan_thi_thu'           => $soLanDaLam + 1,
                'thoi_diem_bat_dau_lam' => Carbon::now(),
                'thoi_diem_nop_bai'     => '0000-00-00 00:00:00',
                'tong_so_cau_hoi'       => $deThi->danhSachCauHoi->count(),
                'so_cau_tra_loi_dung'   => 0,
                'tong_diem_dat_duoc'    => 0,
                'ket_qua_xep_loai'      => 'Chua_nop',
            ]);
        }

        // 5. Tính toán thời gian làm bài còn lại
        $thoiLuongGiay = (($deThi->thoi_luong_lam_bai_phut ?: 15) * 60);
        $batDau = $luotLamBai->thoi_diem_bat_dau_carbon ?: Carbon::now();
        $thoiGianDaTroiQua = Carbon::now()->diffInSeconds($batDau);
        $thoiGianConLai = max(0, $thoiLuongGiay - $thoiGianDaTroiQua);

        // 6. Xáo trộn ngẫu nhiên câu hỏi và các phương án lựa chọn (Shuffle)
        $danhSachCauHoi = $deThi->danhSachCauHoi->shuffle();
        foreach ($danhSachCauHoi as $cauHoi) {
            $shuffledPhuongAn = $cauHoi->danhSachPhuongAn->shuffle();
            foreach ($shuffledPhuongAn as $idx => $pa) {
                $pa->ky_tu_phuong_an = chr(65 + $idx);
            }
            $cauHoi->setRelation('danhSachPhuongAn', $shuffledPhuongAn);
        }
        $deThi->setRelation('danhSachCauHoi', $danhSachCauHoi);

        return view('hoc_vien.lam_bai_thi', compact('user', 'deThi', 'luotLamBai', 'thoiGianConLai'));
    }
}

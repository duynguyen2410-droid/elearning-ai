<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DeThiTracNghiem;
use App\Models\User;
use App\Traits\KiemTraTruyCapKhoaHoc;
use Illuminate\Support\Facades\Auth;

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

        // Kiểm tra phân quyền truy cập đề thi & khóa học
        if (!$this->kiemTraQuyenDeThi($user, $deThi)) {
            return redirect()->route('hoc_vien.tong_quan')
                ->with('error', 'Bạn không có quyền truy cập đề thi này hoặc chưa được phê duyệt tham gia khóa học.');
        }

        return view('hoc_vien.lam_bai_thi', compact('user', 'deThi'));
    }
}

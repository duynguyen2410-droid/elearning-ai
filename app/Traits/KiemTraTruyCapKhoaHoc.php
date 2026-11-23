<?php

namespace App\Traits;

use App\Models\User;
use App\Models\KhoaHoc;
use App\Models\ChiTietBaiHoc;
use App\Models\DeThiTracNghiem;
use App\Models\LuotLamBaiThi;
use App\Models\GhiDanhKhoaHoc;

trait KiemTraTruyCapKhoaHoc
{
    /**
     * Kiểm tra quyền truy cập vào một Khóa học
     *
     * @param User|null $user
     * @param KhoaHoc $khoaHoc
     * @return bool
     */
    public function kiemTraQuyenKhoaHoc(?User $user, KhoaHoc $khoaHoc): bool
    {
        if (!$user) {
            return false;
        }

        // 1. Quản trị viên (id_phan_quyen = 1): Toàn quyền trên mọi khóa học
        if ((int) $user->id_phan_quyen === 1) {
            return true;
        }

        // 2. Giảng viên (id_phan_quyen = 2): Chỉ có quyền với khóa học do mình phụ trách hoặc tạo ra
        if ((int) $user->id_phan_quyen === 2) {
            return (int) $khoaHoc->id_giang_vien_phu_trach === (int) $user->id_nguoi_dung
                || (int) ($khoaHoc->id_nguoi_tao ?? 0) === (int) $user->id_nguoi_dung;
        }

        // 3. Học viên (id_phan_quyen = 3): Phải có bản ghi ghi danh với trang_thai_duyet == 1
        if ((int) $user->id_phan_quyen === 3) {
            return GhiDanhKhoaHoc::where('id_hoc_vien', $user->id_nguoi_dung)
                ->where('id_khoa_hoc', $khoaHoc->id_khoa_hoc)
                ->where('trang_thai_duyet', 1)
                ->exists();
        }

        return false;
    }

    /**
     * Kiểm tra quyền truy cập vào một Bài học
     *
     * @param User|null $user
     * @param ChiTietBaiHoc $baiHoc
     * @return bool
     */
    public function kiemTraQuyenBaiHoc(?User $user, ChiTietBaiHoc $baiHoc): bool
    {
        if (!$user) {
            return false;
        }

        if ((int) $user->id_phan_quyen === 1) {
            return true;
        }

        $chuongMuc = $baiHoc->chuongMuc;
        $khoaHoc = $chuongMuc ? $chuongMuc->khoaHoc : null;

        if (!$khoaHoc) {
            return false;
        }

        return $this->kiemTraQuyenKhoaHoc($user, $khoaHoc);
    }

    /**
     * Kiểm tra quyền truy cập vào một Đề thi
     *
     * @param User|null $user
     * @param DeThiTracNghiem $deThi
     * @return bool
     */
    public function kiemTraQuyenDeThi(?User $user, DeThiTracNghiem $deThi): bool
    {
        if (!$user) {
            return false;
        }

        if ((int) $user->id_phan_quyen === 1) {
            return true;
        }

        // Nếu đề thi là ôn tập cá nhân do học viên tự sinh, chỉ riêng học viên tạo đề mới có quyền truy cập
        if ($deThi->loai_de_thi === 'on_tap_ca_nhan' || !empty($deThi->id_nguoi_tao)) {
            $nguoiTao = $deThi->nguoiTao;
            if ($deThi->loai_de_thi === 'on_tap_ca_nhan' || ($nguoiTao && (int) $nguoiTao->id_phan_quyen === 3)) {
                if ((int) $user->id_phan_quyen === 3 && (int) $deThi->id_nguoi_tao !== (int) $user->id_nguoi_dung) {
                    return false;
                }
            }
        }

        // Tìm khóa học chứa đề thi này qua bài học
        $baiHoc = $deThi->baiHoc ?? ChiTietBaiHoc::find($deThi->id_chi_tiet_bai_hoc ?? $deThi->id_bai_hoc);
        if (!$baiHoc) {
            return false;
        }

        return $this->kiemTraQuyenBaiHoc($user, $baiHoc);
    }

    /**
     * Kiểm tra quyền xem Lượt làm bài thi / Kết quả thi
     *
     * @param User|null $user
     * @param LuotLamBaiThi $luotThi
     * @return bool
     */
    public function kiemTraQuyenLuotThi(?User $user, LuotLamBaiThi $luotThi): bool
    {
        if (!$user) {
            return false;
        }

        // Admin luôn có quyền xem
        if ((int) $user->id_phan_quyen === 1) {
            return true;
        }

        // Chính chủ học viên làm bài thi luôn có quyền xem
        if ((int) $luotThi->id_hoc_vien === (int) $user->id_nguoi_dung) {
            return true;
        }

        // Nếu là Giảng viên: Chỉ được xem nếu là giảng viên phụ trách khóa học chứa đề thi
        if ((int) $user->id_phan_quyen === 2) {
            $deThi = $luotThi->deThi;
            if ($deThi) {
                return $this->kiemTraQuyenDeThi($user, $deThi);
            }
        }

        return false;
    }
}

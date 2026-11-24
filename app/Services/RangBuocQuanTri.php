<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Các ràng buộc an toàn cho thao tác của Quản trị viên lên tài khoản. Luôn kiểm tra phía máy chủ.
 */
class RangBuocQuanTri
{
    /** Số quản trị viên đang hoạt động (vai trò 1, trạng thái kich_hoat), không tính $loaiTruId. */
    public static function soQuanTriConHoatDong(?int $loaiTruId = null): int
    {
        $q = DB::table('tai_khoan_nguoi_dung')
            ->where('id_phan_quyen', 1)
            ->where(function ($w) {
                $w->where('trang_thai_tai_khoan', 'kich_hoat')->orWhereNull('trang_thai_tai_khoan');
            });
        if ($loaiTruId !== null) {
            $q->where('id_nguoi_dung', '!=', $loaiTruId);
        }

        return $q->count();
    }

    /**
     * Có thể bỏ quyền/khóa tài khoản này mà hệ thống vẫn còn ít nhất một quản trị viên hoạt động không?
     * Tài khoản không phải quản trị viên đang hoạt động thì luôn được phép (không ảnh hưởng số quản trị còn lại).
     */
    public static function conQuanTriKhacNeuMatNguoiNay(User $nguoiDung): bool
    {
        $dangLaQuanTriHoatDong = (int) $nguoiDung->id_phan_quyen === 1
            && ($nguoiDung->trang_thai_tai_khoan ?? 'kich_hoat') === 'kich_hoat';

        if (!$dangLaQuanTriHoatDong) {
            return true;
        }

        return self::soQuanTriConHoatDong((int) $nguoiDung->id_nguoi_dung) >= 1;
    }

    /**
     * Mật khẩu tạm 12 ký tự (chữ hoa, chữ thường, số; bỏ các ký tự dễ nhầm như 0/O, 1/l/I), sinh bằng random_int.
     */
    public static function taoMatKhauTam(int $doDai = 12): string
    {
        $nhom = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnpqrstuvwxyz', '23456789'];
        $tatCa = implode('', $nhom);

        $ky = [];
        foreach ($nhom as $n) {            // mỗi nhóm có ít nhất một ký tự
            $ky[] = $n[random_int(0, strlen($n) - 1)];
        }
        while (count($ky) < $doDai) {
            $ky[] = $tatCa[random_int(0, strlen($tatCa) - 1)];
        }
        for ($i = count($ky) - 1; $i > 0; $i--) { // xáo trộn Fisher–Yates
            $j = random_int(0, $i);
            [$ky[$i], $ky[$j]] = [$ky[$j], $ky[$i]];
        }

        return implode('', $ky);
    }

    /**
     * Đếm dữ liệu gắn với tài khoản. Có bất kỳ mục nào > 0 thì không được xóa cứng (chỉ khóa).
     * Gồm 4 bảng có khóa ngoại tới tai_khoan_nguoi_dung và đề thi do người này tạo (cột id_nguoi_tao không có khóa ngoại).
     *
     * @return array<string,int> nhãn tiếng Việt => số bản ghi (chỉ các mục > 0)
     */
    public static function duLieuLienQuan(int $idNguoiDung): array
    {
        $dem = [
            'khóa học phụ trách'   => DB::table('khoa_hoc')->where('id_giang_vien_phu_trach', $idNguoiDung)->count(),
            'lượt ghi danh'        => DB::table('ghi_danh_khoa_hoc')->where('id_hoc_vien', $idNguoiDung)->count(),
            'lượt làm bài thi'     => DB::table('luot_lam_bai_thi')->where('id_hoc_vien', $idNguoiDung)->count(),
            'lịch sử hỏi đáp AI'   => DB::table('lich_su_tro_giang_ai')->where('id_hoc_vien', $idNguoiDung)->count(),
            'đề thi đã tạo'        => DB::table('de_thi_trac_nghiem')->where('id_nguoi_tao', $idNguoiDung)->count(),
        ];

        return array_filter($dem, fn ($n) => $n > 0);
    }
}

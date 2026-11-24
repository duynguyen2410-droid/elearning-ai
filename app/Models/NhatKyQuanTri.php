<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NhatKyQuanTri extends Model
{
    protected $table = 'nhat_ky_quan_tri';
    protected $primaryKey = 'id';
    public $timestamps = false;

    public const HANH_DONG = [
        'doi_vai_tro'      => 'Đổi vai trò',
        'doi_trang_thai'   => 'Đổi trạng thái',
        'dat_lai_mat_khau' => 'Đặt lại mật khẩu',
        'tao_tai_khoan'    => 'Tạo tài khoản',
        'xoa_tai_khoan'    => 'Xóa tài khoản',
    ];

    protected $fillable = ['id_quan_tri', 'id_nguoi_bi_tac_dong', 'hanh_dong', 'gia_tri_cu', 'gia_tri_moi', 'thoi_diem'];

    /**
     * Ghi một dòng nhật ký. Các khóa liên quan mật khẩu bị loại bỏ trước khi lưu để chắc chắn không lọt vào nhật ký.
     */
    public static function ghi(int $idQuanTri, ?int $idNguoiBiTacDong, string $hanhDong, ?array $cu = null, ?array $moi = null): self
    {
        return static::create([
            'id_quan_tri'          => $idQuanTri,
            'id_nguoi_bi_tac_dong' => $idNguoiBiTacDong,
            'hanh_dong'            => $hanhDong,
            'gia_tri_cu'           => $cu === null ? null : self::maHoa($cu),
            'gia_tri_moi'          => $moi === null ? null : self::maHoa($moi),
            'thoi_diem'            => now(),
        ]);
    }

    private static function maHoa(array $giaTri): string
    {
        $sach = array_filter($giaTri, fn ($khoa) => !preg_match('/mat_khau|password|token/i', (string) $khoa), ARRAY_FILTER_USE_KEY);

        return json_encode($sach, JSON_UNESCAPED_UNICODE);
    }

    public function nhanHanhDong(): string
    {
        return self::HANH_DONG[$this->hanh_dong] ?? $this->hanh_dong;
    }

    /** Mô tả ngắn "cũ → mới" cho màn hình nhật ký. */
    public function moTaThayDoi(): string
    {
        $cu = json_decode((string) $this->gia_tri_cu, true) ?: [];
        $moi = json_decode((string) $this->gia_tri_moi, true) ?: [];
        $dong = [];

        $nhan = static function ($khoa, $v) {
            if ($khoa === 'id_phan_quyen') {
                return User::VAI_TRO[(int) $v] ?? $v;
            }
            if ($khoa === 'trang_thai') {
                return User::TRANG_THAI[$v] ?? $v;
            }

            return $v;
        };

        foreach ($moi + $cu as $khoa => $_) {
            $a = $cu[$khoa] ?? null;
            $b = $moi[$khoa] ?? null;
            $ten = ['id_phan_quyen' => 'Vai trò', 'trang_thai' => 'Trạng thái', 'ly_do' => 'Lý do', 'ho_va_ten' => 'Họ tên', 'dia_chi_email' => 'Email'][$khoa] ?? $khoa;
            if ($a !== null && $b !== null) {
                $dong[] = $ten . ': ' . $nhan($khoa, $a) . ' → ' . $nhan($khoa, $b);
            } else {
                $dong[] = $ten . ': ' . $nhan($khoa, $b ?? $a);
            }
        }

        return implode('; ', $dong);
    }
}

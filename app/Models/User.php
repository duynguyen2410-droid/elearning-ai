<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    // Khớp đúng bảng 'tai_khoan_nguoi_dung' trong phpMyAdmin
    protected $table = 'tai_khoan_nguoi_dung';
    protected $primaryKey = 'id_nguoi_dung';

    const CREATED_AT = 'thoi_diem_tao';
    const UPDATED_AT = 'thoi_diem_cap_nhat';

    public const VAI_TRO = [1 => 'Quản trị viên', 2 => 'Giảng viên', 3 => 'Học viên'];
    public const TRANG_THAI = ['kich_hoat' => 'Kích hoạt', 'tam_khoa' => 'Tạm khóa', 'khoa' => 'Khóa'];

    /**
     * id_phan_quyen và trang_thai_tai_khoan vẫn nằm trong $fillable vì các luồng tạo tài khoản (đăng ký, seeder, Admin tạo)
     * truyền mảng tường minh. KHÔNG BAO GIỜ truyền dữ liệu request thô vào fill()/update(); form sửa thông tin của Admin
     * chỉ lấy các trường trong CapNhatNguoiDungRequest, còn đổi vai trò/trạng thái đi qua action riêng.
     */
    protected $fillable = [
        'id_phan_quyen',
        'ho_va_ten',
        'dia_chi_email',
        'mat_khau_ma_hoa',
        'trang_thai_tai_khoan',
    ];

    protected $hidden = [
        'mat_khau_ma_hoa',
        'remember_token',
    ];

    // Chỉ định cho Laravel biết cột mật khẩu là mat_khau_ma_hoa
    public function getAuthPassword()
    {
        return $this->mat_khau_ma_hoa;
    }

    // Quan hệ với bảng phân quyền
    public function phanQuyen()
    {
        return $this->belongsTo(PhanQuyen::class, 'id_phan_quyen', 'id_phan_quyen');
    }

    /**
     * Báo cho Laravel biết username dùng để đăng nhập là cột dia_chi_email
     */
    public function username()
    {
        return 'dia_chi_email';
    }

    // Accessors hỗ trợ hiển thị họ tên và email linh hoạt
    public function getHoTenAttribute()
    {
        return $this->ho_va_ten;
    }

    public function getEmailAttribute()
    {
        return $this->dia_chi_email;
    }

    /**
     * Vô hiệu hóa remember_token do bảng cơ sở dữ liệu không có cột này
     */
    public function getRememberToken()
    {
        return null;
    }

    public function setRememberToken($value)
    {
        // Không lưu do bảng không có cột remember_token
    }

    public function getRememberTokenName()
    {
        return '';
    }

    public function laQuanTri(): bool
    {
        return (int) $this->id_phan_quyen === 1;
    }

    public function tenVaiTro(): string
    {
        return self::VAI_TRO[(int) $this->id_phan_quyen] ?? 'Không xác định';
    }

    public function tenTrangThai(): string
    {
        return self::TRANG_THAI[$this->trang_thai_tai_khoan ?? 'kich_hoat'] ?? 'Không xác định';
    }

    /**
     * Cập nhật dòng người dùng mà KHÔNG làm đổi thoi_diem_dang_nhap_cuoi.
     * Cột này trong MySQL có ON UPDATE CURRENT_TIMESTAMP nên mọi UPDATE bình thường đều ghi đè nó;
     * gán lại chính giá trị hiện có buộc MySQL giữ nguyên.
     */
    public function capNhatGiuDangNhapCuoi(array $thuocTinh): void
    {
        $cotDangNhap = $this->getConnection()->getQueryGrammar()->wrap('thoi_diem_dang_nhap_cuoi');

        DB::table($this->getTable())
            ->where($this->getKeyName(), $this->getKey())
            ->update($thuocTinh + [
                'thoi_diem_cap_nhat' => now(),
                'thoi_diem_dang_nhap_cuoi' => DB::raw($cotDangNhap),
            ]);

        $this->forceFill($thuocTinh)->syncOriginal();
    }

    /**
     * Ghi nhận thời điểm đăng nhập thành công (chỉ cột này, không đụng cột khác).
     */
    public function ghiNhanDangNhap(): void
    {
        DB::table($this->getTable())
            ->where($this->getKeyName(), $this->getKey())
            ->update(['thoi_diem_dang_nhap_cuoi' => now()]);
    }
}

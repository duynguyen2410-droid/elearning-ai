<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LuotLamBaiThi extends Model
{
    protected $table = 'luot_lam_bai_thi';
    protected $primaryKey = 'id_luot_lam_bai';
    public $timestamps = false;

    protected $fillable = [
        'id_de_thi',
        'id_hoc_vien',
        'lan_thi_thu',
        'thoi_diem_bat_dau_lam',
        'thoi_diem_nop_bai',
        'tong_so_cau_hoi',
        'so_cau_tra_loi_dung',
        'tong_diem_dat_duoc',
        'ket_qua_xep_loai',
    ];

    /**
     * Kiểm tra lượt thi này đã được nộp bài chính thức chưa
     */
    public function getDaNopBaiAttribute(): bool
    {
        return !empty($this->thoi_diem_nop_bai)
            && $this->thoi_diem_nop_bai !== '0000-00-00 00:00:00'
            && !in_array($this->ket_qua_xep_loai, ['chua_xong', 'Chua_nop']);
    }

    /**
     * Lấy Carbon instance của thời điểm bắt đầu làm bài
     */
    public function getThoiDiemBatDauCarbonAttribute()
    {
        if (empty($this->thoi_diem_bat_dau_lam) || $this->thoi_diem_bat_dau_lam === '0000-00-00 00:00:00') {
            return null;
        }
        return $this->thoi_diem_bat_dau_lam instanceof \Carbon\Carbon
            ? $this->thoi_diem_bat_dau_lam
            : \Carbon\Carbon::parse($this->thoi_diem_bat_dau_lam);
    }

    // Thuộc về một đề thi
    public function deThi()
    {
        return $this->belongsTo(DeThiTracNghiem::class, 'id_de_thi', 'id_de_thi');
    }

    // Thuộc về một học viên
    public function hocVien()
    {
        return $this->belongsTo(User::class, 'id_hoc_vien', 'id_nguoi_dung');
    }
}
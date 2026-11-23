<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TienDoBaiHoc extends Model
{
    use HasFactory;

    protected $table = 'tien_do_bai_hoc';
    protected $primaryKey = 'id_tien_do';
    public $timestamps = false;

    protected $fillable = [
        'id_ghi_danh',
        'id_bai_hoc',
        'da_hoan_thanh',
        'thoi_diem_hoan_thanh',
    ];

    protected $casts = [
        'da_hoan_thanh' => 'boolean',
        'thoi_diem_hoan_thanh' => 'datetime',
    ];

    public function ghiDanh()
    {
        return $this->belongsTo(GhiDanhKhoaHoc::class, 'id_ghi_danh', 'id_ghi_danh');
    }

    public function baiHoc()
    {
        return $this->belongsTo(ChiTietBaiHoc::class, 'id_bai_hoc', 'id_bai_hoc');
    }
}

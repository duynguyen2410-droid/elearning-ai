<?php

namespace Database\Seeders;

use App\Models\CauHoiKiemTra;
use App\Models\ChiTietBaiHoc;
use App\Models\ChiTietCauTraLoi;
use App\Models\ChuongMucBaiHoc;
use App\Models\DanhMucKhoaHoc;
use App\Models\DeThiTracNghiem;
use App\Models\GhiDanhKhoaHoc;
use App\Models\KhoaHoc;
use App\Models\LuotLamBaiThi;
use App\Models\PhuongAnLuaChon;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Xóa toàn bộ dữ liệu do TrangChuDemoSeeder tạo (slug "demo-", email "@demo.edumind.test")
 * cùng các bản ghi phụ thuộc vào chúng, theo thứ tự an toàn khóa ngoại. Không đụng dữ liệu khác.
 *   php artisan db:seed --class=XoaDuLieuDemoSeeder
 */
class XoaDuLieuDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('Từ chối chạy trên môi trường production.');
            return;
        }

        $dem = DB::transaction(function () {
            $khoaIds = KhoaHoc::where('duong_dan_than_thien_slug', 'like', 'demo-%')->pluck('id_khoa_hoc');
            $chuongIds = ChuongMucBaiHoc::whereIn('id_khoa_hoc', $khoaIds)->pluck('id_chuong_muc');
            $baiIds = ChiTietBaiHoc::whereIn('id_chuong_muc', $chuongIds)->pluck('id_bai_hoc');

            // Mọi đề gắn với bài demo, kể cả đề ôn tập học viên tự sinh trên bài đó
            $deIds = DeThiTracNghiem::whereIn('id_bai_hoc', $baiIds)->orWhereIn('id_chi_tiet_bai_hoc', $baiIds)->pluck('id_de_thi');
            $cauIds = CauHoiKiemTra::whereIn('id_de_thi', $deIds)->pluck('id_cau_hoi');
            $luotIds = LuotLamBaiThi::whereIn('id_de_thi', $deIds)->pluck('id_luot_lam_bai');

            ChiTietCauTraLoi::whereIn('id_luot_lam_bai', $luotIds)->orWhereIn('id_cau_hoi', $cauIds)->delete();
            LuotLamBaiThi::whereIn('id_luot_lam_bai', $luotIds)->delete();
            PhuongAnLuaChon::whereIn('id_cau_hoi', $cauIds)->delete();
            CauHoiKiemTra::whereIn('id_cau_hoi', $cauIds)->delete();
            DeThiTracNghiem::whereIn('id_de_thi', $deIds)->delete();

            $ghiDanhIds = GhiDanhKhoaHoc::whereIn('id_khoa_hoc', $khoaIds)->pluck('id_ghi_danh');
            if (Schema::hasTable('tien_do_bai_hoc')) {
                DB::table('tien_do_bai_hoc')->whereIn('id_bai_hoc', $baiIds)->orWhereIn('id_ghi_danh', $ghiDanhIds)->delete();
            }
            if (Schema::hasTable('lich_su_tro_giang_ai')) {
                DB::table('lich_su_tro_giang_ai')->whereIn('id_bai_hoc', $baiIds)->delete();
            }
            GhiDanhKhoaHoc::whereIn('id_ghi_danh', $ghiDanhIds)->delete();

            ChiTietBaiHoc::whereIn('id_bai_hoc', $baiIds)->delete();
            ChuongMucBaiHoc::whereIn('id_chuong_muc', $chuongIds)->delete();
            KhoaHoc::whereIn('id_khoa_hoc', $khoaIds)->delete();

            // Danh mục và giảng viên demo chỉ xóa khi không còn khóa học thật nào trỏ tới
            $danhMucXoa = DanhMucKhoaHoc::where('duong_dan_than_thien_slug', 'like', 'demo-%')
                ->whereDoesntHave('danhSachKhoaHoc')
                ->delete();

            $giangVienDemo = User::where('dia_chi_email', 'like', '%' . TrangChuDemoSeeder::DUOI_EMAIL)->pluck('id_nguoi_dung');
            $conKhoaHoc = KhoaHoc::whereIn('id_giang_vien_phu_trach', $giangVienDemo)->pluck('id_giang_vien_phu_trach')->unique();
            $giangVienXoa = User::whereIn('id_nguoi_dung', $giangVienDemo->diff($conKhoaHoc))->delete();

            return [
                'khoa_hoc' => $khoaIds->count(),
                'bai_hoc' => $baiIds->count(),
                'de_thi' => $deIds->count(),
                'danh_muc' => $danhMucXoa,
                'giang_vien' => $giangVienXoa,
                'giang_vien_giu_lai' => $conKhoaHoc->count(),
            ];
        });

        $soTep = 0;
        foreach (glob(public_path('uploads/khoa_hoc/demo-*.svg')) ?: [] as $tep) {
            if (@unlink($tep)) {
                $soTep++;
            }
        }

        $this->command?->info(sprintf(
            'Đã xóa %d khóa học, %d bài học, %d đề thi, %d danh mục, %d giảng viên demo và %d ảnh SVG.',
            $dem['khoa_hoc'], $dem['bai_hoc'], $dem['de_thi'], $dem['danh_muc'], $dem['giang_vien'], $soTep
        ));
        if ($dem['giang_vien_giu_lai'] > 0) {
            $this->command?->warn("Giữ lại {$dem['giang_vien_giu_lai']} giảng viên demo vì vẫn phụ trách khóa học không phải demo.");
        }
    }
}

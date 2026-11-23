<?php

namespace Database\Seeders;

use App\Models\CauHoiKiemTra;
use App\Models\ChiTietBaiHoc;
use App\Models\ChuongMucBaiHoc;
use App\Models\DanhMucKhoaHoc;
use App\Models\DeThiTracNghiem;
use App\Models\KhoaHoc;
use App\Models\PhuongAnLuaChon;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Dữ liệu mẫu cho trang chủ. Chỉ chạy riêng:
 *   php artisan db:seed --class=TrangChuDemoSeeder
 * Chạy nhiều lần không sinh bản ghi trùng; xóa bằng XoaDuLieuDemoSeeder.
 * Không tạo học viên, ghi danh hay lượt thi để số liệu công khai chỉ phản ánh nội dung giảng dạy.
 */
class TrangChuDemoSeeder extends Seeder
{
    public const MAT_KHAU_DEMO = 'Demo@12345';
    public const DUOI_EMAIL = '@demo.edumind.test';

    /** Màu nền ảnh bìa theo danh mục, dùng cho ảnh bìa khóa học */
    private array $mauDanhMuc = [];

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('Từ chối chạy dữ liệu demo trên môi trường production.');
            return;
        }

        $duLieu = require __DIR__ . '/du_lieu/trang_chu_demo.php';

        Model::unguarded(function () use ($duLieu) {
            return DB::transaction(function () use ($duLieu) {
                $giangVien = $this->taoGiangVien($duLieu['giang_vien']);
                $danhMuc = $this->taoDanhMuc($duLieu['danh_muc']);
                $giangVienThat = User::where('id_phan_quyen', 2)
                    ->where('dia_chi_email', 'not like', '%' . self::DUOI_EMAIL)
                    ->orderBy('id_nguoi_dung')
                    ->pluck('id_nguoi_dung')
                    ->all();

                foreach ($duLieu['khoa_hoc'] as $khoa) {
                    $idGiangVien = $this->chonGiangVien($khoa['giang_vien'], $giangVien, $giangVienThat);
                    $this->taoKhoaHoc($khoa, $danhMuc[$khoa['danh_muc']], $idGiangVien);
                }

            });
        });

        $this->command?->info('Đã tạo dữ liệu demo cho trang chủ. Tài khoản giảng viên demo:');
        $this->command?->table(
            ['Họ tên', 'Email', 'Mật khẩu'],
            collect($duLieu['giang_vien'])->map(fn ($gv) => [$gv['ho_va_ten'], $gv['email'], self::MAT_KHAU_DEMO])->values()->all()
        );
    }

    /** @return array<string,int> khóa trong dữ liệu => id_nguoi_dung */
    private function taoGiangVien(array $danhSach): array
    {
        $ketQua = [];
        foreach ($danhSach as $khoa => $gv) {
            $user = User::updateOrCreate(
                ['dia_chi_email' => $gv['email']],
                [
                    'id_phan_quyen'        => 2,
                    'ho_va_ten'            => $gv['ho_va_ten'],
                    'mat_khau_ma_hoa'      => Hash::make(self::MAT_KHAU_DEMO),
                    'gioi_thieu_ban_than'  => $gv['gioi_thieu'],
                    'trang_thai_tai_khoan' => 'kich_hoat',
                ]
            );
            $ketQua[$khoa] = $user->id_nguoi_dung;
        }
        return $ketQua;
    }

    /** @return array<string,int> khóa trong dữ liệu => id_danh_muc */
    private function taoDanhMuc(array $danhSach): array
    {
        $ketQua = [];
        foreach ($danhSach as $khoa => $dm) {
            // Danh mục thật đã có thì giữ nguyên, không ghi đè
            if (!empty($dm['slug_hien_co'])) {
                $hienCo = DanhMucKhoaHoc::where('duong_dan_than_thien_slug', $dm['slug_hien_co'])->first();
                if ($hienCo) {
                    $ketQua[$khoa] = $hienCo->id_danh_muc;
                    continue;
                }
                $dm['slug'] = 'demo-' . $dm['slug_hien_co'];
            }

            $danhMuc = DanhMucKhoaHoc::updateOrCreate(
                ['duong_dan_than_thien_slug' => $dm['slug']],
                [
                    'ten_danh_muc'    => $dm['ten'],
                    'mo_ta_danh_muc'  => $dm['mo_ta'],
                    'thu_tu_hien_thi' => $dm['thu_tu'],
                    'hinh_anh'        => $this->taoAnhBia($dm['slug'], $dm['mau']),
                ]
            );
            $ketQua[$khoa] = $danhMuc->id_danh_muc;
        }

        $this->mauDanhMuc = collect($danhSach)->map(fn ($dm) => $dm['mau'])->all();
        return $ketQua;
    }

    private function chonGiangVien(string $khoa, array $giangVienDemo, array $giangVienThat): int
    {
        if (str_starts_with($khoa, 'hien_co:')) {
            if (!empty($giangVienThat)) {
                $viTri = (int) substr($khoa, 8);
                return $giangVienThat[$viTri % count($giangVienThat)];
            }
            // Chưa có giảng viên thật (ví dụ CSDL kiểm thử): chia đều cho giảng viên demo
            $ds = array_values($giangVienDemo);
            return $ds[((int) substr($khoa, 8)) % count($ds)];
        }
        return $giangVienDemo[$khoa];
    }

    private function taoKhoaHoc(array $khoa, int $idDanhMuc, int $idGiangVien): void
    {
        $tongPhut = collect($khoa['chuong'])->flatMap(fn ($c) => $c['bai'])->sum('phut');
        $anh = $this->taoAnhBia($khoa['slug'], $this->mauDanhMuc[$khoa['danh_muc']] ?? '#3E5560');

        $khoaHoc = KhoaHoc::updateOrCreate(
            ['duong_dan_than_thien_slug' => $khoa['slug']],
            [
                'id_giang_vien_phu_trach'      => $idGiangVien,
                'id_danh_muc'                  => $idDanhMuc,
                'tieu_de_khoa_hoc'             => $khoa['tieu_de'],
                'mo_ta_ngan_gon'               => $khoa['mo_ta'],
                'noi_dung_gioi_thieu_chi_tiet' => implode("\n\n", $khoa['gioi_thieu']),
                'duong_dan_anh_bia'            => $anh,
                'hinh_anh'                     => $anh,
                'cap_do_khoa_hoc'              => $khoa['cap_do'],
                'trang_thai_xuat_ban'          => 'xuat_ban',
                'trang_thai_mo_dang_ky'        => 1,
                'tong_thoi_luong_phut'         => $tongPhut,
                'thoi_diem_cap_nhat'           => Carbon::now(),
            ]
        );

        foreach ($khoa['chuong'] as $i => $chuongDuLieu) {
            $chuong = ChuongMucBaiHoc::updateOrCreate(
                ['id_khoa_hoc' => $khoaHoc->id_khoa_hoc, 'thu_tu_sap_xep' => $i + 1],
                ['tieu_de_chuong_muc' => $chuongDuLieu['tieu_de'], 'mo_ta_chuong_muc' => $chuongDuLieu['mo_ta']]
            );

            foreach ($chuongDuLieu['bai'] as $j => $bai) {
                $baiHoc = ChiTietBaiHoc::updateOrCreate(
                    ['id_chuong_muc' => $chuong->id_chuong_muc, 'thu_tu_sap_xep' => $j + 1],
                    [
                        'tieu_de_bai_hoc'           => $bai['tieu_de'],
                        'loai_bai_hoc'              => 'van_ban',
                        'duong_dan_video_bai_giang' => null,
                        'thoi_luong_video_giay'     => $bai['phut'] * 60,
                        'noi_dung_bai_hoc_chi_tiet' => $bai['noi_dung'],
                        'tom_tat_kien_thuc_cho_ai'  => $bai['tom_tat'],
                        'cho_phep_hoc_thu'          => 0,
                    ]
                );

                if (!empty($bai['de_thi'])) {
                    $this->taoDeThi($baiHoc, $bai['de_thi'], $idGiangVien);
                }
            }
        }
    }

    private function taoDeThi(ChiTietBaiHoc $baiHoc, array $cauHoi, int $idGiangVien): void
    {
        $soCau = count($cauHoi);
        $deThi = DeThiTracNghiem::updateOrCreate(
            ['id_bai_hoc' => $baiHoc->id_bai_hoc, 'loai_de_thi' => 'chinh_thuc'],
            [
                'id_chi_tiet_bai_hoc'     => $baiHoc->id_bai_hoc,
                'id_nguoi_tao'            => $idGiangVien,
                'tieu_de_de_thi'          => 'Kiểm tra: ' . $baiHoc->tieu_de_bai_hoc,
                'mo_ta_yeu_cau'           => "Đề {$soCau} câu do giảng viên biên soạn. Đạt từ 5 điểm trở lên.",
                'thoi_luong_lam_bai_phut' => max(5, $soCau * 2),
                'diem_so_toi_da'          => 10,
                'diem_so_qua_mon'         => 5,
                'so_lan_lam_lai_toi_da'   => 3,
                'cho_phep_xem_loi_giai'   => 1,
                'trang_thai_mo_de'        => 1,
            ]
        );

        foreach ($cauHoi as $i => [$noiDung, $phuongAn, $dapAn, $giaiThich, $mucDo]) {
            $cau = CauHoiKiemTra::updateOrCreate(
                ['id_de_thi' => $deThi->id_de_thi, 'thu_tu_hien_thi' => $i + 1],
                [
                    'noi_dung_cau_hoi'           => $noiDung,
                    'giai_thich_chi_tiet_dap_an' => $giaiThich,
                    'nguon_goc_cau_hoi'          => 'giang_vien_soan',
                    'trang_thai_kiem_duyet'      => 'da_duyet',
                    'muc_do_kho'                 => $mucDo,
                    'diem_so_cau_hoi'            => round(10 / $soCau, 2),
                ]
            );

            foreach (['A', 'B', 'C', 'D'] as $k => $kyTu) {
                PhuongAnLuaChon::updateOrCreate(
                    ['id_cau_hoi' => $cau->id_cau_hoi, 'ky_tu_phuong_an' => $kyTu],
                    ['noi_dung_phuong_an' => $phuongAn[$k], 'la_dap_an_chinh_xac' => $k === $dapAn ? 1 : 0]
                );
            }
        }
    }

    /**
     * Sinh ảnh bìa SVG phẳng, không chữ, cố định theo slug (chạy lại cho cùng kết quả).
     * Trả về đường dẫn tương đối so với public/.
     */
    private function taoAnhBia(string $slug, string $mauNen): string
    {
        $hat = crc32($slug);
        $ngauNhien = function (int $min, int $max) use (&$hat): int {
            $hat = ($hat * 1103515245 + 12345) & 0x7fffffff;
            return $min + ($hat % ($max - $min + 1));
        };

        $sang = '#FBF8F3';
        $hinh = [];
        $hinh[] = sprintf('<circle cx="%d" cy="%d" r="%d" fill="%s" fill-opacity="0.08"/>', $ngauNhien(760, 1100), $ngauNhien(180, 540), $ngauNhien(220, 320), $sang);
        for ($i = 0; $i < 3; $i++) {
            $hinh[] = sprintf(
                '<circle cx="%d" cy="%d" r="%d" fill="none" stroke="%s" stroke-opacity="0.%d" stroke-width="2"/>',
                $ngauNhien(180, 1100), $ngauNhien(120, 600), $ngauNhien(90, 300), $sang, $ngauNhien(18, 34)
            );
        }
        for ($i = 0; $i < 4; $i++) {
            $hinh[] = sprintf(
                '<line x1="%d" y1="%d" x2="%d" y2="%d" stroke="%s" stroke-opacity="0.%d" stroke-width="2"/>',
                $ngauNhien(0, 640), $ngauNhien(0, 720), $ngauNhien(640, 1280), $ngauNhien(0, 720), $sang, $ngauNhien(12, 24)
            );
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="1280" height="720" viewBox="0 0 1280 720">'
            . '<rect width="1280" height="720" fill="' . $mauNen . '"/>' . implode('', $hinh) . '</svg>' . "\n";

        $tuongDoi = 'uploads/khoa_hoc/' . $slug . '.svg';
        $tuyetDoi = public_path($tuongDoi);
        if (!is_dir(dirname($tuyetDoi))) {
            mkdir(dirname($tuyetDoi), 0755, true);
        }
        file_put_contents($tuyetDoi, $svg);

        return $tuongDoi;
    }
}

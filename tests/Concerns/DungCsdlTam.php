<?php

namespace Tests\Concerns;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dựng CSDL SQLite trong bộ nhớ cho các test giao diện dashboard.
 * Dự án không có migration cho các bảng nghiệp vụ nên lược đồ tối thiểu được tạo tại đây.
 * Không bao giờ chạm tới CSDL MySQL thật.
 */
trait DungCsdlTam
{
    protected function dungSqliteTam(string $csdl = ':memory:', string $ketNoi = 'dash_test'): void
    {
        config([
            "database.connections.{$ketNoi}" => ['driver' => 'sqlite', 'database' => $csdl, 'prefix' => '', 'foreign_key_constraints' => false],
            'database.default' => $ketNoi,
            'cache.default' => 'array',
        ]);
        DB::purge($ketNoi);
        DB::setDefaultConnection($ketNoi);
        Cache::flush();

        Schema::create('phan_quyen', function (Blueprint $t) {
            $t->increments('id_phan_quyen');
            $t->string('ma_dinh_danh_quyen')->nullable();
            $t->string('ten_hien_thi_quyen')->nullable();
            $t->string('mo_ta_quyen_han')->nullable();
        });
        Schema::create('tai_khoan_nguoi_dung', function (Blueprint $t) {
            $t->increments('id_nguoi_dung');
            $t->unsignedInteger('id_phan_quyen');
            $t->string('ho_va_ten');
            $t->string('dia_chi_email')->unique();
            $t->string('mat_khau_ma_hoa');
            $t->string('so_dien_thoai')->nullable();
            $t->string('duong_dan_anh_dai_dien')->nullable();
            $t->text('gioi_thieu_ban_than')->nullable();
            $t->string('trang_thai_tai_khoan')->default('kich_hoat');
            $t->string('remember_token')->nullable();
            $t->timestamp('thoi_diem_dang_nhap_cuoi')->nullable();
            $t->timestamp('thoi_diem_tao')->nullable();
            $t->timestamp('thoi_diem_cap_nhat')->nullable();
        });
        Schema::create('danh_muc_khoa_hoc', function (Blueprint $t) {
            $t->increments('id_danh_muc');
            $t->string('ten_danh_muc');
            $t->string('duong_dan_than_thien_slug')->unique();
            $t->text('mo_ta_danh_muc')->nullable();
            $t->integer('thu_tu_hien_thi')->default(1);
            $t->string('hinh_anh')->nullable();
        });
        Schema::create('khoa_hoc', function (Blueprint $t) {
            $t->increments('id_khoa_hoc');
            $t->unsignedInteger('id_giang_vien_phu_trach');
            $t->unsignedInteger('id_danh_muc');
            $t->string('tieu_de_khoa_hoc');
            $t->string('duong_dan_than_thien_slug')->unique();
            $t->string('mo_ta_ngan_gon')->nullable();
            $t->longText('noi_dung_gioi_thieu_chi_tiet')->nullable();
            $t->string('duong_dan_anh_bia')->nullable();
            $t->string('hinh_anh')->nullable();
            $t->string('cap_do_khoa_hoc')->default('co_ban');
            $t->string('trang_thai_xuat_ban')->default('ban_nhap');
            $t->tinyInteger('trang_thai_mo_dang_ky')->default(1);
            $t->integer('tong_thoi_luong_phut')->default(0);
            $t->timestamp('thoi_diem_tao')->nullable();
            $t->timestamp('thoi_diem_cap_nhat')->nullable();
        });
        Schema::create('chuong_muc_bai_hoc', function (Blueprint $t) {
            $t->increments('id_chuong_muc');
            $t->unsignedInteger('id_khoa_hoc');
            $t->string('tieu_de_chuong_muc');
            $t->text('mo_ta_chuong_muc')->nullable();
            $t->integer('thu_tu_sap_xep')->default(1);
        });
        Schema::create('chi_tiet_bai_hoc', function (Blueprint $t) {
            $t->increments('id_bai_hoc');
            $t->unsignedInteger('id_chuong_muc');
            $t->string('tieu_de_bai_hoc');
            $t->string('loai_bai_hoc')->default('video');
            $t->string('duong_dan_video_bai_giang')->nullable();
            $t->integer('thoi_luong_video_giay')->default(0);
            $t->longText('noi_dung_bai_hoc_chi_tiet')->nullable();
            $t->text('tom_tat_kien_thuc_cho_ai')->nullable();
            $t->string('duong_dan_tai_lieu_dinh_kem')->nullable();
            $t->tinyInteger('cho_phep_hoc_thu')->default(0);
            $t->integer('thu_tu_sap_xep')->default(1);
        });
        Schema::create('de_thi_trac_nghiem', function (Blueprint $t) {
            $t->increments('id_de_thi');
            $t->unsignedInteger('id_bai_hoc');
            $t->unsignedInteger('id_chi_tiet_bai_hoc')->nullable();
            $t->unsignedInteger('id_nguoi_tao')->nullable();
            $t->string('loai_de_thi')->default('chinh_thuc');
            $t->string('tieu_de_de_thi');
            $t->text('mo_ta_yeu_cau')->nullable();
            $t->integer('thoi_luong_lam_bai_phut')->default(15);
            $t->float('diem_so_toi_da')->default(10);
            $t->float('diem_so_qua_mon')->default(5);
            $t->integer('so_lan_lam_lai_toi_da')->default(3);
            $t->tinyInteger('cho_phep_xem_loi_giai')->default(1);
            $t->tinyInteger('trang_thai_mo_de')->default(1);
        });
        Schema::create('cau_hoi_kiem_tra', function (Blueprint $t) {
            $t->increments('id_cau_hoi');
            $t->unsignedInteger('id_de_thi');
            $t->text('noi_dung_cau_hoi');
            $t->text('giai_thich_chi_tiet_dap_an')->nullable();
            $t->string('nguon_goc_cau_hoi')->default('ai_tao');
            $t->string('trang_thai_kiem_duyet')->default('da_duyet');
            $t->string('muc_do_kho')->default('trung_binh');
            $t->float('diem_so_cau_hoi')->default(1);
            $t->integer('thu_tu_hien_thi')->default(1);
        });
        Schema::create('phuong_an_lua_chon', function (Blueprint $t) {
            $t->increments('id_phuong_an');
            $t->unsignedInteger('id_cau_hoi');
            $t->char('ky_tu_phuong_an', 1);
            $t->text('noi_dung_phuong_an');
            $t->tinyInteger('la_dap_an_chinh_xac')->default(0);
        });
        Schema::create('luot_lam_bai_thi', function (Blueprint $t) {
            $t->increments('id_luot_lam_bai');
            $t->unsignedInteger('id_de_thi');
            $t->unsignedInteger('id_hoc_vien');
            $t->integer('lan_thi_thu')->default(1);
            $t->timestamp('thoi_diem_bat_dau_lam')->nullable();
            $t->timestamp('thoi_diem_nop_bai')->nullable();
            $t->integer('tong_so_cau_hoi')->default(0);
            $t->integer('so_cau_tra_loi_dung')->default(0);
            $t->float('tong_diem_dat_duoc')->default(0);
            $t->string('ket_qua_xep_loai')->nullable();
        });
        Schema::create('chi_tiet_cau_tra_loi', function (Blueprint $t) {
            $t->increments('id_chi_tiet_tra_loi');
            $t->unsignedInteger('id_luot_lam_bai');
            $t->unsignedInteger('id_cau_hoi');
            $t->unsignedInteger('id_phuong_an_da_chon')->nullable();
            $t->tinyInteger('danh_gia_dung_sai')->default(0);
        });
        Schema::create('ghi_danh_khoa_hoc', function (Blueprint $t) {
            $t->increments('id_ghi_danh');
            $t->unsignedInteger('id_hoc_vien');
            $t->unsignedInteger('id_khoa_hoc');
            $t->float('phan_tram_hoan_thanh')->default(0);
            $t->string('trang_thai_khoa_hoc')->default('dang_hoc');
            $t->tinyInteger('trang_thai_duyet')->default(0);
            $t->timestamp('ngay_ghi_danh')->nullable();
            $t->timestamp('ngay_hoan_thanh')->nullable();
        });
        Schema::create('lich_su_tro_giang_ai', function (Blueprint $t) {
            $t->increments('id_hoi_dap');
            $t->unsignedInteger('id_hoc_vien');
            $t->unsignedInteger('id_bai_hoc');
            $t->text('noi_dung_cau_hoi_hoc_vien')->nullable();
            $t->longText('cau_tra_loi_tu_ai')->nullable();
            $t->timestamp('thoi_diem_hoi_dap')->nullable();
        });
        Schema::create('nhat_ky_quan_tri', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('id_quan_tri');
            $t->unsignedBigInteger('id_nguoi_bi_tac_dong')->nullable();
            $t->string('hanh_dong', 50);
            $t->text('gia_tri_cu')->nullable();
            $t->text('gia_tri_moi')->nullable();
            $t->timestamp('thoi_diem')->nullable();
        });
        Schema::create('tien_do_bai_hoc', function (Blueprint $t) {
            $t->increments('id_tien_do');
            $t->unsignedInteger('id_ghi_danh');
            $t->unsignedInteger('id_bai_hoc');
            $t->tinyInteger('da_hoan_thanh')->default(0);
            $t->timestamp('thoi_diem_hoan_thanh')->nullable();
        });
    }

    /**
     * Bộ dữ liệu nhỏ, đủ để cả 3 dashboard có nội dung. Trả về các id để test đối chiếu số liệu.
     * Số liệu chủ ý lệch nhau để lộ nhãn sai: 3 khóa (2 xuất bản), 2 học viên + 1 giảng viên + 1 admin,
     * 3 đề (1 chính thức có câu AI, 1 chính thức soạn tay, 1 ôn tập của học viên có câu AI).
     */
    protected function taoBoDuLieuMau(): array
    {
        $now = now()->toDateTimeString();
        $ids = [];

        foreach ([1 => 'quan_tri', 2 => 'giang_vien', 3 => 'hoc_vien'] as $id => $ma) {
            DB::table('phan_quyen')->insert(['id_phan_quyen' => $id, 'ma_dinh_danh_quyen' => $ma, 'ten_hien_thi_quyen' => $ma]);
        }

        $nguoi = [
            'admin' => [1, 'Quản Trị Thử', 'admin@dash.test'],
            'gv' => [2, 'Giảng Viên Thử', 'gv@dash.test'],
            'gv2' => [2, 'Giảng Viên Khác', 'gv2@dash.test'],
            'hv' => [3, 'Học Viên Thử', 'hv@dash.test'],
            'hv2' => [3, 'Học Viên Hai', 'hv2@dash.test'],
        ];
        foreach ($nguoi as $khoa => [$vaiTro, $ten, $mail]) {
            $ids[$khoa] = DB::table('tai_khoan_nguoi_dung')->insertGetId([
                'id_phan_quyen' => $vaiTro, 'ho_va_ten' => $ten, 'dia_chi_email' => $mail,
                'mat_khau_ma_hoa' => bcrypt('Mat@khau1'), 'trang_thai_tai_khoan' => 'kich_hoat',
                'thoi_diem_tao' => $now, 'thoi_diem_cap_nhat' => $now,
            ]);
        }

        $ids['dm'] = DB::table('danh_muc_khoa_hoc')->insertGetId(['ten_danh_muc' => 'Danh mục thử', 'duong_dan_than_thien_slug' => 'danh-muc-thu', 'mo_ta_danh_muc' => 'Mô tả danh mục thử']);

        $khoa = [
            'kh1' => ['gv', 'Lập trình PHP căn bản', 'xuat_ban'],
            'kh2' => ['gv', 'Cơ sở dữ liệu', 'xuat_ban'],
            'kh3' => ['gv2', 'Khóa học bản nháp', 'ban_nhap'],
        ];
        foreach ($khoa as $k => [$gv, $tieuDe, $trangThai]) {
            $ids[$k] = DB::table('khoa_hoc')->insertGetId([
                'id_giang_vien_phu_trach' => $ids[$gv], 'id_danh_muc' => $ids['dm'], 'tieu_de_khoa_hoc' => $tieuDe,
                'duong_dan_than_thien_slug' => 'thu-' . $k, 'mo_ta_ngan_gon' => 'Mô tả ngắn', 'cap_do_khoa_hoc' => 'co_ban',
                'trang_thai_xuat_ban' => $trangThai, 'trang_thai_mo_dang_ky' => 1, 'tong_thoi_luong_phut' => 60,
                'thoi_diem_tao' => $now, 'thoi_diem_cap_nhat' => $now,
            ]);
            $ids['ch_' . $k] = DB::table('chuong_muc_bai_hoc')->insertGetId(['id_khoa_hoc' => $ids[$k], 'tieu_de_chuong_muc' => 'Chương 1 ' . $tieuDe, 'thu_tu_sap_xep' => 1]);
        }

        foreach (['bh1' => 'ch_kh1', 'bh2' => 'ch_kh1', 'bh3' => 'ch_kh2', 'bh4' => 'ch_kh3'] as $b => $ch) {
            $ids[$b] = DB::table('chi_tiet_bai_hoc')->insertGetId([
                'id_chuong_muc' => $ids[$ch], 'tieu_de_bai_hoc' => 'Bài học ' . $b, 'loai_bai_hoc' => 'van_ban',
                'noi_dung_bai_hoc_chi_tiet' => 'Nội dung', 'tom_tat_kien_thuc_cho_ai' => 'Tóm tắt', 'thoi_luong_video_giay' => 600,
            ]);
        }

        $de = [
            'de_ai' => ['bh1', 'chinh_thuc', 'gv', 'Đề chính thức có câu AI', ['ai_tao']],
            'de_tay' => ['bh3', 'chinh_thuc', 'gv', 'Đề chính thức soạn tay', ['giang_vien_soan', 'giang_vien_soan']],
            'de_on' => ['bh1', 'on_tap_ca_nhan', 'hv', 'Đề ôn tập của học viên', ['ai_sinh', 'ai_sinh', 'ai_sinh']],
        ];
        foreach ($de as $k => [$bh, $loai, $tao, $tieuDe, $nguon]) {
            $ids[$k] = DB::table('de_thi_trac_nghiem')->insertGetId([
                'id_bai_hoc' => $ids[$bh], 'id_chi_tiet_bai_hoc' => $ids[$bh], 'id_nguoi_tao' => $ids[$tao], 'loai_de_thi' => $loai,
                'tieu_de_de_thi' => $tieuDe, 'thoi_luong_lam_bai_phut' => 10,
            ]);
            foreach ($nguon as $i => $nguonGoc) {
                $cau = DB::table('cau_hoi_kiem_tra')->insertGetId([
                    'id_de_thi' => $ids[$k], 'noi_dung_cau_hoi' => 'Câu hỏi ' . ($i + 1), 'giai_thich_chi_tiet_dap_an' => 'Giải thích',
                    'nguon_goc_cau_hoi' => $nguonGoc, 'trang_thai_kiem_duyet' => 'da_duyet', 'thu_tu_hien_thi' => $i + 1,
                ]);
                foreach (['A', 'B', 'C', 'D'] as $j => $ky) {
                    DB::table('phuong_an_lua_chon')->insert(['id_cau_hoi' => $cau, 'ky_tu_phuong_an' => $ky, 'noi_dung_phuong_an' => 'Phương án ' . $ky, 'la_dap_an_chinh_xac' => $j === 0 ? 1 : 0]);
                }
            }
        }

        // Học viên 1 đã được duyệt vào khóa 1; học viên 2 đang chờ duyệt khóa 1
        $ids['gd1'] = DB::table('ghi_danh_khoa_hoc')->insertGetId(['id_hoc_vien' => $ids['hv'], 'id_khoa_hoc' => $ids['kh1'], 'trang_thai_duyet' => 1, 'phan_tram_hoan_thanh' => 50, 'ngay_ghi_danh' => $now]);
        DB::table('ghi_danh_khoa_hoc')->insert(['id_hoc_vien' => $ids['hv2'], 'id_khoa_hoc' => $ids['kh1'], 'trang_thai_duyet' => 0, 'ngay_ghi_danh' => $now]);
        DB::table('tien_do_bai_hoc')->insert(['id_ghi_danh' => $ids['gd1'], 'id_bai_hoc' => $ids['bh1'], 'da_hoan_thanh' => 1, 'thoi_diem_hoan_thanh' => $now]);

        DB::table('luot_lam_bai_thi')->insert([
            'id_de_thi' => $ids['de_ai'], 'id_hoc_vien' => $ids['hv'], 'thoi_diem_bat_dau_lam' => $now, 'thoi_diem_nop_bai' => $now,
            'tong_so_cau_hoi' => 1, 'so_cau_tra_loi_dung' => 1, 'tong_diem_dat_duoc' => 10, 'ket_qua_xep_loai' => 'Dat',
        ]);

        return $ids;
    }
}

<?php

namespace Tests\Feature;

use App\Models\DanhMucKhoaHoc;
use App\Models\KhoaHoc;
use App\Models\User;
use Database\Seeders\TrangChuDemoSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Trang chủ chạy trên SQLite trong bộ nhớ để không chạm CSDL thật.
 * Dự án không có migration cho các bảng nghiệp vụ, nên lược đồ tối thiểu được dựng ngay trong test.
 */
class TrangChuTest extends TestCase
{
    private const BANG_DEM = [
        'tai_khoan_nguoi_dung', 'danh_muc_khoa_hoc', 'khoa_hoc', 'chuong_muc_bai_hoc',
        'chi_tiet_bai_hoc', 'de_thi_trac_nghiem', 'cau_hoi_kiem_tra', 'phuong_an_lua_chon',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.connections.trang_chu_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => false,
            ],
            'database.default' => 'trang_chu_test',
            'cache.default' => 'array',
        ]);
        DB::purge('trang_chu_test');
        DB::setDefaultConnection('trang_chu_test');
        Cache::flush();

        $this->taoLuocDo();
    }

    public function test_khach_mo_trang_chu_thanh_cong(): void
    {
        $this->taoKhoaHoc('Lập trình PHP căn bản');

        $this->get('/')
            ->assertOk()
            ->assertSee('Tìm khóa học phù hợp với bạn.')
            ->assertSee('Lập trình PHP căn bản');
    }

    public function test_khoa_hoc_chua_xuat_ban_khong_hien_thi(): void
    {
        $this->taoKhoaHoc('Khóa học đã xuất bản');
        $this->taoKhoaHoc('Khóa học bản nháp', 'ban_nhap');

        $this->get('/')->assertOk()->assertSee('Khóa học đã xuất bản')->assertDontSee('Khóa học bản nháp');
        $ketQua = $this->get('/?q=Khóa')->assertOk()->assertDontSee('Khóa học bản nháp')->viewData('ketQuaTimKiem');
        $this->assertSame(['Khóa học đã xuất bản'], $ketQua->pluck('tieu_de_khoa_hoc')->all());
    }

    public function test_ky_tu_dai_dien_khong_khop_toan_bo_khoa_hoc(): void
    {
        $this->taoKhoaHoc('Cơ sở dữ liệu');
        $this->taoKhoaHoc('Giao tiếp và thuyết trình');
        $this->taoKhoaHoc('Biến_toàn_cục trong PHP');

        $phanTram = $this->get('/?q=' . urlencode('%'))->assertOk()->assertSee('Không tìm thấy khóa học nào khớp.');
        $this->assertCount(0, $phanTram->viewData('ketQuaTimKiem'));

        // "_" chỉ được khớp đúng ký tự gạch dưới, không phải "một ký tự bất kỳ"
        $gachDuoi = $this->get('/?q=_')->assertOk()->viewData('ketQuaTimKiem');
        $this->assertSame(['Biến_toàn_cục trong PHP'], $gachDuoi->pluck('tieu_de_khoa_hoc')->all());
    }

    public function test_html_khong_chua_email_giang_vien(): void
    {
        $this->taoKhoaHoc('Quản trị dự án', 'xuat_ban', 'gv.bao.mat@example.test');

        $this->get('/')
            ->assertOk()
            ->assertSee('Giảng viên Kiểm Thử')
            ->assertDontSee('gv.bao.mat@example.test')
            ->assertDontSee('0909000111');
    }

    public function test_seeder_chay_hai_lan_khong_sinh_ban_ghi_trung(): void
    {
        // Hai danh mục thật như trên hệ thống để seeder dùng lại thay vì tạo bản demo thay thế
        DanhMucKhoaHoc::create(['ten_danh_muc' => 'Lập trình Web & Trí tuệ nhân tạo', 'duong_dan_than_thien_slug' => 'lap-trinh-web-tri-tue-nhan-tao', 'thu_tu_hien_thi' => 1]);
        DanhMucKhoaHoc::create(['ten_danh_muc' => 'Các Môn Học Đại Cương', 'duong_dan_than_thien_slug' => 'cac-mon-hoc-dai-cuong', 'thu_tu_hien_thi' => 2]);

        $this->seed(TrangChuDemoSeeder::class);
        $lan1 = $this->demSoBanGhi();
        $this->seed(TrangChuDemoSeeder::class);
        $lan2 = $this->demSoBanGhi();

        $this->assertSame($lan1, $lan2);
        $this->assertSame(4, $lan1['danh_muc_khoa_hoc']);
        $this->assertSame(10, $lan1['khoa_hoc']);
        $this->assertSame(3, $lan1['tai_khoan_nguoi_dung']);
        $this->assertSame(6, $lan1['de_thi_trac_nghiem']);

        // Mỗi câu hỏi có đúng 4 phương án và đúng 1 đáp án đúng
        $sai = DB::table('phuong_an_lua_chon')
            ->select('id_cau_hoi')
            ->groupBy('id_cau_hoi')
            ->havingRaw('COUNT(*) <> 4 OR SUM(la_dap_an_chinh_xac) <> 1')
            ->count();
        $this->assertSame(0, $sai);
    }

    public function test_tu_khoa_qua_80_ky_tu_bi_cat(): void
    {
        $this->taoKhoaHoc('Kinh tế vi mô');
        $dai = str_repeat('a', 200);

        $this->get('/?q=' . $dai)
            ->assertOk()
            ->assertSee('Kết quả cho “' . str_repeat('a', 80) . '”', false)
            ->assertDontSee(str_repeat('a', 81), false);
    }

    public function test_toan_trang_khong_qua_10_truy_van(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            $this->taoKhoaHoc("Khóa học số {$i}");
        }

        DB::enableQueryLog();
        $this->get('/?q=Khóa')->assertOk();
        $this->assertLessThanOrEqual(10, count(DB::getQueryLog()));
    }

    private function taoKhoaHoc(string $tieuDe, string $trangThai = 'xuat_ban', ?string $email = null): KhoaHoc
    {
        $giangVien = User::create([
            'id_phan_quyen' => 2,
            'ho_va_ten' => 'Giảng viên Kiểm Thử',
            'dia_chi_email' => $email ?? uniqid('gv_', true) . '@example.test',
            'mat_khau_ma_hoa' => 'khong-dung-de-dang-nhap',
            'trang_thai_tai_khoan' => 'kich_hoat',
        ]);
        DB::table('tai_khoan_nguoi_dung')->where('id_nguoi_dung', $giangVien->id_nguoi_dung)->update(['so_dien_thoai' => '0909000111']);

        $danhMuc = DanhMucKhoaHoc::firstOrCreate(
            ['duong_dan_than_thien_slug' => 'danh-muc-kiem-thu'],
            ['ten_danh_muc' => 'Danh mục kiểm thử', 'thu_tu_hien_thi' => 1]
        );

        return KhoaHoc::create([
            'id_giang_vien_phu_trach' => $giangVien->id_nguoi_dung,
            'id_danh_muc' => $danhMuc->id_danh_muc,
            'tieu_de_khoa_hoc' => $tieuDe,
            'duong_dan_than_thien_slug' => uniqid('khoa-', true),
            'mo_ta_ngan_gon' => 'Mô tả ngắn',
            'cap_do_khoa_hoc' => 'co_ban',
            'trang_thai_xuat_ban' => $trangThai,
            'trang_thai_mo_dang_ky' => 1,
            'tong_thoi_luong_phut' => 60,
        ]);
    }

    private function demSoBanGhi(): array
    {
        return collect(self::BANG_DEM)->mapWithKeys(fn ($bang) => [$bang => DB::table($bang)->count()])->all();
    }

    private function taoLuocDo(): void
    {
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
            $t->timestamp('thoi_diem_tao')->useCurrent();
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
            $t->longText('noi_dung_bai_hoc_chi_tiet');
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
    }
}

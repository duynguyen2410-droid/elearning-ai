<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\KhoaHoc;
use App\Models\DanhMucKhoaHoc;
use App\Models\ChuongMucBaiHoc;
use App\Models\ChiTietBaiHoc;
use App\Models\GhiDanhKhoaHoc;
use App\Models\DeThiTracNghiem;
use App\Services\GeminiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mockery;

class Phase5DatabaseIntegrityTest extends TestCase
{
    use DatabaseTransactions;

    protected User $lecturer;
    protected DanhMucKhoaHoc $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lecturer = User::create([
            'ho_va_ten' => 'Giang Vien Test Integrity',
            'dia_chi_email' => 'gv_integrity_' . uniqid() . '@example.com',
            'mat_khau_ma_hoa' => bcrypt('password'),
            'id_phan_quyen' => 2,
            'trang_thai_tai_khoan' => 'kich_hoat',
        ]);

        $this->category = DanhMucKhoaHoc::create([
            'ten_danh_muc' => 'Danh Muc Integrity',
            'duong_dan_than_thien' => 'danh-muc-integrity-' . uniqid(),
            'trang_thai_hien_thi' => 1,
        ]);
    }

    public function test_dang_ky_khoa_hoc_chong_trung_lap_va_cho_phep_gui_lai_khi_bi_tu_choi()
    {
        $hocVien = User::create([
            'ho_va_ten' => 'Student Integrity',
            'dia_chi_email' => 'student_integrity_' . uniqid() . '@example.com',
            'mat_khau_ma_hoa' => bcrypt('password'),
            'id_phan_quyen' => 3,
            'trang_thai_tai_khoan' => 'kich_hoat',
        ]);

        $khoaHoc = KhoaHoc::create([
            'ten_khoa_hoc' => 'Khoa Hoc Test Integrity',
            'id_danh_muc' => $this->category->id_danh_muc,
            'id_giang_vien_phu_trach' => $this->lecturer->id_nguoi_dung,
            'trang_thai_xuat_ban' => 'xuat_ban',
            'trang_thai_mo_dang_ky' => 1,
        ]);

        // Lần 1: Học viên đăng ký
        $response1 = $this->actingAs($hocVien)->post(route('hoc_vien.dang_ky_khoa_hoc', $khoaHoc->id_khoa_hoc));
        $response1->assertSessionHas('success');

        $this->assertDatabaseHas('ghi_danh_khoa_hoc', [
            'id_hoc_vien' => $hocVien->id_nguoi_dung,
            'id_khoa_hoc' => $khoaHoc->id_khoa_hoc,
            'trang_thai_duyet' => 0,
        ]);

        // Lần 2: Học viên gửi lại khi đang chờ duyệt -> Báo đang chờ duyệt
        $response2 = $this->actingAs($hocVien)->post(route('hoc_vien.dang_ky_khoa_hoc', $khoaHoc->id_khoa_hoc));
        $response2->assertSessionHas('warning');

        // Giả sử giảng viên từ chối (trang_thai_duyet = 2)
        GhiDanhKhoaHoc::where('id_hoc_vien', $hocVien->id_nguoi_dung)
            ->where('id_khoa_hoc', $khoaHoc->id_khoa_hoc)
            ->update(['trang_thai_duyet' => 2]);

        // Lần 3: Học viên gửi lại yêu cầu khi bị từ chối -> Chuyển về trạng thái chờ duyệt 0
        $response3 = $this->actingAs($hocVien)->post(route('hoc_vien.dang_ky_khoa_hoc', $khoaHoc->id_khoa_hoc));
        $response3->assertSessionHas('success');

        $this->assertDatabaseHas('ghi_danh_khoa_hoc', [
            'id_hoc_vien' => $hocVien->id_nguoi_dung,
            'id_khoa_hoc' => $khoaHoc->id_khoa_hoc,
            'trang_thai_duyet' => 0,
        ]);

        // Đảm bảo chỉ có DUY NHẤT 1 bản ghi ghi danh cho học viên này tại khóa học này
        $count = GhiDanhKhoaHoc::where('id_hoc_vien', $hocVien->id_nguoi_dung)
            ->where('id_khoa_hoc', $khoaHoc->id_khoa_hoc)
            ->count();
        $this->assertEquals(1, $count);
    }

    public function test_gioi_han_3_de_thi_ai_moi_bai_hoc_cho_hoc_vien()
    {
        $hocVien = User::create([
            'ho_va_ten' => 'Student AI Limit',
            'dia_chi_email' => 'student_limit_' . uniqid() . '@example.com',
            'mat_khau_ma_hoa' => bcrypt('password'),
            'id_phan_quyen' => 3,
            'trang_thai_tai_khoan' => 'kich_hoat',
        ]);

        $khoaHoc = KhoaHoc::create([
            'ten_khoa_hoc' => 'Khoa Hoc AI Limit Test',
            'id_danh_muc' => $this->category->id_danh_muc,
            'id_giang_vien_phu_trach' => $this->lecturer->id_nguoi_dung,
            'trang_thai_mo_dang_ky' => 1,
        ]);

        // Ghi danh được duyệt
        GhiDanhKhoaHoc::create([
            'id_hoc_vien' => $hocVien->id_nguoi_dung,
            'id_khoa_hoc' => $khoaHoc->id_khoa_hoc,
            'trang_thai_duyet' => 1,
            'trang_thai_khoa_hoc' => 'dang_hoc',
        ]);

        $chuongMuc = ChuongMucBaiHoc::create([
            'id_khoa_hoc' => $khoaHoc->id_khoa_hoc,
            'tieu_de_chuong_muc' => 'Chuong 1',
        ]);

        $baiHoc = ChiTietBaiHoc::create([
            'id_chuong_muc' => $chuongMuc->id_chuong_muc,
            'tieu_de_bai_hoc' => 'Bai hoc gioi han de AI',
            'noi_dung_bai_hoc_chi_tiet' => 'Noi dung chi tiet bai hoc',
        ]);

        // Tạo sẵn 3 đề thi AI cho học viên này tại bài học này
        for ($i = 1; $i <= 3; $i++) {
            DeThiTracNghiem::create([
                'id_bai_hoc' => $baiHoc->id_bai_hoc,
                'id_chi_tiet_bai_hoc' => $baiHoc->id_bai_hoc,
                'id_nguoi_tao' => $hocVien->id_nguoi_dung,
                'tieu_de_de_thi' => "Đề thi AI: Bai hoc gioi han de AI (Lần {$i})",
                'thoi_luong_lam_bai_phut' => 10,
                'trang_thai_mo_de' => 1,
            ]);
        }

        // Mock GeminiService (không được phép gọi API thật)
        $mockGemini = Mockery::mock(GeminiService::class);
        $mockGemini->shouldNotReceive('generateQuizQuestions');
        $this->app->instance(GeminiService::class, $mockGemini);

        // Gọi tạo đề lần thứ 4 -> Phải bị chặn với thông báo lỗi
        $response = $this->actingAs($hocVien)->post(route('hoc_vien.sinh_de_thi_ai', $baiHoc->id_bai_hoc), [
            'so_luong_cau_hoi' => 5,
        ]);

        $response->assertSessionHas('error');
        $this->assertEquals(3, DeThiTracNghiem::where('id_chi_tiet_bai_hoc', $baiHoc->id_bai_hoc)->where('id_nguoi_tao', $hocVien->id_nguoi_dung)->count());
    }
}

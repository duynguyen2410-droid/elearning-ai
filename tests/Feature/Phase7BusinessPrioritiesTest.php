<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\KhoaHoc;
use App\Models\DanhMucKhoaHoc;
use App\Models\ChuongMucBaiHoc;
use App\Models\ChiTietBaiHoc;
use App\Models\DeThiTracNghiem;
use App\Models\LuotLamBaiThi;
use App\Models\GhiDanhKhoaHoc;
use App\Models\TienDoBaiHoc;
use App\Models\CauHoiTracNghiem;
use App\Models\LuaChonDapAn;
use App\Services\GeminiService;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class Phase7BusinessPrioritiesTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $lecturer;
    protected User $studentA;
    protected User $studentB;
    protected DanhMucKhoaHoc $category;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Quản trị viên
        $this->admin = User::create([
            'ho_va_ten' => 'Admin P7',
            'dia_chi_email' => 'admin_p7_' . uniqid() . '@edumind.vn',
            'mat_khau_ma_hoa' => bcrypt('password'),
            'id_phan_quyen' => 1,
            'trang_thai_tai_khoan' => 'kich_hoat',
        ]);

        // 2. Giảng viên
        $this->lecturer = User::create([
            'ho_va_ten' => 'Giang Vien P7',
            'dia_chi_email' => 'gv_p7_' . uniqid() . '@edumind.vn',
            'mat_khau_ma_hoa' => bcrypt('password'),
            'id_phan_quyen' => 2,
            'trang_thai_tai_khoan' => 'kich_hoat',
        ]);

        // 3. Học viên A
        $this->studentA = User::create([
            'ho_va_ten' => 'Hoc Vien A P7',
            'dia_chi_email' => 'hva_p7_' . uniqid() . '@edumind.vn',
            'mat_khau_ma_hoa' => bcrypt('password'),
            'id_phan_quyen' => 3,
            'trang_thai_tai_khoan' => 'kich_hoat',
        ]);

        // 4. Học viên B
        $this->studentB = User::create([
            'ho_va_ten' => 'Hoc Vien B P7',
            'dia_chi_email' => 'hvb_p7_' . uniqid() . '@edumind.vn',
            'mat_khau_ma_hoa' => bcrypt('password'),
            'id_phan_quyen' => 3,
            'trang_thai_tai_khoan' => 'kich_hoat',
        ]);

        // 5. Danh mục khóa học
        $this->category = DanhMucKhoaHoc::create([
            'ten_danh_muc' => 'Danh Muc P7 ' . uniqid(),
            'duong_dan_than_thien' => 'danh-muc-p7-' . uniqid(),
            'trang_thai_hien_thi' => 1,
        ]);
    }

    /**
     * ƯU TIÊN 1: Khóa học chỉ mở đăng ký khi ĐỒNG THỜI trang_thai_xuat_ban = 'xuat_ban' và trang_thai_mo_dang_ky = 1
     */
    public function test_khoa_hoc_chua_xuat_ban_hoac_dong_dang_ky_khong_the_gui_yeu_cau()
    {
        // Khóa học 1: Chưa xuất bản (nhap) nhưng mo_dang_ky = 1
        $khChuaXuatBan = KhoaHoc::create([
            'id_danh_muc' => $this->category->id_danh_muc,
            'id_giang_vien_phu_trach' => $this->lecturer->id_nguoi_dung,
            'tieu_de_khoa_hoc' => 'Khoa Hoc Nhap P7',
            'duong_dan_than_thien_slug' => 'khoa-hoc-nhap-p7-' . uniqid(),
            'trang_thai_xuat_ban' => 'nhap',
            'trang_thai_mo_dang_ky' => 1,
        ]);

        // Học viên gửi yêu cầu đăng ký -> Bị từ chối
        $resp1 = $this->actingAs($this->studentA)->post(route('hoc_vien.dang_ky_khoa_hoc', $khChuaXuatBan->id_khoa_hoc));
        $resp1->assertSessionHas('error');
        $this->assertDatabaseMissing('ghi_danh_khoa_hoc', [
            'id_hoc_vien' => $this->studentA->id_nguoi_dung,
            'id_khoa_hoc' => $khChuaXuatBan->id_khoa_hoc,
        ]);

        // Khóa học 2: Đã xuất bản nhưng đóng đăng ký (mo_dang_ky = 0)
        $khDongDangKy = KhoaHoc::create([
            'id_danh_muc' => $this->category->id_danh_muc,
            'id_giang_vien_phu_trach' => $this->lecturer->id_nguoi_dung,
            'tieu_de_khoa_hoc' => 'Khoa Hoc Dong Dang Ky P7',
            'duong_dan_than_thien_slug' => 'khoa-hoc-dong-dang-ky-p7-' . uniqid(),
            'trang_thai_xuat_ban' => 'xuat_ban',
            'trang_thai_mo_dang_ky' => 0,
        ]);

        $resp2 = $this->actingAs($this->studentA)->post(route('hoc_vien.dang_ky_khoa_hoc', $khDongDangKy->id_khoa_hoc));
        $resp2->assertSessionHas('error');
        $this->assertDatabaseMissing('ghi_danh_khoa_hoc', [
            'id_hoc_vien' => $this->studentA->id_nguoi_dung,
            'id_khoa_hoc' => $khDongDangKy->id_khoa_hoc,
        ]);
    }

    /**
     * ƯU TIÊN 1: Ngoại lệ - Học viên ĐÃ ĐƯỢC DUYỆT vẫn bảo lưu quyền học khi khóa học bị gỡ xuất bản hoặc đóng đăng ký
     */
    public function test_hoc_vien_da_duoc_duyet_bao_luu_quyen_hoc_khi_khoa_hoc_tam_dong()
    {
        $kh = KhoaHoc::create([
            'id_danh_muc' => $this->category->id_danh_muc,
            'id_giang_vien_phu_trach' => $this->lecturer->id_nguoi_dung,
            'tieu_de_khoa_hoc' => 'Khoa Hoc Tam Dong P7',
            'duong_dan_than_thien_slug' => 'khoa-hoc-tam-dong-p7-' . uniqid(),
            'trang_thai_xuat_ban' => 'nhap', // Tạm gỡ xuất bản
            'trang_thai_mo_dang_ky' => 0,    // Đóng đăng ký
        ]);

        $ch = ChuongMucBaiHoc::create([
            'id_khoa_hoc' => $kh->id_khoa_hoc,
            'tieu_de_chuong_muc' => 'Chuong 1 P7',
            'thu_tu_sap_xep' => 1,
        ]);

        $bh = ChiTietBaiHoc::create([
            'id_chuong_muc' => $ch->id_chuong_muc,
            'tieu_de_bai_hoc' => 'Bai 1 P7',
            'noi_dung_bai_hoc' => 'Noi dung bai 1',
            'thu_tu_sap_xep' => 1,
        ]);

        // Học viên A đã được duyệt từ trước
        GhiDanhKhoaHoc::create([
            'id_hoc_vien' => $this->studentA->id_nguoi_dung,
            'id_khoa_hoc' => $kh->id_khoa_hoc,
            'trang_thai_duyet' => 1,
        ]);

        // Học viên A vẫn xem được bài học
        $resp = $this->actingAs($this->studentA)->get(route('student.lesson.show', $bh->id_bai_hoc));
        $resp->assertStatus(200);
        $resp->assertSee('Bai 1 P7');
    }

    /**
     * ƯU TIÊN 2: Đề thi của Giảng viên là 'chinh_thuc', đề của Học viên AI tạo là 'on_tap_ca_nhan'
     */
    public function test_phan_biet_loai_de_thi_chinh_thuc_va_on_tap_ca_nhan()
    {
        $kh = KhoaHoc::create([
            'id_danh_muc' => $this->category->id_danh_muc,
            'id_giang_vien_phu_trach' => $this->lecturer->id_nguoi_dung,
            'tieu_de_khoa_hoc' => 'Khoa Hoc Quiz P7',
            'duong_dan_than_thien_slug' => 'khoa-hoc-quiz-p7-' . uniqid(),
            'trang_thai_xuat_ban' => 'xuat_ban',
            'trang_thai_mo_dang_ky' => 1,
        ]);

        $ch = ChuongMucBaiHoc::create([
            'id_khoa_hoc' => $kh->id_khoa_hoc,
            'tieu_de_chuong_muc' => 'Chuong Quiz P7',
            'thu_tu_sap_xep' => 1,
        ]);

        $bh = ChiTietBaiHoc::create([
            'id_chuong_muc' => $ch->id_chuong_muc,
            'tieu_de_bai_hoc' => 'Bai Hoc Quiz P7',
            'thu_tu_sap_xep' => 1,
        ]);

        GhiDanhKhoaHoc::create([
            'id_hoc_vien' => $this->studentA->id_nguoi_dung,
            'id_khoa_hoc' => $kh->id_khoa_hoc,
            'trang_thai_duyet' => 1,
        ]);

        // Mock Gemini Service
        $mockGemini = $this->createMock(GeminiService::class);
        $mockGemini->method('generateQuizQuestions')->willReturn([
            [
                'noi_dung_cau_hoi' => 'Câu hỏi trắc nghiệm ôn tập AI?',
                'giai_thich' => 'Giải thích đáp án A',
                'muc_do_kho' => 'de',
                'phuong_an' => [
                    ['ky_tu' => 'A', 'noi_dung' => 'Đáp án A', 'dung' => 1],
                    ['ky_tu' => 'B', 'noi_dung' => 'Đáp án B', 'dung' => 0],
                    ['ky_tu' => 'C', 'noi_dung' => 'Đáp án C', 'dung' => 0],
                    ['ky_tu' => 'D', 'noi_dung' => 'Đáp án D', 'dung' => 0],
                ]
            ]
        ]);
        $this->app->instance(GeminiService::class, $mockGemini);

        // 1. Học viên A tạo đề thi AI
        $respAi = $this->actingAs($this->studentA)->post(route('baihoc.ai-tao-cau-hoi', $bh->id_bai_hoc), [
            'so_luong_cau_hoi' => 1,
        ]);
        $respAi->assertSessionHas('success');

        $quizHocVien = DeThiTracNghiem::where('id_bai_hoc', $bh->id_bai_hoc)
            ->where('id_nguoi_tao', $this->studentA->id_nguoi_dung)
            ->first();
        $this->assertNotNull($quizHocVien);
        $this->assertEquals('on_tap_ca_nhan', $quizHocVien->loai_de_thi);

        // 2. Học viên B KHÔNG ĐƯỢC PHÉP truy cập đề ôn tập cá nhân của học viên A
        $respForbidden = $this->actingAs($this->studentB)->get(route('quiz.take', $quizHocVien->id_de_thi));
        $respForbidden->assertRedirect(route('hoc_vien.tong_quan'));
        $respForbidden->assertSessionHas('error');

        // 3. Giảng viên tạo đề thi thủ công -> loai_de_thi là 'chinh_thuc'
        $respGv = $this->actingAs($this->lecturer)->post(route('giang_vien.de_thi.tao_thu_cong'), [
            'id_bai_hoc' => $bh->id_bai_hoc,
            'tieu_de_de_thi' => 'Đề chính thức từ Giảng viên P7',
            'thoi_luong_lam_bai_phut' => 15,
            'diem_so_qua_mon' => 5,
            'cau_hoi' => [
                [
                    'noi_dung' => 'Câu hỏi GV 1',
                    'phuong_an' => [
                        'A' => 'A1',
                        'B' => 'B1',
                        'C' => 'C1',
                        'D' => 'D1',
                    ],
                    'dap_an_dung' => 'A',
                    'giai_thich' => 'Giai thich 1'
                ]
            ]
        ]);
        $respGv->assertSessionHas('success');

        $quizGv = DeThiTracNghiem::where('id_bai_hoc', $bh->id_bai_hoc)
            ->where('id_nguoi_tao', $this->lecturer->id_nguoi_dung)
            ->first();
        $this->assertNotNull($quizGv);
        $this->assertEquals('chinh_thuc', $quizGv->loai_de_thi);
    }

    /**
     * ƯU TIÊN 3: Chặn xóa cứng khi đã có dữ liệu học viên (Khóa học, Đề thi, Bài học)
     */
    public function test_chan_xoa_cung_khoa_hoc_va_de_thi_khi_da_co_du_lieu_hoc_vien()
    {
        $kh = KhoaHoc::create([
            'id_danh_muc' => $this->category->id_danh_muc,
            'id_giang_vien_phu_trach' => $this->lecturer->id_nguoi_dung,
            'tieu_de_khoa_hoc' => 'Khoa Hoc Xoa P7',
            'duong_dan_than_thien_slug' => 'khoa-hoc-xoa-p7-' . uniqid(),
            'trang_thai_xuat_ban' => 'xuat_ban',
            'trang_thai_mo_dang_ky' => 1,
        ]);

        $ch = ChuongMucBaiHoc::create([
            'id_khoa_hoc' => $kh->id_khoa_hoc,
            'tieu_de_chuong_muc' => 'Chuong Xoa P7',
            'thu_tu_sap_xep' => 1,
        ]);

        $bh = ChiTietBaiHoc::create([
            'id_chuong_muc' => $ch->id_chuong_muc,
            'tieu_de_bai_hoc' => 'Bai Hoc Xoa P7',
            'thu_tu_sap_xep' => 1,
        ]);

        $quiz = DeThiTracNghiem::create([
            'id_bai_hoc' => $bh->id_bai_hoc,
            'id_nguoi_tao' => $this->lecturer->id_nguoi_dung,
            'tieu_de_de_thi' => 'De Thi Xoa P7',
            'loai_de_thi' => 'chinh_thuc',
            'thoi_luong_lam_bai_phut' => 10,
            'diem_so_qua_mon' => 5,
        ]);

        // 1. Tạo lượt làm bài cho đề thi
        LuotLamBaiThi::create([
            'id_de_thi' => $quiz->id_de_thi,
            'id_hoc_vien' => $this->studentA->id_nguoi_dung,
            'lan_thi' => 1,
            'thoi_diem_bat_dau' => now(),
            'thoi_diem_nop_bai' => now(),
            'diem_so' => 8.0,
            'trang_thai' => 'hoan_thanh',
        ]);

        // Giảng viên cố xóa đề thi -> Bị chặn
        $respDelQuiz = $this->actingAs($this->lecturer)->delete(route('giang_vien.de_thi.xoa', $quiz->id_de_thi));
        $respDelQuiz->assertSessionHas('error');
        $this->assertDatabaseHas('de_thi_trac_nghiem', ['id_de_thi' => $quiz->id_de_thi]);

        // Giảng viên cố xóa bài học chứa đề thi đã có lượt thi -> Bị chặn
        $respDelLesson = $this->actingAs($this->lecturer)->delete(route('giang_vien.bai_hoc.xoa', $bh->id_bai_hoc));
        $respDelLesson->assertSessionHas('error');
        $this->assertDatabaseHas('chi_tiet_bai_hoc', ['id_bai_hoc' => $bh->id_bai_hoc]);

        // 2. Tạo ghi danh khóa học
        GhiDanhKhoaHoc::create([
            'id_hoc_vien' => $this->studentA->id_nguoi_dung,
            'id_khoa_hoc' => $kh->id_khoa_hoc,
            'trang_thai_duyet' => 1,
        ]);

        // Giảng viên cố xóa khóa học đã có học viên đăng ký -> Bị chặn
        $respDelKhGv = $this->actingAs($this->lecturer)->delete(route('giang_vien.khoa_hoc.xoa', $kh->id_khoa_hoc));
        $respDelKhGv->assertSessionHas('error');
        $this->assertDatabaseHas('khoa_hoc', ['id_khoa_hoc' => $kh->id_khoa_hoc]);

        // Quản trị viên cố xóa khóa học đã có học viên đăng ký -> Bị chặn
        $respDelKhAdmin = $this->actingAs($this->admin)->delete(route('quan_tri.khoa_hoc.xoa', $kh->id_khoa_hoc));
        $respDelKhAdmin->assertSessionHas('error');
        $this->assertDatabaseHas('khoa_hoc', ['id_khoa_hoc' => $kh->id_khoa_hoc]);
    }

    /**
     * ƯU TIÊN 4: Cập nhật tiến độ học tập và tự động đổi trạng thái khi đạt 100%
     */
    public function test_cap_nhat_tien_do_khi_hoan_thanh_bai_hoc_va_dat_100_phan_tram()
    {
        $kh = KhoaHoc::create([
            'id_danh_muc' => $this->category->id_danh_muc,
            'id_giang_vien_phu_trach' => $this->lecturer->id_nguoi_dung,
            'tieu_de_khoa_hoc' => 'Khoa Hoc Tien Do P7',
            'duong_dan_than_thien_slug' => 'khoa-hoc-tien-do-p7-' . uniqid(),
            'trang_thai_xuat_ban' => 'xuat_ban',
            'trang_thai_mo_dang_ky' => 1,
        ]);

        $ch = ChuongMucBaiHoc::create([
            'id_khoa_hoc' => $kh->id_khoa_hoc,
            'tieu_de_chuong_muc' => 'Chuong Tien Do P7',
            'thu_tu_sap_xep' => 1,
        ]);

        // Khóa học gồm 2 bài học
        $bh1 = ChiTietBaiHoc::create([
            'id_chuong_muc' => $ch->id_chuong_muc,
            'tieu_de_bai_hoc' => 'Bai 1 Tien Do',
            'thu_tu_sap_xep' => 1,
        ]);

        $bh2 = ChiTietBaiHoc::create([
            'id_chuong_muc' => $ch->id_chuong_muc,
            'tieu_de_bai_hoc' => 'Bai 2 Tien Do',
            'thu_tu_sap_xep' => 2,
        ]);

        $ghiDanh = GhiDanhKhoaHoc::create([
            'id_hoc_vien' => $this->studentA->id_nguoi_dung,
            'id_khoa_hoc' => $kh->id_khoa_hoc,
            'trang_thai_duyet' => 1,
            'phan_tram_hoan_thanh' => 0,
            'trang_thai_khoa_hoc' => 'dang_hoc',
        ]);

        // 1. Học viên bấm hoàn thành bài học 1 (1 / 2 bài = 50%)
        $resp1 = $this->actingAs($this->studentA)->post(route('hoc_vien.bai_hoc.hoan_thanh', $bh1->id_bai_hoc));
        $resp1->assertSessionHas('success');

        $ghiDanh->refresh();
        $this->assertEquals(50.0, (float)$ghiDanh->phan_tram_hoan_thanh);
        $this->assertEquals('dang_hoc', $ghiDanh->trang_thai_khoa_hoc);

        // 2. Học viên bấm hoàn thành bài học 2 (2 / 2 bài = 100%)
        $resp2 = $this->actingAs($this->studentA)->post(route('hoc_vien.bai_hoc.hoan_thanh', $bh2->id_bai_hoc));
        $resp2->assertSessionHas('success');

        $ghiDanh->refresh();
        $this->assertEquals(100.0, (float)$ghiDanh->phan_tram_hoan_thanh);
        $this->assertEquals('hoan_thanh', $ghiDanh->trang_thai_khoa_hoc);
    }
}

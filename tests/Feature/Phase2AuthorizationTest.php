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
use App\Services\GeminiService;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class Phase2AuthorizationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $studentA;
    protected User $studentB;
    protected User $lecturer;
    protected KhoaHoc $course;
    protected ChiTietBaiHoc $lesson;
    protected DeThiTracNghiem $quiz;

    protected function setUp(): void
    {
        parent::setUp();

        // Tạo danh mục mẫu
        $category = DanhMucKhoaHoc::create([
            'ten_danh_muc' => 'Danh mục Test GĐ2',
            'duong_dan_than_thien' => 'danh-muc-test-gd2-' . uniqid(),
            'trang_thai_hien_thi' => 1,
        ]);

        // Tạo giảng viên
        $this->lecturer = User::create([
            'ho_va_ten' => 'Giảng viên Test',
            'dia_chi_email' => 'gv_test_' . uniqid() . '@edumind.vn',
            'mat_khau_ma_hoa' => bcrypt('password'),
            'id_phan_quyen' => 2,
            'trang_thai_tai_khoan' => 'kich_hoat',
        ]);

        // Tạo khóa học
        $this->course = KhoaHoc::create([
            'id_danh_muc' => $category->id_danh_muc,
            'id_giang_vien_phu_trach' => $this->lecturer->id_nguoi_dung,
            'id_nguoi_tao' => $this->lecturer->id_nguoi_dung,
            'tieu_de_khoa_hoc' => 'Khóa học Test IDOR',
            'duong_dan_than_thien' => 'khoa-hoc-test-idor-' . uniqid(),
            'trang_thai_mo_dang_ky' => 1,
            'trang_thai_xuat_ban' => 'da_xuat_ban',
        ]);

        // Tạo chương mục và bài học
        $chapter = ChuongMucBaiHoc::create([
            'id_khoa_hoc' => $this->course->id_khoa_hoc,
            'tieu_de_chuong_muc' => 'Chương 1',
            'thu_tu_sap_xep' => 1,
        ]);

        $this->lesson = ChiTietBaiHoc::create([
            'id_chuong_muc' => $chapter->id_chuong_muc,
            'tieu_de_bai_hoc' => 'Bài 1: Bảo mật Web',
            'noi_dung_bai_hoc_chi_tiet' => 'Nội dung bài học bảo mật',
            'tom_tat_kien_thuc_cho_ai' => 'Tóm tắt bí mật của bài 1',
        ]);

        // Tạo đề thi
        $this->quiz = DeThiTracNghiem::create([
            'id_bai_hoc' => $this->lesson->id_bai_hoc,
            'id_chi_tiet_bai_hoc' => $this->lesson->id_bai_hoc,
            'id_nguoi_tao' => $this->lecturer->id_nguoi_dung,
            'tieu_de_de_thi' => 'Đề thi trắc nghiệm bài 1',
            'thoi_luong_lam_bai_phut' => 15,
            'trang_thai_mo_de' => 1,
        ]);

        // Tạo học viên A và B
        $this->studentA = User::create([
            'ho_va_ten' => 'Học viên A',
            'dia_chi_email' => 'hocvien_a_' . uniqid() . '@edumind.vn',
            'mat_khau_ma_hoa' => bcrypt('password'),
            'id_phan_quyen' => 3,
            'trang_thai_tai_khoan' => 'kich_hoat',
        ]);

        $this->studentB = User::create([
            'ho_va_ten' => 'Học viên B',
            'dia_chi_email' => 'hocvien_b_' . uniqid() . '@edumind.vn',
            'mat_khau_ma_hoa' => bcrypt('password'),
            'id_phan_quyen' => 3,
            'trang_thai_tai_khoan' => 'kich_hoat',
        ]);
    }

    /**
     * 1. Học viên chưa được duyệt vào khóa học KHÔNG thể truy cập bài học
     */
    public function test_student_cannot_access_unapproved_course_lessons()
    {
        // Học viên A chưa ghi danh
        $response = $this->actingAs($this->studentA)->get('/hoc-vien/bai-hoc/' . $this->lesson->id_bai_hoc);
        $response->assertRedirect(route('hoc_vien.tong_quan'));
        $response->assertSessionHas('error');

        // Học viên A gửi yêu cầu nhưng đang chờ duyệt (trang_thai_duyet = 0)
        GhiDanhKhoaHoc::create([
            'id_hoc_vien' => $this->studentA->id_nguoi_dung,
            'id_khoa_hoc' => $this->course->id_khoa_hoc,
            'trang_thai_duyet' => 0,
        ]);

        $responsePending = $this->actingAs($this->studentA)->get('/hoc-vien/bai-hoc/' . $this->lesson->id_bai_hoc);
        $responsePending->assertRedirect(route('hoc_vien.tong_quan'));
        $responsePending->assertSessionHas('error');
    }

    /**
     * 2. Học viên chưa được duyệt KHÔNG thể truy cập đề thi
     */
    public function test_student_cannot_access_unauthorized_quiz()
    {
        // Học viên A chưa duyệt vào khóa học
        $response = $this->actingAs($this->studentA)->get('/hoc-vien/thi/' . $this->quiz->id_de_thi);
        $response->assertRedirect(route('hoc_vien.tong_quan'));
        $response->assertSessionHas('error');
    }

    /**
     * 3. IDOR: Học viên A KHÔNG thể xem kết quả thi của Học viên B
     */
    public function test_student_cannot_view_other_student_quiz_result()
    {
        // Tạo lượt thi của học viên B
        $attemptB = LuotLamBaiThi::create([
            'id_de_thi' => $this->quiz->id_de_thi,
            'id_hoc_vien' => $this->studentB->id_nguoi_dung,
            'lan_thi_thu' => 1,
            'thoi_diem_bat_dau_lam' => now()->subMinutes(10),
            'thoi_diem_nop_bai' => now(),
            'tong_so_cau_hoi' => 5,
            'so_cau_tra_loi_dung' => 5,
            'tong_diem_dat_duoc' => 10.0,
            'ket_qua_xep_loai' => 'Dat',
        ]);

        // Học viên A cố tình xem kết quả của B
        $response = $this->actingAs($this->studentA)->get('/hoc-vien/ket-qua/' . $attemptB->id_luot_lam_bai);
        $response->assertStatus(403);
    }

    /**
     * 4. IDOR Chatbot: Học viên chưa duyệt bài học thì Chatbot không nạp ngữ cảnh bài học
     */
    public function test_chatbot_cannot_access_context_of_unauthorized_lessons()
    {
        $this->mock(GeminiService::class, function ($mock) {
            $mock->shouldReceive('chat')
                ->withArgs(function ($message, $imageData, $context) {
                    // Ngữ cảnh phải rỗng vì học viên A chưa được duyệt vào khóa học này
                    return empty($context) || !str_contains($context, 'Tóm tắt bí mật của bài 1');
                })
                ->andReturn('Trả lời an toàn.');
        });

        $response = $this->actingAs($this->studentA)->postJson('/tro-ly-ai/hoi-dap', [
            'message' => 'Bài học này nói về gì?',
            'lesson_id' => $this->lesson->id_bai_hoc,
        ]);

        $response->assertOk();
    }
}

<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\KhoaHoc;
use App\Models\DanhMucKhoaHoc;
use App\Models\ChuongMucBaiHoc;
use App\Models\ChiTietBaiHoc;
use App\Models\DeThiTracNghiem;
use App\Models\CauHoiKiemTra;
use App\Models\PhuongAnLuaChon;
use App\Models\LuotLamBaiThi;
use App\Models\GhiDanhKhoaHoc;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Carbon\Carbon;

class Phase3AntiCheatTest extends TestCase
{
    use DatabaseTransactions;

    protected User $student;
    protected User $lecturer;
    protected KhoaHoc $course;
    protected ChiTietBaiHoc $lesson;
    protected DeThiTracNghiem $quiz;
    protected CauHoiKiemTra $q1;
    protected CauHoiKiemTra $q2;
    protected PhuongAnLuaChon $q1Correct;
    protected PhuongAnLuaChon $q1Wrong;
    protected PhuongAnLuaChon $q2Correct;
    protected PhuongAnLuaChon $q2Wrong;

    protected function setUp(): void
    {
        parent::setUp();

        $category = DanhMucKhoaHoc::create([
            'ten_danh_muc' => 'DM AntiCheat',
            'duong_dan_than_thien' => 'dm-anticheat-' . uniqid(),
            'trang_thai_hien_thi' => 1,
        ]);

        $this->lecturer = User::create([
            'ho_va_ten' => 'GV AntiCheat',
            'dia_chi_email' => 'gv_ac_' . uniqid() . '@edumind.vn',
            'mat_khau_ma_hoa' => bcrypt('password'),
            'id_phan_quyen' => 2,
            'trang_thai_tai_khoan' => 'kich_hoat',
        ]);

        $this->course = KhoaHoc::create([
            'id_danh_muc' => $category->id_danh_muc,
            'id_giang_vien_phu_trach' => $this->lecturer->id_nguoi_dung,
            'id_nguoi_tao' => $this->lecturer->id_nguoi_dung,
            'tieu_de_khoa_hoc' => 'Khóa học AntiCheat',
            'duong_dan_than_thien' => 'khoa-hoc-ac-' . uniqid(),
            'trang_thai_mo_dang_ky' => 1,
            'trang_thai_xuat_ban' => 'da_xuat_ban',
        ]);

        $chapter = ChuongMucBaiHoc::create([
            'id_khoa_hoc' => $this->course->id_khoa_hoc,
            'tieu_de_chuong_muc' => 'Chương AC',
            'thu_tu_sap_xep' => 1,
        ]);

        $this->lesson = ChiTietBaiHoc::create([
            'id_chuong_muc' => $chapter->id_chuong_muc,
            'tieu_de_bai_hoc' => 'Bài học AC',
            'noi_dung_bai_hoc_chi_tiet' => 'Nội dung bài học',
        ]);

        $this->quiz = DeThiTracNghiem::create([
            'id_bai_hoc' => $this->lesson->id_bai_hoc,
            'id_chi_tiet_bai_hoc' => $this->lesson->id_bai_hoc,
            'id_nguoi_tao' => $this->lecturer->id_nguoi_dung,
            'tieu_de_de_thi' => 'Đề thi 2 câu',
            'thoi_luong_lam_bai_phut' => 10,
            'trang_thai_mo_de' => 1,
            'so_lan_lam_lai_toi_da' => 5,
        ]);

        // Tạo 2 câu hỏi (mỗi câu 2 phương án)
        $this->q1 = CauHoiKiemTra::create([
            'id_de_thi' => $this->quiz->id_de_thi,
            'noi_dung_cau_hoi' => 'Câu hỏi 1?',
            'giai_thich_chi_tiet_dap_an' => 'Giải thích bí mật câu 1',
        ]);

        $this->q1Correct = PhuongAnLuaChon::create([
            'id_cau_hoi' => $this->q1->id_cau_hoi,
            'ky_tu_phuong_an' => 'A',
            'noi_dung_phuong_an' => 'Đáp án đúng 1',
            'la_dap_an_chinh_xac' => 1,
        ]);

        $this->q1Wrong = PhuongAnLuaChon::create([
            'id_cau_hoi' => $this->q1->id_cau_hoi,
            'ky_tu_phuong_an' => 'B',
            'noi_dung_phuong_an' => 'Đáp án sai 1',
            'la_dap_an_chinh_xac' => 0,
        ]);

        $this->q2 = CauHoiKiemTra::create([
            'id_de_thi' => $this->quiz->id_de_thi,
            'noi_dung_cau_hoi' => 'Câu hỏi 2?',
            'giai_thich_chi_tiet_dap_an' => 'Giải thích bí mật câu 2',
        ]);

        $this->q2Correct = PhuongAnLuaChon::create([
            'id_cau_hoi' => $this->q2->id_cau_hoi,
            'ky_tu_phuong_an' => 'A',
            'noi_dung_phuong_an' => 'Đáp án đúng 2',
            'la_dap_an_chinh_xac' => 1,
        ]);

        $this->q2Wrong = PhuongAnLuaChon::create([
            'id_cau_hoi' => $this->q2->id_cau_hoi,
            'ky_tu_phuong_an' => 'B',
            'noi_dung_phuong_an' => 'Đáp án sai 2',
            'la_dap_an_chinh_xac' => 0,
        ]);

        // Tạo học viên và duyệt vào khóa học
        $this->student = User::create([
            'ho_va_ten' => 'Học viên AntiCheat',
            'dia_chi_email' => 'student_ac_' . uniqid() . '@edumind.vn',
            'mat_khau_ma_hoa' => bcrypt('password'),
            'id_phan_quyen' => 3,
            'trang_thai_tai_khoan' => 'kich_hoat',
        ]);

        GhiDanhKhoaHoc::create([
            'id_hoc_vien' => $this->student->id_nguoi_dung,
            'id_khoa_hoc' => $this->course->id_khoa_hoc,
            'trang_thai_duyet' => 1,
        ]);
    }

    /**
     * 1. Giao diện làm bài KHÔNG để lộ la_dap_an_chinh_xac hay giai_thich_chi_tiet_dap_an
     */
    public function test_exam_payload_does_not_leak_correct_answers()
    {
        $response = $this->actingAs($this->student)->get('/hoc-vien/thi/' . $this->quiz->id_de_thi);
        $response->assertOk();

        // Không chứa chuỗi giải thích chi tiết trong source HTML
        $response->assertDontSee('Giải thích bí mật câu 1');
        $response->assertDontSee('Giải thích bí mật câu 2');

        // Model PhuongAnLuaChon khi serialize qua mảng/JSON không có key 'la_dap_an_chinh_xac'
        $serializedOption = $this->q1Correct->toArray();
        $this->assertArrayNotHasKey('la_dap_an_chinh_xac', $serializedOption);
    }

    /**
     * 2. Chấm điểm 100% tại Server: Trả lời 1 câu / bỏ 1 câu chỉ được 5.0 điểm (không phải 10.0)
     */
    public function test_quiz_submission_calculates_score_server_side_and_enforces_timer()
    {
        // Tạo lượt thi hợp lệ vừa bắt đầu (chưa nộp)
        $attempt = LuotLamBaiThi::create([
            'id_de_thi' => $this->quiz->id_de_thi,
            'id_hoc_vien' => $this->student->id_nguoi_dung,
            'lan_thi_thu' => 1,
            'thoi_diem_bat_dau_lam' => now()->subMinutes(2),
            'thoi_diem_nop_bai' => '0000-00-00 00:00:00',
            'ket_qua_xep_loai' => 'chua_xong',
            'tong_so_cau_hoi' => 2,
        ]);

        // Học viên chỉ nộp đáp án cho Câu 1 (bỏ câu 2)
        $response = $this->actingAs($this->student)->post('/hoc-vien/nop-bai/' . $this->quiz->id_de_thi, [
            'id_luot_lam_bai' => $attempt->id_luot_lam_bai,
            'cau_hoi' => [
                $this->q1->id_cau_hoi => $this->q1Correct->id_phuong_an,
            ],
        ]);

        $response->assertOk();

        // Kiểm tra lượt thi đã lưu: 1 đúng / 2 câu = 5.0 điểm
        $attempt->refresh();
        $this->assertEquals(1, $attempt->so_cau_tra_loi_dung);
        $this->assertEquals(2, $attempt->tong_so_cau_hoi);
        $this->assertEquals(5.0, (float)$attempt->tong_diem_dat_duoc);
        $this->assertTrue($attempt->da_nop_bai);
    }

    /**
     * 3. Kiểm tra hạn giờ ở server (+15s tolerance): Quá hạn bị từ chối
     */
    public function test_overtime_submission_is_rejected()
    {
        // Bài thi 10 phút, nhưng bắt đầu từ 11 phút trước (> 10 phút + 15 giây)
        $overtimeAttempt = LuotLamBaiThi::create([
            'id_de_thi' => $this->quiz->id_de_thi,
            'id_hoc_vien' => $this->student->id_nguoi_dung,
            'lan_thi_thu' => 2,
            'thoi_diem_bat_dau_lam' => now()->subMinutes(11),
            'thoi_diem_nop_bai' => '0000-00-00 00:00:00',
            'ket_qua_xep_loai' => 'chua_xong',
            'tong_so_cau_hoi' => 2,
        ]);

        $response = $this->actingAs($this->student)->post('/hoc-vien/nop-bai/' . $this->quiz->id_de_thi, [
            'id_luot_lam_bai' => $overtimeAttempt->id_luot_lam_bai,
            'cau_hoi' => [
                $this->q1->id_cau_hoi => $this->q1Correct->id_phuong_an,
            ],
        ]);

        $response->assertRedirect(route('hoc_vien.tong_quan'));
        $response->assertSessionHas('error');

        // Lượt thi không bị cập nhật điểm số (vẫn chưa nộp)
        $overtimeAttempt->refresh();
        $this->assertFalse($overtimeAttempt->da_nop_bai);
    }

    /**
     * 4. Chống nộp bài trùng lặp (Duplicate Submission / Race Condition)
     */
    public function test_concurrent_quiz_submission_does_not_create_duplicate_attempts()
    {
        // Lượt thi đã được nộp từ trước
        $submittedAttempt = LuotLamBaiThi::create([
            'id_de_thi' => $this->quiz->id_de_thi,
            'id_hoc_vien' => $this->student->id_nguoi_dung,
            'lan_thi_thu' => 1,
            'thoi_diem_bat_dau_lam' => now()->subMinutes(5),
            'thoi_diem_nop_bai' => now()->subMinutes(1),
            'tong_so_cau_hoi' => 2,
            'so_cau_tra_loi_dung' => 2,
            'tong_diem_dat_duoc' => 10.0,
            'ket_qua_xep_loai' => 'Dat',
        ]);

        $countBefore = LuotLamBaiThi::count();

        // Gửi lại request nộp bài cho cùng lượt thi đó
        $response = $this->actingAs($this->student)->post('/hoc-vien/nop-bai/' . $this->quiz->id_de_thi, [
            'id_luot_lam_bai' => $submittedAttempt->id_luot_lam_bai,
            'cau_hoi' => [
                $this->q1->id_cau_hoi => $this->q1Correct->id_phuong_an,
            ],
        ]);

        $response->assertRedirect(route('dethi.ketqua', $submittedAttempt->id_luot_lam_bai));
        $this->assertEquals($countBefore, LuotLamBaiThi::count());
    }
}

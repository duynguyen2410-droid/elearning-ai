<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\KhoaHoc;
use App\Models\DanhMucKhoaHoc;
use App\Models\ChuongMucBaiHoc;
use App\Models\ChiTietBaiHoc;
use App\Models\GhiDanhKhoaHoc;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class Phase6AccountSecurityAndUploadsTest extends TestCase
{
    use DatabaseTransactions;

    protected User $lecturer;
    protected DanhMucKhoaHoc $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lecturer = User::create([
            'ho_va_ten' => 'Giang Vien Security Phase 6',
            'dia_chi_email' => 'gv_phase6_' . uniqid() . '@example.com',
            'mat_khau_ma_hoa' => Hash::make('password123'),
            'id_phan_quyen' => 2,
            'trang_thai_tai_khoan' => 'kich_hoat',
        ]);

        $this->category = DanhMucKhoaHoc::create([
            'ten_danh_muc' => 'Danh Muc Phase 6',
            'duong_dan_than_thien_slug' => 'danh-muc-phase6-' . uniqid(),
            'trang_thai_hien_thi' => 1,
        ]);
    }

    public function test_tai_khoan_bi_khoa_khong_the_dang_nhap()
    {
        $lockedUser = User::create([
            'ho_va_ten' => 'Locked User',
            'dia_chi_email' => 'locked_' . uniqid() . '@example.com',
            'mat_khau_ma_hoa' => Hash::make('secret123'),
            'id_phan_quyen' => 3,
            'trang_thai_tai_khoan' => 'khoa',
        ]);

        $response = $this->post(route('login.post'), [
            'email' => $lockedUser->dia_chi_email,
            'password' => 'secret123',
        ]);

        $response->assertSessionHas('error');
        $this->assertFalse(auth()->check());
    }

    public function test_tai_khoan_bi_khoa_khi_dang_dang_nhap_se_bi_middleware_chan()
    {
        $user = User::create([
            'ho_va_ten' => 'Active Then Blocked',
            'dia_chi_email' => 'active_blocked_' . uniqid() . '@example.com',
            'mat_khau_ma_hoa' => Hash::make('password123'),
            'id_phan_quyen' => 3,
            'trang_thai_tai_khoan' => 'kich_hoat',
        ]);

        // Đang đăng nhập bình thường
        $this->actingAs($user);

        // Quản trị viên đổi trạng thái tài khoản thành 'khoa'
        $user->trang_thai_tai_khoan = 'khoa';
        $user->save();

        // Gửi request tiếp theo vào hệ thống
        $response = $this->get(route('hoc_vien.tong_quan'));

        // Phải bị đăng xuất và chuyển hướng về trang login với thông báo lỗi
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertFalse(auth()->check());
    }

    public function test_doi_mat_khau_kiem_tra_mat_khau_cu_chinh_xac()
    {
        $user = User::create([
            'ho_va_ten' => 'User Change Pass',
            'dia_chi_email' => 'changepass_' . uniqid() . '@example.com',
            'mat_khau_ma_hoa' => Hash::make('matkhaucu123'),
            'id_phan_quyen' => 3,
            'trang_thai_tai_khoan' => 'kich_hoat',
        ]);

        // Đổi mật khẩu nhưng nhập SAI mật khẩu hiện tại
        $responseFail = $this->actingAs($user)->post(route('tai_khoan.doi_mat_khau'), [
            'mat_khau_hien_tai' => 'matkhausai999',
            'mat_khau_moi' => 'matkhaumoi456',
            'mat_khau_moi_confirmation' => 'matkhaumoi456',
        ]);

        $responseFail->assertSessionHas('error');
        $user->refresh();
        $this->assertTrue(Hash::check('matkhaucu123', $user->mat_khau_ma_hoa));

        // Đổi mật khẩu thành công khi nhập ĐÚNG mật khẩu hiện tại
        $responseOk = $this->actingAs($user)->post(route('tai_khoan.doi_mat_khau'), [
            'mat_khau_hien_tai' => 'matkhaucu123',
            'mat_khau_moi' => 'matkhaumoi456',
            'mat_khau_moi_confirmation' => 'matkhaumoi456',
        ]);

        $responseOk->assertSessionHas('success');
        $user->refresh();
        $this->assertTrue(Hash::check('matkhaumoi456', $user->mat_khau_ma_hoa));
    }

    public function test_tai_tai_lieu_bai_hoc_kiem_tra_phan_quyen_chat_che()
    {
        Storage::fake('private');

        $khoaHoc = KhoaHoc::create([
            'ten_khoa_hoc' => 'Khoa Hoc Co Tai Lieu',
            'id_danh_muc' => $this->category->id_danh_muc,
            'id_giang_vien_phu_trach' => $this->lecturer->id_nguoi_dung,
            'trang_thai_mo_dang_ky' => 1,
        ]);

        $chuongMuc = ChuongMucBaiHoc::create([
            'id_khoa_hoc' => $khoaHoc->id_khoa_hoc,
            'tieu_de_chuong_muc' => 'Chuong 1 Tai Lieu',
        ]);

        // Tạo file tài liệu giả trong disk private
        $filePath = 'tai_lieu_bai_hoc/slide_bai_hoc.pdf';
        Storage::disk('private')->put($filePath, 'PDF Secret Content');

        $baiHoc = ChiTietBaiHoc::create([
            'id_chuong_muc' => $chuongMuc->id_chuong_muc,
            'tieu_de_bai_hoc' => 'Bai Hoc Kem File',
            'duong_dan_tai_lieu_dinh_kem' => $filePath,
        ]);

        $studentUnauthorized = User::create([
            'ho_va_ten' => 'Student Chua Duyet File',
            'dia_chi_email' => 'student_chua_duyet_file_' . uniqid() . '@example.com',
            'mat_khau_ma_hoa' => Hash::make('password123'),
            'id_phan_quyen' => 3,
            'trang_thai_tai_khoan' => 'kich_hoat',
        ]);

        // Học viên chưa đăng ký hoặc chưa duyệt -> 403 Forbidden
        $responseUnauth = $this->actingAs($studentUnauthorized)->get(route('bai_hoc.tai_tai_lieu', $baiHoc->id_bai_hoc));
        $responseUnauth->assertStatus(403);

        // Học viên đã duyệt ghi danh -> Được phép tải file
        GhiDanhKhoaHoc::create([
            'id_hoc_vien' => $studentUnauthorized->id_nguoi_dung,
            'id_khoa_hoc' => $khoaHoc->id_khoa_hoc,
            'trang_thai_duyet' => 1,
            'trang_thai_khoa_hoc' => 'dang_hoc',
        ]);

        $responseAuth = $this->actingAs($studentUnauthorized)->get(route('bai_hoc.tai_tai_lieu', $baiHoc->id_bai_hoc));
        $responseAuth->assertStatus(200);
    }
}

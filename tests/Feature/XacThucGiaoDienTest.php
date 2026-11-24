<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Giao diện + hành vi đăng nhập/đăng ký sau khi đồng bộ phong cách.
 * Chạy trên SQLite :memory:, chỉ tạo bảng tài khoản — không chạm cơ sở dữ liệu thật.
 */
class XacThucGiaoDienTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false],
        ]);
        DB::purge('sqlite');

        Schema::create('tai_khoan_nguoi_dung', function ($table) {
            $table->increments('id_nguoi_dung');
            $table->unsignedInteger('id_phan_quyen');
            $table->string('ho_va_ten');
            $table->string('dia_chi_email')->unique();
            $table->string('mat_khau_ma_hoa');
            $table->string('trang_thai_tai_khoan')->default('kich_hoat');
            $table->string('remember_token', 100)->nullable();
            $table->timestamp('thoi_diem_dang_nhap_cuoi')->nullable();
            $table->timestamp('thoi_diem_tao')->nullable();
            $table->timestamp('thoi_diem_cap_nhat')->nullable();
        });
    }

    private function taoNguoiDung(int $vaiTro, string $trangThai = 'kich_hoat'): User
    {
        return User::create([
            'ho_va_ten' => 'Nguoi Dung Test',
            'dia_chi_email' => 'u' . $vaiTro . $trangThai . '@edumind.test',
            'mat_khau_ma_hoa' => bcrypt('matkhau123'),
            'id_phan_quyen' => $vaiTro,
            'trang_thai_tai_khoan' => $trangThai,
        ]);
    }

    public function test_trang_dang_nhap_va_dang_ky_tra_200_co_csrf(): void
    {
        foreach (['/dang-nhap', '/dang-ky'] as $url) {
            $this->get($url)->assertOk()->assertSee('name="_token"', false);
        }
    }

    public function test_alias_login_van_hoat_dong(): void
    {
        $this->get('/login')->assertRedirect('/dang-nhap');
        $this->get('/register')->assertRedirect('/dang-ky');
    }

    public function test_dang_nhap_sai_hien_loi_va_giu_email(): void
    {
        $this->taoNguoiDung(3);

        $res = $this->from('/dang-nhap')->post('/dang-nhap', ['email' => 'u3kich_hoat@edumind.test', 'password' => 'sai-mat-khau']);
        $res->assertRedirect('/dang-nhap');

        $this->get('/dang-nhap')
            ->assertSee('Email hoặc mật khẩu không chính xác.')
            ->assertSee('value="u3kich_hoat@edumind.test"', false);
        $this->assertGuest();
    }

    public function test_tai_khoan_bi_khoa_khong_dang_nhap_duoc(): void
    {
        $this->taoNguoiDung(3, 'bi_khoa');

        $this->from('/dang-nhap')->post('/dang-nhap', ['email' => 'u3bi_khoa@edumind.test', 'password' => 'matkhau123'])
            ->assertRedirect('/dang-nhap');

        $this->get('/dang-nhap')->assertSee('Tài khoản của bạn đã bị khóa hoặc tạm ngưng hoạt động.');
        $this->assertGuest();
    }

    public function test_dang_ky_thieu_truong_hien_loi_tung_truong(): void
    {
        $this->from('/dang-ky')->post('/dang-ky', [])->assertRedirect('/dang-ky')
            ->assertSessionHasErrors(['ho_ten', 'email', 'password']);

        $html = $this->get('/dang-ky')->getContent();
        $this->assertStringContainsString('Vui lòng nhập họ và tên.', $html);
        $this->assertStringContainsString('Vui lòng nhập địa chỉ email.', $html);
        $this->assertStringContainsString('Vui lòng nhập mật khẩu.', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
    }

    /**
     * @dataProvider vaiTroProvider
     */
    public function test_dang_nhap_hop_le_chuyen_dung_dashboard(int $vaiTro, string $route): void
    {
        $user = $this->taoNguoiDung($vaiTro);

        $this->post('/dang-nhap', ['email' => $user->dia_chi_email, 'password' => 'matkhau123'])
            ->assertRedirect(route($route));
        $this->assertAuthenticatedAs($user);
    }

    public function vaiTroProvider(): array
    {
        return [
            'quan tri' => [1, 'quan_tri.tong_quan'],
            'giang vien' => [2, 'giang_vien.tong_quan'],
            'hoc vien' => [3, 'hoc_vien.tong_quan'],
        ];
    }

    public function test_vuot_gioi_han_dang_nhap_hien_trang_tieng_viet(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/dang-nhap', ['email' => 'khong-ton-tai@edumind.test', 'password' => 'x']);
        }

        $this->post('/dang-nhap', ['email' => 'khong-ton-tai@edumind.test', 'password' => 'x'])
            ->assertStatus(429)
            ->assertSee('Thao tác quá nhanh');
    }

    public function test_khung_dashboard_hien_ten_vai_tro_va_dang_xuat_co_csrf(): void
    {
        $user = $this->taoNguoiDung(1);

        // Trang chủ dùng layout riêng; kiểm tra khung qua view được render trực tiếp
        $html = view('layouts.khung')->with('errors', new \Illuminate\Support\ViewErrorBag())->render();
        $this->assertStringContainsString('Đăng nhập', $html);

        $this->actingAs($user);
        $html = view('layouts.khung')->with('errors', new \Illuminate\Support\ViewErrorBag())->render();
        $this->assertStringContainsString('Quản trị viên', $html);
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringContainsString('action="' . route('logout') . '"', $html);
    }
}

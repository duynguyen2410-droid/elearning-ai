<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\DungCsdlTam;
use Tests\TestCase;

/**
 * Khu vực Quản trị viên: danh sách, chi tiết và sửa thông tin người dùng. SQLite trong bộ nhớ.
 */
class QuanTriNguoiDungTest extends TestCase
{
    use DungCsdlTam;

    private array $ids;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dungSqliteTam();
        $this->ids = $this->taoBoDuLieuMau();
    }

    private function dangNhap(string $khoa): self
    {
        return $this->actingAs(User::find($this->ids[$khoa]));
    }

    private function themNguoi(int $vaiTro, string $ten, string $mail, string $trangThai = 'kich_hoat'): int
    {
        return DB::table('tai_khoan_nguoi_dung')->insertGetId([
            'id_phan_quyen' => $vaiTro, 'ho_va_ten' => $ten, 'dia_chi_email' => $mail,
            'mat_khau_ma_hoa' => bcrypt('x'), 'trang_thai_tai_khoan' => $trangThai,
        ]);
    }

    // ───────── Danh sách ─────────

    public function test_danh_sach_phan_trang_15_dong(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->themNguoi(3, "Nguoi so $i", "n$i@dash.test");
        }
        // 5 người mẫu + 20 = 25 → trang 1 có 15 dòng, trang 2 có 10 dòng
        $rep = $this->dangNhap('admin')->get('/quan-tri/tong-quan?tab=tai-khoan')->assertOk();
        $this->assertCount(15, $rep->viewData('danhSachTaiKhoan'));
        $this->assertSame(25, $rep->viewData('danhSachTaiKhoan')->total());
        $this->assertSame(25, $rep->viewData('tongTaiKhoan'));

        $rep2 = $this->dangNhap('admin')->get('/quan-tri/tong-quan?tab=tai-khoan&trang=2')->assertOk();
        $this->assertCount(10, $rep2->viewData('danhSachTaiKhoan'));
    }

    public function test_tim_kiem_theo_ten_va_email(): void
    {
        $this->themNguoi(3, 'Trần Thị Bích', 'bich@example.org');

        $ds = $this->dangNhap('admin')->get('/quan-tri/tong-quan?q=Bích')->assertOk()->viewData('danhSachTaiKhoan');
        $this->assertSame(['Trần Thị Bích'], $ds->pluck('ho_va_ten')->all());

        $ds = $this->dangNhap('admin')->get('/quan-tri/tong-quan?q=example.org')->viewData('danhSachTaiKhoan');
        $this->assertSame(['bich@example.org'], $ds->pluck('dia_chi_email')->all());
    }

    public function test_loc_theo_vai_tro_va_trang_thai(): void
    {
        $this->themNguoi(3, 'Hoc vien bi khoa', 'khoa@dash.test', 'khoa');
        $this->themNguoi(2, 'Giang vien tam khoa', 'tk@dash.test', 'tam_khoa');

        $hv = $this->dangNhap('admin')->get('/quan-tri/tong-quan?vai_tro=3')->viewData('danhSachTaiKhoan');
        $this->assertTrue($hv->every(fn ($u) => (int) $u->id_phan_quyen === 3));
        $this->assertSame(3, $hv->total()); // hv, hv2 và học viên bị khóa

        $khoa = $this->dangNhap('admin')->get('/quan-tri/tong-quan?trang_thai=khoa')->viewData('danhSachTaiKhoan');
        $this->assertSame(['Hoc vien bi khoa'], $khoa->pluck('ho_va_ten')->all());

        $ket = $this->dangNhap('admin')->get('/quan-tri/tong-quan?vai_tro=2&trang_thai=tam_khoa')->viewData('danhSachTaiKhoan');
        $this->assertSame(['Giang vien tam khoa'], $ket->pluck('ho_va_ten')->all());
    }

    public function test_gia_tri_loc_khong_hop_le_bi_bo_qua(): void
    {
        $rep = $this->dangNhap('admin')->get('/quan-tri/tong-quan?vai_tro=99&trang_thai=abc')->assertOk();
        $this->assertSame(5, $rep->viewData('danhSachTaiKhoan')->total());
    }

    public function test_danh_sach_hien_dung_cac_cot_va_trang_thai_rong(): void
    {
        $html = $this->dangNhap('admin')->get('/quan-tri/tong-quan?tab=tai-khoan')->assertOk()->getContent();
        foreach (['Họ tên', 'Email', 'Vai trò', 'Trạng thái', 'Đăng nhập cuối', 'Thao tác'] as $cot) {
            $this->assertStringContainsString('>' . $cot . '</th>', $html);
        }
        $this->dangNhap('admin')->get('/quan-tri/tong-quan?q=khong-ton-tai-xyz')
            ->assertOk()->assertSee('Không có người dùng nào khớp bộ lọc.');
    }

    // ───────── Chi tiết ─────────

    public function test_chi_tiet_hoc_vien_co_khoa_luot_thi_va_so_de_ai(): void
    {
        $rep = $this->dangNhap('admin')->get('/quan-tri/nguoi-dung/' . $this->ids['hv'])->assertOk();

        $this->assertCount(1, $rep->viewData('khoaDaGhiDanh'));
        $this->assertSame(1, (int) $rep->viewData('khoaDaGhiDanh')->first()->trang_thai_duyet);
        $this->assertCount(1, $rep->viewData('luotThiGanDay'));
        // Đề ôn tập mẫu do học viên 'hv' tạo
        $this->assertSame(1, $rep->viewData('soDeAi'));
        $rep->assertSee('Lập trình PHP căn bản')->assertSee('Đề chính thức có câu AI')->assertSee('Đã duyệt');
    }

    public function test_chi_tiet_hoc_vien_chi_lay_10_luot_thi_gan_nhat(): void
    {
        for ($i = 0; $i < 14; $i++) {
            DB::table('luot_lam_bai_thi')->insert(['id_de_thi' => $this->ids['de_ai'], 'id_hoc_vien' => $this->ids['hv'], 'tong_so_cau_hoi' => 1]);
        }
        $ds = $this->dangNhap('admin')->get('/quan-tri/nguoi-dung/' . $this->ids['hv'])->viewData('luotThiGanDay');
        $this->assertCount(10, $ds);
        $this->assertTrue($ds->first()->id_luot_lam_bai > $ds->last()->id_luot_lam_bai);
    }

    public function test_chi_tiet_giang_vien_co_khoa_so_hoc_vien_va_so_de(): void
    {
        $rep = $this->dangNhap('admin')->get('/quan-tri/nguoi-dung/' . $this->ids['gv'])->assertOk();

        $this->assertCount(2, $rep->viewData('khoaPhuTrach'));
        $this->assertSame(1, (int) $rep->viewData('soHocVienMoiKhoa')[$this->ids['kh1']]); // chỉ tính học viên đã duyệt
        $this->assertSame(2, $rep->viewData('soDeDaTao')); // 2 đề chính thức do gv tạo (đề ôn tập là của học viên)
        $rep->assertSee('Lập trình PHP căn bản')->assertSee('Cơ sở dữ liệu');
    }

    public function test_chi_tiet_nguoi_dung_khong_ton_tai_tra_404(): void
    {
        $this->dangNhap('admin')->get('/quan-tri/nguoi-dung/99999')->assertNotFound();
    }

    // ───────── Sửa thông tin ─────────

    public function test_sua_ho_ten_email_dien_thoai_gioi_thieu(): void
    {
        $this->dangNhap('admin')->post('/quan-tri/nguoi-dung/' . $this->ids['hv'] . '/cap-nhat', [
            'ho_va_ten' => '  Tên Mới  ', 'dia_chi_email' => 'MOI@Dash.Test', 'so_dien_thoai' => '0901 234 567', 'gioi_thieu_ban_than' => 'Giới thiệu mới',
        ])->assertRedirect(route('quan_tri.nguoi_dung.chi_tiet', $this->ids['hv']))->assertSessionHas('success');

        $u = DB::table('tai_khoan_nguoi_dung')->where('id_nguoi_dung', $this->ids['hv'])->first();
        $this->assertSame('Tên Mới', $u->ho_va_ten);
        $this->assertSame('moi@dash.test', $u->dia_chi_email);
        $this->assertSame('0901 234 567', $u->so_dien_thoai);
        $this->assertSame('Giới thiệu mới', $u->gioi_thieu_ban_than);
    }

    public function test_email_phai_duy_nhat_nhung_giu_nguyen_email_cua_chinh_minh_thi_duoc(): void
    {
        // Trùng email của người khác → lỗi
        $this->dangNhap('admin')->post('/quan-tri/nguoi-dung/' . $this->ids['hv'] . '/cap-nhat', [
            'ho_va_ten' => 'A', 'dia_chi_email' => 'gv@dash.test',
        ])->assertSessionHasErrors('dia_chi_email');

        // Giữ email cũ của chính mình → hợp lệ
        $this->dangNhap('admin')->post('/quan-tri/nguoi-dung/' . $this->ids['hv'] . '/cap-nhat', [
            'ho_va_ten' => 'Vẫn là tôi', 'dia_chi_email' => 'hv@dash.test',
        ])->assertSessionHasNoErrors();
    }

    public function test_form_sua_khong_the_doi_vai_tro_hay_trang_thai(): void
    {
        $this->dangNhap('admin')->post('/quan-tri/nguoi-dung/' . $this->ids['hv'] . '/cap-nhat', [
            'ho_va_ten' => 'Học Viên Thử', 'dia_chi_email' => 'hv@dash.test',
            'id_phan_quyen' => 1, 'trang_thai_tai_khoan' => 'khoa', 'mat_khau_ma_hoa' => 'hack',
        ])->assertSessionHasNoErrors();

        $u = DB::table('tai_khoan_nguoi_dung')->where('id_nguoi_dung', $this->ids['hv'])->first();
        $this->assertSame(3, (int) $u->id_phan_quyen);
        $this->assertSame('kich_hoat', $u->trang_thai_tai_khoan);
        $this->assertNotSame('hack', $u->mat_khau_ma_hoa);
    }

    public function test_dien_thoai_khong_hop_le_bi_tu_choi(): void
    {
        $this->dangNhap('admin')->post('/quan-tri/nguoi-dung/' . $this->ids['hv'] . '/cap-nhat', [
            'ho_va_ten' => 'A', 'dia_chi_email' => 'hv@dash.test', 'so_dien_thoai' => '<script>',
        ])->assertSessionHasErrors('so_dien_thoai');
    }

    // ───────── Đăng nhập cuối ─────────

    public function test_sua_thong_tin_khong_lam_doi_thoi_diem_dang_nhap_cuoi(): void
    {
        DB::table('tai_khoan_nguoi_dung')->where('id_nguoi_dung', $this->ids['hv'])->update(['thoi_diem_dang_nhap_cuoi' => '2026-01-02 03:04:05']);

        $this->dangNhap('admin')->post('/quan-tri/nguoi-dung/' . $this->ids['hv'] . '/cap-nhat', [
            'ho_va_ten' => 'Đổi tên', 'dia_chi_email' => 'hv@dash.test',
        ])->assertSessionHasNoErrors();

        $this->assertSame('2026-01-02 03:04:05', DB::table('tai_khoan_nguoi_dung')->where('id_nguoi_dung', $this->ids['hv'])->value('thoi_diem_dang_nhap_cuoi'));
    }

    public function test_dang_nhap_thanh_cong_ghi_thoi_diem_dang_nhap_cuoi(): void
    {
        DB::table('tai_khoan_nguoi_dung')->where('id_nguoi_dung', $this->ids['hv'])->update(['thoi_diem_dang_nhap_cuoi' => '2020-01-01 00:00:00']);

        $this->post('/dang-nhap', ['email' => 'hv@dash.test', 'password' => 'Mat@khau1'])->assertRedirect();

        $this->assertNotSame('2020-01-01 00:00:00', DB::table('tai_khoan_nguoi_dung')->where('id_nguoi_dung', $this->ids['hv'])->value('thoi_diem_dang_nhap_cuoi'));
    }

    // ───────── Phân quyền cơ bản ─────────

    public function test_trang_chi_tiet_chi_danh_cho_admin(): void
    {
        $this->dangNhap('gv')->get('/quan-tri/nguoi-dung/' . $this->ids['hv'])->assertForbidden();
        $this->dangNhap('hv')->post('/quan-tri/nguoi-dung/' . $this->ids['hv'] . '/cap-nhat', ['ho_va_ten' => 'x', 'dia_chi_email' => 'x@x.test'])->assertForbidden();
        $this->assertNotSame('x', DB::table('tai_khoan_nguoi_dung')->where('id_nguoi_dung', $this->ids['hv'])->value('ho_va_ten'));
    }
}

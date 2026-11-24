<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\RangBuocQuanTri;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\DungCsdlTam;
use Tests\TestCase;

/**
 * Đổi vai trò, đổi trạng thái, đặt lại mật khẩu và các ràng buộc an toàn của Quản trị viên. SQLite trong bộ nhớ.
 */
class QuanTriQuyenTrangThaiTest extends TestCase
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

    private function nguoi(string $khoa): object
    {
        return DB::table('tai_khoan_nguoi_dung')->where('id_nguoi_dung', $this->ids[$khoa])->first();
    }

    private function themAdmin(string $ten, string $trangThai = 'kich_hoat'): int
    {
        return DB::table('tai_khoan_nguoi_dung')->insertGetId([
            'id_phan_quyen' => 1, 'ho_va_ten' => $ten, 'dia_chi_email' => strtolower(str_replace(' ', '', $ten)) . '@dash.test',
            'mat_khau_ma_hoa' => bcrypt('x'), 'trang_thai_tai_khoan' => $trangThai,
        ]);
    }

    private function url(string $khoa, string $hanhDong): string
    {
        return '/quan-tri/nguoi-dung/' . $this->ids[$khoa] . '/' . $hanhDong;
    }

    // ───────── 403 cho mọi route quan-tri ─────────

    public function test_giang_vien_va_hoc_vien_nhan_403_o_moi_route_quan_tri(): void
    {
        $route = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'quan-tri'));
        $this->assertGreaterThan(15, $route->count(), 'Phải quét được toàn bộ route quan-tri');

        foreach (['gv', 'hv'] as $vaiTro) {
            foreach ($route as $r) {
                $uri = '/' . preg_replace('/\{[^}]+\}/', '1', $r->uri());
                $phuongThuc = collect($r->methods())->first(fn ($m) => !in_array($m, ['HEAD', 'OPTIONS']));
                $this->dangNhap($vaiTro)->call($phuongThuc, $uri)->assertStatus(403, "{$vaiTro} gọi {$phuongThuc} {$uri} phải nhận 403");
            }
        }
    }

    public function test_khach_chua_dang_nhap_bi_chuyen_ve_dang_nhap(): void
    {
        $this->get('/quan-tri/tong-quan')->assertRedirect('/dang-nhap');
        $this->post($this->url('hv', 'doi-vai-tro'), ['id_phan_quyen' => 1])->assertRedirect('/dang-nhap');
    }

    // ───────── Đổi vai trò ─────────

    public function test_admin_doi_vai_tro_nguoi_khac(): void
    {
        $this->dangNhap('admin')->post($this->url('hv', 'doi-vai-tro'), ['id_phan_quyen' => 2])
            ->assertRedirect(route('quan_tri.nguoi_dung.chi_tiet', $this->ids['hv']))->assertSessionHas('success');

        $this->assertSame(2, (int) $this->nguoi('hv')->id_phan_quyen);
    }

    public function test_vai_tro_khong_hop_le_bi_tu_choi(): void
    {
        foreach ([0, 4, 99, 'abc', ''] as $gia) {
            $this->dangNhap('admin')->post($this->url('hv', 'doi-vai-tro'), ['id_phan_quyen' => $gia])->assertSessionHasErrors('id_phan_quyen');
        }
        $this->assertSame(3, (int) $this->nguoi('hv')->id_phan_quyen);
    }

    public function test_admin_khong_tu_doi_vai_tro_cua_chinh_minh(): void
    {
        $this->dangNhap('admin')->post($this->url('admin', 'doi-vai-tro'), ['id_phan_quyen' => 3])->assertSessionHas('error');
        $this->assertSame(1, (int) $this->nguoi('admin')->id_phan_quyen);
    }

    public function test_route_alias_cu_van_hoat_dong_va_chi_doi_vai_tro(): void
    {
        $this->dangNhap('admin')->post(route('quan_tri.tai_khoan.cap_nhat_quyen', $this->ids['hv']), ['id_phan_quyen' => 2, 'trang_thai_tai_khoan' => 'khoa'])
            ->assertSessionHas('success');
        $u = $this->nguoi('hv');
        $this->assertSame(2, (int) $u->id_phan_quyen);
        $this->assertSame('kich_hoat', $u->trang_thai_tai_khoan, 'Alias cũ không còn đổi được trạng thái');
    }

    public function test_ha_quyen_quan_tri_khac_duoc_khi_con_quan_tri_hoat_dong(): void
    {
        $b = $this->themAdmin('Admin Hai');
        $this->dangNhap('admin')->post("/quan-tri/nguoi-dung/$b/doi-vai-tro", ['id_phan_quyen' => 2])->assertSessionHas('success');
        $this->assertSame(2, (int) DB::table('tai_khoan_nguoi_dung')->where('id_nguoi_dung', $b)->value('id_phan_quyen'));
    }

    // ───────── Quản trị viên cuối cùng ─────────

    public function test_rang_buoc_quan_tri_vien_cuoi_cung(): void
    {
        $admin = User::find($this->ids['admin']);

        // Chỉ có một quản trị hoạt động: không được mất người này
        $this->assertFalse(RangBuocQuanTri::conQuanTriKhacNeuMatNguoiNay($admin));

        // Thêm admin thứ hai đang bị khóa: vẫn chưa đủ
        $b = $this->themAdmin('Admin Khoa', 'khoa');
        $this->assertFalse(RangBuocQuanTri::conQuanTriKhacNeuMatNguoiNay($admin));

        // Admin thứ hai hoạt động: được phép
        DB::table('tai_khoan_nguoi_dung')->where('id_nguoi_dung', $b)->update(['trang_thai_tai_khoan' => 'kich_hoat']);
        $this->assertTrue(RangBuocQuanTri::conQuanTriKhacNeuMatNguoiNay($admin));

        // Tài khoản không phải quản trị luôn được phép
        $this->assertTrue(RangBuocQuanTri::conQuanTriKhacNeuMatNguoiNay(User::find($this->ids['hv'])));
    }

    public function test_khong_ha_quyen_hay_khoa_admin_cuoi_cung_qua_http(): void
    {
        // Hai quản trị: A (đang thao tác) và B. A hạ B thành giảng viên: được. Sau đó A là người cuối cùng.
        $b = $this->themAdmin('Admin Hai');
        $this->dangNhap('admin')->post("/quan-tri/nguoi-dung/$b/doi-vai-tro", ['id_phan_quyen' => 2])->assertSessionHas('success');
        $this->assertSame(1, RangBuocQuanTri::soQuanTriConHoatDong());

        // A không thể tự hạ/khóa mình (ràng buộc tự thân) → vẫn còn một quản trị
        $this->dangNhap('admin')->post($this->url('admin', 'doi-vai-tro'), ['id_phan_quyen' => 2])->assertSessionHas('error');
        $this->dangNhap('admin')->post($this->url('admin', 'doi-trang-thai'), ['trang_thai_tai_khoan' => 'khoa', 'ly_do' => 'thử'])->assertSessionHas('error');
        $this->assertSame(1, RangBuocQuanTri::soQuanTriConHoatDong());
    }

    // ───────── Đổi trạng thái ─────────

    public function test_khoa_tai_khoan_bat_buoc_co_ly_do(): void
    {
        foreach (['tam_khoa', 'khoa'] as $trangThai) {
            $this->dangNhap('admin')->post($this->url('hv', 'doi-trang-thai'), ['trang_thai_tai_khoan' => $trangThai])->assertSessionHasErrors('ly_do');
            $this->dangNhap('admin')->post($this->url('hv', 'doi-trang-thai'), ['trang_thai_tai_khoan' => $trangThai, 'ly_do' => '   '])->assertSessionHasErrors('ly_do');
        }
        $this->assertSame('kich_hoat', $this->nguoi('hv')->trang_thai_tai_khoan);
    }

    public function test_khoa_va_mo_khoa_tai_khoan(): void
    {
        $this->dangNhap('admin')->post($this->url('hv', 'doi-trang-thai'), ['trang_thai_tai_khoan' => 'tam_khoa', 'ly_do' => 'Nghi vấn gian lận'])->assertSessionHas('success');
        $this->assertSame('tam_khoa', $this->nguoi('hv')->trang_thai_tai_khoan);

        // Mở khóa không cần lý do
        $this->dangNhap('admin')->post($this->url('hv', 'doi-trang-thai'), ['trang_thai_tai_khoan' => 'kich_hoat'])->assertSessionHas('success');
        $this->assertSame('kich_hoat', $this->nguoi('hv')->trang_thai_tai_khoan);
    }

    public function test_trang_thai_ngoai_danh_sach_cho_phep_bi_tu_choi(): void
    {
        foreach (['abc', 'admin', 'KICH_HOAT', ''] as $gia) {
            $this->dangNhap('admin')->post($this->url('hv', 'doi-trang-thai'), ['trang_thai_tai_khoan' => $gia, 'ly_do' => 'x'])->assertSessionHasErrors('trang_thai_tai_khoan');
        }
        $this->assertSame('kich_hoat', $this->nguoi('hv')->trang_thai_tai_khoan);
    }

    public function test_admin_khong_tu_khoa_chinh_minh(): void
    {
        $this->dangNhap('admin')->post($this->url('admin', 'doi-trang-thai'), ['trang_thai_tai_khoan' => 'khoa', 'ly_do' => 'thử'])->assertSessionHas('error');
        $this->assertSame('kich_hoat', $this->nguoi('admin')->trang_thai_tai_khoan);
    }

    public function test_tai_khoan_bi_khoa_khong_dang_nhap_duoc_va_phien_dang_mo_bi_dang_xuat(): void
    {
        $this->dangNhap('admin')->post($this->url('hv', 'doi-trang-thai'), ['trang_thai_tai_khoan' => 'khoa', 'ly_do' => 'Vi phạm'])->assertSessionHas('success');

        // Đăng nhập mới: bị từ chối
        $this->post('/dang-xuat');
        $this->post('/dang-nhap', ['email' => 'hv@dash.test', 'password' => 'Mat@khau1']);
        $this->assertGuest();

        // Phiên đang mở của chính tài khoản bị khóa: lần truy cập kế tiếp bị đăng xuất
        $this->dangNhap('hv')->get('/hoc-vien/tong-quan')->assertRedirect('/dang-nhap');
        $this->assertGuest();
    }

    // ───────── Đặt lại mật khẩu ─────────

    public function test_dat_lai_mat_khau_tao_mat_khau_tam_hien_mot_lan(): void
    {
        $cu = $this->nguoi('hv')->mat_khau_ma_hoa;

        $rep = $this->dangNhap('admin')->post($this->url('hv', 'dat-lai-mat-khau'));
        $rep->assertRedirect(route('quan_tri.nguoi_dung.chi_tiet', $this->ids['hv']));
        $matKhauTam = session('mat_khau_tam');

        $this->assertNotEmpty($matKhauTam);
        $this->assertSame(12, strlen($matKhauTam));
        $this->assertMatchesRegularExpression('/[A-Z]/', $matKhauTam);
        $this->assertMatchesRegularExpression('/[a-z]/', $matKhauTam);
        $this->assertMatchesRegularExpression('/[0-9]/', $matKhauTam);

        $moi = $this->nguoi('hv')->mat_khau_ma_hoa;
        $this->assertNotSame($cu, $moi);
        $this->assertNotSame($matKhauTam, $moi, 'Không lưu mật khẩu dạng rõ');
        $this->assertTrue(Hash::check($matKhauTam, $moi));
        $this->assertFalse(Hash::check('Mat@khau1', $moi), 'Mật khẩu cũ mất hiệu lực');

        // Lần mở trang đầu hiện mật khẩu, lần sau không còn
        $this->get(route('quan_tri.nguoi_dung.chi_tiet', $this->ids['hv']))->assertSee($matKhauTam, false);
        $this->get(route('quan_tri.nguoi_dung.chi_tiet', $this->ids['hv']))->assertDontSee($matKhauTam, false);
    }

    public function test_mat_khau_tam_khong_bi_ghi_vao_log(): void
    {
        Log::spy();

        $this->dangNhap('admin')->post($this->url('hv', 'dat-lai-mat-khau'));
        $matKhauTam = session('mat_khau_tam');
        $this->assertNotEmpty($matKhauTam);

        foreach (['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug', 'log'] as $muc) {
            Log::shouldNotHaveReceived($muc);
        }
    }

    public function test_dat_lai_mat_khau_khong_ap_dung_cho_chinh_minh_hay_quan_tri(): void
    {
        $b = $this->themAdmin('Admin Hai');
        $this->dangNhap('admin')->post($this->url('admin', 'dat-lai-mat-khau'))->assertSessionHas('error');
        $this->dangNhap('admin')->post("/quan-tri/nguoi-dung/$b/dat-lai-mat-khau")->assertSessionHas('error');
        $this->assertNull(session('mat_khau_tam'));
    }

    public function test_cac_mat_khau_tam_khong_trung_nhau(): void
    {
        $tap = [];
        for ($i = 0; $i < 30; $i++) {
            $tap[RangBuocQuanTri::taoMatKhauTam()] = true;
        }
        $this->assertCount(30, $tap);
    }

    // ───────── Giao diện trang chi tiết ─────────

    public function test_trang_chi_tiet_co_hop_thoai_xac_nhan_va_khoa_nut_voi_chinh_minh(): void
    {
        $html = $this->dangNhap('admin')->get('/quan-tri/nguoi-dung/' . $this->ids['hv'])->assertOk()->getContent();
        foreach (['modalDoiVaiTro', 'modalDoiTrangThai', 'modalDatLaiMatKhau', 'name="ly_do"'] as $dau) {
            $this->assertStringContainsString($dau, $html);
        }
        // Form sửa thông tin không chứa vai trò/trạng thái; các action đó có form riêng
        $this->assertStringContainsString(route('quan_tri.nguoi_dung.doi_vai_tro', $this->ids['hv']), $html);

        $tuMinh = $this->dangNhap('admin')->get('/quan-tri/nguoi-dung/' . $this->ids['admin'])->assertOk()->getContent();
        $this->assertStringContainsString('Bạn không thể tự đổi vai trò, khóa hoặc đặt lại mật khẩu của chính mình.', $tuMinh);
    }
}

<?php

namespace Tests\Feature;

use App\Models\NhatKyQuanTri;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\DungCsdlTam;
use Tests\TestCase;

/**
 * Tạo tài khoản, xóa an toàn và nhật ký quản trị. SQLite trong bộ nhớ.
 */
class QuanTriTaoXoaNhatKyTest extends TestCase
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

    private function nguoiTheoEmail(string $mail): ?object
    {
        return DB::table('tai_khoan_nguoi_dung')->where('dia_chi_email', $mail)->first();
    }

    private function taoMoi(int $vaiTro = 3, string $mail = 'moi@dash.test', string $ten = 'Người Mới')
    {
        return $this->dangNhap('admin')->post('/quan-tri/tai-khoan/them', ['ho_va_ten' => $ten, 'dia_chi_email' => $mail, 'id_phan_quyen' => $vaiTro]);
    }

    // ───────── Tạo tài khoản ─────────

    public function test_tao_hoc_vien_va_giang_vien_voi_mat_khau_tam_hien_mot_lan(): void
    {
        foreach ([[3, 'hvmoi@dash.test'], [2, 'gvmoi@dash.test']] as [$vaiTro, $mail]) {
            $rep = $this->taoMoi($vaiTro, $mail);
            $nguoi = $this->nguoiTheoEmail($mail);

            $this->assertNotNull($nguoi);
            $rep->assertRedirect(route('quan_tri.nguoi_dung.chi_tiet', $nguoi->id_nguoi_dung))->assertSessionHas('success');
            $this->assertSame($vaiTro, (int) $nguoi->id_phan_quyen);
            $this->assertSame('kich_hoat', $nguoi->trang_thai_tai_khoan);

            $matKhau = session('mat_khau_tam');
            $this->assertSame(12, strlen($matKhau));
            $this->assertTrue(Hash::check($matKhau, $nguoi->mat_khau_ma_hoa));
            $this->assertNotSame($matKhau, $nguoi->mat_khau_ma_hoa);
        }
    }

    public function test_tao_tai_khoan_hien_mat_khau_mot_lan_tren_trang_chi_tiet(): void
    {
        $this->taoMoi();
        $matKhau = session('mat_khau_tam');
        $nguoi = $this->nguoiTheoEmail('moi@dash.test');

        $this->get(route('quan_tri.nguoi_dung.chi_tiet', $nguoi->id_nguoi_dung))->assertSee($matKhau, false);
        $this->get(route('quan_tri.nguoi_dung.chi_tiet', $nguoi->id_nguoi_dung))->assertDontSee($matKhau, false);
    }

    public function test_tao_tai_khoan_kiem_tra_email_duy_nhat_va_vai_tro(): void
    {
        $this->taoMoi(3, 'hv@dash.test')->assertSessionHasErrors('dia_chi_email'); // trùng email có sẵn
        $this->taoMoi(1, 'admin2@dash.test')->assertSessionHasErrors('id_phan_quyen'); // không tạo admin qua form
        $this->taoMoi(9, 'x@dash.test')->assertSessionHasErrors('id_phan_quyen');
        $this->dangNhap('admin')->post('/quan-tri/tai-khoan/them', ['ho_va_ten' => '', 'dia_chi_email' => 'khong-phai-email', 'id_phan_quyen' => 3])
            ->assertSessionHasErrors(['ho_va_ten', 'dia_chi_email']);

        $this->assertNull($this->nguoiTheoEmail('admin2@dash.test'));
        $this->assertSame(5, DB::table('tai_khoan_nguoi_dung')->count());
    }

    public function test_form_tao_khong_nhan_mat_khau_hay_trang_thai_tu_nguoi_dung(): void
    {
        $this->dangNhap('admin')->post('/quan-tri/tai-khoan/them', [
            'ho_va_ten' => 'Thử', 'dia_chi_email' => 'thu@dash.test', 'id_phan_quyen' => 3,
            'mat_khau' => 'MatKhauTuChon1', 'trang_thai_tai_khoan' => 'khoa',
        ])->assertSessionHasNoErrors();

        $nguoi = $this->nguoiTheoEmail('thu@dash.test');
        $this->assertFalse(Hash::check('MatKhauTuChon1', $nguoi->mat_khau_ma_hoa));
        $this->assertSame('kich_hoat', $nguoi->trang_thai_tai_khoan);
    }

    public function test_nguoi_vua_tao_dang_nhap_duoc_bang_mat_khau_tam(): void
    {
        $this->taoMoi();
        $matKhau = session('mat_khau_tam');
        $this->post('/dang-xuat');

        $this->post('/dang-nhap', ['email' => 'moi@dash.test', 'password' => $matKhau]);
        $this->assertAuthenticated();
    }

    public function test_chi_admin_tao_duoc_tai_khoan(): void
    {
        $this->dangNhap('gv')->post('/quan-tri/tai-khoan/them', ['ho_va_ten' => 'A', 'dia_chi_email' => 'a@a.test', 'id_phan_quyen' => 3])->assertForbidden();
        $this->assertNull($this->nguoiTheoEmail('a@a.test'));
    }

    // ───────── Xóa ─────────

    public function test_xoa_cung_tai_khoan_khong_co_du_lieu_lien_quan(): void
    {
        $this->taoMoi();
        $nguoi = $this->nguoiTheoEmail('moi@dash.test');

        $this->dangNhap('admin')->delete('/quan-tri/tai-khoan/xoa/' . $nguoi->id_nguoi_dung)
            ->assertRedirect()->assertSessionHas('success');

        $this->assertNull($this->nguoiTheoEmail('moi@dash.test'));
    }

    public function test_tu_choi_xoa_khi_co_du_lieu_lien_quan_va_goi_y_khoa(): void
    {
        $truongHop = [
            'hv (ghi danh, lượt thi)'      => $this->ids['hv'],
            'hv2 (chỉ có ghi danh chờ duyệt)' => $this->ids['hv2'],
            'gv (khóa học phụ trách)'      => $this->ids['gv'],
        ];
        foreach ($truongHop as $nhan => $id) {
            $this->dangNhap('admin')->delete('/quan-tri/tai-khoan/xoa/' . $id)->assertSessionHas('error');
            $this->assertStringContainsString('khóa tài khoản', session('error'), $nhan);
            $this->assertNotNull(DB::table('tai_khoan_nguoi_dung')->where('id_nguoi_dung', $id)->first(), "$nhan không được bị xóa");
        }
    }

    public function test_tu_choi_xoa_khi_chi_co_lich_su_ai_hoac_de_thi_da_tao(): void
    {
        // gv2 có khóa học (kh3) nên dùng tài khoản mới cho từng loại dữ liệu
        $this->taoMoi(3, 'ai@dash.test');
        $a = $this->nguoiTheoEmail('ai@dash.test')->id_nguoi_dung;
        DB::table('lich_su_tro_giang_ai')->insert(['id_hoc_vien' => $a, 'id_bai_hoc' => $this->ids['bh1'], 'noi_dung_cau_hoi_hoc_vien' => 'hỏi']);
        $this->dangNhap('admin')->delete('/quan-tri/tai-khoan/xoa/' . $a)->assertSessionHas('error');
        $this->assertNotNull($this->nguoiTheoEmail('ai@dash.test'));

        $this->taoMoi(2, 'de@dash.test');
        $b = $this->nguoiTheoEmail('de@dash.test')->id_nguoi_dung;
        DB::table('de_thi_trac_nghiem')->insert(['id_bai_hoc' => $this->ids['bh1'], 'id_nguoi_tao' => $b, 'tieu_de_de_thi' => 'Đề của B']);
        $this->dangNhap('admin')->delete('/quan-tri/tai-khoan/xoa/' . $b)->assertSessionHas('error');
        $this->assertNotNull($this->nguoiTheoEmail('de@dash.test'));
    }

    public function test_khong_xoa_chinh_minh_hay_admin_cuoi_cung(): void
    {
        $this->dangNhap('admin')->delete('/quan-tri/tai-khoan/xoa/' . $this->ids['admin'])->assertSessionHas('error');
        $this->assertNotNull(DB::table('tai_khoan_nguoi_dung')->where('id_nguoi_dung', $this->ids['admin'])->first());
    }

    public function test_xoa_admin_khac_khong_co_du_lieu_duoc_phep_khi_con_admin_hoat_dong(): void
    {
        $b = DB::table('tai_khoan_nguoi_dung')->insertGetId(['id_phan_quyen' => 1, 'ho_va_ten' => 'Admin Hai', 'dia_chi_email' => 'a2@dash.test', 'mat_khau_ma_hoa' => 'x', 'trang_thai_tai_khoan' => 'kich_hoat']);
        $this->dangNhap('admin')->delete("/quan-tri/tai-khoan/xoa/$b")->assertSessionHas('success');
        $this->assertNull($this->nguoiTheoEmail('a2@dash.test'));
    }

    public function test_chi_tiet_hien_ly_do_khong_xoa_duoc(): void
    {
        $this->dangNhap('admin')->get('/quan-tri/nguoi-dung/' . $this->ids['gv'])->assertOk()
            ->assertSee('Không thể xóa tài khoản này')->assertSee('khóa học phụ trách')
            ->assertDontSee('id="modalXoaTaiKhoan"', false);

        $this->taoMoi();
        $id = $this->nguoiTheoEmail('moi@dash.test')->id_nguoi_dung;
        $this->get('/quan-tri/nguoi-dung/' . $id)->assertOk()->assertSee('id="modalXoaTaiKhoan"', false);
    }

    // ───────── Nhật ký ─────────

    public function test_ghi_nhat_ky_doi_vai_tro_va_trang_thai_voi_gia_tri_cu_moi(): void
    {
        $this->dangNhap('admin')->post('/quan-tri/nguoi-dung/' . $this->ids['hv2'] . '/doi-vai-tro', ['id_phan_quyen' => 2]);
        $this->dangNhap('admin')->post('/quan-tri/nguoi-dung/' . $this->ids['hv2'] . '/doi-trang-thai', ['trang_thai_tai_khoan' => 'khoa', 'ly_do' => 'Vi phạm quy chế']);

        $dong = NhatKyQuanTri::orderBy('id')->get();
        $this->assertCount(2, $dong);

        $this->assertSame('doi_vai_tro', $dong[0]->hanh_dong);
        $this->assertSame($this->ids['admin'], (int) $dong[0]->id_quan_tri);
        $this->assertSame($this->ids['hv2'], (int) $dong[0]->id_nguoi_bi_tac_dong);
        $this->assertSame(['id_phan_quyen' => 3], json_decode($dong[0]->gia_tri_cu, true));
        $this->assertSame(['id_phan_quyen' => 2], json_decode($dong[0]->gia_tri_moi, true));

        $this->assertSame('doi_trang_thai', $dong[1]->hanh_dong);
        $this->assertSame(['trang_thai' => 'kich_hoat'], json_decode($dong[1]->gia_tri_cu, true));
        $this->assertSame(['trang_thai' => 'khoa', 'ly_do' => 'Vi phạm quy chế'], json_decode($dong[1]->gia_tri_moi, true));
        $this->assertNotNull($dong[1]->thoi_diem);
    }

    public function test_ghi_nhat_ky_dat_lai_mat_khau_tao_va_xoa_ma_khong_chua_mat_khau(): void
    {
        $this->dangNhap('admin')->post('/quan-tri/nguoi-dung/' . $this->ids['hv2'] . '/dat-lai-mat-khau');
        $matKhauReset = session('mat_khau_tam');
        $this->taoMoi();
        $matKhauTao = session('mat_khau_tam');
        $id = $this->nguoiTheoEmail('moi@dash.test')->id_nguoi_dung;
        $this->dangNhap('admin')->delete('/quan-tri/tai-khoan/xoa/' . $id);

        $this->assertSame(['dat_lai_mat_khau', 'tao_tai_khoan', 'xoa_tai_khoan'], NhatKyQuanTri::orderBy('id')->pluck('hanh_dong')->all());

        // Không dòng nào chứa mật khẩu rõ hay mã băm
        $tatCa = json_encode(DB::table('nhat_ky_quan_tri')->get(['gia_tri_cu', 'gia_tri_moi']), JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString($matKhauReset, $tatCa);
        $this->assertStringNotContainsString($matKhauTao, $tatCa);
        $this->assertStringNotContainsString('$2y$', $tatCa);
        $this->assertStringNotContainsStringIgnoringCase('mat_khau', $tatCa);

        // Nhật ký xóa giữ lại họ tên/email để truy vết sau khi tài khoản đã mất
        $xoa = NhatKyQuanTri::where('hanh_dong', 'xoa_tai_khoan')->first();
        $this->assertSame('Người Mới', json_decode($xoa->gia_tri_cu, true)['ho_va_ten']);
    }

    public function test_model_nhat_ky_loai_bo_khoa_lien_quan_mat_khau(): void
    {
        $dong = NhatKyQuanTri::ghi(1, 2, 'doi_vai_tro', ['mat_khau_ma_hoa' => 'abc', 'id_phan_quyen' => 3], ['password' => 'x', 'remember_token' => 't', 'id_phan_quyen' => 2]);

        $this->assertSame(['id_phan_quyen' => 3], json_decode($dong->gia_tri_cu, true));
        $this->assertSame(['id_phan_quyen' => 2], json_decode($dong->gia_tri_moi, true));
    }

    public function test_thao_tac_bi_tu_choi_khong_ghi_nhat_ky(): void
    {
        $this->dangNhap('admin')->post('/quan-tri/nguoi-dung/' . $this->ids['admin'] . '/doi-vai-tro', ['id_phan_quyen' => 3]);
        $this->dangNhap('admin')->post('/quan-tri/nguoi-dung/' . $this->ids['hv'] . '/doi-trang-thai', ['trang_thai_tai_khoan' => 'khoa']); // thiếu lý do
        $this->dangNhap('admin')->delete('/quan-tri/tai-khoan/xoa/' . $this->ids['gv']); // có dữ liệu

        $this->assertSame(0, NhatKyQuanTri::count());
    }

    public function test_tab_hien_20_dong_nhat_ky_gan_nhat(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            DB::table('nhat_ky_quan_tri')->insert([
                'id_quan_tri' => $this->ids['admin'], 'id_nguoi_bi_tac_dong' => $this->ids['hv'], 'hanh_dong' => 'doi_vai_tro',
                'gia_tri_cu' => json_encode(['id_phan_quyen' => 3]), 'gia_tri_moi' => json_encode(['id_phan_quyen' => 2]),
                'thoi_diem' => now()->subMinutes(100 - $i)->toDateTimeString(),
            ]);
        }

        $rep = $this->dangNhap('admin')->get('/quan-tri/tong-quan?tab=tai-khoan')->assertOk();
        $nhatKy = $rep->viewData('nhatKy');

        $this->assertCount(20, $nhatKy);
        $this->assertTrue($nhatKy->first()->thoi_diem >= $nhatKy->last()->thoi_diem, 'Mới nhất đứng đầu');
        $rep->assertSee('Nhật ký quản trị')->assertSee('Vai trò: Học viên → Giảng viên');
    }

    public function test_tab_nhat_ky_trang_thai_rong(): void
    {
        $this->dangNhap('admin')->get('/quan-tri/tong-quan?tab=tai-khoan')->assertOk()->assertSee('Chưa có thao tác nào được ghi lại.');
    }

    public function test_giao_dien_tab_khong_con_gradient_emoji_pill(): void
    {
        foreach (['/quan-tri/tong-quan?tab=tai-khoan', '/quan-tri/nguoi-dung/' . $this->ids['hv']] as $url) {
            $html = explode('bootstrap.bundle.min.js', $this->dangNhap('admin')->get($url)->assertOk()->getContent())[0];
            $this->assertStringNotContainsString('gradient', $html, $url);
            $this->assertStringNotContainsString('rounded-pill', $html, $url);
            $this->assertSame(0, preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $html), "$url còn emoji");
        }
    }
}

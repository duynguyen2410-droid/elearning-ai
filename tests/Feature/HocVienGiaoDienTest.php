<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\DungCsdlTam;
use Tests\TestCase;

/**
 * Các trang trong của Học viên (bài học, làm bài, kết quả), chatbot widget và các chỉnh nhanh ở dashboard.
 * Chạy trên SQLite trong bộ nhớ; không chạm CSDL thật.
 */
class HocVienGiaoDienTest extends TestCase
{
    use DungCsdlTam;

    private array $ids;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dungSqliteTam();
        $this->ids = $this->taoBoDuLieuMau();
        // Giải thích có dấu hiệu nhận biết riêng để dò rò rỉ trong HTML trang làm bài
        DB::table('cau_hoi_kiem_tra')->update(['giai_thich_chi_tiet_dap_an' => 'GIAI-THICH-RIENG-KHONG-DUOC-LO']);

        // Lượt thi 1 của học viên có một câu trả lời sai (chọn phương án B, đáp án đúng là A)
        $cau = DB::table('cau_hoi_kiem_tra')->where('id_de_thi', $this->ids['de_ai'])->value('id_cau_hoi');
        $phuongAnSai = DB::table('phuong_an_lua_chon')->where('id_cau_hoi', $cau)->where('ky_tu_phuong_an', 'B')->value('id_phuong_an');
        DB::table('chi_tiet_cau_tra_loi')->insert(['id_luot_lam_bai' => 1, 'id_cau_hoi' => $cau, 'id_phuong_an_da_chon' => $phuongAnSai, 'danh_gia_dung_sai' => 0]);
    }

    private function dangNhap(string $khoa): self
    {
        return $this->actingAs(User::find($this->ids[$khoa]));
    }

    // ───────── Truy cập ─────────

    public function test_hoc_vien_da_duyet_mo_duoc_bai_hoc_lam_bai_va_ket_qua(): void
    {
        $this->dangNhap('hv')->get('/hoc-vien/bai-hoc/' . $this->ids['bh1'])->assertOk()->assertSee('Bài học bh1');
        $this->dangNhap('hv')->get('/hoc-vien/thi/' . $this->ids['de_ai'])->assertOk();
        $this->dangNhap('hv')->get('/hoc-vien/ket-qua/1')->assertOk();
    }

    public function test_hoc_vien_chua_duyet_bi_chan(): void
    {
        // hv2 mới gửi yêu cầu, chưa được duyệt
        $this->dangNhap('hv2')->get('/hoc-vien/bai-hoc/' . $this->ids['bh1'])->assertRedirect();
        $this->dangNhap('hv2')->get('/hoc-vien/thi/' . $this->ids['de_ai'])->assertRedirect();
        // Kết quả của người khác
        $this->dangNhap('hv2')->get('/hoc-vien/ket-qua/1')->assertForbidden();
    }

    // ───────── Trang làm bài ─────────

    public function test_trang_lam_bai_khong_lo_dap_an_dung_hay_giai_thich(): void
    {
        $html = $this->dangNhap('hv')->get('/hoc-vien/thi/' . $this->ids['de_ai'])->assertOk()->getContent();

        $this->assertStringNotContainsString('la_dap_an_chinh_xac', $html);
        $this->assertStringNotContainsString('GIAI-THICH-RIENG-KHONG-DUOC-LO', $html);
        $this->assertStringNotContainsString('giai_thich', $html);
    }

    public function test_trang_lam_bai_co_cau_truc_truy_cap_duoc(): void
    {
        $html = $this->dangNhap('hv')->get('/hoc-vien/thi/' . $this->ids['de_ai'])->assertOk()->getContent();

        $this->assertStringContainsString('<fieldset class="q-card"', $html);
        $this->assertStringContainsString('<legend class="q-legend">', $html);
        $this->assertStringContainsString('role="timer"', $html);
        $this->assertStringContainsString('id="timerAnnounce"', $html);
        $this->assertStringContainsString('aria-live="polite"', $html);
        $this->assertStringContainsString('Đánh dấu xem lại', $html);
        $this->assertStringContainsString('id="modalNopBai"', $html);
        // Cách nộp bài giữ nguyên: POST tới route cũ kèm CSRF và id lượt làm bài
        $this->assertStringContainsString('action="' . url('/hoc-vien/nop-bai/' . $this->ids['de_ai']) . '"', $html);
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringContainsString('name="id_luot_lam_bai"', $html);
        $this->assertStringContainsString('name="cau_hoi[', $html);
    }

    public function test_trang_trong_khong_con_gradient_emoji_hay_rounded_pill(): void
    {
        foreach (['/hoc-vien/bai-hoc/' . $this->ids['bh1'], '/hoc-vien/thi/' . $this->ids['de_ai'], '/hoc-vien/ket-qua/1', '/hoc-vien/tong-quan'] as $url) {
            $html = $this->dangNhap('hv')->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('gradient', $html, "{$url} còn gradient");
            $this->assertStringNotContainsString('rounded-pill', $html, "{$url} còn rounded-pill");
            $this->assertSame(0, preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $html), "{$url} còn emoji");
        }
    }

    // ───────── Bài học ─────────

    public function test_trang_bai_hoc_co_dai_hanh_dong_breadcrumb_va_meta_cho_chatbot(): void
    {
        $html = $this->dangNhap('hv')->get('/hoc-vien/bai-hoc/' . $this->ids['bh1'])->assertOk()->getContent();

        $this->assertStringContainsString('Bài kiểm tra chính thức', $html);
        $this->assertStringContainsString('Tạo đề bằng AI', $html);
        $this->assertStringNotContainsString('AI Tạo Đề Thi', $html);
        $this->assertStringContainsString('<meta name="lesson-id" content="' . $this->ids['bh1'] . '">', $html);
        $this->assertStringContainsString('<meta name="lesson-title" content="Bài học bh1">', $html);
        $this->assertMatchesRegularExpression('~Khóa học của tôi</a></li>\s*<li><span>Lập trình PHP căn bản</span></li>~u', $html);
        // Bài 1 có bài sau (bh2) nhưng không có bài trước
        $this->assertStringContainsString('rel="next"', $html);
        $this->assertStringNotContainsString('rel="prev"', $html);
    }

    // ───────── Kết quả ─────────

    public function test_ket_qua_hien_dap_an_bang_chu_khi_de_cho_xem_loi_giai(): void
    {
        $html = $this->dangNhap('hv')->get('/hoc-vien/ket-qua/1')->assertOk()->getContent();

        $this->assertStringContainsString('Bạn chọn', $html);
        $this->assertStringContainsString('Đáp án đúng', $html);
        $this->assertStringContainsString('bi-x-circle-fill', $html); // dấu sai có icon, không chỉ màu
        $this->assertStringContainsString('GIAI-THICH-RIENG-KHONG-DUOC-LO', $html);
        $this->assertStringContainsString('Xem lại từng câu', $html);
        $this->assertStringContainsString('Làm lại', $html); // còn lượt: mặc định 3, đã thi 1
        $this->assertStringContainsString('Về bài học', $html);
    }

    public function test_ket_qua_khong_hien_loi_giai_khi_de_khong_cho_phep(): void
    {
        DB::table('de_thi_trac_nghiem')->where('id_de_thi', $this->ids['de_ai'])->update(['cho_phep_xem_loi_giai' => 0]);

        $html = $this->dangNhap('hv')->get('/hoc-vien/ket-qua/1')->assertOk()->getContent();

        $this->assertStringContainsString('Đề thi này không công khai lời giải', $html);
        $this->assertStringNotContainsString('GIAI-THICH-RIENG-KHONG-DUOC-LO', $html);
        $this->assertStringNotContainsString('Đáp án đúng', $html);
    }

    public function test_ket_qua_an_nut_lam_lai_khi_het_luot(): void
    {
        DB::table('de_thi_trac_nghiem')->where('id_de_thi', $this->ids['de_ai'])->update(['so_lan_lam_lai_toi_da' => 1]);

        $html = $this->dangNhap('hv')->get('/hoc-vien/ket-qua/1')->assertOk()->getContent();

        $this->assertStringNotContainsString('bi-arrow-repeat', $html);
        $this->assertStringContainsString('đã dùng hết 1 lượt', mb_strtolower($html));
    }

    // ───────── Chatbot widget ─────────

    public function test_chatbot_giu_nguyen_giao_uoc_api_va_gioi_han(): void
    {
        $html = $this->dangNhap('hv')->get('/hoc-vien/bai-hoc/' . $this->ids['bh1'])->assertOk()->getContent();

        $this->assertStringContainsString(route('chatbot.ask'), $html);
        $this->assertStringContainsString("X-CSRF-TOKEN", $html);
        $this->assertStringContainsString("fd.append('message'", $html);
        $this->assertStringContainsString("fd.append('image'", $html);
        $this->assertStringContainsString("fd.append('lesson_id'", $html);
        $this->assertStringContainsString('maxlength="1000"', $html);
        $this->assertStringContainsString('5 * 1024 * 1024', $html);
        $this->assertStringContainsString('aria-label="Mở trợ lý học tập"', $html);
        $this->assertStringContainsString('aria-live="polite"', $html);
    }

    public function test_chatbot_khong_hien_voi_giang_vien_va_quan_tri(): void
    {
        $this->dangNhap('gv')->get('/giang-vien/tong-quan')->assertOk()->assertDontSee('chatbotToggleBtn', false);
        $this->dangNhap('admin')->get('/quan-tri/tong-quan')->assertOk()->assertDontSee('chatbotToggleBtn', false);
    }

    // ───────── Dashboard: các chỉnh nhanh ─────────

    public function test_dashboard_hoc_vien_nut_ai_va_dong_meta_bai_hoc(): void
    {
        $html = $this->dangNhap('hv')->get('/hoc-vien/tong-quan')->assertOk()->getContent();

        $this->assertStringContainsString('Tạo đề bằng AI', $html);
        $this->assertStringNotContainsString('AI Tạo Đề Thi', $html);
        $this->assertStringContainsString('class="nav nav-tabs dash-course-tabs"', $html);
        $this->assertStringNotContainsString('custom-pills', $html);
        $this->assertStringContainsString('lesson-meta-line', $html);
        $this->assertStringContainsString('container container-hv', $html);
    }

    public function test_khung_admin_va_giang_vien_dung_container_fluid_cho_ca_navbar(): void
    {
        foreach ([['admin', '/quan-tri/tong-quan'], ['gv', '/giang-vien/tong-quan']] as [$ai, $url]) {
            $html = $this->dangNhap($ai)->get($url)->assertOk()->getContent();
            // Navbar và footer cùng lớp với thân trang
            $this->assertGreaterThanOrEqual(3, substr_count($html, '<div class="container-fluid px-4'), "{$url}: navbar/thân/footer phải cùng container-fluid px-4");
        }
    }

    public function test_admin_nhan_va_so_dem_giam_sat_de_thi_khop_nhau(): void
    {
        $html = $this->dangNhap('admin')->get('/quan-tri/tong-quan')->assertOk()->getContent();

        // Tab liệt kê mọi đề (3 đề trong dữ liệu mẫu) nên nhãn không được nói riêng về AI
        $this->assertMatchesRegularExpression('~Giám sát đề thi</span>\s*<span class="dash-nav-count ?">3</span>~u', $html);
        $this->assertStringNotContainsString('Giám sát đề thi AI', $html);
    }

    // ───────── Giảng viên: panel chờ duyệt ─────────

    private function themYeuCauChoDuyet(string $khoa, string $ten, int $so = 1): void
    {
        for ($i = 0; $i < $so; $i++) {
            $idHv = DB::table('tai_khoan_nguoi_dung')->insertGetId([
                'id_phan_quyen' => 3, 'ho_va_ten' => $ten . ($so > 1 ? ' ' . $i : ''), 'dia_chi_email' => "{$ten}{$i}@dash.test",
                'mat_khau_ma_hoa' => bcrypt('x'), 'trang_thai_tai_khoan' => 'kich_hoat',
            ]);
            DB::table('ghi_danh_khoa_hoc')->insert(['id_hoc_vien' => $idHv, 'id_khoa_hoc' => $this->ids[$khoa], 'trang_thai_duyet' => 0, 'ngay_ghi_danh' => now()->toDateTimeString()]);
        }
    }

    public function test_panel_cho_duyet_chi_hien_khoa_cua_giang_vien_do(): void
    {
        $this->themYeuCauChoDuyet('kh3', 'KhachCuaGvKhac'); // kh3 thuộc gv2

        $rep = $this->dangNhap('gv')->get('/giang-vien/tong-quan')->assertOk();
        $ds = $rep->viewData('yeuCauChoDuyetGanDay');

        $this->assertCount(1, $ds); // chỉ Học Viên Hai ở khóa 1
        $this->assertSame('Học Viên Hai', $ds->first()->hocVien->ho_va_ten);
        $this->assertStringNotContainsString('KhachCuaGvKhac', $rep->getContent());

        $rep2 = $this->dangNhap('gv2')->get('/giang-vien/tong-quan')->assertOk();
        $this->assertCount(1, $rep2->viewData('yeuCauChoDuyetGanDay'));
        $this->assertStringContainsString('KhachCuaGvKhac', $rep2->getContent());
        $this->assertStringNotContainsString('Học Viên Hai', $rep2->getContent());
    }

    public function test_panel_cho_duyet_toi_da_5_dong_va_chi_lay_ho_ten(): void
    {
        $this->themYeuCauChoDuyet('kh1', 'ChoDuyet', 7);

        $rep = $this->dangNhap('gv')->get('/giang-vien/tong-quan')->assertOk();
        $ds = $rep->viewData('yeuCauChoDuyetGanDay');

        $this->assertCount(5, $ds);
        // Không nạp email/điện thoại của học viên cho panel này
        $this->assertSame(['id_nguoi_dung', 'ho_va_ten'], array_keys($ds->first()->hocVien->getAttributes()));
        // Dùng đúng route duyệt/từ chối và CSRF đang có
        $this->assertStringContainsString(route('giang_vien.duyet_hoc_vien', $ds->first()->id_ghi_danh), $rep->getContent());
        $this->assertStringContainsString(route('giang_vien.tu_choi_hoc_vien', $ds->first()->id_ghi_danh), $rep->getContent());
    }

    public function test_panel_cho_duyet_trang_thai_rong(): void
    {
        DB::table('ghi_danh_khoa_hoc')->where('trang_thai_duyet', 0)->update(['trang_thai_duyet' => 1]);

        $this->dangNhap('gv')->get('/giang-vien/tong-quan')->assertOk()
            ->assertSee('Không có yêu cầu nào đang chờ duyệt.');
    }
}

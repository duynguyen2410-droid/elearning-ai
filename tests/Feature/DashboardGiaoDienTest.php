<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\Concerns\DungCsdlTam;
use Tests\TestCase;

/**
 * Khuôn dashboard dùng chung cho 3 vai trò: quyền truy cập, nhãn không còn chữ viết cứng/mã nội bộ,
 * và số liệu các thẻ khớp với dữ liệu mẫu. Chạy trên SQLite trong bộ nhớ, không chạm CSDL thật.
 */
class DashboardGiaoDienTest extends TestCase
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

    /** Lấy số và dòng phụ của một thẻ thống kê theo nhãn. */
    private function the(string $html, string $nhan): array
    {
        $ok = preg_match(
            '~<p class="dash-stat-label">' . preg_quote($nhan, '~') . '</p>\s*<p class="dash-stat-value">([^<]*)</p>(?:\s*<p class="dash-stat-hint">([^<]*)</p>)?~u',
            $html,
            $m
        );
        $this->assertSame(1, $ok, "Không thấy thẻ thống kê \"{$nhan}\"");

        return [trim($m[1]), html_entity_decode(trim($m[2] ?? ''))];
    }

    public function test_moi_vai_tro_mo_duoc_dashboard_cua_minh(): void
    {
        $this->dangNhap('admin')->get('/quan-tri/tong-quan')->assertOk();
        $this->dangNhap('gv')->get('/giang-vien/tong-quan')->assertOk();
        $this->dangNhap('hv')->get('/hoc-vien/tong-quan')->assertOk();
    }

    public function test_bi_chan_khi_vao_dashboard_cua_vai_tro_khac(): void
    {
        $this->dangNhap('gv')->get('/quan-tri/tong-quan')->assertForbidden();
        $this->dangNhap('hv')->get('/quan-tri/tong-quan')->assertForbidden();
        $this->dangNhap('hv')->get('/giang-vien/tong-quan')->assertRedirect();
        $this->dangNhap('admin')->get('/giang-vien/tong-quan')->assertRedirect();
        $this->dangNhap('gv')->get('/hoc-vien/tong-quan')->assertRedirect();
    }

    public function test_dashboard_admin_khong_con_chu_viet_cung(): void
    {
        $html = $this->dangNhap('admin')->get('/quan-tri/tong-quan')->assertOk()->getContent();

        foreach (['Quyền: 3', 'Máy chủ: Ổn định', 'Phiên bản 2.5', 'Gemini 1.5 Flash: Sẵn sàng', 'pulse-dot'] as $chuoi) {
            $this->assertStringNotContainsString($chuoi, $html, "Còn chuỗi cũ: {$chuoi}");
        }
        $this->assertStringContainsString('Tài khoản học viên', $html);
        $this->assertStringContainsString('Ra trang chủ công khai', $html);
    }

    public function test_so_lieu_the_admin_khop_du_lieu_mau(): void
    {
        $html = $this->dangNhap('admin')->get('/quan-tri/tong-quan')->assertOk()->getContent();

        // 3 khóa, trong đó 2 xuất bản
        $this->assertSame(['3', '2 đã xuất bản'], $this->the($html, 'Khóa học'));
        // 2 học viên trên tổng 5 tài khoản (1 admin, 2 giảng viên, 2 học viên)
        $this->assertSame(['2', 'Trên tổng 5 tài khoản'], $this->the($html, 'Tài khoản học viên'));
        // 3 đề; 2 đề có câu AI (1 đề chính thức ai_tao + 1 đề ôn tập ai_sinh), đề soạn tay không tính
        $this->assertSame(['3', 'Trong đó 2 đề có câu hỏi do AI sinh'], $this->the($html, 'Đề thi'));
    }

    public function test_so_lieu_the_giang_vien_khop_du_lieu_mau(): void
    {
        $html = $this->dangNhap('gv')->get('/giang-vien/tong-quan')->assertOk()->getContent();

        $this->assertSame('2', $this->the($html, 'Khóa học của tôi')[0]);
        $this->assertSame('3', $this->the($html, 'Bài học')[0]);
        // Đề ôn tập của học viên không thuộc bàn làm việc giảng viên: 2 đề chính thức, 1 đề có câu AI
        $this->assertSame(['2', 'Trong đó 1 đề có câu hỏi do AI sinh'], $this->the($html, 'Đề thi'));
        $this->assertSame('1', $this->the($html, 'Lượt làm bài của học viên')[0]);
    }

    public function test_sidebar_co_so_dem_va_canh_bao_cho_duyet(): void
    {
        $html = $this->dangNhap('gv')->get('/giang-vien/tong-quan')->assertOk()->getContent();

        // 1 yêu cầu đang chờ duyệt nên số đếm của mục Duyệt đăng ký có trạng thái cảnh báo
        $this->assertMatchesRegularExpression('~Duyệt đăng ký</span>\s*<span class="dash-nav-count is-alert">1</span>~u', $html);
    }

    public function test_khong_lo_gia_tri_khoa_api(): void
    {
        config(['services.gemini.key' => 'KHOA-BI-MAT-KHONG-DUOC-IN']);

        $html = $this->dangNhap('admin')->get('/quan-tri/tong-quan')->assertOk()->getContent();
        $this->assertStringNotContainsString('KHOA-BI-MAT-KHONG-DUOC-IN', $html);
        $this->assertStringContainsString('Đã cấu hình', $html);

        config(['services.gemini.key' => null]);
        $this->dangNhap('admin')->get('/quan-tri/tong-quan')->assertSee('Chưa cấu hình');
    }

    public function test_dashboard_hoc_vien_hien_khoa_hoc_da_duoc_duyet(): void
    {
        $this->dangNhap('hv')->get('/hoc-vien/tong-quan')
            ->assertOk()
            ->assertSee('Lập trình PHP căn bản')
            ->assertSee('Xin chào, Học Viên Thử');
    }

    public function test_mo_tung_tab_khong_loi(): void
    {
        foreach (['tong-quan', 'khoa-hoc', 'de-thi', 'tai-khoan'] as $tab) {
            $this->dangNhap('admin')->get('/quan-tri/tong-quan?tab=' . $tab)->assertOk();
        }
        foreach (['tong-quan', 'khoa-hoc', 'de-thi', 'ket-qua', 'duyet-hoc-vien'] as $tab) {
            $this->dangNhap('gv')->get('/giang-vien/tong-quan?tab=' . $tab)->assertOk();
        }
    }

    public function test_html_dashboard_khong_con_gradient_hay_emoji(): void
    {
        foreach ([['admin', '/quan-tri/tong-quan'], ['gv', '/giang-vien/tong-quan'], ['hv', '/hoc-vien/tong-quan']] as [$ai, $url]) {
            // Chỉ xét phần thân trang; chatbot widget (nạp sau script Bootstrap) thuộc phạm vi đồng bộ khác
            $html = explode('bootstrap.bundle.min.js', $this->dangNhap($ai)->get($url)->getContent())[0];
            $this->assertStringNotContainsString('gradient', $html, "{$url} còn gradient");
            $this->assertStringNotContainsString('rounded-pill', $html, "{$url} còn rounded-pill");
            $this->assertSame(0, preg_match('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $html), "{$url} còn emoji");
        }
    }
}

<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Services\GeminiService;

class Phase4AiOutputXssTest extends TestCase
{
    /**
     * 1. Kiểm tra bộ validator câu hỏi AI: ép đủ 4 phương án, đúng 1 đáp án đúng, giới hạn độ dài
     */
    public function test_gemini_quiz_validation_enforces_strict_question_structure()
    {
        $service = new GeminiService();

        // Dữ liệu mô phỏng gồm:
        // Câu 1: Hợp lệ (4 phương án, 1 đúng)
        // Câu 2: Không hợp lệ (chỉ có 2 phương án) -> phải bị loại bỏ
        // Câu 3: Bị đánh dấu 2 đáp án đúng -> phải tự chuẩn hóa chỉ còn 1 đáp án đúng
        $mockJson = json_encode([
            [
                'noi_dung_cau_hoi' => 'Câu hỏi chuẩn 4 đáp án?',
                'giai_thich' => 'Giải thích hợp lệ',
                'muc_do_kho' => 'de',
                'phuong_an' => [
                    ['ky_tu' => 'A', 'noi_dung' => 'Phương án A', 'dung' => 1],
                    ['ky_tu' => 'B', 'noi_dung' => 'Phương án B', 'dung' => 0],
                    ['ky_tu' => 'C', 'noi_dung' => 'Phương án C', 'dung' => 0],
                    ['ky_tu' => 'D', 'noi_dung' => 'Phương án D', 'dung' => 0],
                ],
            ],
            [
                'noi_dung_cau_hoi' => 'Câu hỏi lỗi chỉ có 2 phương án?',
                'giai_thich' => 'Lỗi thiếu đáp án',
                'muc_do_kho' => 'kho',
                'phuong_an' => [
                    ['ky_tu' => 'A', 'noi_dung' => 'PA 1', 'dung' => 1],
                    ['ky_tu' => 'B', 'noi_dung' => 'PA 2', 'dung' => 0],
                ],
            ],
            [
                'noi_dung_cau_hoi' => 'Câu hỏi có 2 đáp án đúng?',
                'giai_thich' => 'Cần chuẩn hóa',
                'muc_do_kho' => 'trung_binh',
                'phuong_an' => [
                    ['ky_tu' => 'A', 'noi_dung' => 'Đúng 1', 'dung' => 1],
                    ['ky_tu' => 'B', 'noi_dung' => 'Đúng 2', 'dung' => 1],
                    ['ky_tu' => 'C', 'noi_dung' => 'Sai 1', 'dung' => 0],
                    ['ky_tu' => 'D', 'noi_dung' => 'Sai 2', 'dung' => 0],
                ],
            ],
        ]);

        $results = $service->parseAndValidateQuizJson($mockJson, 3);

        // Câu 2 bị loại bỏ vì không đủ 4 phương án -> kết quả chỉ còn 2 câu
        $this->assertCount(2, $results);

        // Kiểm tra câu 1 đủ 4 phương án và đúng 1 đáp án đúng
        $this->assertCount(4, $results[0]['phuong_an']);
        $correctCountQ1 = collect($results[0]['phuong_an'])->where('dung', 1)->count();
        $this->assertEquals(1, $correctCountQ1);

        // Kiểm tra câu 3 đã được chuẩn hóa về đúng 1 đáp án đúng
        $this->assertCount(4, $results[1]['phuong_an']);
        $correctCountQ3 = collect($results[1]['phuong_an'])->where('dung', 1)->count();
        $this->assertEquals(1, $correctCountQ3);
    }

    /**
     * 2. Kiểm tra bộ render Markdown an toàn qua CommonMark: triệt tiêu Script, thẻ HTML nguy hiểm và Unsafe Links
     */
    public function test_safe_markdown_renderer_strips_xss_scripts_and_unsafe_links()
    {
        $maliciousMarkdown = "# Tiêu đề bài học\n\n"
            . "<script>alert('xss_attack');</script>\n\n"
            . "<img src=x onerror=\"alert('xss_img')\">\n\n"
            . "[Bấm vào đây để nhận thưởng](javascript:alert('xss_link'))\n\n"
            . "Nội dung **chữ đậm** và *chữ nghiêng* hợp lệ.";

        $renderedHtml = GeminiService::renderSafeMarkdown($maliciousMarkdown);

        // Toàn bộ tag script và onerror phải bị tước bỏ
        $this->assertStringNotContainsString('<script>', $renderedHtml);
        $this->assertStringNotContainsString("alert('xss_attack')", $renderedHtml);
        $this->assertStringNotContainsString('onerror', $renderedHtml);
        $this->assertStringNotContainsString('javascript:alert', $renderedHtml);

        // Các cú pháp markdown hợp lệ vẫn được render đúng chuẩn HTML
        $this->assertStringContainsString('<strong>chữ đậm</strong>', $renderedHtml);
        $this->assertStringContainsString('<em>chữ nghiêng</em>', $renderedHtml);
    }
}

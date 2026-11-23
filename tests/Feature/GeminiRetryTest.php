<?php

namespace Tests\Feature;

use App\Services\GeminiService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/** Thử lại 503/429 có backoff, chuyển model khi 404, và lỗi cấu hình rõ ràng. */
class GeminiRetryTest extends TestCase
{
    private function dich(): GeminiService
    {
        config([
            'services.gemini.key' => 'khoa-thu',
            'services.gemini.model' => 'model-a',
            'services.gemini.models' => ['model-b'],
        ]);

        // Bỏ thời gian chờ thật, chỉ ghi lại các lần chờ
        return new class extends GeminiService {
            public array $cho = [];

            protected function pause(int $seconds): void
            {
                $this->cho[] = $seconds;
            }
        };
    }

    private function ok(string $text = 'xin chao'): array
    {
        return ['candidates' => [['content' => ['parts' => [['text' => $text]]]]]];
    }

    public function test_503_lan_1_roi_200_lan_2_thanh_cong_tren_cung_model(): void
    {
        Http::fakeSequence()->push('', 503)->push($this->ok(), 200);
        Log::shouldReceive('warning')->once()->withArgs(fn ($m, $c = []) => str_contains($m, 'model-a') && str_contains($m, '503') && ($c['status'] ?? null) === 503);

        $gv = $this->dich();
        $kq = $gv->generateContent('hi');

        $this->assertSame(['text' => 'xin chao', 'model' => 'model-a'], $kq);
        $this->assertSame([1], $gv->cho);
        Http::assertSentCount(2);
    }

    public function test_503_lien_tiep_thu_lai_toi_da_2_lan_voi_backoff_roi_chuyen_model(): void
    {
        Http::fake([
            '*model-a:*' => Http::response('', 503),
            '*model-b:*' => Http::response($this->ok('tu b'), 200),
        ]);
        Log::spy();

        $gv = $this->dich();
        $kq = $gv->generateContent('hi');

        $this->assertSame('model-b', $kq['model']);
        $this->assertSame([1, 2], $gv->cho);
        Http::assertSentCount(4); // 3 lần model-a + 1 lần model-b
        Log::shouldHaveReceived('warning')->withArgs(fn ($m) => str_contains($m, 'model-a') && str_contains($m, '503'))->atLeast()->times(3);
    }

    public function test_404_chuyen_model_ngay_khong_thu_lai(): void
    {
        Http::fake([
            '*model-a:*' => Http::response('', 404),
            '*model-b:*' => Http::response($this->ok('tu b'), 200),
        ]);
        Log::spy();

        $gv = $this->dich();
        $kq = $gv->generateContent('hi');

        $this->assertSame('model-b', $kq['model']);
        $this->assertSame([], $gv->cho);
        Http::assertSentCount(2);
        Log::shouldHaveReceived('warning')->withArgs(fn ($m, $c = []) => str_contains($m, 'model-a') && ($c['status'] ?? null) === 404)->once();
    }

    public function test_thieu_cau_hinh_model_nem_loi_ro_rang(): void
    {
        config(['services.gemini.model' => null, 'services.gemini.models' => ['x']]);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('services.gemini.model');
        new GeminiService();
    }

    public function test_thieu_danh_sach_du_phong_nem_loi_ro_rang(): void
    {
        config(['services.gemini.model' => 'a', 'services.gemini.models' => null]);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('services.gemini.models');
        new GeminiService();
    }
}

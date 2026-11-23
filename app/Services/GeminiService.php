<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    protected ?string $apiKey;
    protected string $defaultModel;
    protected array $fallbackModels;
    protected int $timeout;

    /** Số lần thử lại tối đa cho mỗi model khi gặp 503/429 (chờ 1s rồi 2s). */
    protected const MAX_RETRIES = 2;

    public function __construct()
    {
        $this->apiKey = config('services.gemini.key');
        $this->defaultModel = (string) config('services.gemini.model');
        $fallback = config('services.gemini.models');

        if ($this->defaultModel === '') {
            throw new \RuntimeException('GeminiService: thiếu cấu hình services.gemini.model (đặt GEMINI_MODEL trong .env hoặc config/services.php).');
        }
        if (!is_array($fallback) || $fallback === []) {
            throw new \RuntimeException('GeminiService: thiếu cấu hình services.gemini.models (danh sách model dự phòng) trong config/services.php.');
        }
        $this->fallbackModels = $fallback;
        $this->timeout = (int) config('services.gemini.timeout', 30);
    }

    /**
     * Lấy danh sách các models sẽ thử theo thứ tự ưu tiên
     */
    public function getModelsToTry(?string $preferredModel = null): array
    {
        $models = [];
        if ($preferredModel) {
            $models[] = $preferredModel;
        }
        if (!in_array($this->defaultModel, $models)) {
            $models[] = $this->defaultModel;
        }
        foreach ($this->fallbackModels as $model) {
            if (!in_array($model, $models)) {
                $models[] = $model;
            }
        }
        return $models;
    }

    /**
     * Gọi một model; gặp 503/429 thì thử lại tối đa MAX_RETRIES lần với backoff 1s, 2s.
     * Các mã khác (kể cả 404) trả về ngay để nơi gọi chuyển model.
     */
    protected function postWithRetry(string $model, string $url, array $payload)
    {
        $attempt = 0;
        while (true) {
            $response = Http::timeout($this->timeout)->post($url, $payload);
            $status = $response->status();

            if (!in_array($status, [503, 429], true) || $attempt >= self::MAX_RETRIES) {
                return $response;
            }

            $attempt++;
            $wait = 2 ** ($attempt - 1);
            Log::warning("GeminiService: Model {$model} trả về HTTP {$status}, thử lại lần {$attempt}/" . self::MAX_RETRIES . " sau {$wait} giây.", [
                'model' => $model,
                'status' => $status,
                'attempt' => $attempt,
            ]);
            $this->pause($wait);
        }
    }

    /** Tách riêng để test có thể bỏ qua thời gian chờ. */
    protected function pause(int $seconds): void
    {
        sleep($seconds);
    }

    /**
     * Gọi Gemini API để sinh nội dung văn bản tổng quát
     *
     * @param array|string $contents Mảng parts hoặc chuỗi prompt text
     * @param array $options Các tùy chọn: system_instruction, temperature, response_mime_type, preferred_model
     * @return array|null ['text' => string, 'model' => string] hoặc null nếu tất cả model thất bại
     */
    public function generateContent($contents, array $options = []): ?array
    {
        if (empty($this->apiKey)) {
            Log::error('GeminiService: Chưa cấu hình GEMINI_API_KEY trong hệ thống.');
            return null;
        }

        // Chuẩn hóa cấu trúc contents
        if (is_string($contents)) {
            $parts = [['text' => $contents]];
        } elseif (isset($contents['parts'])) {
            $parts = $contents['parts'];
        } elseif (is_array($contents)) {
            $parts = $contents;
        } else {
            $parts = [['text' => (string) $contents]];
        }

        $models = $this->getModelsToTry($options['preferred_model'] ?? null);
        $temperature = $options['temperature'] ?? 0.7;
        $responseMimeType = $options['response_mime_type'] ?? null;
        $systemInstruction = $options['system_instruction'] ?? null;

        foreach ($models as $model) {
            try {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$this->apiKey}";

                $payload = [
                    'contents' => [
                        [
                            'parts' => $parts
                        ]
                    ],
                    'generationConfig' => [
                        'temperature' => $temperature,
                    ]
                ];

                if (!empty($responseMimeType)) {
                    $payload['generationConfig']['responseMimeType'] = $responseMimeType;
                }

                if (!empty($systemInstruction)) {
                    $payload['systemInstruction'] = [
                        'parts' => [
                            ['text' => $systemInstruction]
                        ]
                    ];
                }

                $response = $this->postWithRetry($model, $url, $payload);

                if ($response->successful()) {
                    $data = $response->json();
                    $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

                    if ($text !== null && trim($text) !== '') {
                        return [
                            'text'  => trim($text),
                            'model' => $model,
                        ];
                    }

                    Log::warning("GeminiService: Model {$model} trả về nội dung rỗng.", [
                        'response' => $data,
                    ]);
                } else {
                    $status = $response->status();
                    $errorBody = $response->body();

                    Log::warning("GeminiService: Model {$model} trả về lỗi HTTP {$status}, chuyển sang model dự phòng tiếp theo (nếu còn).", [
                        'model' => $model,
                        'status' => $status,
                        'error' => $errorBody,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning("GeminiService: Ngoại lệ khi gọi model {$model}: " . $e->getMessage(), [
                    'model' => $model,
                    'exception' => get_class($e),
                ]);
            }
        }

        Log::error('GeminiService: Tất cả các models Gemini đều không khả dụng hoặc bị lỗi.');
        return null;
    }

    /**
     * Sinh bộ câu hỏi trắc nghiệm dạng mảng JSON đã chuẩn hóa
     *
     * @param string $prompt Prompt yêu cầu sinh câu hỏi
     * @param int $expectedCount Số lượng câu hỏi kỳ vọng
     * @return array Danh sách câu hỏi đã chuẩn hóa (hoặc rỗng nếu không thể phân tích)
     */
    public function generateQuizQuestions(string $prompt, int $expectedCount = 4): array
    {
        $result = $this->generateContent($prompt, [
            'temperature' => 0.7,
            'response_mime_type' => 'application/json',
        ]);

        if (!$result || empty($result['text'])) {
            // Thử lại không ép response_mime_type nếu model cũ không hỗ trợ
            $result = $this->generateContent($prompt, [
                'temperature' => 0.7,
            ]);
        }

        if (!$result || empty($result['text'])) {
            return [];
        }

        return $this->parseAndValidateQuizJson($result['text'], $expectedCount);
    }

    /**
     * Phân tích và kiểm tra tính hợp lệ của JSON câu hỏi trắc nghiệm
     */
    public function parseAndValidateQuizJson(string $rawText, int $expectedCount = 4): array
    {
        $raw = trim($rawText);

        // Bóc tách JSON nếu bị bọc bởi markdown block
        if (preg_match('/```(?:json)?\s*(\[.*?\])\s*```/is', $raw, $matches)) {
            $raw = $matches[1];
        } elseif (preg_match('/(\[.*\])/is', $raw, $matches)) {
            $raw = $matches[1];
        }

        $parsed = json_decode($raw, true);

        if (!is_array($parsed)) {
            // Nếu là 1 đối tượng câu hỏi đơn lẻ
            if (preg_match('/```(?:json)?\s*(\{.*?\})\s*```/is', $rawText, $matches)) {
                $single = json_decode($matches[1], true);
                if (is_array($single)) {
                    $parsed = [$single];
                }
            }
        }

        if (!is_array($parsed) || empty($parsed)) {
            Log::warning('GeminiService: Không thể phân tích JSON câu hỏi từ phản hồi của AI.', [
                'raw_sample' => mb_substr($rawText, 0, 300),
            ]);
            return [];
        }

        $kyTuDefault = ['A', 'B', 'C', 'D'];
        $normalized = [];

        foreach ($parsed as $item) {
            if (!is_array($item)) continue;

            $content = $item['noi_dung_cau_hoi'] ?? $item['cau_hoi'] ?? $item['question'] ?? $item['noi_dung'] ?? null;
            $options = $item['phuong_an'] ?? $item['dap_an'] ?? $item['options'] ?? $item['choices'] ?? null;

            // Yêu cầu bắt buộc: Phải có đủ 4 phương án A, B, C, D
            if (!$content || !is_array($options) || count($options) < 4) {
                continue;
            }

            $normalizedOptions = [];
            $correctCount = 0;

            foreach (array_values(array_slice($options, 0, 4)) as $optIdx => $opt) {
                $kyTu = $kyTuDefault[$optIdx] ?? chr(65 + $optIdx);
                $text = '';
                $isCorrect = false;

                if (is_string($opt)) {
                    $text = trim($opt);
                    $isCorrect = ($optIdx === 0);
                } elseif (is_array($opt)) {
                    $text = trim($opt['noi_dung'] ?? $opt['text'] ?? $opt['content'] ?? '');
                    $isCorrect = (!empty($opt['dung']) || !empty($opt['is_correct']) || !empty($opt['correct']));
                }

                if (empty($text)) {
                    continue 2; // Bỏ qua câu hỏi nếu có phương án rỗng
                }

                // Giới hạn độ dài phương án tối đa 500 ký tự
                $text = mb_substr($text, 0, 500);

                if ($isCorrect && $correctCount === 0) {
                    $dungFlag = 1;
                    $correctCount++;
                } else {
                    $dungFlag = 0;
                }

                $normalizedOptions[] = [
                    'ky_tu'    => $kyTu,
                    'noi_dung' => $text,
                    'dung'     => $dungFlag,
                ];
            }

            // Nếu không có đáp án đúng nào, mặc định phương án A là đúng
            if ($correctCount === 0 && count($normalizedOptions) === 4) {
                $normalizedOptions[0]['dung'] = 1;
            }

            // Đảm bảo đủ đúng 4 phương án
            if (count($normalizedOptions) !== 4) {
                continue;
            }

            $mucDoKho = $item['muc_do_kho'] ?? 'trung_binh';
            if (!in_array($mucDoKho, ['de', 'trung_binh', 'kho'])) {
                $mucDoKho = 'trung_binh';
            }

            $giaiThich = trim($item['giai_thich'] ?? $item['explanation'] ?? 'Đáp án chính xác theo nội dung bài học.');

            $normalized[] = [
                'noi_dung_cau_hoi' => mb_substr(trim($content), 0, 1000),
                'giai_thich'       => mb_substr($giaiThich, 0, 1000),
                'muc_do_kho'       => $mucDoKho,
                'phuong_an'        => $normalizedOptions,
            ];
        }

        return array_slice($normalized, 0, $expectedCount);
    }

    /**
     * Xử lý hội thoại của Trợ lý AI (Chatbot)
     *
     * @param string $message Tin nhắn từ người dùng
     * @param array|null $imageData Mảng ['mimeType' => string, 'data' => string base64]
     * @param string|null $context Ngữ cảnh bài học hoặc thông tin bổ sung
     * @param string|null $systemInstruction Chỉ dẫn hệ thống
     * @return string|null Câu trả lời từ AI
     */
    public function chat(string $message, ?array $imageData = null, ?string $context = null, ?string $systemInstruction = null): ?string
    {
        $parts = [];

        // Nếu có ảnh đính kèm
        if (!empty($imageData['mimeType']) && !empty($imageData['data'])) {
            $parts[] = [
                'inlineData' => [
                    'mimeType' => $imageData['mimeType'],
                    'data'     => $imageData['data'],
                ]
            ];
        }

        // Lắp ráp nội dung prompt
        $textPrompt = '';
        if (!empty($context)) {
            $textPrompt .= "[NGỮ CẢNH HỌC TẬP]\n" . trim($context) . "\n\n";
        }
        $textPrompt .= "[CÂU HỎI HỌC VIÊN]\n" . trim($message);

        $parts[] = ['text' => $textPrompt];

        $defaultInstruction = "Bạn là trợ lý học tập AI thông minh của nền tảng EduMind AI. "
            . "Nhiệm vụ của bạn là giải đáp thắc mắc, phân tích hình ảnh bài tập, bài toán, sơ đồ hoặc thông báo lỗi lập trình của học viên một cách ngắn gọn, chính xác, dễ hiểu và truyền cảm hứng học tập. "
            . "Hãy xưng hô 'mình' hoặc 'EduMind AI' và gọi người dùng là 'bạn'. Trả lời bằng tiếng Việt, định dạng Markdown rõ ràng.";

        $result = $this->generateContent($parts, [
            'system_instruction' => $systemInstruction ?: $defaultInstruction,
            'temperature'        => 0.7,
        ]);

        return $result ? $result['text'] : null;
    }

    /**
     * Render Markdown an toàn sang HTML qua League\CommonMark
     * Tự động loại bỏ toàn bộ thẻ HTML nguy hiểm và chặn unsafe links (javascript:, data:...)
     *
     * @param string|null $markdown
     * @return string
     */
    public static function renderSafeMarkdown(?string $markdown): string
    {
        if (empty($markdown)) {
            return '';
        }

        try {
            $converter = new \League\CommonMark\CommonMarkConverter([
                'html_input'         => 'strip',
                'allow_unsafe_links' => false,
            ]);

            return (string) $converter->convertToHtml($markdown);
        } catch (\Throwable $e) {
            Log::warning('Lỗi render Markdown bằng CommonMark: ' . $e->getMessage());
            return nl2br(e($markdown));
        }
    }
}

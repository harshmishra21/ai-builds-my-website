<?php

namespace App\Services\Ai;

use App\Contracts\AiProvider;
use App\Models\AiLog;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class GeminiProvider implements AiProvider
{
    public function generateStructuredJson(
        string $systemPrompt,
        string $userPrompt,
        string $purpose,
        ?int $businessId = null,
        ?array $responseSchema = null,
        ?string $modelOverride = null,
        array $context = []
    ): array {
        $apiKey = (string) config('ai.gemini.api_key');
        if ($apiKey === '') {
            throw new RuntimeException('GEMINI_API_KEY is not configured. Set it in .env or enable MOCK_AI=true.');
        }

        $model = $modelOverride ?: (string) config('ai.gemini.model', 'gemini-2.0-flash');
        $baseUrl = rtrim((string) config('ai.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $url = "{$baseUrl}/models/{$model}:generateContent";

        $generationConfig = [
            'temperature' => 0.1,
            'responseMimeType' => 'application/json',
        ];
        if ($responseSchema !== null) {
            $generationConfig['responseSchema'] = $responseSchema;
        }

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $systemPrompt]],
            ],
            'contents' => [
                [
                    'role' => 'user',
                    'parts' => [['text' => $userPrompt]],
                ],
            ],
            'generationConfig' => $generationConfig,
        ];

        $promptHash = hash('sha256', $systemPrompt."\n".$userPrompt);
        $startedAt = microtime(true);

        try {
            $response = Http::timeout((int) config('ai.gemini.timeout', 45))
                ->retry(
                    3,
                    fn (int $attempt) => $attempt * 800,
                    function (Throwable $exception) {
                        if ($exception instanceof RequestException) {
                            $status = $exception->response?->status();

                            return in_array($status, [429, 500, 502, 503, 504], true);
                        }

                        return true;
                    }
                )
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post($url, $payload)
                ->throw();

            $json = $response->json();
            $text = data_get($json, 'candidates.0.content.parts.0.text', '');
            $decoded = $this->decodeJsonText((string) $text);

            $inTokens = (int) data_get($json, 'usageMetadata.promptTokenCount', 0);
            $outTokens = (int) data_get($json, 'usageMetadata.candidatesTokenCount', 0);
            $totalTokens = (int) data_get($json, 'usageMetadata.totalTokenCount', $inTokens + $outTokens);

            $this->logAiCall($businessId, $purpose, $model, $promptHash, $totalTokens, $inTokens, $outTokens, $startedAt, 'success');

            return $decoded;
        } catch (Throwable $e) {
            $this->logAiCall($businessId, $purpose, $model, $promptHash, 0, 0, 0, $startedAt, 'failed', $e->getMessage());
            throw new RuntimeException('Gemini request failed: '.$e->getMessage(), previous: $e);
        }
    }

    public function ocrFile(string $absolutePath, string $mimeType, ?int $businessId = null): string
    {
        $apiKey = (string) config('ai.gemini.api_key');
        if ($apiKey === '') {
            throw new RuntimeException('GEMINI_API_KEY is required for Vision OCR when MOCK_AI=false.');
        }

        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            throw new RuntimeException('Uploaded file could not be read for OCR.');
        }

        $model = (string) config('ai.gemini.model', 'gemini-2.0-flash');
        $baseUrl = rtrim((string) config('ai.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $url = "{$baseUrl}/models/{$model}:generateContent";

        $bytes = file_get_contents($absolutePath);
        if ($bytes === false) {
            throw new RuntimeException('Unable to read file bytes for OCR.');
        }

        $prompt = 'Transcribe every visible word, price, phone number, address, and opening hour from this business document or screenshot verbatim. Do not invent or guess anything that is not clearly visible.';
        $promptHash = hash('sha256', 'ocr:'.$absolutePath);
        $startedAt = microtime(true);

        try {
            $response = Http::timeout((int) config('ai.gemini.timeout', 45))
                ->retry(2, 1000)
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post($url, [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [
                                ['text' => $prompt],
                                [
                                    'inline_data' => [
                                        'mime_type' => $mimeType,
                                        'data' => base64_encode($bytes),
                                    ],
                                ],
                            ],
                        ],
                    ],
                ])
                ->throw();

            $json = $response->json();
            $text = trim((string) data_get($json, 'candidates.0.content.parts.0.text', ''));
            $inTokens = (int) data_get($json, 'usageMetadata.promptTokenCount', 0);
            $outTokens = (int) data_get($json, 'usageMetadata.candidatesTokenCount', 0);
            $totalTokens = (int) data_get($json, 'usageMetadata.totalTokenCount', $inTokens + $outTokens);

            $this->logAiCall($businessId, 'vision_ocr', $model, $promptHash, $totalTokens, $inTokens, $outTokens, $startedAt, 'success');

            return $text;
        } catch (Throwable $e) {
            $this->logAiCall($businessId, 'vision_ocr', $model, $promptHash, 0, 0, 0, $startedAt, 'failed', $e->getMessage());
            throw new RuntimeException('Vision OCR failed: '.$e->getMessage(), previous: $e);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeJsonText(string $text): array
    {
        $clean = trim($text);
        if (str_starts_with($clean, '```')) {
            $clean = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $clean) ?? $clean;
        }

        $decoded = json_decode(trim($clean), true);
        if (! is_array($decoded)) {
            throw new RuntimeException('AI returned invalid JSON payload.');
        }

        return $decoded;
    }

    protected function logAiCall(
        ?int $businessId,
        string $purpose,
        string $model,
        string $promptHash,
        int $tokens,
        int $inTokens,
        int $outTokens,
        float $startedAt,
        string $status,
        ?string $error = null
    ): void {
        try {
            AiLog::create([
                'business_id' => $businessId,
                'purpose' => $purpose,
                'model' => $model,
                'prompt_hash' => $promptHash,
                'tokens' => $tokens,
                'input_tokens' => $inTokens,
                'output_tokens' => $outTokens,
                'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'status' => $status,
                'error_message' => $error ? mb_substr($error, 0, 1000) : null,
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Never fail the pipeline if logging cannot write.
        }
    }
}

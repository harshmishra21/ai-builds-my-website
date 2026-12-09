<?php

namespace App\Contracts;

interface AiProvider
{
    /**
     * Send a prompt expecting a structured JSON array response.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function generateStructuredJson(
        string $systemPrompt,
        string $userPrompt,
        string $purpose,
        ?int $businessId = null,
        ?array $responseSchema = null,
        ?string $modelOverride = null,
        array $context = []
    ): array;

    /**
     * Extract text (OCR) from an image or scanned PDF file using multimodal vision.
     */
    public function ocrFile(
        string $absolutePath,
        string $mimeType,
        ?int $businessId = null
    ): string;
}

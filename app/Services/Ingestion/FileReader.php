<?php

namespace App\Services\Ingestion;

use App\Contracts\AiProvider;
use App\Models\Source;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Smalot\PdfParser\Parser as PdfParser;
use Throwable;

class FileReader
{
    public function __construct(protected AiProvider $ai) {}

    public function read(Source $source): Source
    {
        $source->update(['status' => Source::STATUS_RUNNING, 'error_message' => null]);

        if (! $source->path || ! Storage::disk('local')->exists($source->path)) {
            $source->update([
                'status' => Source::STATUS_FAILED,
                'error_message' => 'Uploaded file could not be found on disk.',
            ]);

            return $source->fresh();
        }

        $absolutePath = Storage::disk('local')->path($source->path);
        $extension = strtolower(pathinfo((string) $source->original_filename, PATHINFO_EXTENSION));
        $mime = (string) ($source->mime_type ?: mime_content_type($absolutePath) ?: '');

        try {
            $text = match (true) {
                $extension === 'pdf' || $mime === 'application/pdf' => $this->readPdf($absolutePath, $source->business_id),
                in_array($extension, ['xlsx', 'xls', 'csv'], true) => $this->readSpreadsheet($absolutePath),
                in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) => $this->readImageWithOcr($absolutePath, $mime ?: 'image/jpeg', $source->business_id),
                in_array($extension, ['txt', 'md', 'json'], true) => trim((string) file_get_contents($absolutePath)),
                default => throw new \RuntimeException("Unsupported file type: .{$extension}"),
            };

            if ($text === '') {
                $source->update([
                    'status' => Source::STATUS_FAILED,
                    'error_message' => 'No readable text could be extracted from this file.',
                ]);

                return $source->fresh();
            }

            $source->update([
                'status' => Source::STATUS_DONE,
                'raw_text' => mb_substr($text, 0, 40000),
            ]);
        } catch (Throwable $e) {
            $source->update([
                'status' => Source::STATUS_FAILED,
                'error_message' => 'Could not read file: '.$e->getMessage(),
            ]);
        }

        return $source->fresh();
    }

    protected function readPdf(string $absolutePath, int $businessId): string
    {
        $text = '';

        try {
            $parser = new PdfParser();
            $pdf = $parser->parseFile($absolutePath);
            $text = trim($pdf->getText());
        } catch (Throwable) {
            $text = '';
        }

        // Scanned or image-only PDF fallback to Vision OCR
        if (mb_strlen($text) < 40) {
            $ocrText = trim($this->ai->ocrFile($absolutePath, 'application/pdf', $businessId));
            if ($ocrText !== '') {
                return $ocrText;
            }
        }

        return $text;
    }

    protected function readSpreadsheet(string $absolutePath): string
    {
        $spreadsheet = IOFactory::load($absolutePath);
        $lines = [];

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $lines[] = 'Sheet: '.$sheet->getTitle();
            foreach ($sheet->toArray(null, true, true, false) as $row) {
                $cells = array_values(array_filter(array_map(
                    fn ($v) => trim((string) ($v ?? '')),
                    $row
                ), fn ($v) => $v !== ''));

                if (! empty($cells)) {
                    $lines[] = implode(' : ', $cells);
                }
            }
        }

        return trim(implode("\n", $lines));
    }

    protected function readImageWithOcr(string $absolutePath, string $mimeType, int $businessId): string
    {
        return trim($this->ai->ocrFile($absolutePath, $mimeType, $businessId));
    }
}

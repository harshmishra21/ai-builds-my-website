<?php

namespace App\Services\Ingestion;

use App\Models\Business;
use App\Models\BusinessMedia;
use App\Models\Fact;
use App\Models\Source;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class SourceIngestor
{
    /**
     * Attach links, uploaded files, and optional manual notes to a business.
     *
     * @param  array<int, string>  $links
     * @param  array<int, UploadedFile>  $files
     * @return array{duplicates: array<int, string>}
     */
    public function attachInitialInputs(
        Business $business,
        array $links = [],
        array $files = [],
        ?string $manualNotes = null
    ): array {
        $duplicates = [];

        // Record business name & city directly as user-provided facts
        Fact::updateOrCreate(
            ['business_id' => $business->id, 'key' => 'name', 'source_id' => null],
            [
                'value' => $business->name,
                'source_excerpt' => $business->name,
                'confidence' => Fact::CONFIDENCE_HIGH,
                'status' => Fact::STATUS_USER_PROVIDED,
            ]
        );

        if (filled($business->city)) {
            Fact::updateOrCreate(
                ['business_id' => $business->id, 'key' => 'city', 'source_id' => null],
                [
                    'value' => $business->city,
                    'source_excerpt' => $business->city,
                    'confidence' => Fact::CONFIDENCE_HIGH,
                    'status' => Fact::STATUS_USER_PROVIDED,
                ]
            );
        }

        foreach ($links as $rawUrl) {
            $url = trim((string) $rawUrl);
            if ($url === '') {
                continue;
            }

            if (! $business->sources()->where('type', Source::TYPE_LINK)->where('url', $url)->exists()) {
                $business->sources()->create([
                    'type' => Source::TYPE_LINK,
                    'label' => parse_url($url, PHP_URL_HOST) ?: $url,
                    'url' => $url,
                    'status' => Source::STATUS_QUEUED,
                ]);
            }
        }

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $hash = hash_file('sha256', $file->getRealPath());
            if ($hash && $business->sources()->where('file_hash', $hash)->exists()) {
                $duplicates[] = $file->getClientOriginalName();
                continue;
            }

            $storedPath = $file->store("businesses/{$business->id}/uploads", 'local');
            $ext = strtolower($file->getClientOriginalExtension());
            $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);

            $source = $business->sources()->create([
                'type' => Source::TYPE_FILE,
                'label' => $file->getClientOriginalName(),
                'original_filename' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'path' => $storedPath,
                'file_hash' => $hash ?: null,
                'status' => Source::STATUS_QUEUED,
                'meta' => ['is_image' => $isImage],
            ]);

            if ($isImage) {
                $publicPath = $file->store("businesses/{$business->id}/media", 'public');
                BusinessMedia::create([
                    'business_id' => $business->id,
                    'source_id' => $source->id,
                    'path' => $publicPath,
                    'alt_text' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                    'sort_order' => $business->media()->count() + 1,
                    'is_approved' => true,
                ]);
            }
        }

        if ($manualNotes !== null && trim($manualNotes) !== '') {
            $business->sources()->create([
                'type' => Source::TYPE_MANUAL,
                'label' => 'Owner notes',
                'status' => Source::STATUS_DONE,
                'raw_text' => trim($manualNotes),
            ]);
        }

        return ['duplicates' => $duplicates];
    }
}

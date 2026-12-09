<?php

namespace App\Jobs;

use App\Models\Business;
use App\Models\Source;
use App\Services\Facts\ConflictDetector;
use App\Services\Facts\FactExtractor;
use App\Services\Ingestion\FileReader;
use App\Services\Ingestion\LinkFetcher;
use App\Services\Ingestion\WebSearchService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GatherBusinessDataJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 180;

    public function __construct(public int $businessId) {}

    public function handle(
        FileReader $fileReader,
        LinkFetcher $linkFetcher,
        WebSearchService $webSearch,
        FactExtractor $factExtractor,
        ConflictDetector $conflictDetector
    ): void {
        $business = Business::findOrFail($this->businessId);

        $progress = [
            'reading_files' => ['status' => 'queued', 'detail' => 'Waiting to read uploaded files'],
            'fetching_links' => ['status' => 'queued', 'detail' => 'Waiting to fetch links'],
            'searching_web' => ['status' => 'queued', 'detail' => 'Waiting for web search'],
            'extracting_facts' => ['status' => 'queued', 'detail' => 'Waiting to extract verified facts'],
            'error' => null,
        ];

        $business->update([
            'status' => Business::STATUS_GATHERING,
            'progress_state' => $progress,
        ]);

        // 1. Reading files
        $fileSources = $business->sources()->where('type', Source::TYPE_FILE)->get();
        $progress['reading_files'] = ['status' => 'running', 'detail' => "Reading {$fileSources->count()} uploaded file(s)..."];
        $business->update(['progress_state' => $progress]);

        $fileFailures = 0;
        foreach ($fileSources as $source) {
            $updated = $fileReader->read($source);
            if ($updated->status === Source::STATUS_FAILED) {
                $fileFailures++;
            }
        }

        $progress['reading_files'] = $fileSources->isEmpty()
            ? ['status' => 'done', 'detail' => 'No files uploaded']
            : ($fileFailures === $fileSources->count()
                ? ['status' => 'failed', 'detail' => 'All uploaded files failed to parse']
                : ['status' => 'done', 'detail' => ($fileSources->count() - $fileFailures).' of '.$fileSources->count().' file(s) read']);
        $business->update(['progress_state' => $progress]);

        // 2. Fetching links
        $linkSources = $business->sources()->where('type', Source::TYPE_LINK)->get();
        $progress['fetching_links'] = ['status' => 'running', 'detail' => "Fetching {$linkSources->count()} link(s)..."];
        $business->update(['progress_state' => $progress]);

        $blockedCount = 0;
        $failedLinks = 0;
        foreach ($linkSources as $source) {
            $updated = $linkFetcher->fetch($source);
            if ($updated->status === Source::STATUS_BLOCKED) {
                $blockedCount++;
            } elseif ($updated->status === Source::STATUS_FAILED) {
                $failedLinks++;
            }
        }

        if ($linkSources->isEmpty()) {
            $progress['fetching_links'] = ['status' => 'done', 'detail' => 'No links provided'];
        } elseif ($blockedCount > 0 && $blockedCount === $linkSources->count()) {
            $progress['fetching_links'] = ['status' => 'blocked', 'detail' => "{$blockedCount} social/protected link(s) blocked scraping — paste bio or screenshot on the next screen"];
        } elseif ($failedLinks === $linkSources->count()) {
            $progress['fetching_links'] = ['status' => 'failed', 'detail' => 'Provided link(s) could not be reached'];
        } else {
            $progress['fetching_links'] = [
                'status' => 'done',
                'detail' => $blockedCount > 0
                    ? ($linkSources->count() - $blockedCount - $failedLinks)." fetched, {$blockedCount} blocked (manual paste ready)"
                    : 'All links processed',
            ];
        }
        $business->update(['progress_state' => $progress]);

        // 3. Searching the web
        $progress['searching_web'] = ['status' => 'running', 'detail' => 'Checking search index...'];
        $business->update(['progress_state' => $progress]);

        $searchQuery = trim($business->name.' '.($business->city ?? ''));
        $searchResult = $webSearch->search($searchQuery, 3);
        if ($searchResult['skipped']) {
            $progress['searching_web'] = ['status' => 'done', 'detail' => $searchResult['reason'] ?? 'Search skipped'];
        } else {
            foreach ($searchResult['results'] as $item) {
                $snippet = trim(implode("\n", array_filter([
                    $item['name'] ?? null,
                    $item['address'] ?? null,
                    $item['phone'] ?? null,
                    $item['snippet'] ?? null,
                ])));
                if ($snippet !== '') {
                    Source::firstOrCreate(
                        [
                            'business_id' => $business->id,
                            'type' => Source::TYPE_SEARCH,
                            'url' => $item['link'] ?? null,
                        ],
                        [
                            'label' => 'Web Search: '.($item['name'] ?: $business->name),
                            'status' => Source::STATUS_DONE,
                            'raw_text' => $snippet,
                            'meta' => $item,
                        ]
                    );
                }
            }
            $progress['searching_web'] = ['status' => 'done', 'detail' => count($searchResult['results']).' web snippet(s) collected'];
        }
        $business->update(['progress_state' => $progress]);

        // 4. Extracting facts & detecting conflicts
        $progress['extracting_facts'] = ['status' => 'running', 'detail' => 'Extracting facts with verbatim source verification...'];
        $business->update(['progress_state' => $progress]);

        try {
            $readableSources = $business->sources()
                ->where('status', Source::STATUS_DONE)
                ->whereNotNull('raw_text')
                ->get();

            $totalFacts = 0;
            foreach ($readableSources as $source) {
                $totalFacts += $factExtractor->extractFromSource($business, $source);
            }

            $conflicts = $conflictDetector->detect($business);

            $progress['extracting_facts'] = [
                'status' => 'done',
                'detail' => "{$totalFacts} verified fact(s) extracted".(count($conflicts) > 0 ? ', '.count($conflicts).' conflict(s) flagged' : ''),
            ];

            $business->update([
                'status' => Business::STATUS_NEEDS_CONFIRMATION,
                'progress_state' => $progress,
            ]);
        } catch (Throwable $e) {
            $progress['extracting_facts'] = [
                'status' => 'failed',
                'detail' => $e->getMessage(),
            ];
            $progress['error'] = $e->getMessage();

            $business->update([
                'status' => Business::STATUS_FAILED,
                'progress_state' => $progress,
            ]);
        }
    }
}

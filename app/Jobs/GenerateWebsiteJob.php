<?php

namespace App\Jobs;

use App\Models\Business;
use App\Services\Generation\SiteGenerator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateWebsiteJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(public int $businessId) {}

    public function handle(SiteGenerator $generator): void
    {
        $business = Business::findOrFail($this->businessId);

        try {
            $generator->generate($business);
        } catch (Throwable $e) {
            $progress = $business->progress_state ?? [];
            $progress['error'] = $e->getMessage();

            $business->update([
                'status' => Business::STATUS_FAILED,
                'progress_state' => $progress,
            ]);
        }
    }
}

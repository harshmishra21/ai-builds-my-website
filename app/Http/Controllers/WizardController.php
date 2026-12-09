<?php

namespace App\Http\Controllers;

use App\Http\Requests\Wizard\SelectCandidateRequest;
use App\Http\Requests\Wizard\StoreBusinessRequest;
use App\Jobs\GatherBusinessDataJob;
use App\Models\Business;
use App\Models\Candidate;
use App\Services\Ingestion\CandidateResolver;
use App\Services\Ingestion\SourceIngestor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WizardController extends Controller
{
    public function create(): View
    {
        return view('wizard.create');
    }

    public function store(
        StoreBusinessRequest $request,
        SourceIngestor $ingestor,
        CandidateResolver $candidateResolver
    ): RedirectResponse {
        $name = trim($request->string('name')->toString());
        $city = trim($request->string('city')->toString()) ?: null;

        $business = Business::create([
            'user_id' => $request->user()->id,
            'name' => $name,
            'city' => $city,
            'slug' => Business::generateUniqueSlug($name, $city),
            'status' => Business::STATUS_IDENTIFYING,
            'language' => $request->string('language')->toString() ?: 'en',
            'theme' => 'modern-light',
        ]);

        $links = array_values(array_filter(array_map('trim', (array) $request->input('links', []))));
        $files = $request->file('files', []);
        $manualNotes = $request->input('manual_notes');

        $ingestResult = $ingestor->attachInitialInputs($business, $links, $files, $manualNotes);

        $discovery = $candidateResolver->discover($business);

        $toast = ! empty($ingestResult['duplicates'])
            ? 'Skipped duplicate upload(s): '.implode(', ', $ingestResult['duplicates'])
            : 'Sources saved! Let us confirm which business listing is yours.';

        if ($discovery['candidates']->isNotEmpty()) {
            return redirect()
                ->route('wizard.candidates', $business)
                ->with('toast', $toast);
        }

        // No search candidates available -> go straight to gathering & extraction
        $business->update(['status' => Business::STATUS_GATHERING]);
        GatherBusinessDataJob::dispatch($business->id);

        return redirect()
            ->route('wizard.progress', $business)
            ->with('toast', 'Gathering your business data...');
    }

    public function candidates(Business $business): View
    {
        Gate::authorize('view', $business);

        $candidates = $business->candidates()->get();
        $cityNeeded = empty(trim((string) $business->city)) && $candidates->count() > 1;

        return view('wizard.candidates', compact('business', 'candidates', 'cityNeeded'));
    }

    public function selectCandidate(
        SelectCandidateRequest $request,
        Business $business,
        CandidateResolver $candidateResolver
    ): RedirectResponse {
        Gate::authorize('update', $business);

        $candidateId = $request->input('candidate_id');
        $chosen = null;

        if ($candidateId && $candidateId !== 'none' && is_numeric($candidateId)) {
            $chosen = Candidate::query()
                ->where('business_id', $business->id)
                ->find((int) $candidateId);
        }

        $candidateResolver->selectCandidate(
            business: $business,
            chosen: $chosen,
            manualDetails: $request->input('manual_details'),
            city: $request->input('city')
        );

        $business->update([
            'status' => Business::STATUS_GATHERING,
            'progress_state' => [
                'reading_files' => ['status' => 'queued', 'detail' => 'Queued'],
                'fetching_links' => ['status' => 'queued', 'detail' => 'Queued'],
                'searching_web' => ['status' => 'queued', 'detail' => 'Queued'],
                'extracting_facts' => ['status' => 'queued', 'detail' => 'Queued'],
            ],
        ]);

        GatherBusinessDataJob::dispatch($business->id);

        return redirect()->route('wizard.progress', $business);
    }

    public function progress(Business $business): View
    {
        Gate::authorize('view', $business);

        $sources = $business->sources()->orderBy('id')->get();
        $progress = $business->progress_state ?? [
            'reading_files' => ['status' => 'queued', 'detail' => 'Waiting...'],
            'fetching_links' => ['status' => 'queued', 'detail' => 'Waiting...'],
            'searching_web' => ['status' => 'queued', 'detail' => 'Waiting...'],
            'extracting_facts' => ['status' => 'queued', 'detail' => 'Waiting...'],
        ];

        return view('wizard.progress', compact('business', 'sources', 'progress'));
    }

    public function progressStatus(Business $business): JsonResponse
    {
        Gate::authorize('view', $business);

        return response()->json([
            'status' => $business->status,
            'progress_state' => $business->progress_state,
            'sources' => $business->sources()->get(['id', 'type', 'label', 'url', 'original_filename', 'status', 'error_message']),
            'next_url' => match ($business->status) {
                Business::STATUS_NEEDS_CONFIRMATION => route('wizard.confirm', $business),
                Business::STATUS_READY, Business::STATUS_PUBLISHED => route('editor.show', $business),
                default => null,
            },
        ]);
    }

    public function retryGather(Business $business): RedirectResponse
    {
        Gate::authorize('update', $business);

        $business->update(['status' => Business::STATUS_GATHERING]);
        GatherBusinessDataJob::dispatch($business->id);

        return redirect()
            ->route('wizard.progress', $business)
            ->with('toast', 'Retrying data gathering...');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\Wizard\ConfirmFactsRequest;
use App\Jobs\GenerateWebsiteJob;
use App\Models\Business;
use App\Models\Fact;
use App\Models\FactConflict;
use App\Models\Source;
use App\Services\Facts\ConflictDetector;
use App\Services\Facts\FactExtractor;
use App\Services\Ingestion\FileReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ConfirmFactsController extends Controller
{
    public function show(Business $business): View
    {
        Gate::authorize('view', $business);

        $allFacts = $business->facts()
            ->with('source')
            ->orderBy('key')
            ->orderBy('id')
            ->get();

        $conflictingFactsByKey = $allFacts
            ->where('status', Fact::STATUS_CONFLICTING)
            ->groupBy('key');

        $regularFacts = $allFacts
            ->where('status', '!=', Fact::STATUS_CONFLICTING)
            ->values();

        $blockedSources = $business->sources()
            ->where('status', Source::STATUS_BLOCKED)
            ->get();

        $failedSources = $business->sources()
            ->where('status', Source::STATUS_FAILED)
            ->get();

        $existingKeys = $allFacts
            ->where('status', '!=', Fact::STATUS_REJECTED)
            ->pluck('key')
            ->unique()
            ->all();

        $suggestedMissing = [
            'description' => [
                'label' => 'Short Business Description',
                'prompt' => "We couldn't find a short business description. Add 1-2 sentences or skip.",
                'placeholder' => 'e.g. Family-run dental clinic offering preventive & cosmetic care in Indiranagar.',
            ],
            'hours' => [
                'label' => 'Opening Hours',
                'prompt' => "We couldn't find your opening hours. Add them or skip this section.",
                'placeholder' => 'e.g. Mon-Sat 9:30 AM - 7:30 PM',
            ],
            'phone' => [
                'label' => 'Phone Number',
                'prompt' => "We couldn't find a verified phone number. Add one or skip.",
                'placeholder' => 'e.g. +91 98765 43210',
            ],
            'address' => [
                'label' => 'Street Address',
                'prompt' => "We couldn't find a street address. Add it or skip.",
                'placeholder' => 'e.g. 12 Residency Road, Bengaluru',
            ],
            'services' => [
                'label' => 'Services (comma separated)',
                'prompt' => "We couldn't find a services list. Add key services or skip.",
                'placeholder' => 'e.g. Haircut, Hair Coloring, Bridal Styling',
            ],
        ];

        $missingInputs = collect($suggestedMissing)
            ->reject(fn ($_, $key) => in_array($key, $existingKeys, true))
            ->all();

        return view('wizard.confirm', compact(
            'business',
            'conflictingFactsByKey',
            'regularFacts',
            'blockedSources',
            'failedSources',
            'missingInputs'
        ));
    }

    public function pasteBlockedSource(
        Request $request,
        Business $business,
        Source $source,
        FactExtractor $extractor,
        ConflictDetector $conflictDetector,
        FileReader $fileReader
    ): RedirectResponse {
        Gate::authorize('update', $business);

        if ($source->business_id !== $business->id) {
            abort(404);
        }

        $validated = $request->validate([
            'pasted_text' => ['nullable', 'string', 'max:20000'],
            'screenshot' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('ai.uploads.max_kb', 10240)],
        ]);

        if (empty(trim((string) ($validated['pasted_text'] ?? ''))) && ! $request->hasFile('screenshot')) {
            return back()->with('error', 'Please paste your bio/about text or upload a screenshot.');
        }

        $extractedCount = 0;

        if (! empty(trim((string) ($validated['pasted_text'] ?? '')))) {
            $pastedSource = Source::create([
                'business_id' => $business->id,
                'type' => Source::TYPE_USER_PASTED,
                'label' => 'Pasted from '.$source->displayName(),
                'url' => $source->url,
                'status' => Source::STATUS_DONE,
                'raw_text' => trim((string) $validated['pasted_text']),
            ]);

            $extractedCount += $extractor->extractFromSource($business, $pastedSource);
        }

        if ($request->hasFile('screenshot')) {
            $file = $request->file('screenshot');
            $storedPath = $file->store("businesses/{$business->id}/uploads", 'local');
            $ocrSource = Source::create([
                'business_id' => $business->id,
                'type' => Source::TYPE_FILE,
                'label' => 'Screenshot: '.$file->getClientOriginalName(),
                'original_filename' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'path' => $storedPath,
                'file_hash' => hash_file('sha256', $file->getRealPath()) ?: null,
                'status' => Source::STATUS_QUEUED,
                'meta' => ['is_screenshot' => true],
            ]);

            $ocrSource = $fileReader->read($ocrSource);
            if ($ocrSource->status === Source::STATUS_DONE) {
                $extractedCount += $extractor->extractFromSource($business, $ocrSource);
            }
        }

        $source->update([
            'status' => Source::STATUS_DONE,
            'error_message' => null,
            'meta' => array_merge($source->meta ?? [], ['resolved_manually' => true]),
        ]);

        $conflictDetector->detect($business);

        return back()->with('toast', "Processed manual input — extracted {$extractedCount} verified fact(s).");
    }

    public function confirmAndGenerate(ConfirmFactsRequest $request, Business $business): RedirectResponse
    {
        Gate::authorize('update', $business);

        if ($request->filled('language')) {
            $business->language = $request->string('language')->toString();
            $business->save();
        }

        // 1. Resolve conflicting facts (Edge Case B)
        foreach ((array) $request->input('conflicts', []) as $key => $resolution) {
            $mode = $resolution['mode'] ?? null;
            if (! $mode) {
                continue;
            }

            $keyFacts = $business->facts()->where('key', $key)->where('status', '!=', Fact::STATUS_REJECTED)->get();
            if ($keyFacts->isEmpty()) {
                continue;
            }

            if ($mode === FactConflict::MODE_SELECTED && ! empty($resolution['fact_id'])) {
                $chosenId = (int) $resolution['fact_id'];
                $chosen = $keyFacts->firstWhere('id', $chosenId);
                if ($chosen) {
                    $business->facts()->where('key', $key)->where('id', '!=', $chosen->id)->update(['status' => Fact::STATUS_REJECTED]);
                    $chosen->update(['status' => Fact::STATUS_CONFIRMED]);

                    FactConflict::updateOrCreate(
                        ['business_id' => $business->id, 'key' => $key],
                        [
                            'resolved_fact_id' => $chosen->id,
                            'resolution_mode' => FactConflict::MODE_SELECTED,
                            'resolved_at' => now(),
                        ]
                    );
                }
            } elseif ($mode === FactConflict::MODE_USE_BOTH) {
                $business->facts()->where('key', $key)->update(['status' => Fact::STATUS_CONFIRMED]);
                FactConflict::updateOrCreate(
                    ['business_id' => $business->id, 'key' => $key],
                    [
                        'resolved_fact_id' => $keyFacts->first()?->id,
                        'resolution_mode' => FactConflict::MODE_USE_BOTH,
                        'resolved_at' => now(),
                    ]
                );
            } elseif ($mode === FactConflict::MODE_CUSTOM && filled($resolution['custom_value'] ?? null)) {
                $customVal = trim((string) $resolution['custom_value']);
                $business->facts()->where('key', $key)->update(['status' => Fact::STATUS_REJECTED]);

                $customFact = Fact::create([
                    'business_id' => $business->id,
                    'key' => $key,
                    'value' => $customVal,
                    'source_id' => null,
                    'source_excerpt' => $customVal,
                    'confidence' => Fact::CONFIDENCE_HIGH,
                    'status' => Fact::STATUS_USER_PROVIDED,
                ]);

                FactConflict::updateOrCreate(
                    ['business_id' => $business->id, 'key' => $key],
                    [
                        'resolved_fact_id' => $customFact->id,
                        'resolution_mode' => FactConflict::MODE_CUSTOM,
                        'custom_value' => $customVal,
                        'resolved_at' => now(),
                    ]
                );
            }
        }

        // 2. Confirm/Reject/Edit regular facts
        foreach ((array) $request->input('facts', []) as $factId => $factInput) {
            $fact = Fact::query()->where('business_id', $business->id)->find((int) $factId);
            if (! $fact || $fact->status === Fact::STATUS_CONFLICTING) {
                continue;
            }

            $action = $factInput['action'] ?? 'confirm';
            if ($action === 'reject') {
                $fact->update(['status' => Fact::STATUS_REJECTED]);
                continue;
            }

            $updates = [
                'status' => $fact->status === Fact::STATUS_USER_PROVIDED
                    ? Fact::STATUS_USER_PROVIDED
                    : Fact::STATUS_CONFIRMED,
            ];

            if (array_key_exists('value', $factInput) && $factInput['value'] !== null && $factInput['value'] !== '') {
                $rawVal = $factInput['value'];
                if (is_string($rawVal)) {
                    $trimmed = trim($rawVal);
                    if ((str_starts_with($trimmed, '[') || str_starts_with($trimmed, '{')) && json_decode($trimmed, true) !== null) {
                        $updates['value'] = json_decode($trimmed, true);
                    } else {
                        $updates['value'] = $trimmed;
                    }
                }
            }

            $fact->update($updates);
        }

        // 3. Process missing inputs provided by user
        $skipped = (array) $request->input('skip_missing', []);
        foreach ((array) $request->input('missing', []) as $key => $val) {
            if (! empty($skipped[$key]) || ! is_string($val) || trim($val) === '') {
                continue;
            }

            $clean = trim($val);
            $storedValue = $key === 'services'
                ? array_values(array_filter(array_map('trim', explode(',', $clean))))
                : $clean;

            Fact::create([
                'business_id' => $business->id,
                'key' => $key,
                'value' => $storedValue,
                'source_id' => null,
                'source_excerpt' => $clean,
                'confidence' => Fact::CONFIDENCE_HIGH,
                'status' => Fact::STATUS_USER_PROVIDED,
            ]);
        }

        // Block generation if any conflict remains unresolved
        if ($business->hasUnresolvedConflicts()) {
            return back()
                ->withInput()
                ->with('error', 'Please resolve all conflicting facts before generating your website.');
        }

        $business->update(['status' => Business::STATUS_GENERATING]);
        GenerateWebsiteJob::dispatch($business->id);

        return redirect()
            ->route('editor.show', $business)
            ->with('toast', 'Facts confirmed! Your website is ready in the editor.');
    }
}

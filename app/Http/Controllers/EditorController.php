<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateWebsiteJob;
use App\Models\Business;
use App\Models\BusinessMedia;
use App\Models\Fact;
use App\Models\Section;
use App\Services\Generation\SectionRegenerator;
use App\Services\Publishing\Publisher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EditorController extends Controller
{
    public function show(Business $business): View
    {
        Gate::authorize('view', $business);

        $sections = $business->sections()->with('versions')->orderBy('order')->get();
        $facts = $business->facts()
            ->with('source')
            ->whereIn('status', [Fact::STATUS_CONFIRMED, Fact::STATUS_USER_PROVIDED])
            ->orderBy('key')
            ->get();
        $media = $business->media()->orderBy('sort_order')->get();
        $liveVersion = $business->livePublishedVersion;

        return view('editor.show', compact('business', 'sections', 'facts', 'media', 'liveVersion'));
    }

    public function status(Business $business): JsonResponse
    {
        Gate::authorize('view', $business);

        return response()->json([
            'status' => $business->status,
            'sections_count' => $business->sections()->count(),
        ]);
    }

    public function preview(Business $business, Publisher $publisher): View
    {
        Gate::authorize('view', $business);

        $snapshot = $publisher->buildSnapshot($business);

        return view('site.show', [
            'business' => $business,
            'snapshot' => $snapshot,
            'isPreview' => true,
        ]);
    }

    public function updateTheme(Request $request, Business $business): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $business);

        $validated = $request->validate([
            'theme' => ['required', 'in:'.implode(',', array_keys(Business::THEMES))],
            'show_footer_badge' => ['nullable', 'boolean'],
        ]);

        $business->update([
            'theme' => $validated['theme'],
            'show_footer_badge' => $request->has('show_footer_badge')
                ? $request->boolean('show_footer_badge')
                : $business->show_footer_badge,
        ]);

        if ($request->wantsJson()) {
            return response()->json(['saved' => true, 'theme' => $business->theme]);
        }

        return back()->with('toast', 'Theme updated.');
    }

    public function updateSection(Request $request, Business $business, Section $section): JsonResponse
    {
        Gate::authorize('update', $business);
        if ($section->business_id !== $business->id) {
            abort(404);
        }

        $validated = $request->validate([
            'content' => ['nullable', 'array'],
            'visible' => ['nullable', 'boolean'],
        ]);

        $updates = [];
        if (array_key_exists('content', $validated)) {
            $updates['content'] = $validated['content'] ?? [];
            $updates['status'] = Section::STATUS_GENERATED;
            $updates['needs_review'] = false;
            $updates['review_flags'] = [];
        }
        if (array_key_exists('visible', $validated)) {
            $updates['visible'] = (bool) $validated['visible'];
        }

        $section->update($updates);

        return response()->json([
            'saved' => true,
            'updated_at' => now()->format('H:i:s'),
            'section' => $section->fresh(),
        ]);
    }

    public function reorderSections(Request $request, Business $business): JsonResponse
    {
        Gate::authorize('update', $business);

        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer'],
        ]);

        foreach ($validated['order'] as $index => $sectionId) {
            Section::query()
                ->where('business_id', $business->id)
                ->where('id', (int) $sectionId)
                ->update(['order' => $index + 1]);
        }

        return response()->json(['saved' => true]);
    }

    public function regenerateSection(
        Request $request,
        Business $business,
        Section $section,
        SectionRegenerator $regenerator
    ): JsonResponse|RedirectResponse {
        Gate::authorize('update', $business);
        if ($section->business_id !== $business->id) {
            abort(404);
        }

        $validated = $request->validate([
            'instruction' => ['nullable', 'string', 'max:300'],
        ]);

        $updated = $regenerator->regenerate($section, $validated['instruction'] ?? null);

        if ($request->wantsJson()) {
            return response()->json([
                'regenerated' => true,
                'section' => $updated->load('versions'),
            ]);
        }

        return back()->with('toast', "{$section->label()} regenerated from verified facts.");
    }

    public function undoSection(Business $business, Section $section, SectionRegenerator $regenerator): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $business);
        if ($section->business_id !== $business->id) {
            abort(404);
        }

        $undone = $regenerator->undo($section);

        if (request()->wantsJson()) {
            return response()->json([
                'undone' => $undone,
                'section' => $section->fresh('versions'),
            ]);
        }

        return back()->with($undone ? 'toast' : 'error', $undone ? 'Restored previous section version.' : 'No previous version available.');
    }

    public function updateFact(Request $request, Business $business, Fact $fact): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $business);
        if ($fact->business_id !== $business->id) {
            abort(404);
        }

        $validated = $request->validate([
            'value' => ['required', 'string', 'max:5000'],
        ]);

        $raw = trim($validated['value']);
        $decoded = (str_starts_with($raw, '[') || str_starts_with($raw, '{')) ? json_decode($raw, true) : null;

        $fact->update([
            'value' => $decoded !== null ? $decoded : $raw,
            'status' => $fact->status === Fact::STATUS_USER_PROVIDED ? Fact::STATUS_USER_PROVIDED : Fact::STATUS_CONFIRMED,
        ]);

        if ($fact->key === 'name' && is_string($fact->value)) {
            $business->update(['name' => $fact->value]);
        }
        if ($fact->key === 'city' && is_string($fact->value)) {
            $business->update(['city' => $fact->value]);
        }

        // Mark dependent sections as outdated
        $affectedIds = [];
        foreach ($business->sections as $section) {
            $used = array_map('intval', (array) ($section->used_fact_ids ?? []));
            if (in_array($fact->id, $used, true)) {
                $section->update([
                    'is_outdated' => true,
                    'status' => Section::STATUS_OUTDATED,
                ]);
                $affectedIds[] = $section->id;
            }
        }

        if ($request->wantsJson()) {
            return response()->json([
                'saved' => true,
                'affected_section_ids' => $affectedIds,
            ]);
        }

        return back()->with('toast', 'Fact updated. Dependent sections marked as outdated.');
    }

    public function uploadMedia(Request $request, Business $business): RedirectResponse
    {
        Gate::authorize('update', $business);

        $maxKb = (int) config('ai.uploads.max_kb', 10240);
        $request->validate([
            'photos' => ['required', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"],
        ]);

        $order = (int) $business->media()->max('sort_order');
        foreach ($request->file('photos', []) as $photo) {
            $order++;
            $path = $photo->store("businesses/{$business->id}/media", 'public');
            BusinessMedia::create([
                'business_id' => $business->id,
                'path' => $path,
                'alt_text' => pathinfo($photo->getClientOriginalName(), PATHINFO_FILENAME),
                'sort_order' => $order,
                'is_approved' => true,
            ]);
        }

        // Unhide gallery section if it was missing
        $business->sections()->where('type', 'gallery')->update([
            'visible' => true,
            'status' => Section::STATUS_GENERATED,
        ]);

        return back()->with('toast', 'Photo(s) added to gallery.');
    }

    public function updateMedia(Request $request, Business $business, BusinessMedia $media): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $business);
        if ($media->business_id !== $business->id) {
            abort(404);
        }

        $validated = $request->validate([
            'alt_text' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $media->update(array_filter($validated, fn ($v) => $v !== null));

        if ($request->wantsJson()) {
            return response()->json(['saved' => true]);
        }

        return back()->with('toast', 'Image details updated.');
    }

    public function deleteMedia(Business $business, BusinessMedia $media): RedirectResponse
    {
        Gate::authorize('update', $business);
        if ($media->business_id !== $business->id) {
            abort(404);
        }

        Storage::disk('public')->delete($media->path);
        $media->delete();

        if (! $business->media()->exists()) {
            $business->sections()->where('type', 'gallery')->update([
                'visible' => false,
                'status' => Section::STATUS_MISSING,
            ]);
        }

        return back()->with('toast', 'Image removed.');
    }

    public function retryGeneration(Business $business): RedirectResponse
    {
        Gate::authorize('update', $business);

        $business->update(['status' => Business::STATUS_GENERATING]);
        GenerateWebsiteJob::dispatch($business->id);

        return back()->with('toast', 'Retrying AI website generation...');
    }
}

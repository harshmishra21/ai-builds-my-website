<?php

namespace App\Services\Publishing;

use App\Models\Business;
use App\Models\Fact;
use App\Models\PublishedVersion;
use App\Models\Section;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Publisher
{
    public function publish(
        Business $business,
        ?string $customSlug = null,
        ?string $theme = null,
        ?bool $showFooterBadge = null
    ): PublishedVersion {
        if ($customSlug !== null && trim($customSlug) !== '') {
            $normalized = Str::slug(trim($customSlug));
            if ($normalized === '') {
                throw ValidationException::withMessages(['slug' => 'Slug must contain letters or numbers.']);
            }
            $collision = Business::withTrashed()
                ->where('slug', $normalized)
                ->where('id', '!=', $business->id)
                ->exists();
            if ($collision) {
                throw ValidationException::withMessages(['slug' => 'This public URL slug is already taken.']);
            }
            $business->slug = $normalized;
        }

        if ($theme !== null && array_key_exists($theme, Business::THEMES)) {
            $business->theme = $theme;
        }

        if ($showFooterBadge !== null) {
            $business->show_footer_badge = $showFooterBadge;
        }

        $business->save();

        $snapshot = $this->buildSnapshot($business);

        return DB::transaction(function () use ($business, $snapshot) {
            $nextVersion = ((int) $business->publishedVersions()->max('version')) + 1;

            $business->publishedVersions()->update(['is_live' => false]);

            $published = PublishedVersion::create([
                'business_id' => $business->id,
                'version' => $nextVersion,
                'snapshot' => $snapshot,
                'published_at' => now(),
                'is_live' => true,
            ]);

            $business->update(['status' => Business::STATUS_PUBLISHED]);

            return $published;
        });
    }

    public function unpublish(Business $business): void
    {
        $business->publishedVersions()->update(['is_live' => false]);

        $business->update([
            'status' => $business->sections()->exists()
                ? Business::STATUS_READY
                : Business::STATUS_DRAFT,
        ]);
    }

    /**
     * Build an immutable JSON snapshot of the site for publishing or previewing.
     *
     * @return array<string, mixed>
     */
    public function buildSnapshot(Business $business): array
    {
        $sections = $business->sections()
            ->orderBy('order')
            ->get()
            ->map(fn (Section $s) => [
                'id' => $s->id,
                'type' => $s->type,
                'status' => $s->status,
                'content' => $s->content ?? [],
                'order' => $s->order,
                'visible' => $s->visible,
                'used_fact_ids' => $s->used_fact_ids ?? [],
            ])
            ->values()
            ->all();

        $media = $business->media()
            ->where('is_approved', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'url' => $m->publicUrl(),
                'alt_text' => $m->alt_text ?: $business->name,
            ])
            ->values()
            ->all();

        $facts = $business->facts()
            ->whereIn('status', [Fact::STATUS_CONFIRMED, Fact::STATUS_USER_PROVIDED])
            ->get()
            ->mapWithKeys(fn (Fact $f) => [$f->key => $f->value])
            ->all();

        return [
            'business' => [
                'name' => $business->name,
                'city' => $business->city,
                'slug' => $business->slug,
                'language' => $business->language,
                'theme' => $business->theme,
                'show_footer_badge' => (bool) $business->show_footer_badge,
            ],
            'sections' => $sections,
            'media' => $media,
            'facts' => $facts,
        ];
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\Publishing\Publisher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PublishController extends Controller
{
    public function publish(Request $request, Business $business, Publisher $publisher): RedirectResponse
    {
        Gate::authorize('update', $business);

        $validated = $request->validate([
            'slug' => ['nullable', 'string', 'max:160'],
            'theme' => ['nullable', 'in:'.implode(',', array_keys(Business::THEMES))],
            'show_footer_badge' => ['nullable', 'boolean'],
        ]);

        $version = $publisher->publish(
            business: $business,
            customSlug: $validated['slug'] ?? null,
            theme: $validated['theme'] ?? null,
            showFooterBadge: $request->has('show_footer_badge') ? $request->boolean('show_footer_badge') : null
        );

        return back()->with('toast', "Published v{$version->version} live at /s/{$business->fresh()->slug}");
    }

    public function unpublish(Business $business, Publisher $publisher): RedirectResponse
    {
        Gate::authorize('update', $business);

        $publisher->unpublish($business);

        return back()->with('toast', 'Site unpublished. Public URL now returns 404.');
    }
}

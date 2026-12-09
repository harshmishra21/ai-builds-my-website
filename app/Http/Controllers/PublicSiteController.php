<?php

namespace App\Http\Controllers;

use App\Models\Business;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function show(string $slug): View
    {
        $business = Business::query()
            ->where('slug', $slug)
            ->firstOrFail();

        $liveVersion = $business->livePublishedVersion;
        if (! $liveVersion || ! is_array($liveVersion->snapshot)) {
            abort(404);
        }

        return view('site.show', [
            'business' => $business,
            'snapshot' => $liveVersion->snapshot,
            'publishedVersion' => $liveVersion,
            'isPreview' => false,
        ]);
    }
}

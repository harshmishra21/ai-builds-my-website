<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\PublishedVersion;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $examples = PublishedVersion::query()
            ->where('is_live', true)
            ->with('business:id,name,city,slug,theme')
            ->latest('published_at')
            ->limit(4)
            ->get();

        return view('landing', compact('examples'));
    }
}

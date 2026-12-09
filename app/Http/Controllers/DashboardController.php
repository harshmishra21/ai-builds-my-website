<?php

namespace App\Http\Controllers;

use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $businesses = $request->user()
            ->businesses()
            ->with(['livePublishedVersion'])
            ->withCount(['facts', 'sources', 'sections'])
            ->latest('updated_at')
            ->get();

        $stats = [
            'total' => $businesses->count(),
            'published' => $businesses->where('status', Business::STATUS_PUBLISHED)->count(),
            'needs_confirmation' => $businesses->where('status', Business::STATUS_NEEDS_CONFIRMATION)->count(),
            'draft' => $businesses->whereIn('status', [Business::STATUS_DRAFT, Business::STATUS_IDENTIFYING, Business::STATUS_GATHERING])->count(),
        ];

        return view('dashboard.index', compact('businesses', 'stats'));
    }
}

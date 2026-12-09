@extends('layouts.app')

@section('title', 'Dashboard — AI Builds My Website')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-[var(--ovs-accent)]">Workspace</p>
            <h1 class="mt-1 font-display text-3xl font-bold tracking-tight text-[var(--ovs-ink)] sm:text-4xl">Your Business Websites</h1>
            <p class="mt-1 text-sm text-[var(--ovs-ink2)]">Every site is built strictly from verified facts and your uploaded sources.</p>
        </div>
        <a href="{{ Route::has('wizard.create') ? route('wizard.create') : '#' }}" class="btn-accent inline-flex items-center justify-center gap-2 rounded-full px-6 py-3 text-sm">
            <span>+ New Business Website</span>
        </a>
    </div>

    {{-- Summary Strip --}}
    <div class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-4">
        <div class="card-surface p-5">
            <p class="text-xs text-[var(--ovs-ink2)]">Total Projects</p>
            <p class="mt-2 font-display text-3xl font-bold text-[var(--ovs-ink)]">{{ $stats['total'] }}</p>
        </div>
        <div class="card-surface p-5">
            <p class="text-xs text-[var(--ovs-ink2)]">Published Live</p>
            <p class="mt-2 font-display text-3xl font-bold text-emerald-400">{{ $stats['published'] }}</p>
        </div>
        <div class="card-surface p-5">
            <p class="text-xs text-[var(--ovs-ink2)]">Needs Confirmation</p>
            <p class="mt-2 font-display text-3xl font-bold text-amber-400">{{ $stats['needs_confirmation'] }}</p>
        </div>
        <div class="card-surface p-5">
            <p class="text-xs text-[var(--ovs-ink2)]">In Progress / Draft</p>
            <p class="mt-2 font-display text-3xl font-bold text-[var(--ovs-accent)]">{{ $stats['draft'] }}</p>
        </div>
    </div>

    {{-- Projects Grid --}}
    <div class="mt-8">
        @if($businesses->isEmpty())
            <div class="card-surface flex flex-col items-center justify-center p-14 text-center">
                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#c4dc52]/25 text-2xl text-[var(--ovs-accent)]">✦</div>
                <h2 class="mt-4 font-display text-xl font-bold text-[var(--ovs-ink)]">No business sites yet</h2>
                <p class="mt-2 max-w-md text-sm text-[var(--ovs-ink2)]">Start with just your business name and city. Upload a brochure, price list, photos, or drop your links.</p>
                <a href="{{ Route::has('wizard.create') ? route('wizard.create') : '#' }}" class="btn-accent mt-6 rounded-full px-6 py-3 text-sm">
                    Build your first site
                </a>
            </div>
        @else
            <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                @foreach($businesses as $business)
                    @php
                        $nextUrl = match($business->status) {
                            'identifying' => Route::has('wizard.candidates') ? route('wizard.candidates', $business) : '#',
                            'gathering' => Route::has('wizard.progress') ? route('wizard.progress', $business) : '#',
                            'needs_confirmation' => Route::has('wizard.confirm') ? route('wizard.confirm', $business) : '#',
                            'ready', 'published', 'generating' => Route::has('editor.show') ? route('editor.show', $business) : '#',
                            default => Route::has('wizard.progress') ? route('wizard.progress', $business) : '#',
                        };
                        $nextLabel = match($business->status) {
                            'identifying' => 'Pick Business Match',
                            'gathering' => 'View Progress',
                            'needs_confirmation' => 'Confirm Facts',
                            'ready', 'published' => 'Open Editor',
                            'generating' => 'View Generation',
                            default => 'Continue Setup',
                        };
                    @endphp
                    <div class="card-surface flex flex-col justify-between p-6">
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h2 class="font-display text-xl font-bold text-[var(--ovs-ink)]">{{ $business->name }}</h2>
                                    <p class="mt-0.5 text-xs text-[var(--ovs-ink2)]">{{ $business->city ?: 'City not set' }} · /s/{{ $business->slug }}</p>
                                </div>
                                <x-status-badge :status="$business->status" />
                            </div>

                            <div class="mt-5 grid grid-cols-3 gap-2 rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] p-3 text-center text-xs">
                                <div>
                                    <div class="font-semibold text-[var(--ovs-ink)]">{{ $business->sources_count }}</div>
                                    <div class="text-[var(--ovs-ink2)]">Sources</div>
                                </div>
                                <div>
                                    <div class="font-semibold text-[var(--ovs-ink)]">{{ $business->facts_count }}</div>
                                    <div class="text-[var(--ovs-ink2)]">Facts</div>
                                </div>
                                <div>
                                    <div class="font-semibold text-[var(--ovs-ink)]">{{ $business->sections_count }}</div>
                                    <div class="text-[var(--ovs-ink2)]">Sections</div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-6 flex flex-wrap items-center gap-2.5">
                            <a href="{{ $nextUrl }}" class="btn-accent flex-1 rounded-xl px-4 py-2.5 text-center text-xs">
                                {{ $nextLabel }}
                            </a>
                            @if($business->livePublishedVersion && Route::has('public.site'))
                                <a href="{{ route('public.site', $business->slug) }}" target="_blank" rel="noopener"
                                   class="rounded-xl border border-[var(--ovs-line)] px-3.5 py-2.5 text-xs font-medium text-[var(--ovs-ink)] hover:border-[#EDF7BD]/50 hover:text-[var(--ovs-ink)] transition">
                                    Live Site ↗
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection

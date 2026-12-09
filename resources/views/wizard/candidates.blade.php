@extends('layouts.app')

@section('title', 'Step 2: Confirm Your Business — AI Builds My Website')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
    <x-wizard-stepper :currentStep="2" :business="$business" />

    <div class="mb-6">
        <p class="text-xs font-semibold uppercase tracking-widest text-[var(--ovs-accent)]">Step 2 · Disambiguation</p>
        <h1 class="mt-1 font-display text-3xl font-bold text-[var(--ovs-ink)]">We found {{ $candidates->count() }} listing(s) matching "{{ $business->name }}"</h1>
        <p class="mt-2 text-sm text-[var(--ovs-ink2)]">Pick your exact business so we never mix up details from another place with the same name.</p>
    </div>

    <form method="POST" action="{{ route('wizard.candidates.select', $business) }}"
          x-data="{ chosen: '{{ $candidates->first()?->id ?? 'none' }}' }"
          class="space-y-6">
        @csrf

        @if($cityNeeded)
            <div class="rounded-2xl border border-amber-500/40 bg-amber-500/10 p-5">
                <label for="city" class="block text-sm font-semibold text-amber-200">
                    Your city was not specified and results span multiple locations — which city is your business in?
                </label>
                <input id="city" name="city" type="text" value="{{ old('city', $business->city) }}"
                       placeholder="e.g. Pune"
                       class="mt-2 w-full sm:w-72 rounded-xl border border-amber-400/40 bg-[var(--ovs-paper)] px-4 py-2.5 text-sm text-[var(--ovs-ink)] focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            @foreach($candidates as $candidate)
                <label class="cursor-pointer rounded-2xl border p-5 transition"
                       :class="chosen === '{{ $candidate->id }}' ? 'border-[var(--ovs-accent)] bg-[#c4dc52]/20 shadow-lg shadow-[#85C79A]/15' : 'border-[var(--ovs-line)] bg-[var(--ovs-card)] hover:border-white/25'">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <input type="radio" name="candidate_id" value="{{ $candidate->id }}" x-model="chosen"
                                   class="text-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                            <div>
                                <h2 class="font-display text-lg font-bold text-[var(--ovs-ink)]">{{ $candidate->name }}</h2>
                                @if($candidate->category)
                                    <p class="text-xs text-[var(--ovs-accent)]">{{ $candidate->category }}</p>
                                @endif
                            </div>
                        </div>
                        @if($candidate->rating)
                            <span class="rounded-full bg-white/10 px-2.5 py-1 text-xs font-medium text-amber-300">★ {{ $candidate->rating }}</span>
                        @endif
                    </div>

                    @if($candidate->address)
                        <p class="mt-3 text-xs text-[var(--ovs-ink)]">{{ $candidate->address }}</p>
                    @endif

                    <div class="mt-4 flex flex-wrap gap-3 text-xs">
                        @if($candidate->link)
                            <a href="{{ $candidate->link }}" target="_blank" rel="noopener" class="text-[var(--ovs-ink2)] hover:text-[var(--ovs-ink)] underline">
                                Source link ↗
                            </a>
                        @endif
                        @if($candidate->map_link)
                            <a href="{{ $candidate->map_link }}" target="_blank" rel="noopener" class="text-[var(--ovs-accent)] hover:underline">
                                View on Map ↗
                            </a>
                        @endif
                    </div>
                </label>
            @endforeach
        </div>

        {{-- None of these / Enter manually --}}
        <div class="rounded-2xl border p-5 transition"
             :class="chosen === 'none' ? 'border-[var(--ovs-accent)] bg-[#c4dc52]/20' : 'border-[var(--ovs-line)] bg-[var(--ovs-card)]'">
            <label class="flex cursor-pointer items-center gap-3">
                <input type="radio" name="candidate_id" value="none" x-model="chosen"
                       class="text-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                <div>
                    <div class="font-display text-base font-bold text-[var(--ovs-ink)]">None of these — continue with my own files & details</div>
                    <div class="text-xs text-[var(--ovs-ink2)]">All search candidates above will be discarded cleanly.</div>
                </div>
            </label>

            <div x-show="chosen === 'none'" x-transition class="mt-4">
                <label for="manual_details" class="block text-xs font-medium text-[var(--ovs-ink)]">Optional: Enter or paste manual business details</label>
                <textarea id="manual_details" name="manual_details" rows="3"
                          placeholder="Address, phone number, services, opening hours..."
                          class="mt-1.5 w-full rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-4 py-2.5 text-sm text-[var(--ovs-ink)] placeholder-zinc-500 focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]"></textarea>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn-accent rounded-full px-8 py-3.5 text-sm">
                Start Gathering Data →
            </button>
        </div>
    </form>
</div>
@endsection

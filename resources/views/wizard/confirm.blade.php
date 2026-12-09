@extends('layouts.app')

@section('title', 'Step 4: Confirm Facts — AI Builds My Website')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
    <x-wizard-stepper :currentStep="4" :business="$business" />

    <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-[var(--ovs-accent)]">Step 4 · Fact Review</p>
            <h1 class="mt-1 font-display text-3xl font-bold text-[var(--ovs-ink)]">Confirm facts for {{ $business->name }}</h1>
            <p class="mt-1 text-sm text-[var(--ovs-ink2)]">Your website will be generated ONLY from confirmed facts below. Reject anything inaccurate.</p>
        </div>
        <x-status-badge :status="$business->status" />
    </div>

    {{-- Edge Case C: Blocked Social Sources Inline Recovery --}}
    @if($blockedSources->isNotEmpty())
        <div class="mb-8 space-y-4">
            @foreach($blockedSources as $blocked)
                <div class="rounded-2xl border border-amber-500/40 bg-amber-500/10 p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <span class="inline-flex rounded-full bg-amber-500/20 px-2.5 py-0.5 text-xs font-semibold text-amber-200">Source Blocked Scraping</span>
                            <h2 class="mt-2 font-display text-lg font-bold text-[var(--ovs-ink)]">{{ $blocked->displayName() }}</h2>
                            <p class="mt-1 text-sm text-amber-100">{{ $blocked->error_message }}</p>
                            @if($blocked->url)
                                <p class="mt-1 text-xs text-[var(--ovs-ink2)]">URL saved as social link fact: <span class="text-[var(--ovs-ink)]">{{ $blocked->url }}</span></p>
                            @endif
                        </div>
                    </div>

                    <form method="POST" action="{{ route('wizard.confirm.paste', [$business, $blocked]) }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                        @csrf
                        <textarea name="pasted_text" rows="3"
                                  placeholder="Paste your bio, about text, hours, or phone number from {{ $blocked->displayName() }} here..."
                                  class="w-full rounded-xl border border-amber-400/30 bg-[var(--ovs-paper)] px-4 py-2.5 text-sm text-[var(--ovs-ink)] placeholder-zinc-500 focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]"></textarea>

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <label class="text-xs text-[var(--ovs-ink)]">
                                Or upload screenshot for OCR:
                                <input type="file" name="screenshot" accept=".jpg,.jpeg,.png,.webp" class="ml-2 text-xs text-[var(--ovs-ink2)]">
                            </label>
                            <button type="submit" class="btn-accent rounded-full px-5 py-2 text-xs">
                                Extract Facts from Paste / Screenshot
                            </button>
                        </div>
                    </form>
                </div>
            @endforeach
        </div>
    @endif

    @if($failedSources->isNotEmpty())
        <div class="mb-8 rounded-2xl border border-red-500/30 bg-red-500/10 p-5">
            <h2 class="font-display text-sm font-bold text-red-200">Some sources could not be read automatically:</h2>
            <ul class="mt-2 space-y-1 text-xs text-red-200/90">
                @foreach($failedSources as $failed)
                    <li>• <strong>{{ $failed->displayName() }}</strong>: {{ $failed->error_message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('wizard.confirm.submit', $business) }}" class="space-y-8">
        @csrf

        {{-- Edge Case B: Conflicting Facts Resolver --}}
        @if($conflictingFactsByKey->isNotEmpty())
            <div class="rounded-2xl border border-[var(--ovs-accent)] bg-[#c4dc52]/20 p-6 space-y-5">
                <div>
                    <span class="inline-flex rounded-full bg-[#c4dc52] px-3 py-0.5 text-xs font-bold text-black">Action Required</span>
                    <h2 class="mt-2 font-display text-2xl font-bold text-[var(--ovs-ink)]">Sources disagree on {{ $conflictingFactsByKey->count() }} item(s)</h2>
                    <p class="mt-1 text-sm text-[var(--ovs-ink)]">Generation is blocked until you resolve every conflict below.</p>
                </div>

                @foreach($conflictingFactsByKey as $key => $facts)
                    <div class="rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] p-5 space-y-3" x-data="{ mode: 'selected' }">
                        <div class="font-display text-base font-bold uppercase tracking-wide text-[var(--ovs-accent)]">
                            Conflict: {{ str_replace('_', ' ', $key) }}
                        </div>

                        <div class="space-y-2.5">
                            @foreach($facts as $idx => $fact)
                                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-[var(--ovs-line)] bg-white/[0.03] p-3.5 hover:border-[#EDF7BD]/50 transition">
                                    <input type="radio" name="conflicts[{{ $key }}][fact_id]" value="{{ $fact->id }}"
                                           @checked($idx === 0)
                                           @click="mode = 'selected'"
                                           class="mt-1 text-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-semibold text-[var(--ovs-ink)]">{{ $fact->formattedValue() }}</span>
                                            <span class="rounded-full bg-white/10 px-2 py-0.5 text-[11px] text-[var(--ovs-ink)]">{{ $fact->confidence }} confidence</span>
                                        </div>
                                        <p class="mt-1 text-xs text-[var(--ovs-ink2)]">
                                            Source: <span class="text-[var(--ovs-ink)]">{{ $fact->source?->displayName() ?? 'User input' }}</span>
                                            @if($fact->source_excerpt)
                                                · Excerpt: <em class="text-[var(--ovs-ink)]">"{{ $fact->source_excerpt }}"</em>
                                            @endif
                                        </p>
                                    </div>
                                </label>
                            @endforeach

                            @if(in_array($key, ['phone', 'email'], true))
                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-[var(--ovs-line)] bg-white/[0.03] p-3.5 hover:border-[#EDF7BD]/50">
                                    <input type="radio" name="conflicts[{{ $key }}][mode_radio]" value="use_both" @click="mode = 'use_both'" class="text-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                                    <span class="text-sm font-medium text-[var(--ovs-ink)]">Use both values on the website</span>
                                </label>
                            @endif

                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-[var(--ovs-line)] bg-white/[0.03] p-3.5 hover:border-[#EDF7BD]/50">
                                <input type="radio" name="conflicts[{{ $key }}][mode_radio]" value="custom" @click="mode = 'custom'" class="text-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                                <span class="text-sm font-medium text-[var(--ovs-ink)]">Enter a custom value instead</span>
                            </label>

                            <input type="hidden" name="conflicts[{{ $key }}][mode]" :value="mode">
                            <div x-show="mode === 'custom'" x-transition class="pt-1">
                                <input type="text" name="conflicts[{{ $key }}][custom_value]"
                                       placeholder="Enter the exact value to use..."
                                       class="w-full rounded-xl border border-white/20 bg-[var(--ovs-paper)] px-4 py-2.5 text-sm text-[var(--ovs-ink)] focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Verified / Extracted Facts --}}
        <div class="card-surface p-6 space-y-4">
            <h2 class="font-display text-xl font-bold text-[var(--ovs-ink)]">Extracted & Provided Facts ({{ $regularFacts->count() }})</h2>
            <div class="space-y-3">
                @forelse($regularFacts as $fact)
                    @php
                        $valStr = is_array($fact->value)
                            ? json_encode($fact->value, JSON_UNESCAPED_UNICODE)
                            : (string) $fact->value;
                    @endphp
                    <div class="rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="rounded-md bg-white/10 px-2 py-0.5 text-xs font-semibold uppercase text-[var(--ovs-accent)]">{{ $fact->key }}</span>
                                <span class="rounded-full px-2 py-0.5 text-[11px] {{ $fact->confidence === 'high' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-amber-500/20 text-amber-300' }}">
                                    {{ $fact->confidence }} confidence
                                </span>
                                <span class="text-xs text-[var(--ovs-ink2)]">from {{ $fact->source?->displayName() ?? 'Owner input' }}</span>
                            </div>

                            <div class="flex items-center gap-3 text-xs">
                                <label class="flex items-center gap-1.5 text-emerald-300 cursor-pointer">
                                    <input type="radio" name="facts[{{ $fact->id }}][action]" value="confirm" @checked($fact->status !== 'rejected') class="text-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                                    Confirm
                                </label>
                                <label class="flex items-center gap-1.5 text-[var(--ovs-ink2)] cursor-pointer">
                                    <input type="radio" name="facts[{{ $fact->id }}][action]" value="reject" @checked($fact->status === 'rejected') class="text-red-500 focus:ring-red-500">
                                    Reject
                                </label>
                            </div>
                        </div>

                        <div class="mt-3">
                            <input type="text" name="facts[{{ $fact->id }}][value]" value="{{ $valStr }}"
                                   class="w-full rounded-lg border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-3 py-2 text-sm text-[var(--ovs-ink)] focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                        </div>

                        @if($fact->source_excerpt)
                            <p class="mt-2 text-xs text-[var(--ovs-ink2)]">
                                Supporting excerpt: <span class="italic text-[var(--ovs-ink)]">"{{ $fact->source_excerpt }}"</span>
                            </p>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-[var(--ovs-ink2)]">No facts extracted yet. Fill in the missing details below.</p>
                @endforelse
            </div>
        </div>

        {{-- Edge Case D: Needs your input (missing data) --}}
        @if(! empty($missingInputs))
            <div class="card-surface p-6 space-y-4">
                <div>
                    <h2 class="font-display text-xl font-bold text-[var(--ovs-ink)]">Needs your input</h2>
                    <p class="text-xs text-[var(--ovs-ink2)]">We didn't find these details in your sources. Add them now or skip — missing sections stay hidden.</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach($missingInputs as $mKey => $meta)
                        <div class="rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <label for="missing_{{ $mKey }}" class="text-sm font-semibold text-[var(--ovs-ink)]">{{ $meta['label'] }}</label>
                                <label class="flex items-center gap-1.5 text-xs text-[var(--ovs-ink2)] cursor-pointer">
                                    <input type="checkbox" name="skip_missing[{{ $mKey }}]" value="1" class="rounded border-white/20 bg-black text-[var(--ovs-accent)]">
                                    Skip
                                </label>
                            </div>
                            <p class="text-xs text-[var(--ovs-ink2)]">{{ $meta['prompt'] }}</p>
                            <input id="missing_{{ $mKey }}" type="text" name="missing[{{ $mKey }}]"
                                   placeholder="{{ $meta['placeholder'] }}"
                                   class="w-full rounded-lg border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-3 py-2 text-sm text-[var(--ovs-ink)] placeholder-zinc-500 focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="card-surface flex flex-col gap-4 p-6 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <label for="language" class="text-sm font-medium text-[var(--ovs-ink)]">Output Language:</label>
                <select id="language" name="language" class="rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-3.5 py-2 text-sm text-[var(--ovs-ink)] focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                    <option value="en" @selected($business->language === 'en')>English</option>
                    <option value="hi" @selected($business->language === 'hi')>Hindi (हिन्दी)</option>
                </select>
            </div>

            <button type="submit" class="btn-accent rounded-full px-8 py-3.5 text-sm">
                Confirm Facts & Generate Website →
            </button>
        </div>
    </form>
</div>
@endsection

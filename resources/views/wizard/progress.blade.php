@extends('layouts.app')

@section('title', 'Step 3: Gathering Facts — AI Builds My Website')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8"
     x-data="progressPoller('{{ route('wizard.progress.status', $business) }}', @js($business->status), @js($progress), @js($sources))"
     x-init="start()">
    <x-wizard-stepper :currentStep="3" :business="$business" />

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-[var(--ovs-accent)]">Step 3 · Ingestion Pipeline</p>
            <h1 class="mt-1 font-display text-3xl font-bold text-[var(--ovs-ink)]">Reading sources for {{ $business->name }}</h1>
            <p class="mt-1 text-sm text-[var(--ovs-ink2)]">Every source is parsed, sanitized, and checked verbatim before any copy is written.</p>
        </div>
        <x-status-badge :status="$business->status" />
    </div>

    {{-- Live Checklist --}}
    <div class="card-surface p-6 space-y-4">
        @foreach([
            'reading_files' => 'Reading files',
            'fetching_links' => 'Fetching links',
            'searching_web' => 'Searching the web',
            'extracting_facts' => 'Extracting facts',
        ] as $key => $label)
            <div class="flex items-center justify-between gap-4 rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-4 py-3.5">
                <div>
                    <div class="font-display text-sm font-semibold text-[var(--ovs-ink)]">{{ $label }}</div>
                    <div class="text-xs text-[var(--ovs-ink2)]" x-text="progress['{{ $key }}']?.detail || 'Queued'"></div>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold uppercase tracking-wide"
                      :class="badgeClass(progress['{{ $key }}']?.status || 'queued')"
                      x-text="progress['{{ $key }}']?.status || 'queued'"></span>
            </div>
        @endforeach
    </div>

    {{-- Per-source breakdown (including blocked social links & errors) --}}
    <div class="mt-6 card-surface p-6">
        <h2 class="font-display text-lg font-bold text-[var(--ovs-ink)]">Sources Status</h2>
        <div class="mt-4 space-y-3">
            <template x-for="src in sources" :key="src.id">
                <div class="rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] p-4">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-sm font-medium text-[var(--ovs-ink)] truncate" x-text="src.label || src.original_filename || src.url || src.type"></div>
                            <div class="text-xs text-[var(--ovs-ink2)]" x-text="src.type"></div>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                              :class="badgeClass(src.status)"
                              x-text="src.status"></span>
                    </div>
                    <p x-show="src.error_message" class="mt-2 text-xs text-amber-300" x-text="src.error_message"></p>
                </div>
            </template>
            <div x-show="sources.length === 0" class="text-xs text-[var(--ovs-ink2)]">
                No external files or links uploaded yet — you can add details manually on the next screen.
            </div>
        </div>
    </div>

    {{-- Actions --}}
    <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
        <form method="POST" action="{{ route('wizard.retry', $business) }}">
            @csrf
            <button type="submit" x-show="status === 'failed' || status === 'gathering'"
                    class="rounded-full border border-[var(--ovs-line)] px-5 py-2.5 text-xs font-medium text-[var(--ovs-ink)] hover:border-[#EDF7BD] transition">
                Try again / Re-run extraction
            </button>
        </form>

        <a x-show="nextUrl" :href="nextUrl" class="btn-accent rounded-full px-7 py-3 text-sm">
            Review & Confirm Facts →
        </a>
    </div>
</div>

@push('scripts')
<script>
function progressPoller(pollUrl, initialStatus, initialProgress, initialSources) {
    return {
        status: initialStatus,
        progress: initialProgress || {},
        sources: initialSources || [],
        nextUrl: initialStatus === 'needs_confirmation' ? '{{ route('wizard.confirm', $business) }}' : null,
        timer: null,
        start() {
            if (this.status === 'gathering' || this.status === 'identifying') {
                this.poll();
                this.timer = setInterval(() => this.poll(), 2000);
            }
        },
        async poll() {
            try {
                const res = await fetch(pollUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                this.status = data.status;
                this.progress = data.progress_state || this.progress;
                this.sources = data.sources || this.sources;
                this.nextUrl = data.next_url;
                if (data.status !== 'gathering' && data.status !== 'identifying') {
                    clearInterval(this.timer);
                }
            } catch (e) {}
        },
        badgeClass(st) {
            switch (st) {
                case 'done': return 'bg-emerald-500/20 text-emerald-300';
                case 'running': return 'bg-[#c4dc52]/30 text-[var(--ovs-accent)] animate-pulse';
                case 'blocked': return 'bg-amber-500/20 text-amber-300';
                case 'failed': return 'bg-red-500/20 text-red-300';
                default: return 'bg-white/10 text-[var(--ovs-ink2)]';
            }
        }
    };
}
</script>
@endpush
@endsection

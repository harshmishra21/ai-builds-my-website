@props(['status'])

@php
    $styles = match ($status) {
        'published' => 'border-emerald-500/40 bg-emerald-500/15 text-emerald-300',
        'ready' => 'border-sky-500/40 bg-sky-500/15 text-sky-300',
        'needs_confirmation' => 'border-amber-500/40 bg-amber-500/15 text-amber-300',
        'gathering', 'generating', 'identifying' => 'border-[var(--ovs-accent)] bg-[#c4dc52]/25 text-[var(--ovs-accent)]',
        'failed' => 'border-red-500/40 bg-red-500/15 text-red-300',
        default => 'border-[var(--ovs-line)] bg-white/5 text-[var(--ovs-ink)]',
    };

    $label = match ($status) {
        'published' => 'Published',
        'ready' => 'Ready',
        'needs_confirmation' => 'Needs Confirmation',
        'gathering' => 'Gathering Data',
        'identifying' => 'Identifying',
        'generating' => 'Generating',
        'failed' => 'Needs Attention',
        default => 'Draft',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium {$styles}"]) }}>
    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
    {{ $label }}
</span>

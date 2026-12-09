@props(['currentStep' => 1, 'business' => null])

@php
    $steps = [
        1 => ['label' => 'Basics', 'route' => null],
        2 => ['label' => 'Identify', 'route' => $business && Route::has('wizard.candidates') ? route('wizard.candidates', $business) : null],
        3 => ['label' => 'Gather', 'route' => $business && Route::has('wizard.progress') ? route('wizard.progress', $business) : null],
        4 => ['label' => 'Confirm Facts', 'route' => $business && Route::has('wizard.confirm') ? route('wizard.confirm', $business) : null],
        5 => ['label' => 'Generate & Edit', 'route' => $business && Route::has('editor.show') ? route('editor.show', $business) : null],
    ];
    $percent = min(100, max(10, (int) round(($currentStep / count($steps)) * 100)));
@endphp

<div class="mb-8 rounded-2xl border border-[var(--ovs-line)] bg-[var(--ovs-card)] p-4 sm:p-5">
    <div class="mb-3 flex items-center justify-between text-xs text-[var(--ovs-ink2)]">
        <span>Step {{ $currentStep }} of {{ count($steps) }}</span>
        <span class="text-[var(--ovs-accent)] font-medium">{{ $percent }}% complete</span>
    </div>
    <div class="mb-4 h-1.5 w-full overflow-hidden rounded-full bg-white/10">
        <div class="h-full rounded-full bg-[#c4dc52] transition-all duration-500" style="width: {{ $percent }}%"></div>
    </div>
    <ol class="grid grid-cols-2 gap-2 sm:grid-cols-5">
        @foreach($steps as $num => $step)
            @php
                $isActive = $num === $currentStep;
                $isDone = $num < $currentStep;
            @endphp
            <li>
                @if($step['route'] && $isDone)
                    <a href="{{ $step['route'] }}" class="flex items-center gap-2 rounded-xl border border-[var(--ovs-line)] bg-white/5 px-3 py-2 text-xs font-medium text-[var(--ovs-ink)] hover:border-[#EDF7BD]/40 transition">
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-emerald-500/20 text-emerald-300">✓</span>
                        <span class="truncate">{{ $step['label'] }}</span>
                    </a>
                @else
                    <div class="flex items-center gap-2 rounded-xl border px-3 py-2 text-xs font-medium {{ $isActive ? 'border-[var(--ovs-accent)] bg-[#c4dc52]/20 text-[var(--ovs-ink)]' : ($isDone ? 'border-[var(--ovs-line)] bg-white/5 text-[var(--ovs-ink)]' : 'border-white/5 bg-transparent text-[var(--ovs-ink2)]') }}">
                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full {{ $isActive ? 'bg-[#c4dc52] text-black font-bold' : ($isDone ? 'bg-emerald-500/20 text-emerald-300' : 'bg-white/10 text-[var(--ovs-ink2)]') }}">
                            {{ $isDone ? '✓' : $num }}
                        </span>
                        <span class="truncate">{{ $step['label'] }}</span>
                    </div>
                @endif
            </li>
        @endforeach
    </ol>
</div>

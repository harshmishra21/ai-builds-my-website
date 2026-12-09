@extends('layouts.app')

@section('title', 'AI Builds My Website — Honest Websites Grown From Verified Facts')

@section('content')
{{-- 1. Overstory Sky & Canopy Hero --}}
<section class="relative overflow-hidden ovs-sky -mt-[72px] pt-[124px] pb-24 sm:pt-[148px] sm:pb-32 text-[var(--ovs-hero-ink)]">
    {{-- Procedural Botanical Canopy SVG Framing --}}
    <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
        {{-- Left & Top-Left Canopy Leaves --}}
        <svg class="ovs-sway-slow absolute -left-24 -top-20 h-[420px] w-[420px] opacity-85" viewBox="0 0 300 300" fill="none">
            <path d="M-10 40 C60 70, 120 110, 175 155" stroke="#3b3424" stroke-width="6" stroke-linecap="round"/>
            <path d="M50 82 C45 30, 80 5, 115 30 C110 75, 80 95, 50 82Z" fill="#3d6a12"/>
            <path d="M98 110 C125 65, 170 60, 185 100 C150 130, 118 128, 98 110Z" fill="#6f9a2a"/>
            <path d="M15 135 C-15 100, 10 60, 55 85 C50 120, 35 140, 15 135Z" fill="#c4dc52" opacity="0.85"/>
            <circle cx="145" cy="145" r="24" fill="#c4dc52" opacity="0.5"/>
            <circle cx="75" cy="48" r="28" fill="#6f9a2a" opacity="0.65"/>
        </svg>

        {{-- Right & Top-Right Canopy Leaves --}}
        <svg class="ovs-sway-rev absolute -right-24 -top-16 h-[440px] w-[440px] opacity-85" viewBox="0 0 300 300" fill="none">
            <path d="M310 50 C240 80, 175 120, 125 160" stroke="#3b3424" stroke-width="6" stroke-linecap="round"/>
            <path d="M245 85 C255 32, 215 8, 182 36 C192 80, 215 96, 245 85Z" fill="#3d6a12"/>
            <path d="M195 112 C168 65, 125 62, 112 102 C146 132, 175 128, 195 112Z" fill="#6f9a2a"/>
            <path d="M275 140 C305 102, 275 62, 232 88 C236 122, 255 142, 275 140Z" fill="#c4dc52" opacity="0.85"/>
            <circle cx="155" cy="140" r="22" fill="#c4dc52" opacity="0.55"/>
        </svg>
    </div>

    <div class="relative mx-auto max-w-[1240px] px-5 text-center sm:px-10">
        <div data-hero-reveal class="inline-flex items-center gap-2.5 rounded-full border border-white/60 bg-white/45 px-4 py-1.5 text-[13px] font-medium backdrop-blur-md dark:border-white/15 dark:bg-[#080e1e]/40">
            <span class="ovs-pulse-dot h-2 w-2 rounded-full"></span>
            <span>Fact-verified AI studio · Zero invented claims</span>
        </div>

        <h1 data-hero-reveal class="mx-auto mt-7 max-w-4xl text-[clamp(38px,5.2vw,82px)] font-medium leading-[1.06] tracking-[-0.04em]"
            x-data="{
                words: ['Restaurants', 'Clinics', 'Salons', 'Boutiques', 'Studios'],
                idx: 0,
                init() { setInterval(() => { this.idx = (this.idx + 1) % this.words.length; }, 2200); }
            }">
            Honest Websites For<br>
            <span class="ovs-serif font-normal italic text-[var(--ovs-accent)] dark:text-[#c4dc52] inline-block" x-text="words[idx]">Restaurants</span>
            <span>Founders.</span>
        </h1>

        <p data-hero-reveal class="mx-auto mt-5 max-w-xl text-base leading-relaxed opacity-85 sm:text-lg">
            Drop your brochures, price sheets, photos, or Google &amp; social links. We verify every fact with verbatim excerpts, resolve conflicts with you, and publish to <code class="font-semibold">/s/your-slug</code>.
        </p>

        {{-- Studio Quick-Start Pill --}}
        <div data-hero-reveal class="mx-auto mt-9 max-w-2xl">
            <form method="GET" action="{{ auth()->check() ? route('wizard.create') : route('register') }}"
                  class="glass-panel flex flex-col gap-2 rounded-[26px] p-2 shadow-xl sm:flex-row sm:items-center sm:rounded-full">
                <input type="text" name="name" placeholder="Business name (e.g. Studio Aura)"
                       class="flex-1 rounded-full border-0 bg-transparent px-5 py-3 text-sm text-[var(--ovs-ink)] placeholder-[var(--ovs-ink2)] focus:ring-0">
                <input type="text" name="city" placeholder="City (e.g. Pune)"
                       class="sm:w-36 rounded-full border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-4 py-2.5 text-sm text-[var(--ovs-ink)] placeholder-[var(--ovs-ink2)] focus:border-[var(--ovs-accent)] focus:ring-0">
                <button type="submit" data-magnetic class="btn-dark rounded-full px-6 py-3 text-sm whitespace-nowrap">
                    Start building →
                </button>
            </form>
        </div>

        <div data-hero-reveal class="mt-10 flex flex-wrap items-center justify-center gap-6 text-xs font-medium opacity-80">
            <span>✓ PDF · CSV · XLSX · Photos</span>
            <span>✓ Server-side excerpt verification</span>
            <span>✓ 4 publish themes</span>
            <a href="#work" class="underline underline-offset-4 hover:opacity-100">See sample output ↓</a>
        </div>
    </div>
</section>

{{-- 2. 01 · Manifesto + Stats Strip (Mist -> Paper gradient) --}}
<section class="bg-gradient-to-b from-[var(--ovs-mist)] to-[var(--ovs-paper)] py-20 sm:py-28">
    <div class="mx-auto max-w-[1240px] px-5 sm:px-10">
        <div class="mb-6 flex items-center gap-3 text-[13px] font-medium text-[var(--ovs-ink2)]">
            <span class="font-semibold text-[var(--ovs-accent)] dark:text-[#c4dc52]">( 01 )</span>
            <span>Above the noise</span>
        </div>

        <p data-reveal class="max-w-[22em] text-[clamp(28px,4vw,58px)] font-medium leading-[1.14] tracking-[-0.04em]">
            We turn raw business files into
            <span class="inline-flex items-center rounded-full bg-[#c4dc52] px-4 py-0.5 text-[0.55em] font-semibold text-[#10150d] align-middle">0% fake claims</span>
            websites you review fact-by-fact
            <span class="inline-flex items-center rounded-full bg-[#3d6a12] px-3.5 py-1 text-[0.52em] font-semibold text-[#c4dc52] align-middle">source-linked ✓</span>
            and publish in minutes.
        </p>

        <dl data-stagger-group class="mt-16 grid grid-cols-2 gap-8 sm:grid-cols-4">
            @foreach([
                ['3', 'input types: files, links & search'],
                ['0', 'invented facts allowed on your site'],
                ['4', 'responsive public site themes'],
                ['2', 'languages supported: English & Hindi'],
            ] as [$val, $label])
                <div data-stagger-item class="border-t border-[var(--ovs-line)] pt-5">
                    <dd class="text-[clamp(38px,4.5vw,64px)] font-medium leading-none tracking-[-0.05em] tabular-nums">{{ $val }}</dd>
                    <dt class="mt-2 text-sm text-[var(--ovs-ink2)] max-w-[15em]">{{ $label }}</dt>
                </div>
            @endforeach
        </dl>
    </div>
</section>

{{-- 3. 02 · Services / Capabilities Accordion --}}
<section id="services" class="py-20 sm:py-28">
    <div class="mx-auto max-w-[1240px] px-5 sm:px-10" x-data="{ open: 0 }">
        <div class="flex flex-wrap items-end justify-between gap-8 mb-14">
            <div>
                <div class="mb-4 flex items-center gap-3 text-[13px] font-medium text-[var(--ovs-ink2)]">
                    <span class="font-semibold text-[var(--ovs-accent)] dark:text-[#c4dc52]">( 02 )</span>
                    <span>What we build</span>
                </div>
                <h2 class="max-w-[15em] text-[clamp(32px,4.4vw,64px)] font-medium leading-[1.03] tracking-[-0.045em]">
                    One truth pipeline from ingestion to live publish.
                </h2>
            </div>
            <p class="max-w-[26em] text-base leading-relaxed text-[var(--ovs-ink2)]">
                Every stage isolates raw untrusted data, verifies excerpts on the server, and lets you confirm changes before publishing.
            </p>
        </div>

        <div>
            @foreach([
                ['01', 'File, Spreadsheet & Vision OCR', 'PDF · CSV · XLSX · Images', 'Reads text PDFs via smalot/pdfparser, price lists via PhpSpreadsheet, and automatically triggers Gemini Vision OCR for scanned PDFs and uploaded screenshots.', ['PDF Parser', 'PhpSpreadsheet', 'Gemini Vision OCR', 'Duplicate SHA-256 Guard']],
                ['02', 'Verbatim Excerpt Verification', 'Anti-Hallucination', 'Every AI-extracted fact must include a verbatim supporting excerpt. Our backend checks that substring exists in the raw source text and drops anything ungrounded.', ['JSON Schema Mode', 'Substring Check', 'Prompt Injection Delimiters']],
                ['03', 'Conflict & Blocked-Link Guard', 'Edge Cases Handled', 'When two sources disagree on phone numbers or hours, generation pauses until you pick one or use both. Blocked Instagram/LinkedIn links open an inline paste & OCR card.', ['SSRF IP Guard', 'Conflict Resolver', 'Manual Paste & Screenshot']],
                ['04', 'Split-View Editor & Snapshots', 'Versioned Publishing', 'Drag to reorder sections, edit inline with autosave, regenerate with instructions, undo up to 5 versions, and publish immutable snapshots to /s/slug.', ['5-Version Undo', 'Outdated Sync', '4 Themes + JSON-LD']],
            ] as $idx => [$num, $title, $time, $desc, $tags])
                <div class="ovs-svc-row" :data-open="open === {{ $idx }} ? '' : null">
                    <h3>
                        <button type="button" @click="open = open === {{ $idx }} ? -1 : {{ $idx }}"
                                class="grid w-full grid-cols-[44px_1fr_38px] sm:grid-cols-[70px_1fr_auto_40px] items-center gap-5 py-7 px-2 text-left">
                            <span class="text-sm text-[var(--ovs-ink2)] tabular-nums">{{ $num }}</span>
                            <span class="text-[clamp(22px,3.2vw,44px)] font-medium tracking-[-0.04em] leading-tight transition-transform duration-300"
                                  :class="open === {{ $idx }} ? 'translate-x-2' : ''">{{ $title }}</span>
                            <span class="hidden sm:inline text-sm text-[var(--ovs-ink2)]">{{ $time }}</span>
                            <span class="grid h-10 w-10 place-items-center rounded-full border border-[var(--ovs-line)] text-lg transition-transform duration-300"
                                  :class="open === {{ $idx }} ? 'rotate-45 bg-[var(--ovs-ink)] text-[var(--ovs-paper)]' : ''">+</span>
                        </button>
                    </h3>
                    <div x-show="open === {{ $idx }}" x-transition class="grid grid-cols-[44px_1fr] sm:grid-cols-[70px_1fr] gap-5 px-2 pb-8">
                        <div class="col-start-2 space-y-4">
                            <p class="max-w-2xl text-base leading-relaxed text-[var(--ovs-ink2)]">{{ $desc }}</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach($tags as $t)
                                    <span class="rounded-full border border-[var(--ovs-line)] bg-[var(--ovs-card)] px-3.5 py-1 text-xs font-medium">{{ $t }}</span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- 4. 03 · Selected Work / Sample Published Output --}}
<section id="work" class="py-20 sm:py-28">
    <div class="mx-auto max-w-[1240px] px-5 sm:px-10">
        <div class="mb-12 flex flex-wrap items-end justify-between gap-6">
            <div>
                <div class="mb-4 flex items-center gap-3 text-[13px] font-medium text-[var(--ovs-ink2)]">
                    <span class="font-semibold text-[var(--ovs-accent)] dark:text-[#c4dc52]">( 03 )</span>
                    <span>Selected output</span>
                </div>
                <h2 class="text-[clamp(32px,4.2vw,60px)] font-medium leading-[1.03] tracking-[-0.045em]">
                    Published sites rendered from JSON.
                </h2>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-12">
            @foreach($examples as $eIdx => $example)
                @if($example->business)
                    @php
                        $bgTint = $eIdx % 2 === 0
                            ? 'from-[#cfe3d8] to-[#86b49a] dark:from-[#1f3b2c] dark:to-[#122219]'
                            : 'from-[#e9e2cf] to-[#c9a865] dark:from-[#342c1a] dark:to-[#1b170e]';
                    @endphp
                    <article class="card-surface overflow-hidden {{ $eIdx === 0 ? 'lg:col-span-7' : 'lg:col-span-5' }} flex flex-col">
                        <a href="{{ route('public.site', $example->business->slug) }}" class="flex flex-1 flex-col group">
                            <div class="relative flex min-h-[240px] items-center justify-center bg-gradient-to-br {{ $bgTint }} p-7 overflow-hidden">
                                <div class="w-full max-w-md rounded-2xl border border-black/10 bg-[var(--ovs-card)] shadow-2xl transition-transform duration-500 group-hover:-translate-y-2">
                                    <div class="flex items-center gap-1.5 border-b border-[var(--ovs-line)] px-3.5 py-2.5">
                                        <span class="h-2 w-2 rounded-full bg-[var(--ovs-line)]"></span>
                                        <span class="h-2 w-2 rounded-full bg-[var(--ovs-line)]"></span>
                                        <span class="h-2 w-2 rounded-full bg-[var(--ovs-line)]"></span>
                                        <span class="ml-2 text-[11px] text-[var(--ovs-ink2)]">/s/{{ $example->business->slug }}</span>
                                    </div>
                                    <div class="p-5">
                                        <span class="rounded-full bg-[#c4dc52]/40 px-2.5 py-0.5 text-[10px] font-semibold text-[#10150d] dark:text-[#edf1e6]">
                                            {{ \App\Models\Business::THEMES[$example->business->theme] ?? $example->business->theme }}
                                        </span>
                                        <div class="mt-2.5 text-lg font-semibold">{{ $example->business->name }}</div>
                                        <div class="mt-1 text-xs text-[var(--ovs-ink2)]">{{ $example->business->city }} · Sample Fixture</div>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-end justify-between gap-4 p-6">
                                <div>
                                    <div class="text-sm font-semibold">{{ $example->business->name }} <span class="font-normal text-[var(--ovs-ink2)]">· {{ $example->business->city }}</span></div>
                                    <div class="mt-1 text-lg font-medium tracking-tight">Verified facts rendered cleanly via Blade.</div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="text-2xl font-semibold text-[var(--ovs-accent)] dark:text-[#c4dc52]">v{{ $example->version }}</div>
                                    <div class="text-xs text-[var(--ovs-ink2)]">Open live ↗</div>
                                </div>
                            </div>
                        </a>
                    </article>
                @endif
            @endforeach

            {{-- Signature Overstory Lime "Your business, next" Card --}}
            <article class="rounded-3xl bg-[#c4dc52] text-[#10150d] {{ $examples->isNotEmpty() ? 'lg:col-span-5' : 'lg:col-span-12' }} flex flex-col justify-between p-8">
                <div>
                    <svg class="h-14 w-14 text-[#10150d]" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                        <path d="M14 4c-4.5 3.5-7 7.8-7 12.5a7 7 0 0 0 14 0C21 11.8 18.5 7.5 14 4Zm0 4v14m0-8l4-3m-4 6l-4-3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <h3 class="mt-8 text-[clamp(32px,3.4vw,48px)] font-medium leading-[1.02] tracking-[-0.045em]">
                        Your business, next
                    </h3>
                </div>
                <div class="mt-8">
                    <a href="{{ auth()->check() ? route('wizard.create') : route('register') }}"
                       class="inline-flex items-center gap-2 rounded-full bg-[#10150d] px-6 py-3 text-sm font-semibold text-[#f4f6f0] hover:opacity-90 transition">
                        Start a site →
                    </a>
                </div>
            </article>
        </div>
    </div>
</section>

{{-- 5. 04 · Process Section with Botanical Tree SVG --}}
<section id="process" class="bg-gradient-to-b from-[var(--ovs-paper)] to-[color-mix(in_oklab,var(--ovs-soft)_14%,var(--ovs-paper))] py-20 sm:py-28">
    <div class="mx-auto max-w-[1240px] px-5 sm:px-10">
        <div class="mb-4 flex items-center gap-3 text-[13px] font-medium text-[var(--ovs-ink2)]">
            <span class="font-semibold text-[var(--ovs-accent)] dark:text-[#c4dc52]">( 04 )</span>
            <span>How it grows</span>
        </div>
        <h2 class="max-w-[18em] text-[clamp(32px,4.4vw,64px)] font-medium leading-[1.03] tracking-[-0.045em]">
            From seed inputs to a live canopy in four steps.
        </h2>

        <div class="mt-14 grid gap-12 lg:grid-cols-12 items-start">
            <div class="hidden lg:block lg:col-span-5 sticky top-28">
                <svg class="mx-auto h-[440px] w-auto" viewBox="0 0 360 520" fill="none" aria-hidden="true">
                    <circle cx="290" cy="74" r="28" fill="#c4dc52" opacity="0.8"/>
                    <ellipse cx="180" cy="492" rx="125" ry="12" fill="var(--ovs-line)"/>
                    <path d="M180 490 C176 420, 188 360, 180 300 S172 190, 182 115" stroke="var(--ovs-bark)" stroke-width="9" stroke-linecap="round"/>
                    <path d="M181 370 C152 350, 122 338, 96 316" stroke="var(--ovs-bark)" stroke-width="4.5" stroke-linecap="round"/>
                    <path d="M180 340 C210 324, 238 310, 262 290" stroke="var(--ovs-bark)" stroke-width="4.5" stroke-linecap="round"/>
                    <path d="M178 248 C140 230, 104 224, 70 200" stroke="var(--ovs-bark)" stroke-width="3.5" stroke-linecap="round"/>
                    <path d="M182 218 C220 202, 262 194, 292 172" stroke="var(--ovs-bark)" stroke-width="3.5" stroke-linecap="round"/>
                    <circle cx="182" cy="126" r="68" fill="#3d6a12" opacity="0.88"/>
                    <circle cx="136" cy="148" r="46" fill="#6f9a2a" opacity="0.9"/>
                    <circle cx="232" cy="146" r="48" fill="#6f9a2a" opacity="0.9"/>
                    <circle cx="188" cy="96" r="42" fill="#c4dc52" opacity="0.9"/>
                    <circle cx="96" cy="316" r="18" fill="#3d6a12"/>
                    <circle cx="262" cy="290" r="18" fill="#6f9a2a"/>
                    <circle cx="70" cy="200" r="18" fill="#c4dc52"/>
                    <circle cx="292" cy="172" r="18" fill="#3d6a12"/>
                </svg>
            </div>

            <ol class="lg:col-span-7 divide-y divide-[var(--ovs-line)] border-t border-b border-[var(--ovs-line)]">
                @foreach([
                    ['01', 'Seed', 'Step 1', 'Discovery', 'Enter your business name and city, upload PDFs, spreadsheets, or photos, and attach Google or social links.'],
                    ['02', 'Sapling', 'Step 2', 'Disambiguation', 'When multiple businesses share a name, pick your exact listing or continue manually so outsider data never mixes in.'],
                    ['03', 'Branch', 'Steps 3–4', 'Verification', 'Background jobs parse files, fetch links, run excerpt verification, and let you confirm facts & resolve conflicts.'],
                    ['04', 'Canopy', 'Steps 5–7', 'Generate & Publish', 'Edit inline in split view, regenerate sections with instructions, switch among 4 themes, and publish a versioned snapshot.'],
                ] as [$num, $stage, $when, $title, $desc])
                    <li class="py-10 space-y-3">
                        <div class="flex items-baseline gap-3 text-sm">
                            <span class="text-[var(--ovs-ink2)] tabular-nums">{{ $num }}</span>
                            <b class="ovs-serif text-xl font-normal text-[var(--ovs-accent)] dark:text-[#c4dc52]">{{ $stage }}</b>
                            <em class="ml-auto not-italic text-[var(--ovs-ink2)]">{{ $when }}</em>
                        </div>
                        <h3 class="text-[clamp(28px,3.2vw,46px)] font-medium tracking-[-0.04em] leading-none">{{ $title }}</h3>
                        <p class="max-w-xl text-base leading-relaxed text-[var(--ovs-ink2)]">{{ $desc }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
</section>

{{-- 6. Deep Forest "In the shade" Truth Guarantees Band --}}
<section class="relative overflow-hidden bg-[var(--ovs-forest)] py-24 sm:py-32 text-[#edf1e6]">
    <div class="pointer-events-none absolute -left-24 -top-24 h-96 w-96 rounded-full bg-[#c4dc52]/20 blur-[90px]" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-24 right-10 h-80 w-80 rounded-full bg-[#c4dc52]/15 blur-[90px]" aria-hidden="true"></div>

    <div class="relative mx-auto max-w-[1240px] px-5 sm:px-10">
        <div class="mb-8 flex items-center gap-3 text-[13px] text-[#edf1e6]/70">
            <span class="text-[#c4dc52]">( ✦ )</span>
            <span>Built on one non-negotiable rule</span>
        </div>
        <blockquote class="max-w-[20em] text-[clamp(28px,3.9vw,56px)] font-medium leading-[1.12] tracking-[-0.04em]">
            "AI should shape your words and layout — never invent a phone number, a price, a year founded, or a review."
        </blockquote>
    </div>
</section>

{{-- 7. 05 · Modes (Pricing-style comparison) --}}
<section id="pricing" class="py-20 sm:py-28">
    <div class="mx-auto max-w-[1240px] px-5 sm:px-10">
        <div class="mb-12 max-w-2xl">
            <div class="mb-4 flex items-center gap-3 text-[13px] font-medium text-[var(--ovs-ink2)]">
                <span class="font-semibold text-[var(--ovs-accent)] dark:text-[#c4dc52]">( 05 )</span>
                <span>Execution Modes</span>
            </div>
            <h2 class="text-[clamp(32px,4.2vw,58px)] font-medium leading-[1.03] tracking-[-0.045em]">
                Run offline for demos or live with Gemini.
            </h2>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            <div class="card-surface p-8 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between font-semibold">
                        <span>Offline Demo Mode</span>
                        <span class="rounded-full border border-[var(--ovs-line)] px-3 py-0.5 text-xs">MOCK_AI=true</span>
                    </div>
                    <p class="mt-4 text-4xl font-medium tracking-[-0.04em]">No API Key</p>
                    <p class="mt-2 text-sm text-[var(--ovs-ink2)]">Deterministic fixtures for testing, CI suites, and zero-network demos.</p>
                    <ul class="mt-6 space-y-2.5 border-t border-[var(--ovs-line)] pt-5 text-sm">
                        <li>✓ Deterministic candidate matches for duplicate names</li>
                        <li>✓ Verbatim pattern extraction &amp; conflict triggering</li>
                        <li>✓ Full editor, undo history &amp; snapshot publishing</li>
                    </ul>
                </div>
            </div>

            <div class="relative overflow-hidden rounded-[26px] bg-[var(--ovs-forest)] p-[1.5px] text-[#edf1e6]">
                <span class="ovs-plan-ring" aria-hidden="true"></span>
                <div class="relative flex h-full flex-col justify-between rounded-[25px] bg-[var(--ovs-forest)] p-8">
                    <div>
                        <div class="flex items-center justify-between font-semibold">
                            <span>Live Gemini AI</span>
                            <span class="rounded-full bg-[#c4dc52] px-3 py-0.5 text-xs font-semibold text-[#10150d]">Active · gemini-2.5-flash</span>
                        </div>
                        <p class="mt-4 text-4xl font-medium tracking-[-0.04em]">Multimodal</p>
                        <p class="mt-2 text-sm text-[#edf1e6]/70">Live structured JSON extraction, Vision OCR, copywriting &amp; second-pass verification.</p>
                        <ul class="mt-6 space-y-2.5 border-t border-white/15 pt-5 text-sm">
                            <li>✓ Gemini REST structured JSON extraction</li>
                            <li>✓ Vision OCR on scanned PDFs &amp; screenshots</li>
                            <li>✓ Second-pass AI fact verifier + English &amp; Hindi output</li>
                        </ul>
                    </div>
                    <a href="{{ auth()->check() ? route('wizard.create') : route('register') }}"
                       class="btn-accent mt-8 inline-flex items-center justify-center rounded-full py-3.5 text-sm">
                        Start building with Gemini →
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 8. 06 · FAQ Accordion --}}
<section id="faq" class="py-20 sm:py-28">
    <div class="mx-auto grid max-w-[1240px] gap-12 px-5 sm:px-10 lg:grid-cols-12 items-start">
        <div class="lg:col-span-5">
            <div class="mb-4 flex items-center gap-3 text-[13px] font-medium text-[var(--ovs-ink2)]">
                <span class="font-semibold text-[var(--ovs-accent)] dark:text-[#c4dc52]">( 06 )</span>
                <span>Questions</span>
            </div>
            <h2 class="text-[clamp(32px,4vw,54px)] font-medium leading-[1.03] tracking-[-0.045em]">
                Things owners ask first.
            </h2>
            <div class="card-surface mt-8 p-6">
                <p class="text-sm text-[var(--ovs-ink2)]">Ready to try it on your own business files or follow the 5-minute demo script?</p>
                <a href="{{ auth()->check() ? route('wizard.create') : route('register') }}"
                   class="mt-4 inline-flex items-center rounded-full border border-[var(--ovs-line)] px-5 py-2.5 text-xs font-semibold hover:border-[var(--ovs-ink)] transition">
                    Open Workspace →
                </a>
            </div>
        </div>

        <div class="lg:col-span-7 divide-y divide-[var(--ovs-line)] border-t border-b border-[var(--ovs-line)]" x-data="{ open: 0 }">
            @foreach([
                ['How does the app stop AI hallucinations?', 'Every extracted fact must include a verbatim excerpt verified server-side against the source text, you confirm every fact before generation, and a second verifier pass flags any unverified numbers or hype claims.'],
                ['What happens if Instagram or Facebook blocks scraping?', 'We detect login walls and 403/429 responses cleanly, preserve your URL as a social fact, and let you paste your bio or upload a screenshot for Gemini Vision OCR.'],
                ['What if I only have my business name and a price list?', 'Missing sections like testimonials or gallery automatically stay hidden rather than being filled with fake reviews or stock images.'],
                ['Can I edit after publishing without changing the live site?', 'Yes. Publishing writes an immutable snapshot in published_versions so drafts stay private in the editor until you click Republish.'],
            ] as $idx => [$q, $a])
                <div>
                    <button type="button" @click="open = open === {{ $idx }} ? -1 : {{ $idx }}"
                            class="flex w-full items-center justify-between gap-4 py-6 text-left text-[clamp(18px,1.6vw,22px)] font-medium tracking-[-0.025em]">
                        <span>{{ $q }}</span>
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full border border-[var(--ovs-line)] text-base transition-transform"
                              :class="open === {{ $idx }} ? 'rotate-45 bg-[var(--ovs-ink)] text-[var(--ovs-paper)]' : ''">+</span>
                    </button>
                    <div x-show="open === {{ $idx }}" x-transition class="pb-6 pr-10 text-base leading-relaxed text-[var(--ovs-ink2)]">
                        {{ $a }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- 9. Footer in Deep Forest (#0e1a10) + Giant Wordmark --}}
<footer class="overflow-hidden bg-[var(--ovs-forest)] pt-20 text-[#edf1e6]"
        x-data="{ time: new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }"
        x-init="setInterval(() => { time = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }); }, 30000)">
    <div class="mx-auto max-w-[1240px] px-5 sm:px-10">
        <div class="grid gap-12 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <h2 class="max-w-[14em] text-[clamp(24px,2.2vw,34px)] font-medium leading-[1.15] tracking-[-0.035em]">
                    Verified websites, grown directly from your real business data.
                </h2>
                <div class="mt-6">
                    <a href="{{ auth()->check() ? route('wizard.create') : route('register') }}"
                       class="btn-accent inline-flex items-center gap-2 rounded-full px-6 py-3 text-sm">
                        Build my website →
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-6 sm:grid-cols-3 lg:col-span-7">
                <div>
                    <p class="mb-4 text-xs text-[#edf1e6]/50">Studio</p>
                    <ul class="space-y-2 text-sm">
                        <li><a href="#work" class="hover:underline">Work</a></li>
                        <li><a href="#services" class="hover:underline">Services</a></li>
                        <li><a href="#process" class="hover:underline">Process</a></li>
                        <li><a href="#pricing" class="hover:underline">Modes</a></li>
                    </ul>
                </div>
                <div>
                    <p class="mb-4 text-xs text-[#edf1e6]/50">Workspace</p>
                    <ul class="space-y-2 text-sm">
                        <li><a href="{{ route('login') }}" class="hover:underline">Sign in</a></li>
                        <li><a href="{{ route('register') }}" class="hover:underline">Register</a></li>
                        @auth
                            <li><a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a></li>
                        @endauth
                    </ul>
                </div>
                <div>
                    <p class="mb-4 text-xs text-[#edf1e6]/50">Local Time</p>
                    <div class="flex items-center gap-2 text-sm tabular-nums">
                        <span class="ovs-pulse-dot h-2 w-2 rounded-full"></span>
                        <span x-text="time"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Giant Page-Wide Wordmark --}}
    <div class="mt-20 flex justify-center overflow-hidden px-3 pb-2 text-[clamp(64px,16vw,240px)] font-semibold leading-[0.82] tracking-[-0.07em] select-none" aria-hidden="true">
        @foreach(str_split('AIBUILD') as $ch)
            <span class="ovs-wordmark-letter inline-block">{{ $ch }}</span>
        @endforeach
    </div>

    <div class="mx-auto flex max-w-[1240px] flex-wrap items-center justify-between gap-4 border-t border-white/10 px-5 py-6 text-xs text-[#edf1e6]/60 sm:px-10">
        <span>© {{ date('Y') }} AI Builds My Website</span>
        <span>Built around source provenance &amp; zero invented facts.</span>
        <a href="#top" class="text-[#edf1e6] hover:underline">Back to top ↑</a>
    </div>
</footer>
@endsection

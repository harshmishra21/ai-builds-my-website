@php
    $biz = $snapshot['business'] ?? [];
    $sections = collect($snapshot['sections'] ?? [])->sortBy('order')->values();
    $media = $snapshot['media'] ?? [];
    $facts = $snapshot['facts'] ?? [];
    $theme = $biz['theme'] ?? 'modern-light';
    $bizName = $biz['name'] ?? $business->name;
    $bizCity = $biz['city'] ?? $business->city;
    $lang = $biz['language'] ?? 'en';

    $initials = strtoupper(mb_substr(preg_replace('/[^A-Za-z0-9]/', '', $bizName) ?: 'B', 0, 2));

    $themeTokens = match ($theme) {
        'dark-bold' => [
            'body' => 'bg-[#09090B] text-zinc-100',
            'headingFont' => 'font-display',
            'nav' => 'bg-[#09090B]/85 border-zinc-800 text-zinc-100',
            'hero' => 'bg-gradient-to-b from-zinc-900/90 via-[#09090B] to-[#09090B] text-white',
            'heroGlow' => 'bg-amber-500/15',
            'sectionAlt' => 'bg-zinc-900/50 border-y border-zinc-800/80',
            'card' => 'bg-zinc-900/90 border-zinc-800 text-zinc-100 shadow-xl shadow-black/30',
            'muted' => 'text-zinc-400',
            'accentBg' => 'bg-amber-400 text-zinc-950 hover:bg-amber-300',
            'accentText' => 'text-amber-400',
            'pill' => 'border-amber-400/30 bg-amber-400/10 text-amber-300',
            'placeholder' => 'from-amber-500/20 via-zinc-900 to-zinc-950 border-zinc-700',
        ],
        'warm-classic' => [
            'body' => 'bg-[#FBF8F3] text-[#1F1812]',
            'headingFont' => 'font-serif',
            'nav' => 'bg-[#FBF8F3]/90 border-[#E7DEC8] text-[#1F1812]',
            'hero' => 'bg-gradient-to-br from-[#FFF6EB] via-[#FBF8F3] to-[#F4EAD9] text-[#1F1812]',
            'heroGlow' => 'bg-[#D97706]/15',
            'sectionAlt' => 'bg-[#F4EDE1] border-y border-[#E5DAC5]',
            'card' => 'bg-white/95 border-[#E5DAC5] text-[#1F1812] shadow-sm shadow-stone-900/5',
            'muted' => 'text-[#6B5B4D]',
            'accentBg' => 'bg-[#9A3412] text-[#FFFBF5] hover:bg-[#7C2D12]',
            'accentText' => 'text-[#9A3412]',
            'pill' => 'border-[#9A3412]/25 bg-[#9A3412]/10 text-[#9A3412]',
            'placeholder' => 'from-[#FDE6C4] via-[#F9EFE0] to-[#F3E1C7] border-[#DEC9A8]',
        ],
        'minimal' => [
            'body' => 'bg-white text-neutral-950',
            'headingFont' => 'font-display',
            'nav' => 'bg-white/95 border-neutral-200 text-neutral-950',
            'hero' => 'bg-neutral-50 text-neutral-950',
            'heroGlow' => 'bg-neutral-400/10',
            'sectionAlt' => 'bg-neutral-50 border-y border-neutral-200',
            'card' => 'bg-white border-neutral-200 text-neutral-950',
            'muted' => 'text-neutral-500',
            'accentBg' => 'bg-neutral-950 text-white hover:bg-neutral-800',
            'accentText' => 'text-neutral-950',
            'pill' => 'border-neutral-300 bg-neutral-100 text-neutral-800',
            'placeholder' => 'from-neutral-100 via-white to-neutral-200 border-neutral-300',
        ],
        default => [ // modern-light
            'body' => 'bg-slate-50 text-slate-900',
            'headingFont' => 'font-display',
            'nav' => 'bg-white/90 border-slate-200 text-slate-900',
            'hero' => 'bg-gradient-to-br from-indigo-50/90 via-white to-sky-50 text-slate-900',
            'heroGlow' => 'bg-indigo-500/15',
            'sectionAlt' => 'bg-white border-y border-slate-200/80',
            'card' => 'bg-white border-slate-200 text-slate-900 shadow-sm shadow-slate-900/5',
            'muted' => 'text-slate-600',
            'accentBg' => 'bg-indigo-600 text-white hover:bg-indigo-700',
            'accentText' => 'text-indigo-600',
            'pill' => 'border-indigo-200 bg-indigo-50 text-indigo-700',
            'placeholder' => 'from-indigo-100 via-white to-sky-100 border-indigo-200',
        ],
    };

    $metaDesc = $facts['description'] ?? ($bizCity ? "{$bizName} in {$bizCity}" : $bizName);
    $primaryPhone = is_array($facts['phone'] ?? null) ? ($facts['phone'][0] ?? null) : ($facts['phone'] ?? null);
    $primaryAddress = is_string($facts['address'] ?? null) ? $facts['address'] : null;
    $primaryHours = is_string($facts['hours'] ?? null) ? $facts['hours'] : null;

    $jsonLd = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'LocalBusiness',
        'name' => $bizName,
        'description' => is_string($metaDesc) ? $metaDesc : null,
        'telephone' => $primaryPhone,
        'email' => is_array($facts['email'] ?? null) ? ($facts['email'][0] ?? null) : ($facts['email'] ?? null),
        'address' => ! empty($primaryAddress) ? [
            '@type' => 'PostalAddress',
            'streetAddress' => $primaryAddress,
            'addressLocality' => $bizCity,
        ] : null,
    ]);
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $bizName }}{{ $bizCity ? " — {$bizCity}" : '' }}</title>
    <meta name="description" content="{{ is_string($metaDesc) ? $metaDesc : $bizName }}">
    <meta property="og:title" content="{{ $bizName }}">
    <meta property="og:description" content="{{ is_string($metaDesc) ? $metaDesc : $bizName }}">
    <meta property="og:type" content="website">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,500&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css'])
    <style>
        .font-serif { font-family: 'Playfair Display', Georgia, serif; }
    </style>
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
</head>
<body class="min-h-screen {{ $themeTokens['body'] }} antialiased">
    @if(!empty($isPreview))
        <div class="bg-amber-400 px-4 py-1.5 text-center text-xs font-semibold text-black">
            Editor Preview ({{ \App\Models\Business::THEMES[$theme] ?? $theme }}) — Changes are visible here before publishing.
        </div>
    @endif

    {{-- Sticky Editorial Header --}}
    <header class="sticky top-0 z-30 border-b backdrop-blur-xl {{ $themeTokens['nav'] }}">
        <nav class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3.5 sm:px-6">
            <a href="#top" class="flex items-center gap-3 group">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl text-xs font-bold tracking-wider shadow-sm transition-transform group-hover:scale-105 {{ $themeTokens['accentBg'] }}">
                    {{ $initials }}
                </span>
                <span class="{{ $themeTokens['headingFont'] }} text-lg font-bold tracking-tight">{{ $bizName }}</span>
            </a>

            <div class="hidden items-center gap-7 text-sm font-medium md:flex">
                @foreach($sections->where('visible', true)->where('status', '!=', 'missing') as $navSec)
                    @if(!in_array($navSec['type'], ['hero', 'footer'], true))
                        <a href="#sec-{{ $navSec['type'] }}" class="opacity-75 hover:opacity-100 transition-opacity">
                            {{ \App\Models\Section::TYPE_LABELS[$navSec['type']] ?? ucfirst($navSec['type']) }}
                        </a>
                    @endif
                @endforeach
            </div>

            @if($primaryPhone)
                <a href="tel:{{ preg_replace('/\s+/', '', (string) $primaryPhone) }}"
                   class="hidden sm:inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-xs font-semibold shadow-sm transition {{ $themeTokens['accentBg'] }}">
                    Call {{ $primaryPhone }}
                </a>
            @endif
        </nav>
    </header>

    <main id="top">
        @foreach($sections as $section)
            @if(!($section['visible'] ?? false) || ($section['status'] ?? '') === 'missing')
                @continue
            @endif
            @php
                $type = $section['type'];
                $content = $section['content'] ?? [];
            @endphp

            @if($type === 'hero')
                <section id="sec-hero" class="relative overflow-hidden {{ $themeTokens['hero'] }} py-20 sm:py-28">
                    <div class="pointer-events-none absolute -top-24 right-1/4 h-96 w-96 rounded-full blur-[120px] {{ $themeTokens['heroGlow'] }}" aria-hidden="true"></div>

                    <div class="relative mx-auto grid max-w-6xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-12">
                        <div class="lg:col-span-7">
                            @if($bizCity)
                                <span class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1 text-xs font-semibold uppercase tracking-widest {{ $themeTokens['pill'] }}">
                                    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                    {{ $bizCity }}
                                </span>
                            @endif

                            <h1 class="mt-5 {{ $themeTokens['headingFont'] }} text-4xl font-bold tracking-tight leading-[1.06] sm:text-6xl">
                                {{ $content['headline'] ?? $bizName }}
                            </h1>

                            @if(!empty($content['subheadline']))
                                <p class="mt-6 max-w-xl text-lg leading-relaxed {{ $themeTokens['muted'] }}">
                                    {{ $content['subheadline'] }}
                                </p>
                            @endif

                            <div class="mt-9 flex flex-wrap items-center gap-3.5">
                                @if(!empty($content['cta_text']))
                                    <a href="{{ $content['cta_link'] ?? '#sec-contact' }}"
                                       class="inline-flex items-center gap-2 rounded-full px-7 py-3.5 text-sm font-semibold shadow-md transition hover:-translate-y-0.5 {{ $themeTokens['accentBg'] }}">
                                        <span>{{ $content['cta_text'] }}</span>
                                        <span>→</span>
                                    </a>
                                @endif
                                @if($primaryAddress)
                                    <a href="https://maps.google.com/?q={{ urlencode($primaryAddress) }}" target="_blank" rel="noopener"
                                       class="inline-flex items-center gap-1.5 rounded-full border px-6 py-3.5 text-sm font-semibold transition hover:-translate-y-0.5 {{ $themeTokens['card'] }}">
                                        <span>Directions</span>
                                        <span>↗</span>
                                    </a>
                                @endif
                            </div>
                        </div>

                        <div class="lg:col-span-5">
                            @if(count($media) > 0)
                                <div class="overflow-hidden rounded-3xl border shadow-2xl {{ $themeTokens['card'] }}">
                                    <img src="{{ $media[0]['url'] }}" alt="{{ $media[0]['alt_text'] }}"
                                         class="aspect-[4/3] w-full object-cover">
                                </div>
                            @else
                                {{-- Editorial Business Summary Card rendered strictly from verified facts --}}
                                <div class="relative overflow-hidden rounded-3xl border bg-gradient-to-br p-7 sm:p-8 shadow-xl {{ $themeTokens['placeholder'] }}">
                                    <div class="flex items-center justify-between">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl text-sm font-bold shadow-sm {{ $themeTokens['accentBg'] }}">
                                            {{ $initials }}
                                        </span>
                                        @if($bizCity)
                                            <span class="rounded-full border px-3 py-1 text-xs font-medium {{ $themeTokens['pill'] }}">
                                                {{ $bizCity }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="mt-6">
                                        <div class="{{ $themeTokens['headingFont'] }} text-2xl font-bold leading-snug">{{ $bizName }}</div>
                                    </div>

                                    <div class="mt-6 space-y-3 border-t border-current/10 pt-5 text-sm">
                                        @if($primaryHours)
                                            <div class="flex items-start justify-between gap-3">
                                                <span class="text-xs font-semibold uppercase tracking-wider {{ $themeTokens['muted'] }}">Hours</span>
                                                <span class="text-right font-medium">{{ $primaryHours }}</span>
                                            </div>
                                        @endif
                                        @if($primaryAddress)
                                            <div class="flex items-start justify-between gap-3">
                                                <span class="text-xs font-semibold uppercase tracking-wider {{ $themeTokens['muted'] }}">Address</span>
                                                <span class="text-right font-medium">{{ $primaryAddress }}</span>
                                            </div>
                                        @endif
                                        @if($primaryPhone)
                                            <div class="flex items-start justify-between gap-3">
                                                <span class="text-xs font-semibold uppercase tracking-wider {{ $themeTokens['muted'] }}">Phone</span>
                                                <span class="text-right font-semibold {{ $themeTokens['accentText'] }}">{{ $primaryPhone }}</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </section>

            @elseif($type === 'about')
                <section id="sec-about" class="py-20 sm:py-24">
                    <div class="mx-auto grid max-w-6xl gap-8 px-4 sm:px-6 md:grid-cols-12 md:items-start">
                        <div class="md:col-span-4">
                            <p class="text-xs font-semibold uppercase tracking-widest {{ $themeTokens['accentText'] }}">Overview</p>
                            <h2 class="mt-2 {{ $themeTokens['headingFont'] }} text-3xl font-bold sm:text-4xl">{{ $content['title'] ?? 'About Us' }}</h2>
                        </div>
                        <div class="md:col-span-8">
                            <p class="text-lg leading-relaxed {{ $themeTokens['muted'] }}">{{ $content['body'] ?? '' }}</p>
                        </div>
                    </div>
                </section>

            @elseif($type === 'services')
                @php $items = is_array($content['items'] ?? null) ? $content['items'] : []; @endphp
                @if(count($items) > 0)
                    <section id="sec-services" class="{{ $themeTokens['sectionAlt'] }} py-20 sm:py-24">
                        <div class="mx-auto max-w-6xl px-4 sm:px-6">
                            <div class="max-w-2xl">
                                <p class="text-xs font-semibold uppercase tracking-widest {{ $themeTokens['accentText'] }}">Offerings</p>
                                <h2 class="mt-2 {{ $themeTokens['headingFont'] }} text-3xl font-bold sm:text-4xl">{{ $content['title'] ?? 'Our Services' }}</h2>
                            </div>
                            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach($items as $sIdx => $item)
                                    <div class="rounded-2xl border p-7 transition hover:-translate-y-1 {{ $themeTokens['card'] }}">
                                        <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold {{ $themeTokens['pill'] }}">
                                            {{ str_pad((string) ($sIdx + 1), 2, '0', STR_PAD_LEFT) }}
                                        </span>
                                        <h3 class="mt-4 {{ $themeTokens['headingFont'] }} text-xl font-bold">{{ is_array($item) ? ($item['name'] ?? '') : $item }}</h3>
                                        @if(is_array($item) && !empty($item['description']))
                                            <p class="mt-2.5 text-sm leading-relaxed {{ $themeTokens['muted'] }}">{{ $item['description'] }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </section>
                @endif

            @elseif($type === 'pricing')
                @php $priceItems = is_array($content['items'] ?? null) ? $content['items'] : []; @endphp
                @if(count($priceItems) > 0)
                    <section id="sec-pricing" class="py-20 sm:py-24">
                        <div class="mx-auto max-w-4xl px-4 sm:px-6">
                            <div class="text-center">
                                <p class="text-xs font-semibold uppercase tracking-widest {{ $themeTokens['accentText'] }}">Menu &amp; Rates</p>
                                <h2 class="mt-2 {{ $themeTokens['headingFont'] }} text-3xl font-bold sm:text-4xl">{{ $content['title'] ?? 'Pricing' }}</h2>
                            </div>
                            <div class="mt-10 overflow-hidden rounded-3xl border {{ $themeTokens['card'] }}">
                                <div class="divide-y divide-current/10">
                                    @foreach($priceItems as $p)
                                        <div class="flex items-center justify-between gap-4 px-6 py-5 sm:px-8">
                                            <span class="text-base font-semibold">{{ is_array($p) ? ($p['item'] ?? '') : $p }}</span>
                                            <span class="rounded-full border px-4 py-1.5 text-sm font-bold {{ $themeTokens['pill'] }}">
                                                {{ is_array($p) ? ($p['price'] ?? '') : '' }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </section>
                @endif

            @elseif($type === 'gallery' && count($media) > 0)
                <section id="sec-gallery" class="{{ $themeTokens['sectionAlt'] }} py-20 sm:py-24">
                    <div class="mx-auto max-w-6xl px-4 sm:px-6">
                        <p class="text-xs font-semibold uppercase tracking-widest {{ $themeTokens['accentText'] }}">Photos</p>
                        <h2 class="mt-2 {{ $themeTokens['headingFont'] }} text-3xl font-bold sm:text-4xl">{{ $content['title'] ?? 'Gallery' }}</h2>
                        <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach($media as $img)
                                <div class="overflow-hidden rounded-2xl border {{ $themeTokens['card'] }}">
                                    <img src="{{ $img['url'] }}" alt="{{ $img['alt_text'] }}" class="aspect-[4/3] w-full object-cover transition duration-300 hover:scale-105">
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

            @elseif($type === 'testimonials')
                @php $reviews = is_array($content['items'] ?? null) ? $content['items'] : []; @endphp
                @if(count($reviews) > 0)
                    <section id="sec-testimonials" class="py-20 sm:py-24">
                        <div class="mx-auto max-w-6xl px-4 sm:px-6">
                            <p class="text-xs font-semibold uppercase tracking-widest {{ $themeTokens['accentText'] }}">Reviews</p>
                            <h2 class="mt-2 {{ $themeTokens['headingFont'] }} text-3xl font-bold sm:text-4xl">{{ $content['title'] ?? 'Testimonials' }}</h2>
                            <div class="mt-10 grid gap-6 sm:grid-cols-2">
                                @foreach($reviews as $rev)
                                    <blockquote class="rounded-2xl border p-7 {{ $themeTokens['card'] }}">
                                        <p class="text-base leading-relaxed">"{{ is_array($rev) ? ($rev['quote'] ?? $rev['text'] ?? '') : $rev }}"</p>
                                        @if(is_array($rev) && !empty($rev['author']))
                                            <footer class="mt-4 text-xs font-semibold uppercase tracking-wider {{ $themeTokens['muted'] }}">— {{ $rev['author'] }}</footer>
                                        @endif
                                    </blockquote>
                                @endforeach
                            </div>
                        </div>
                    </section>
                @endif

            @elseif($type === 'hours_location')
                @if(!empty($content['hours']) || !empty($content['address']))
                    <section id="sec-hours_location" class="{{ $themeTokens['sectionAlt'] }} py-20 sm:py-24">
                        <div class="mx-auto max-w-6xl px-4 sm:px-6">
                            <p class="text-xs font-semibold uppercase tracking-widest {{ $themeTokens['accentText'] }}">Visit Us</p>
                            <h2 class="mt-2 {{ $themeTokens['headingFont'] }} text-3xl font-bold sm:text-4xl">{{ $content['title'] ?? 'Hours & Location' }}</h2>
                            <div class="mt-10 grid gap-6 sm:grid-cols-2">
                                @if(!empty($content['hours']))
                                    <div class="rounded-2xl border p-7 {{ $themeTokens['card'] }}">
                                        <div class="text-xs font-semibold uppercase tracking-wider {{ $themeTokens['muted'] }}">Opening Hours</div>
                                        <p class="mt-3 text-xl font-semibold">{{ $content['hours'] }}</p>
                                    </div>
                                @endif
                                @if(!empty($content['address']))
                                    <div class="rounded-2xl border p-7 {{ $themeTokens['card'] }}">
                                        <div class="text-xs font-semibold uppercase tracking-wider {{ $themeTokens['muted'] }}">Address</div>
                                        <p class="mt-3 text-xl font-semibold">{{ $content['address'] }}</p>
                                        @if(!empty($content['map_link']))
                                            <a href="{{ $content['map_link'] }}" target="_blank" rel="noopener"
                                               class="mt-5 inline-flex items-center gap-2 rounded-full px-5 py-2.5 text-xs font-semibold transition {{ $themeTokens['accentBg'] }}">
                                                Open in Google Maps ↗
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    </section>
                @endif

            @elseif($type === 'contact')
                <section id="sec-contact" class="py-20 sm:py-24">
                    <div class="mx-auto max-w-4xl px-4 sm:px-6">
                        <div class="text-center">
                            <p class="text-xs font-semibold uppercase tracking-widest {{ $themeTokens['accentText'] }}">Reach Out</p>
                            <h2 class="mt-2 {{ $themeTokens['headingFont'] }} text-3xl font-bold sm:text-4xl">{{ $content['title'] ?? 'Contact Us' }}</h2>
                        </div>

                        <div class="mt-10 grid gap-5 sm:grid-cols-2">
                            @if(!empty($content['phone']))
                                <a href="tel:{{ preg_replace('/\s+/', '', (string) $content['phone']) }}"
                                   class="rounded-2xl border p-6 transition hover:-translate-y-0.5 {{ $themeTokens['card'] }}">
                                    <div class="text-xs font-semibold uppercase tracking-wider {{ $themeTokens['muted'] }}">Phone</div>
                                    <div class="mt-2 text-lg font-bold {{ $themeTokens['accentText'] }}">{{ $content['phone'] }}</div>
                                </a>
                            @endif
                            @if(!empty($content['email']))
                                <a href="mailto:{{ $content['email'] }}"
                                   class="rounded-2xl border p-6 transition hover:-translate-y-0.5 {{ $themeTokens['card'] }}">
                                    <div class="text-xs font-semibold uppercase tracking-wider {{ $themeTokens['muted'] }}">Email</div>
                                    <div class="mt-2 text-lg font-bold {{ $themeTokens['accentText'] }}">{{ $content['email'] }}</div>
                                </a>
                            @endif
                            @if(!empty($content['whatsapp']))
                                <div class="rounded-2xl border p-6 {{ $themeTokens['card'] }}">
                                    <div class="text-xs font-semibold uppercase tracking-wider {{ $themeTokens['muted'] }}">WhatsApp</div>
                                    <div class="mt-2 text-lg font-bold">{{ $content['whatsapp'] }}</div>
                                </div>
                            @endif
                        </div>

                        @if(!empty($content['socials']) && is_array($content['socials']))
                            <div class="mt-8 flex flex-wrap justify-center gap-3">
                                @foreach($content['socials'] as $net => $sUrl)
                                    @if(is_string($sUrl) && $sUrl !== '')
                                        <a href="{{ $sUrl }}" target="_blank" rel="noopener"
                                           class="rounded-full border px-5 py-2.5 text-xs font-semibold capitalize transition hover:-translate-y-0.5 {{ $themeTokens['card'] }}">
                                            {{ $net }} ↗
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>

            @elseif($type === 'footer')
                <footer class="border-t border-current/10 py-10">
                    <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-4 text-xs sm:flex-row sm:px-6 {{ $themeTokens['muted'] }}">
                        <span class="font-medium">{{ $content['copyright'] ?? $bizName }}</span>
                        @if($biz['show_footer_badge'] ?? true)
                            <span>Built with <a href="{{ route('landing') }}" class="font-semibold underline {{ $themeTokens['accentText'] }}">AI Builds My Website</a></span>
                        @endif
                    </div>
                </footer>
            @endif
        @endforeach
    </main>
</body>
</html>

<!DOCTYPE html>
<html lang="en" x-data="{ scheme: localStorage.getItem('ovs_scheme') || 'light' }" :data-scheme="scheme">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AI Builds My Website — Overstory Studio Engine')</title>
    <meta name="description" content="@yield('meta_description', 'Turn your business documents, links, and listings into a verified, ready-to-publish website. Zero invented facts.')">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:ital,opsz,wght@0,6..96,400;0,6..96,600;1,6..96,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-[var(--ovs-paper)] text-[var(--ovs-ink)] antialiased selection:bg-[#c4dc52] selection:text-[#10150d]" @if(View::hasSection('no_lenis')) data-no-lenis="true" @endif>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-full focus:bg-[#10150d] focus:px-4 focus:py-2 focus:text-[#f4f6f0] focus:font-semibold">
        Skip to content
    </a>

    {{-- Floating Overstory Pill Nav --}}
    @unless(View::hasSection('hide_navbar'))
        <header class="sticky top-0 z-40 px-3 pt-3 sm:px-6">
            <nav class="mx-auto flex h-[60px] max-w-[1240px] items-center justify-between gap-4 rounded-full border border-[var(--ovs-line)] bg-[color-mix(in_oklab,var(--ovs-paper)_76%,transparent)] px-3 pl-5 backdrop-blur-xl shadow-[0_10px_40px_-18px_rgba(10,20,8,0.28)]" aria-label="Main Navigation">
                <a href="{{ route('landing') }}" class="flex items-center gap-2.5 font-semibold tracking-tight text-[var(--ovs-ink)]">
                    <svg class="h-6 w-6 text-[var(--ovs-accent)]" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                        <path d="M14 3C8.5 6.5 5 11.5 5 17a9 9 0 0 0 18 0c0-5.5-3.5-10.5-9-14Z" fill="currentColor" opacity="0.22"/>
                        <path d="M14 4c-4.5 3.5-7 7.8-7 12.5a7 7 0 0 0 14 0C21 11.8 18.5 7.5 14 4Zm0 4v14m0-8l4-3m-4 6l-4-3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span class="text-base sm:text-[17px]">AI Builds My Website</span>
                </a>

                <div class="hidden items-center gap-1 rounded-full p-1 text-sm font-medium md:flex">
                    <a href="{{ route('landing') }}#work" class="rounded-full px-3.5 py-1.5 opacity-75 hover:opacity-100 hover:bg-black/5 transition">Work</a>
                    <a href="{{ route('landing') }}#services" class="rounded-full px-3.5 py-1.5 opacity-75 hover:opacity-100 hover:bg-black/5 transition">Services</a>
                    <a href="{{ route('landing') }}#process" class="rounded-full px-3.5 py-1.5 opacity-75 hover:opacity-100 hover:bg-black/5 transition">Process</a>
                    <a href="{{ route('landing') }}#pricing" class="rounded-full px-3.5 py-1.5 opacity-75 hover:opacity-100 hover:bg-black/5 transition">Modes</a>
                    <a href="{{ route('landing') }}#faq" class="rounded-full px-3.5 py-1.5 opacity-75 hover:opacity-100 hover:bg-black/5 transition">FAQ</a>
                </div>

                <div class="flex items-center gap-2">
                    {{-- Daylight / Dusk Switch --}}
                    <button type="button"
                            @click="scheme = scheme === 'dark' ? 'light' : 'dark'; localStorage.setItem('ovs_scheme', scheme);"
                            class="grid h-10 w-10 place-items-center rounded-full border border-[var(--ovs-line)] hover:bg-black/5 transition"
                            :aria-label="scheme === 'dark' ? 'Switch to daylight' : 'Switch to dusk'">
                        <svg x-show="scheme === 'dark'" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                            <circle cx="12" cy="12" r="4.2"/>
                            <path d="M12 2.5v2.2M12 19.3v2.2M2.5 12h2.2M19.3 12h2.2M5.3 5.3l1.6 1.6M17.1 17.1l1.6 1.6M5.3 18.7l1.6-1.6M17.1 6.9l1.6-1.6"/>
                        </svg>
                        <svg x-show="scheme !== 'dark'" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round">
                            <path d="M20 14.6A8.4 8.4 0 0 1 9.4 4a8.4 8.4 0 1 0 10.6 10.6z"/>
                        </svg>
                    </button>

                    @auth
                        <a href="{{ route('dashboard') }}" class="hidden sm:inline-flex rounded-full border border-[var(--ovs-line)] px-4 py-2 text-xs font-medium hover:border-[var(--ovs-ink)] transition">
                            Dashboard
                        </a>
                        <a href="{{ route('wizard.create') }}" data-magnetic class="btn-dark inline-flex items-center gap-2 rounded-full px-5 py-2.5 text-xs sm:text-sm">
                            <span>Build site</span>
                            <span>→</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit" class="rounded-full px-2.5 py-2 text-xs opacity-70 hover:opacity-100">
                                Log out
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="hidden sm:inline-flex rounded-full px-3.5 py-2 text-xs sm:text-sm font-medium opacity-80 hover:opacity-100">
                            Sign in
                        </a>
                        <a href="{{ route('register') }}" data-magnetic class="btn-dark inline-flex items-center gap-2 rounded-full px-5 py-2.5 text-xs sm:text-sm">
                            <span>Start a site</span>
                            <span>→</span>
                        </a>
                    @endauth
                </div>
            </nav>
        </header>
    @endunless

    {{-- Toast Notification Container --}}
    <div x-data="{
            toasts: [],
            add(detail) {
                const id = Date.now() + Math.random();
                this.toasts.push({ id, message: detail.message, type: detail.type || 'success' });
                setTimeout(() => { this.toasts = this.toasts.filter(t => t.id !== id); }, 4500);
            }
        }"
        @app-toast.window="add($event.detail)"
        @if(session('toast'))
            x-init="add({ message: @js(session('toast')), type: 'success' })"
        @endif
        @if(session('error'))
            x-init="add({ message: @js(session('error')), type: 'error' })"
        @endif
        class="fixed bottom-5 right-5 z-50 flex flex-col gap-2.5 max-w-sm w-full pointer-events-none px-4 sm:px-0">
        <template x-for="toast in toasts" :key="toast.id">
            <div x-transition
                 :class="toast.type === 'error' ? 'border-red-500/40 bg-red-950 text-red-100' : 'border-[var(--ovs-accent)] bg-[#0e1a10] text-[#edf1e6]'"
                 class="pointer-events-auto flex items-center justify-between gap-3 rounded-2xl border px-4 py-3 text-sm shadow-2xl">
                <span x-text="toast.message"></span>
                <button @click="toasts = toasts.filter(t => t.id !== toast.id)" class="text-xs opacity-70 hover:opacity-100">✕</button>
            </div>
        </template>
    </div>

    <main id="main-content">
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>

@extends('layouts.app')

@section('title', "Editor: {$business->name} — AI Builds My Website")
@section('no_lenis', 'true')
@section('hide_navbar', 'true')

@section('content')
<div class="flex h-screen flex-col overflow-hidden bg-[var(--ovs-paper)]"
     x-data="siteEditor({
         businessId: {{ $business->id }},
         businessStatus: @js($business->status),
         statusUrl: '{{ route('editor.status', $business) }}',
         previewUrl: '{{ route('editor.preview', $business) }}',
         reorderUrl: '{{ route('editor.sections.reorder', $business) }}',
         themeUrl: '{{ route('editor.theme', $business) }}',
         theme: @js($business->theme),
         showFooterBadge: @js((bool) $business->show_footer_badge),
         sections: @js($sections->map(fn ($s) => [
             'id' => $s->id,
             'type' => $s->type,
             'label' => $s->label(),
             'status' => $s->status,
             'content' => $s->content ?? [],
             'order' => $s->order,
             'visible' => (bool) $s->visible,
             'used_fact_ids' => $s->used_fact_ids ?? [],
             'needs_review' => (bool) $s->needs_review,
             'review_flags' => $s->review_flags ?? [],
             'is_outdated' => (bool) $s->is_outdated,
             'versions_count' => $s->versions->count(),
             'update_url' => route('editor.sections.update', [$business, $s]),
             'regen_url' => route('editor.sections.regenerate', [$business, $s]),
             'undo_url' => route('editor.sections.undo', [$business, $s]),
         ])->values()),
         csrf: '{{ csrf_token() }}'
     })"
     x-init="init()">

    {{-- Top Editor Bar --}}
    <header class="flex h-14 shrink-0 items-center justify-between border-b border-[var(--ovs-line)] bg-[var(--ovs-card)] px-4">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('dashboard') }}" class="rounded-lg border border-[var(--ovs-line)] px-2.5 py-1.5 text-xs text-[var(--ovs-ink)] hover:border-white/25 hover:text-[var(--ovs-ink)]">
                ← Dashboard
            </a>
            <div class="truncate">
                <span class="font-display text-sm font-bold text-[var(--ovs-ink)]">{{ $business->name }}</span>
                <span class="ml-2 text-xs text-[var(--ovs-ink2)]">/s/{{ $business->slug }}</span>
            </div>
            <x-status-badge :status="$business->status" />
        </div>

        {{-- Viewport Switcher --}}
        <div class="hidden items-center gap-1 rounded-full border border-[var(--ovs-line)] bg-[var(--ovs-paper)] p-1 md:flex">
            <button type="button" @click="viewport = 'desktop'" :class="viewport === 'desktop' ? 'bg-[#c4dc52] text-black font-semibold' : 'text-[var(--ovs-ink2)] hover:text-[var(--ovs-ink)]'" class="rounded-full px-3 py-1 text-xs transition">Desktop</button>
            <button type="button" @click="viewport = 'tablet'" :class="viewport === 'tablet' ? 'bg-[#c4dc52] text-black font-semibold' : 'text-[var(--ovs-ink2)] hover:text-[var(--ovs-ink)]'" class="rounded-full px-3 py-1 text-xs transition">Tablet</button>
            <button type="button" @click="viewport = 'mobile'" :class="viewport === 'mobile' ? 'bg-[#c4dc52] text-black font-semibold' : 'text-[var(--ovs-ink2)] hover:text-[var(--ovs-ink)]'" class="rounded-full px-3 py-1 text-xs transition">Mobile</button>
        </div>

        <div class="flex items-center gap-3">
            <span class="text-xs text-[var(--ovs-ink2)]" x-text="saveState"></span>
            <button type="button" @click="rightTab = 'publish'" class="btn-accent rounded-full px-4 py-1.5 text-xs">
                {{ $liveVersion ? 'Republish' : 'Publish' }}
            </button>
        </div>
    </header>

    @if($business->status === 'generating')
        <div class="flex flex-1 flex-col items-center justify-center p-8 text-center">
            <div class="h-12 w-12 animate-spin rounded-full border-4 border-[var(--ovs-accent)] border-t-transparent"></div>
            <h1 class="mt-5 font-display text-2xl font-bold text-[var(--ovs-ink)]">Generating your website from verified facts...</h1>
            <p class="mt-2 text-sm text-[var(--ovs-ink2)]">This screen will refresh automatically once ready.</p>
        </div>
    @elseif($business->status === 'failed')
        <div class="flex flex-1 flex-col items-center justify-center p-8 text-center">
            <h1 class="font-display text-2xl font-bold text-red-300">Generation encountered a recoverable error</h1>
            <p class="mt-2 max-w-md text-sm text-[var(--ovs-ink2)]">{{ data_get($business->progress_state, 'error', 'AI service rate-limited or unreachable.') }}</p>
            <form method="POST" action="{{ route('editor.retry', $business) }}" class="mt-6">
                @csrf
                <button type="submit" class="btn-accent rounded-full px-6 py-3 text-sm">Try again</button>
            </form>
        </div>
    @else
        {{-- 3-Pane Split View --}}
        <div class="flex flex-1 overflow-hidden flex-col lg:flex-row">
            {{-- Left Sidebar: Sections List --}}
            <aside class="w-full shrink-0 border-b border-[var(--ovs-line)] bg-[var(--ovs-card)] lg:w-64 lg:border-b-0 lg:border-r overflow-y-auto p-3">
                <div class="mb-2 flex items-center justify-between px-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-[var(--ovs-ink2)]">Sections</span>
                    <a href="{{ route('wizard.confirm', $business) }}" class="text-[11px] text-[var(--ovs-accent)] hover:underline">Fact Review</a>
                </div>

                <ul class="space-y-1.5">
                    <template x-for="(sec, index) in sections" :key="sec.id">
                        <li draggable="true"
                            @dragstart="dragIdx = index"
                            @dragover.prevent
                            @drop.prevent="dropReorder(index)"
                            @click="selectSection(sec.id)"
                            :class="selectedId === sec.id ? 'border-[var(--ovs-accent)] bg-[#c4dc52]/20' : 'border-[var(--ovs-line)] bg-[var(--ovs-paper)] hover:border-white/25'"
                            class="cursor-pointer rounded-xl border p-2.5 transition">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="cursor-grab text-xs text-[var(--ovs-ink2)]" title="Drag to reorder">⋮⋮</span>
                                    <span class="truncate text-xs font-medium text-[var(--ovs-ink)]" x-text="sec.label"></span>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <button type="button" @click.stop="moveSection(index, -1)" :disabled="index === 0" class="px-1 text-[10px] text-[var(--ovs-ink2)] hover:text-[var(--ovs-ink)] disabled:opacity-20" title="Move up">↑</button>
                                    <button type="button" @click.stop="moveSection(index, 1)" :disabled="index === sections.length - 1" class="px-1 text-[10px] text-[var(--ovs-ink2)] hover:text-[var(--ovs-ink)] disabled:opacity-20" title="Move down">↓</button>
                                    <button type="button" @click.stop="toggleVisible(sec)"
                                            class="rounded px-1.5 py-0.5 text-[11px]"
                                            :class="sec.visible ? 'text-emerald-300 bg-emerald-500/10' : 'text-[var(--ovs-ink2)] bg-white/5'"
                                            :title="sec.visible ? 'Visible on site' : 'Hidden'">
                                        <span x-text="sec.visible ? '👁' : '🚫'"></span>
                                    </button>
                                </div>
                            </div>
                            <div class="mt-1.5 flex flex-wrap gap-1" x-show="sec.needs_review || sec.is_outdated || sec.status === 'missing'">
                                <span x-show="sec.needs_review" class="rounded bg-amber-500/20 px-1.5 py-0.5 text-[10px] text-amber-300">Needs review</span>
                                <span x-show="sec.is_outdated" class="rounded bg-[#c4dc52]/30 px-1.5 py-0.5 text-[10px] text-[var(--ovs-accent)]">Outdated</span>
                                <span x-show="sec.status === 'missing'" class="rounded bg-white/10 px-1.5 py-0.5 text-[10px] text-[var(--ovs-ink2)]">No data</span>
                            </div>
                        </li>
                    </template>
                </ul>
            </aside>

            {{-- Center: Live Preview --}}
            <section class="flex-1 overflow-auto bg-[var(--ovs-paper)] p-4 flex justify-center items-start">
                <div class="h-full transition-all duration-300 rounded-2xl overflow-hidden border border-[var(--ovs-line)] bg-white shadow-2xl"
                     :style="viewportStyle">
                    <iframe x-ref="previewFrame" :src="previewUrl" class="h-full w-full min-h-[600px]" title="Website Live Preview"></iframe>
                </div>
            </section>

            {{-- Right Panel: Section Editor / Facts / Images / Publish --}}
            <aside class="w-full shrink-0 border-t border-[var(--ovs-line)] bg-[var(--ovs-card)] lg:w-96 lg:border-t-0 lg:border-l flex flex-col overflow-hidden">
                <div class="grid grid-cols-4 border-b border-[var(--ovs-line)] text-xs font-medium">
                    <button type="button" @click="rightTab = 'section'" :class="rightTab === 'section' ? 'border-b-2 border-[var(--ovs-accent)] text-[var(--ovs-ink)] bg-white/5' : 'text-[var(--ovs-ink2)]'" class="py-3">Edit</button>
                    <button type="button" @click="rightTab = 'facts'" :class="rightTab === 'facts' ? 'border-b-2 border-[var(--ovs-accent)] text-[var(--ovs-ink)] bg-white/5' : 'text-[var(--ovs-ink2)]'" class="py-3">Facts</button>
                    <button type="button" @click="rightTab = 'images'" :class="rightTab === 'images' ? 'border-b-2 border-[var(--ovs-accent)] text-[var(--ovs-ink)] bg-white/5' : 'text-[var(--ovs-ink2)]'" class="py-3">Images</button>
                    <button type="button" @click="rightTab = 'publish'" :class="rightTab === 'publish' ? 'border-b-2 border-[var(--ovs-accent)] text-[var(--ovs-ink)] bg-white/5' : 'text-[var(--ovs-ink2)]'" class="py-3">Publish</button>
                </div>

                <div class="flex-1 overflow-y-auto p-4 space-y-5">
                    {{-- TAB 1: Edit Selected Section --}}
                    <div x-show="rightTab === 'section' && currentSection()" class="space-y-4">
                        <template x-if="currentSection()">
                            <div class="space-y-4">
                                <div class="flex items-center justify-between">
                                    <h2 class="font-display text-lg font-bold text-[var(--ovs-ink)]" x-text="currentSection().label"></h2>
                                    <span class="text-[11px] text-[var(--ovs-ink2)]" x-text="currentSection().used_fact_ids.length + ' fact(s) linked'"></span>
                                </div>

                                {{-- Verifier review alert --}}
                                <template x-if="currentSection().needs_review && currentSection().review_flags.length">
                                    <div class="rounded-xl border border-amber-500/40 bg-amber-500/10 p-3 text-xs text-amber-200 space-y-1">
                                        <div class="font-semibold">Verifier flagged items for review:</div>
                                        <template x-for="flag in currentSection().review_flags" :key="flag">
                                            <div x-text="'• ' + flag"></div>
                                        </template>
                                    </div>
                                </template>

                                {{-- Outdated alert --}}
                                <template x-if="currentSection().is_outdated">
                                    <div class="rounded-xl border border-[var(--ovs-accent)] bg-[#c4dc52]/20 p-3 text-xs text-[var(--ovs-accent)] flex items-center justify-between gap-2">
                                        <span>A linked fact changed. Regenerate to sync.</span>
                                        <button type="button" @click="regenerate(currentSection())" class="rounded-lg bg-[#c4dc52] px-2.5 py-1 font-semibold text-black">Regenerate</button>
                                    </div>
                                </template>

                                {{-- Missing section prompt --}}
                                <template x-if="currentSection().status === 'missing'">
                                    <div class="rounded-xl border border-[var(--ovs-line)] bg-white/5 p-3 text-xs text-[var(--ovs-ink)]">
                                        No verified data was found for this section, so it is hidden on the public site. Add fields below or add a fact to include it.
                                    </div>
                                </template>

                                {{-- Dynamic fields for section content --}}
                                <div class="space-y-3">
                                    <template x-for="(val, key) in currentSection().content" :key="key">
                                        <div>
                                            <label class="block text-xs font-medium uppercase tracking-wide text-[var(--ovs-ink2)]" x-text="key.replace('_', ' ')"></label>
                                            <template x-if="typeof val === 'string' || typeof val === 'number'">
                                                <textarea rows="2"
                                                          :value="val"
                                                          @input="updateField(currentSection(), key, $event.target.value)"
                                                          class="mt-1 w-full rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-3 py-2 text-xs text-[var(--ovs-ink)] focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]"></textarea>
                                            </template>
                                            <template x-if="typeof val === 'object' && val !== null">
                                                <textarea rows="4"
                                                          :value="JSON.stringify(val, null, 2)"
                                                          @change="updateJsonField(currentSection(), key, $event.target.value)"
                                                          class="mt-1 w-full rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-3 py-2 font-mono text-[11px] text-[var(--ovs-ink)] focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]"></textarea>
                                            </template>
                                        </div>
                                    </template>
                                </div>

                                {{-- Regenerate Section --}}
                                <div class="border-t border-[var(--ovs-line)] pt-4 space-y-2.5">
                                    <label class="block text-xs font-medium text-[var(--ovs-ink)]">Regenerate this section</label>
                                    <input type="text" x-model="regenInstruction"
                                           placeholder="Optional instruction: e.g. make it shorter, more formal"
                                           class="w-full rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-3 py-2 text-xs text-[var(--ovs-ink)] placeholder-zinc-500 focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="regenerate(currentSection())" :disabled="busy"
                                                class="btn-accent flex-1 rounded-xl py-2.5 text-xs disabled:opacity-50">
                                            <span x-text="busy ? 'Regenerating...' : 'Regenerate Section'"></span>
                                        </button>
                                        <button type="button" @click="undo(currentSection())"
                                                x-show="currentSection().versions_count > 0"
                                                class="rounded-xl border border-[var(--ovs-line)] px-3 py-2.5 text-xs text-[var(--ovs-ink)] hover:border-white/30">
                                            Undo (<span x-text="currentSection().versions_count"></span>)
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- TAB 2: Facts Panel --}}
                    <div x-show="rightTab === 'facts'" class="space-y-3">
                        <h2 class="font-display text-lg font-bold text-[var(--ovs-ink)]">Confirmed Facts</h2>
                        <p class="text-xs text-[var(--ovs-ink2)]">Editing a fact automatically marks dependent sections as outdated.</p>
                        @foreach($facts as $fact)
                            @php
                                $fVal = is_array($fact->value) ? json_encode($fact->value, JSON_UNESCAPED_UNICODE) : (string) $fact->value;
                            @endphp
                            <form method="POST" action="{{ route('editor.facts.update', [$business, $fact]) }}" class="rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] p-3 space-y-2">
                                @csrf
                                @method('PATCH')
                                <div class="flex items-center justify-between text-[11px]">
                                    <span class="font-semibold uppercase text-[var(--ovs-accent)]">{{ $fact->key }}</span>
                                    <span class="text-[var(--ovs-ink2)]">{{ $fact->source?->displayName() ?? 'Owner' }}</span>
                                </div>
                                <input type="text" name="value" value="{{ $fVal }}" class="w-full rounded-lg border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-2.5 py-1.5 text-xs text-[var(--ovs-ink)]">
                                <button type="submit" class="rounded-lg bg-white/10 px-3 py-1 text-[11px] font-medium text-[var(--ovs-ink)] hover:bg-white/20">Save Fact</button>
                            </form>
                        @endforeach
                    </div>

                    {{-- TAB 3: Image Management --}}
                    <div x-show="rightTab === 'images'" class="space-y-4">
                        <h2 class="font-display text-lg font-bold text-[var(--ovs-ink)]">Your Photos</h2>
                        <p class="text-xs text-[var(--ovs-ink2)]">Only your uploaded photos are used. No stock photos are ever inserted.</p>

                        <form method="POST" action="{{ route('editor.media.upload', $business) }}" enctype="multipart/form-data" class="space-y-2">
                            @csrf
                            <input type="file" name="photos[]" multiple accept=".jpg,.jpeg,.png,.webp" required class="w-full text-xs text-[var(--ovs-ink)]">
                            <button type="submit" class="btn-accent w-full rounded-xl py-2 text-xs">Upload Photos</button>
                        </form>

                        <div class="space-y-3">
                            @forelse($media as $item)
                                <div class="rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] p-3 space-y-2">
                                    <img src="{{ $item->publicUrl() }}" alt="{{ $item->alt_text }}" class="h-28 w-full rounded-lg object-cover">
                                    <form method="POST" action="{{ route('editor.media.update', [$business, $item]) }}" class="flex gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="text" name="alt_text" value="{{ $item->alt_text }}" placeholder="Alt text" class="flex-1 rounded-lg border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-2 py-1 text-xs text-[var(--ovs-ink)]">
                                        <input type="number" name="sort_order" value="{{ $item->sort_order }}" class="w-14 rounded-lg border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-2 py-1 text-xs text-[var(--ovs-ink)]">
                                        <button type="submit" class="rounded-lg bg-white/10 px-2.5 py-1 text-xs text-[var(--ovs-ink)]">Save</button>
                                    </form>
                                    <form method="POST" action="{{ route('editor.media.delete', [$business, $item]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-[11px] text-red-400 hover:underline">Delete photo</button>
                                    </form>
                                </div>
                            @empty
                                <p class="text-xs text-[var(--ovs-ink2)]">No photos uploaded yet.</p>
                            @endforelse
                        </div>
                    </div>

                    {{-- TAB 4: Theme & Publish --}}
                    <div x-show="rightTab === 'publish'" class="space-y-5">
                        <div>
                            <h2 class="font-display text-lg font-bold text-[var(--ovs-ink)]">Theme & Publish</h2>
                            <p class="text-xs text-[var(--ovs-ink2)]">Publishing snapshots your site so future edits never leak live until you republish.</p>
                        </div>

                        <div class="space-y-2">
                            <label class="block text-xs font-medium text-[var(--ovs-ink)]">Theme Variant</label>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach(\App\Models\Business::THEMES as $tKey => $tLabel)
                                    <button type="button" @click="setTheme('{{ $tKey }}')"
                                            :class="theme === '{{ $tKey }}' ? 'border-[var(--ovs-accent)] bg-[#c4dc52]/25 text-[var(--ovs-ink)]' : 'border-[var(--ovs-line)] bg-[var(--ovs-paper)] text-[var(--ovs-ink2)]'"
                                            class="rounded-xl border px-3 py-2 text-xs font-medium transition">
                                        {{ $tLabel }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <form method="POST" action="{{ route('editor.publish', $business) }}" class="space-y-3 border-t border-[var(--ovs-line)] pt-4">
                            @csrf
                            <input type="hidden" name="theme" :value="theme">
                            <div>
                                <label for="slug" class="block text-xs font-medium text-[var(--ovs-ink)]">Public URL Slug</label>
                                <div class="mt-1 flex items-center rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-3">
                                    <span class="text-xs text-[var(--ovs-ink2)]">/s/</span>
                                    <input id="slug" name="slug" type="text" value="{{ old('slug', $business->slug) }}"
                                           class="w-full border-0 bg-transparent px-1 py-2 text-xs text-[var(--ovs-ink)] focus:ring-0">
                                </div>
                                @error('slug')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                            </div>

                            <label class="flex items-center gap-2 text-xs text-[var(--ovs-ink)]">
                                <input type="checkbox" name="show_footer_badge" value="1" @checked($business->show_footer_badge)
                                       class="rounded border-white/20 bg-black text-[var(--ovs-accent)]">
                                Show "Built with AI Builds My Website" footer badge
                            </label>

                            <button type="submit" class="btn-accent w-full rounded-xl py-2.5 text-xs">
                                {{ $liveVersion ? 'Republish Live Site' : 'Publish Site Now' }}
                            </button>
                        </form>

                        @if($liveVersion)
                            <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3.5 space-y-2 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-semibold text-emerald-300">Live · v{{ $liveVersion->version }}</span>
                                    <span class="text-[var(--ovs-ink2)]">{{ $liveVersion->published_at->diffForHumans() }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('public.site', $business->slug) }}" target="_blank" rel="noopener"
                                       class="flex-1 truncate text-emerald-200 underline">
                                        {{ route('public.site', $business->slug) }}
                                    </a>
                                    <button type="button"
                                            @click="navigator.clipboard.writeText('{{ route('public.site', $business->slug) }}'); window.showToast('Public link copied!');"
                                            class="rounded-lg bg-white/10 px-2.5 py-1 text-[11px] text-[var(--ovs-ink)]">
                                        Copy
                                    </button>
                                </div>
                                <form method="POST" action="{{ route('editor.unpublish', $business) }}" class="pt-1">
                                    @csrf
                                    <button type="submit" class="text-[11px] text-red-300 hover:underline">Unpublish site</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </aside>
        </div>
    @endif
</div>

@push('scripts')
<script>
function siteEditor(config) {
    return {
        businessId: config.businessId,
        businessStatus: config.businessStatus,
        sections: config.sections || [],
        selectedId: config.sections?.[0]?.id || null,
        rightTab: 'section',
        viewport: 'desktop',
        theme: config.theme,
        previewUrl: config.previewUrl,
        saveState: 'All changes saved',
        regenInstruction: '',
        busy: false,
        dragIdx: null,
        saveTimer: null,
        init() {
            if (this.businessStatus === 'generating') {
                setInterval(async () => {
                    const res = await fetch(config.statusUrl, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (data.status !== 'generating') window.location.reload();
                }, 2000);
            }
        },
        get viewportStyle() {
            if (this.viewport === 'mobile') return 'width: 390px; max-width: 100%; height: calc(100vh - 96px);';
            if (this.viewport === 'tablet') return 'width: 768px; max-width: 100%; height: calc(100vh - 96px);';
            return 'width: 100%; height: calc(100vh - 96px);';
        },
        currentSection() {
            return this.sections.find(s => s.id === this.selectedId) || null;
        },
        selectSection(id) {
            this.selectedId = id;
            this.rightTab = 'section';
        },
        refreshPreview() {
            if (this.$refs.previewFrame) {
                this.$refs.previewFrame.src = this.previewUrl + '?t=' + Date.now();
            }
        },
        updateField(sec, key, val) {
            sec.content[key] = val;
            this.scheduleSave(sec);
        },
        updateJsonField(sec, key, raw) {
            try {
                sec.content[key] = JSON.parse(raw);
                this.scheduleSave(sec);
            } catch (e) {
                window.showToast('Invalid JSON in ' + key, 'error');
            }
        },
        scheduleSave(sec) {
            this.saveState = 'Saving...';
            clearTimeout(this.saveTimer);
            this.saveTimer = setTimeout(() => this.persistSection(sec), 600);
        },
        async persistSection(sec) {
            try {
                const res = await fetch(sec.update_url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': config.csrf
                    },
                    body: JSON.stringify({ content: sec.content, visible: sec.visible })
                });
                if (res.ok) {
                    this.saveState = 'Saved';
                    sec.needs_review = false;
                    sec.review_flags = [];
                    this.refreshPreview();
                } else {
                    this.saveState = 'Save failed';
                }
            } catch (e) {
                this.saveState = 'Offline';
            }
        },
        async toggleVisible(sec) {
            sec.visible = !sec.visible;
            await this.persistSection(sec);
        },
        async dropReorder(targetIdx) {
            if (this.dragIdx === null || this.dragIdx === targetIdx) return;
            const moved = this.sections.splice(this.dragIdx, 1)[0];
            this.sections.splice(targetIdx, 0, moved);
            this.dragIdx = null;
            await this.persistOrder();
        },
        async moveSection(idx, delta) {
            const target = idx + delta;
            if (target < 0 || target >= this.sections.length) return;
            const moved = this.sections.splice(idx, 1)[0];
            this.sections.splice(target, 0, moved);
            await this.persistOrder();
        },
        async persistOrder() {
            const order = this.sections.map(s => s.id);
            await fetch(config.reorderUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': config.csrf
                },
                body: JSON.stringify({ order })
            });
            this.saveState = 'Order saved';
            this.refreshPreview();
        },
        async regenerate(sec) {
            this.busy = true;
            try {
                const res = await fetch(sec.regen_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': config.csrf
                    },
                    body: JSON.stringify({ instruction: this.regenInstruction })
                });
                const data = await res.json();
                if (res.ok && data.section) {
                    Object.assign(sec, {
                        content: data.section.content || {},
                        status: data.section.status,
                        needs_review: !!data.section.needs_review,
                        review_flags: data.section.review_flags || [],
                        is_outdated: false,
                        versions_count: (data.section.versions || []).length,
                    });
                    this.regenInstruction = '';
                    this.refreshPreview();
                    window.showToast(sec.label + ' regenerated from confirmed facts.');
                }
            } finally {
                this.busy = false;
            }
        },
        async undo(sec) {
            const res = await fetch(sec.undo_url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': config.csrf
                }
            });
            const data = await res.json();
            if (res.ok && data.undone && data.section) {
                Object.assign(sec, {
                    content: data.section.content || {},
                    versions_count: (data.section.versions || []).length,
                });
                this.refreshPreview();
                window.showToast('Restored previous version.');
            }
        },
        async setTheme(newTheme) {
            this.theme = newTheme;
            await fetch(config.themeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': config.csrf
                },
                body: JSON.stringify({ theme: newTheme })
            });
            this.refreshPreview();
            window.showToast('Theme updated to ' + newTheme);
        }
    };
}
</script>
@endpush
@endsection

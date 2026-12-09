@extends('layouts.app')

@section('title', 'Step 1: Business Basics — AI Builds My Website')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
    <x-wizard-stepper :currentStep="1" />

    <div class="mb-8">
        <p class="text-xs font-semibold uppercase tracking-widest text-[var(--ovs-accent)]">Step 1 · Inputs</p>
        <h1 class="mt-1 font-display text-3xl font-bold text-[var(--ovs-ink)] sm:text-4xl">Tell us about your business</h1>
        <p class="mt-2 text-sm text-[var(--ovs-ink2)]">Only your business name is required. Add whatever else you have — brochures, price sheets, photos, or links.</p>
    </div>

    <form method="POST" action="{{ route('wizard.store') }}" enctype="multipart/form-data"
          class="space-y-6"
          x-data="{
              links: @js(old('links', [''])),
              files: [],
              dragging: false,
              addLink() { if (this.links.length < 10) this.links.push(''); },
              removeLink(idx) { this.links.splice(idx, 1); if (this.links.length === 0) this.links.push(''); },
              handleFiles(fileList) {
                  const dt = new DataTransfer();
                  const existing = Array.from(this.$refs.fileInput.files || []);
                  const next = [...existing, ...Array.from(fileList)].slice(0, 15);
                  next.forEach(f => dt.items.add(f));
                  this.$refs.fileInput.files = dt.files;
                  this.files = next.map(f => ({ name: f.name, size: (f.size / 1024).toFixed(0) + ' KB' }));
              }
          }">
        @csrf

        <div class="card-surface p-6 sm:p-8 space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="name" class="block text-sm font-medium text-[var(--ovs-ink)]">Business Name <span class="text-[var(--ovs-accent)]">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', request('name')) }}" required
                           placeholder="e.g. Studio Aura"
                           class="mt-1.5 w-full rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-4 py-3 text-sm text-[var(--ovs-ink)] placeholder-[#B6CED6]/50 focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                    @error('name')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="city" class="block text-sm font-medium text-[var(--ovs-ink)]">City <span class="text-[var(--ovs-ink2)]/70">(recommended)</span></label>
                    <input id="city" name="city" type="text" value="{{ old('city', request('city')) }}"
                           placeholder="e.g. Pune"
                           class="mt-1.5 w-full rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-4 py-3 text-sm text-[var(--ovs-ink)] placeholder-[#B6CED6]/50 focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                    @error('city')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="language" class="block text-sm font-medium text-[var(--ovs-ink)]">Website Language</label>
                <select id="language" name="language"
                        class="mt-1.5 w-full sm:w-64 rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-4 py-3 text-sm text-[var(--ovs-ink)] focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                    <option value="en" @selected(old('language', 'en') === 'en')>English</option>
                    <option value="hi" @selected(old('language') === 'hi')>Hindi (हिन्दी)</option>
                </select>
            </div>
        </div>

        {{-- Links --}}
        <div class="card-surface p-6 sm:p-8 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-display text-lg font-bold text-[var(--ovs-ink)]">Links (Google Maps, Website, Socials)</h2>
                    <p class="text-xs text-[var(--ovs-ink2)]">Instagram, Facebook, LinkedIn, X, YouTube, or Google Business links.</p>
                </div>
                <button type="button" @click="addLink()"
                        class="rounded-full border border-[var(--ovs-line)] px-3.5 py-1.5 text-xs font-medium text-[var(--ovs-ink)] hover:border-[#EDF7BD] transition">
                    + Add link
                </button>
            </div>

            <div class="space-y-3">
                <template x-for="(link, idx) in links" :key="idx">
                    <div class="flex items-center gap-2">
                        <input type="url" :name="'links[' + idx + ']'" x-model="links[idx]"
                               placeholder="https://instagram.com/yourbusiness or https://maps.google.com/..."
                               class="flex-1 rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-4 py-2.5 text-sm text-[var(--ovs-ink)] placeholder-zinc-500 focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">
                        <button type="button" @click="removeLink(idx)"
                                class="rounded-xl border border-[var(--ovs-line)] px-3 py-2.5 text-xs text-[var(--ovs-ink2)] hover:text-red-400 transition">
                            Remove
                        </button>
                    </div>
                </template>
            </div>
            @error('links.*')<p class="text-xs text-red-400">{{ $message }}</p>@enderror
        </div>

        {{-- Drag & Drop File Upload --}}
        <div class="card-surface p-6 sm:p-8 space-y-4">
            <div>
                <h2 class="font-display text-lg font-bold text-[var(--ovs-ink)]">Upload Files & Photos</h2>
                <p class="text-xs text-[var(--ovs-ink2)]">PDF brochures, CSV/XLSX price lists, or JPG/PNG/WEBP photos & screenshots (up to {{ round(config('ai.uploads.max_kb', 10240) / 1024) }} MB each).</p>
            </div>

            <label class="dropzone-dashed flex cursor-pointer flex-col items-center justify-center rounded-2xl p-8 text-center transition"
                   :class="dragging ? 'bg-[#c4dc52]/20' : 'bg-[var(--ovs-paper)] hover:bg-black/45'"
                   @dragover.prevent="dragging = true"
                   @dragleave.prevent="dragging = false"
                   @drop.prevent="dragging = false; handleFiles($event.dataTransfer.files)">
                <input x-ref="fileInput" type="file" name="files[]" multiple class="sr-only"
                       accept=".pdf,.csv,.xlsx,.xls,.txt,.jpg,.jpeg,.png,.webp"
                       @change="files = Array.from($event.target.files).map(f => ({ name: f.name, size: (f.size / 1024).toFixed(0) + ' KB' }))">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#c4dc52]/25 text-xl text-[var(--ovs-accent)]">↑</div>
                <p class="mt-3 text-sm font-medium text-[var(--ovs-ink)]">Drop files here or click to browse</p>
                <p class="mt-1 text-xs text-[var(--ovs-ink2)]">PDF · CSV · XLSX · JPG · PNG · WEBP</p>
            </label>

            <template x-if="files.length > 0">
                <ul class="space-y-2">
                    <template x-for="f in files" :key="f.name">
                        <li class="flex items-center justify-between rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-4 py-2 text-xs">
                            <span class="text-[var(--ovs-ink)] truncate" x-text="f.name"></span>
                            <span class="text-[var(--ovs-ink2)] shrink-0 ml-2" x-text="f.size"></span>
                        </li>
                    </template>
                </ul>
            </template>
            @error('files.*')<p class="text-xs text-red-400">{{ $message }}</p>@enderror
        </div>

        {{-- Optional Direct Notes --}}
        <div class="card-surface p-6 sm:p-8 space-y-3">
            <label for="manual_notes" class="block font-display text-lg font-bold text-[var(--ovs-ink)]">Anything else you'd like to paste? <span class="text-xs font-normal text-[var(--ovs-ink2)]">(optional)</span></label>
            <textarea id="manual_notes" name="manual_notes" rows="4"
                      placeholder="Paste your WhatsApp about text, services, menu, or opening hours here..."
                      class="w-full rounded-xl border border-[var(--ovs-line)] bg-[var(--ovs-paper)] px-4 py-3 text-sm text-[var(--ovs-ink)] placeholder-zinc-500 focus:border-[var(--ovs-accent)] focus:ring-[var(--ovs-accent)]">{{ old('manual_notes') }}</textarea>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn-accent rounded-full px-8 py-3.5 text-sm">
                Continue & Find Matches →
            </button>
        </div>
    </form>
</div>
@endsection

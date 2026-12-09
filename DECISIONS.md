# Architecture Decisions (`DECISIONS.md`)

## Key Architectural Choices & Why

1. **Fact Provenance Table (`facts` + `fact_conflicts`)**
   - Every piece of extracted information is stored as its own row (`key`, `value`, `source_id`, `source_excerpt`, `confidence`, `status`) rather than one monolithic AI summary blob.
   - *Why:* Enables field-level user confirmation, clear source citations in the UI, explicit conflict resolution (`selected`, `use_both`, `custom`), and automatic `is_outdated` invalidation when a single fact changes later in the editor.

2. **Server-Side Verbatim Excerpt Verification (`FactExtractor`)**
   - Every AI-extracted fact must include `source_excerpt`, and the backend checks (`verifyExcerptInText`) that the excerpt actually exists inside the raw source text before saving.
   - *Why:* Prompt instructions alone are probabilistic; server-side verification hard-drops fabricated facts before the user ever sees them.

3. **Confirm-Before-Generate Gate (`ConfirmFactsController`)**
   - Generation is blocked until all conflicting keys are resolved and the user explicitly confirms extracted facts (or provides missing inputs / skips missing sections).
   - *Why:* Upholds the golden rule ("never invent facts") by placing human verification between extraction and copy generation.

4. **Strict Blade-from-JSON Rendering (Never Echoing AI HTML)**
   - `SiteGenerator` outputs structured JSON per section (`content`, `used_fact_ids`, `status`), stored in `sections`. Public sites and editor previews render via typed Blade views (`resources/views/site/show.blade.php`) using escaped `{{ ... }}` output.
   - *Why:* Prevents XSS / script injection from untrusted scraped content or AI output, ensures consistent responsive layouts across all 4 themes, and guarantees `missing` sections stay hidden without placeholder text.

5. **Database Queue Pipeline + Live Polling**
   - File reading, link fetching, web search, extraction, and generation run via Laravel queue jobs (`GatherBusinessDataJob`, `GenerateWebsiteJob`) writing granular step states to `businesses.progress_state`.
   - *Why:* Long network/OCR/LLM calls never hit HTTP timeouts, and users see live status (`queued`, `running`, `done`, `blocked`, `failed`) per step.

6. **Immutable Publish Snapshots (`published_versions`)**
   - Publishing writes a frozen JSON snapshot of sections, media, and facts into `published_versions` and marks one version `is_live = true`.
   - *Why:* Users can safely edit drafts, reorder sections, or test themes in the editor without affecting the live `/s/{slug}` site until they explicitly click **Republish**.

7. **Deterministic `MOCK_AI=true` + `AiProvider` Interface**
   - All LLM and Vision OCR calls go through `App\Contracts\AiProvider`.
   - *Why:* Keeps the codebase provider-agnostic, allows automated PHPUnit tests to run deterministically without network access, and makes the product immediately demoable without an API key.

8. **SSRF-Protected `LinkFetcher` & Untrusted Data Delimiters**
   - External URLs are validated against private/loopback/reserved IP ranges across redirects, capped at 2 MB, and wrapped inside `<<<UNTRUSTED_SOURCE_TEXT_START>>>` delimiters during extraction.
   - *Why:* Prevents SSRF attacks against localhost/metadata endpoints and mitigates prompt injection embedded inside scraped websites or PDFs.

---

## What Was Cut (Scope Boundaries) & Why

- **Custom domains & automated TLS/SSL:** Requires DNS verification, ACME/Caddy/Cloudflare provisioning, and wildcard routing; `/s/{slug}` delivers instant shareable URLs cleanly within a single Laravel app.
- **Payments / Billing / Subscriptions:** Out of scope for the core product pipeline; auth + user-scoped ownership policies cover multi-tenant isolation.
- **Multi-page site routing:** Local businesses get higher conversion and faster load times from a clean, anchored single-page layout (`#sec-services`, `#sec-pricing`, `#sec-contact`).
- **Freeform drag-and-drop canvas builder:** Replaced by section-level reordering, visibility toggles, and inline structured field editing so sites remain accessible, mobile-responsive, and impossible to break visually.
- **Real-time multi-user collaboration:** Single-owner workspace avoids CRDT/WebSocket complexity while supporting autosave and 5-step section undo history.
- **Direct OAuth social API integrations (Instagram Graph / LinkedIn API):** Replaced by graceful blocked-link detection with inline bio paste and screenshot Vision OCR, which requires zero app-review approval.
- **AI stock image generation:** Excluded deliberately to comply with the rule against inserting synthetic/stock imagery; sites use only user-uploaded photos or clean CSS gradient placeholders.

---

## What's Next (Future Roadmap)

1. **Custom Domains & Automated SSL** via Cloudflare for SaaS or Caddy on-demand TLS.
2. **Official Google Places API Integration** for verified hours, coordinates, and photo attributions.
3. **Additional Regional Languages** (Marathi, Tamil, Bengali, Gujarati) with transliterated slugs.
4. **Lightweight Privacy-Friendly Analytics** (page views, click-to-call, map taps) on `/s/{slug}`.
5. **Consent-Based Media Library** allowing owners to approve/crop photos or import verified Google Business photos.
6. **Team Accounts & Roles** (Agency / Multi-location owner management).
7. **A/B Theme & Hero Variants** with conversion tracking.
8. **Deeper Semantic Verifier** cross-checking entity relationships and unit conversions across languages.

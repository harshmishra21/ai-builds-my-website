# AI Builds My Website

> **A fact-verified, zero-hallucination AI website builder** that turns whatever a local business owner already has—PDFs, price spreadsheets, photos, Google Business listings, or social links—into a ready-to-publish, multi-section website at `/s/{slug}`.

![Laravel](https://img.shields.io/badge/Laravel-11-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8%2B-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Gemini](https://img.shields.io/badge/AI-Gemini%202.5%20Flash-4285F4?style=flat-square&logo=google&logoColor=white)
![TailwindCSS](https://img.shields.io/badge/Tailwind%20CSS-3.4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)

---

## Table of Contents

- [1. The Problem & Golden Rule](#1-the-problem--golden-rule)
- [2. Key Features & Edge Cases Handled](#2-key-features--edge-cases-handled)
- [3. System Architecture](#3-system-architecture)
- [4. Database Schema](#4-database-schema)
- [5. Security & Anti-Hallucination Guardrails](#5-security--anti-hallucination-guardrails)
- [6. Local Setup Guide](#6-local-setup-guide)
- [7. Getting a Free Gemini API Key](#7-getting-a-free-gemini-api-key)
- [8. Environment Variables Reference](#8-environment-variables-reference)
- [9. Offline Demo Mode (`MOCK_AI=true`)](#9-offline-demo-mode-mock_aitrue)
- [10. Running Automated Tests](#10-running-automated-tests)
- [11. Project Structure](#11-project-structure)
- [12. Related Documentation](#12-related-documentation)

---

## 1. The Problem & Golden Rule

Most AI website generators invent plausible-sounding details—fabricated customer testimonials, guessed opening hours, made-up pricing, or stock photography—creating legal and trust liabilities for real businesses.

**Golden Rule:** *Never invent facts.*  
Every factual statement on a generated site traces back to a verified row in the `facts` table with a `source_id`, a verbatim `source_excerpt`, and explicit owner confirmation before any website copy is generated.

---

## 2. Key Features & Edge Cases Handled

| Capability | Implementation |
| :--- | :--- |
| **Flexible Inputs** | Business name + optional city, PDF brochures, CSV/XLSX price lists, JPG/PNG/WEBP photos, Google Maps/Business links, and social URLs. |
| **Duplicate-Name Disambiguation** | `CandidateResolver` surfaces matching listings (name, address, category, rating, map link). Picking one discards all others; choosing *"None of these"* uses only user-provided files/notes. Prompts for city if results are ambiguous. |
| **Live Queued Ingestion** | `GatherBusinessDataJob` runs on Laravel's `database` queue while the UI polls step statuses (`queued`, `running`, `done`, `blocked`, `failed`) for *Reading files*, *Fetching links*, *Searching the web*, and *Extracting facts*. |
| **Scanned PDF & Image OCR** | `FileReader` uses `smalot/pdfparser` and `phpoffice/phpspreadsheet`, automatically falling back to Gemini Vision OCR (`ocrFile`) for scanned PDFs, flyers, and screenshots. |
| **Blocked Social Link Recovery** | `LinkFetcher` detects login walls and `401/403/429` blocks (Instagram, Facebook, LinkedIn, X), preserves the URL as a `user_provided` social fact, and unlocks an inline bio paste + screenshot OCR card. |
| **Conflict Detection & Resolution** | `ConflictDetector` groups facts by key, normalizes phone formats, blocks generation while conflicts exist, and lets the owner pick one value, *"Use both"*, or enter a custom value (remembering choices across regenerations). |
| **Split-View Editor** | Drag/keyboard section reordering, show/hide visibility toggles, Desktop/Tablet/Mobile live preview, debounced autosave, per-section regeneration with custom instructions, and 5-version undo (`section_versions`). |
| **Outdated Section Sync** | Editing a confirmed fact in the Facts panel automatically flags dependent sections (`used_fact_ids`) as `is_outdated` for one-click regeneration. |
| **Immutable Snapshot Publishing** | `Publisher` freezes sections, approved media, and confirmed facts into `published_versions` so draft edits never affect live `/s/{slug}` until republished. Supports unpublish, republish, and slug collision handling. |
| **4 Public Themes + Bilingual** | `Modern Light`, `Dark Bold`, `Warm Classic`, and `Minimal` rendered from JSON with SEO meta tags, Open Graph tags, `LocalBusiness` JSON-LD, and English (`en`) / Hindi (`hi`) output. |

---

## 3. System Architecture

```mermaid
flowchart LR
    U[Owner Inputs: Files, Links, Name + City] --> CR[CandidateResolver]
    CR -->|Disambiguation| W2[Step 2: Pick Candidate / Manual]
    W2 --> Q[(MySQL Database Queue)]
    Q --> ING[GatherBusinessDataJob]
    ING --> FR[FileReader: PDF / XLSX / CSV / Vision OCR]
    ING --> LF[LinkFetcher: SSRF Guard + Social Block Detection]
    ING --> WS[WebSearchService: Serper / Tavily / Google / Skip]
    FR & LF & WS --> FE[FactExtractor + Verbatim Excerpt Check]
    FE --> CD[ConflictDetector]
    CD --> CONF[Step 4: Confirm Facts & Resolve Conflicts]
    CONF --> SG[SiteGenerator: Confirmed Facts Only]
    SG --> FV[FactVerifier: Rules + Second AI Pass]
    FV --> ED[Step 6: Split-View Editor + Regenerate + Undo]
    ED --> PUB[Publisher: Snapshot to published_versions]
    PUB --> LIVE[/s/slug Public SEO Site/]
```

---

## 4. Database Schema

All application state, provenance, versions, and queue jobs are persisted in MySQL 8+:

| Table | Purpose |
| :--- | :--- |
| `users` | Authenticated business owners (each user sees only their own businesses via `BusinessPolicy`). |
| `businesses` | Core project metadata (`name`, `city`, `slug`, `status`, `language`, `theme`, `progress_state`, soft deletes). |
| `sources` | Uploaded files, external links, search snippets, manual notes, and `user_pasted` social bios (`status`, `raw_text`, `file_hash`, `error_message`). |
| `candidates` | Temporary search candidates for duplicate-name disambiguation (`chosen` flag). |
| `facts` | Atomic extracted/user-provided facts (`key`, `value` JSON, `source_id`, `source_excerpt`, `confidence`, `status`). |
| `fact_conflicts` | Tracks conflicting keys and remembers owner resolutions (`selected`, `use_both`, `custom`). |
| `business_media` | User-uploaded photos (`path`, `alt_text`, `sort_order`, `is_approved`). No stock photos are ever injected. |
| `sections` | Generated website sections (`type`, `status`, `content` JSON, `order`, `visible`, `used_fact_ids`, `needs_review`, `review_flags`, `is_outdated`). |
| `section_versions` | Up to 5 historical snapshots per section for instant undo in the editor. |
| `published_versions` | Immutable JSON snapshots served at `/s/{slug}` (`version`, `snapshot`, `published_at`, `is_live`). |
| `ai_logs` | Telemetry for every AI request (`purpose`, `model`, `prompt_hash`, `tokens`, `latency_ms`, `status`; zero secrets stored). |
| `jobs` / `failed_jobs` | Laravel database queue tables powering asynchronous ingestion and generation. |

---

## 5. Security & Anti-Hallucination Guardrails

- **Server-Side Excerpt Verification:** `FactExtractor::verifyExcerptInText()` checks that every AI-supplied `source_excerpt` actually appears in the source's `raw_text` before persisting.
- **Second-Pass Fact Verifier:** `FactVerifier` scans generated section JSON for unverified numbers, prices, emails, or unsupported hype claims (*"best in city"*, *"#1"*, *"award-winning"*) and flags affected sections as `needs_review`.
- **Prompt Injection Defense:** All untrusted external text is wrapped inside `<<<UNTRUSTED_SOURCE_TEXT_START>>>` delimiters with explicit instructions to ignore embedded commands.
- **SSRF Protection:** `LinkFetcher` allows only `http`/`https`, resolves DNS across redirects (max 3 hops), blocks private/loopback/link-local/reserved IP ranges, and caps response size (`2 MB`).
- **XSS Prevention:** AI outputs structured JSON only; public sites render through escaped Blade templates (`{{ ... }}`)—never echoing raw AI HTML.
- **Rate Limiting & Policies:** `throttle:ai` and `throttle:fetch` limit expensive endpoints; `BusinessPolicy` enforces strict per-user ownership.

---

## 6. Local Setup Guide

### Prerequisites
- **PHP 8.2+** with `pdo_mysql`, `mbstring`, `gd`, `zip`, `curl`, `openssl`
- **Composer**
- **Node.js 18+** & **npm**
- **MySQL 8+**

### Installation

```bash
# 1. Clone the repository
git clone https://github.com/harshmishra21/ai-builds-my-website.git
cd ai-builds-my-website

# 2. Install PHP & frontend dependencies
composer install
npm install

# 3. Create environment file & generate app key
cp .env.example .env
php artisan key:generate
```

Create a MySQL database (default `ai_builds_website`) and update `DB_*` in `.env`, then run:

```bash
# 4. Run migrations, seed sample data, link storage, and build assets
php artisan migrate --seed
php artisan storage:link
npm run build
```

Start the server and queue worker in two terminals:

```bash
# Terminal 1
php artisan serve

# Terminal 2
php artisan queue:work
```

Open **http://127.0.0.1:8000**.

- **Seeded Demo Account:** `demo@aibuildsmywebsite.local` / `password`
- **Seeded Sample Published Site:** `http://127.0.0.1:8000/s/demo-saffron-spice-kitchen`

---

## 7. Getting a Free Gemini API Key

1. Go to [Google AI Studio](https://aistudio.google.com/apikey) and sign in.
2. Click **Create API Key** and copy it.
3. Add it to your local `.env` (never commit `.env`):
   ```env
   MOCK_AI=false
   GEMINI_API_KEY=your_key_here
   GEMINI_MODEL=gemini-2.5-flash
   GEMINI_VERIFIER_MODEL=gemini-2.5-flash
   ```

---

## 8. Environment Variables Reference

| Variable | Default | Description |
| :--- | :--- | :--- |
| `APP_NAME` | `"AI Builds My Website"` | Application display name |
| `DB_CONNECTION` | `mysql` | Database driver (`mysql`) |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` | MySQL host and port |
| `DB_DATABASE` | `ai_builds_website` | Primary MySQL database |
| `DB_USERNAME` / `DB_PASSWORD` | `root` / *(empty)* | MySQL credentials |
| `QUEUE_CONNECTION` | `database` | Queue driver for ingestion & generation jobs |
| `MOCK_AI` | `false` | Set `true` for deterministic offline fixtures without an API key |
| `GEMINI_API_KEY` | *(empty)* | Google Gemini API key (keep secret in `.env`) |
| `GEMINI_MODEL` | `gemini-2.5-flash` | Gemini model used for OCR, extraction & generation |
| `GEMINI_VERIFIER_MODEL` | `gemini-2.5-flash` | Model used for second-pass fact verification |
| `SEARCH_PROVIDER` | `none` | Web search provider: `none`, `serper`, `tavily`, or `google` |
| `SEARCH_API_KEY` | *(empty)* | API key for the configured search provider |
| `SEARCH_GOOGLE_CX` | *(empty)* | Programmable Search Engine ID (when `SEARCH_PROVIDER=google`) |
| `LINK_FETCH_TIMEOUT` | `12` | HTTP timeout in seconds for external links |
| `LINK_FETCH_MAX_BYTES` | `2097152` | Max response body size per fetched URL (2 MB) |
| `MAX_UPLOAD_KB` | `10240` | Max file upload size in KB (10 MB) |

---

## 9. Offline Demo Mode (`MOCK_AI=true`)

Set `MOCK_AI=true` in `.env` to run the complete pipeline offline without any API keys. `MockAiProvider` and `CandidateResolver` provide deterministic candidate matches, verbatim pattern extraction, conflict triggering, section generation, regeneration, and publishing.

---

## 10. Running Automated Tests

Create the MySQL testing database configured in `phpunit.xml`:

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS ai_builds_website_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan test
```

Test coverage includes:
- `tests/Unit/FactExcerptVerificationTest.php` — drops AI facts whose excerpts do not appear in source text
- `tests/Unit/ConflictDetectionTest.php` — conflict detection, phone normalization, generation blocking, and remembered resolutions
- `tests/Feature/BlockedSocialHandlingTest.php` — Instagram login-wall handling, `user_provided` URL preservation, inline bio paste, and SSRF IP blocking
- `tests/Feature/CandidateSelectionTest.php` — duplicate-name candidate selection and discarding unchosen candidates
- `tests/Feature/PublishAndSlugTest.php` — slug collision uniqueness, immutable publish snapshots, unpublish/republish, and `BusinessPolicy` isolation
- `tests/Feature/EndToEndPipelineTest.php` — full wizard → confirm → generate → fact edit → outdated flag → regenerate → undo → publish flow + `FactVerifier` checks

---

## 11. Project Structure

```text
app/
├── Contracts/AiProvider.php
├── Http/
│   ├── Controllers/          # Auth, Dashboard, Wizard, ConfirmFacts, Editor, Publish, PublicSite
│   └── Requests/             # Form Request validation classes
├── Jobs/                     # GatherBusinessDataJob, GenerateWebsiteJob
├── Models/                   # Business, Source, Candidate, Fact, FactConflict, Section, ...
├── Policies/                 # BusinessPolicy (per-user isolation)
└── Services/
    ├── Ai/                   # GeminiProvider, MockAiProvider
    ├── Ingestion/            # SourceIngestor, FileReader, LinkFetcher, WebSearchService, CandidateResolver
    ├── Facts/                # FactExtractor, ConflictDetector
    ├── Generation/           # SiteGenerator, SectionRegenerator, FactVerifier
    └── Publishing/           # Publisher
resources/
├── css/app.css               # Overstory Daylight/Dusk tokens & Tailwind setup
├── js/app.js                 # Alpine.js, GSAP ScrollTrigger & Lenis smooth scroll
└── views/
    ├── landing.blade.php     # Studio landing page
    ├── dashboard/            # User business dashboard
    ├── wizard/               # Steps 1–4 (create, candidates, progress, confirm)
    ├── editor/               # Split-view editor, preview iframe, facts, media & publish panels
    └── site/show.blade.php   # 4 responsive public site themes + JSON-LD
```

---

## 12. Related Documentation

- [DECISIONS.md](DECISIONS.md) — Architectural trade-offs, cut scope, and future roadmap.
- [DEMO_SCRIPT.md](DEMO_SCRIPT.md) — 5-minute live presentation walkthrough covering both a clean flow and all edge cases.

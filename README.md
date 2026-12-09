# AI Builds My Website

Turn whatever a local business owner already has — a business name, city, PDF brochure, CSV/XLSX price list, photos, Google Maps link, or social profiles — into a **fact-verified, multi-section website** ready to edit and publish at `/s/{slug}`.

**Golden Rule:** *Never invent facts.* Every generated claim traces back to a verified row in the `facts` table with a source and verbatim excerpt.

---

## Architecture

```mermaid
flowchart LR
    U[User Inputs: Files, Links, Name + City] --> CR[CandidateResolver]
    CR -->|Disambiguation| W2[Step 2: Pick Candidate / Manual]
    W2 --> Q[(Database Queue)]
    Q --> ING[GatherBusinessDataJob]
    ING --> FR[FileReader: PDF / XLSX / CSV / Vision OCR]
    ING --> LF[LinkFetcher: SSRF-safe + Blocked Social Guard]
    ING --> WS[WebSearchService: Serper / Tavily / Google / Skip]
    FR & LF & WS --> FE[FactExtractor + Verbatim Excerpt Check]
    FE --> CD[ConflictDetector]
    CD --> CONF[Step 4: Confirm Facts + Resolve Conflicts]
    CONF --> SG[SiteGenerator: Confirmed Facts Only]
    SG --> FV[FactVerifier Pass]
    FV --> ED[Step 6: Split-View Editor + Regenerate + Undo]
    ED --> PUB[Publisher: Snapshot to published_versions]
    PUB --> LIVE[/s/slug Public SEO Site/]
```

---

## Tech Stack

- **Backend:** Laravel 11 (PHP 8.2+), MySQL 8+, Database Queue Driver
- **Frontend:** Blade + Tailwind CSS + Alpine.js + Vite + GSAP (ScrollTrigger) + Lenis
- **AI:** Google Gemini via REST (`AiProvider` interface → `GeminiProvider` or deterministic offline `MockAiProvider`)
- **File Parsing:** `smalot/pdfparser` (PDF), `phpoffice/phpspreadsheet` (XLSX/CSV), Gemini Vision OCR (images & scanned PDFs)
- **Web Scraping:** Laravel HTTP Client + `symfony/dom-crawler` with SSRF IP filtering

---

## Setup Steps

### 1. Prerequisites
- PHP 8.2+ with `pdo_mysql`, `mbstring`, `gd`, `zip`, `curl`, `openssl`
- Composer
- Node.js 18+ & npm
- MySQL 8+

### 2. Install Dependencies
```bash
composer install
npm install
```

### 3. Configure Environment
```bash
cp .env.example .env
php artisan key:generate
```
Create a MySQL database (default `ai_builds_website`) and update `DB_*` in `.env`.

### 4. Migrate, Seed & Build Assets
```bash
php artisan migrate --seed
php artisan storage:link
npm run build
```
*(Optional during active frontend development: run `npm run dev` instead of `npm run build`.)*

### 5. Run the App & Queue Worker
In separate terminals:
```bash
php artisan serve
php artisan queue:work
```
Open `http://127.0.0.1:8000`.

Seeded demo login (if you ran `--seed`):
- **Email:** `demo@aibuildsmywebsite.local`
- **Password:** `password`
- **Seeded Public Example:** `http://127.0.0.1:8000/s/demo-saffron-spice-kitchen`

---

## Getting a Free Gemini API Key

1. Visit [Google AI Studio](https://aistudio.google.com/apikey) and sign in with your Google account.
2. Click **Create API Key** and copy the key.
3. Paste it into `.env` as `GEMINI_API_KEY=...` and ensure `MOCK_AI=false`.

---

## Environment Variables

| Variable | Default | Purpose |
| --- | --- | --- |
| `APP_NAME` | `"AI Builds My Website"` | Application display name |
| `DB_CONNECTION` | `mysql` | Database driver (`mysql`) |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` | MySQL host & port |
| `DB_DATABASE` | `ai_builds_website` | Primary MySQL database |
| `DB_USERNAME` / `DB_PASSWORD` | `root` / *(empty)* | MySQL credentials |
| `QUEUE_CONNECTION` | `database` | Queue driver for ingestion & generation jobs |
| `MOCK_AI` | `false` | Set `true` for deterministic offline fixtures without an API key |
| `GEMINI_API_KEY` | *(empty)* | Google Gemini API key (keep secret, never commit) |
| `GEMINI_MODEL` | `gemini-2.5-flash` | Gemini model used for OCR, extraction & generation |
| `GEMINI_VERIFIER_MODEL` | `gemini-2.5-flash` | Model used for the second-pass fact verifier |
| `SEARCH_PROVIDER` | `none` | Web search provider: `none`, `serper`, `tavily`, or `google` |
| `SEARCH_API_KEY` | *(empty)* | API key for the chosen search provider |
| `SEARCH_GOOGLE_CX` | *(empty)* | Programmable Search Engine ID (only if `SEARCH_PROVIDER=google`) |
| `LINK_FETCH_TIMEOUT` | `12` | HTTP timeout (seconds) for external links |
| `LINK_FETCH_MAX_BYTES` | `2097152` | Max response body bytes fetched per URL (2 MB) |
| `MAX_UPLOAD_KB` | `10240` | Max upload size per file in KB (10 MB) |

---

## Offline / Test Mode (`MOCK_AI=true`)

Set `MOCK_AI=true` in `.env` to run the entire wizard, extraction, conflict resolution, generation, regeneration, and publishing workflow offline without any Gemini or Search API keys. `MockAiProvider` deterministically extracts facts present in uploaded files/text and builds sections strictly from confirmed facts.

---

## Running Tests

Ensure a MySQL testing database exists (`ai_builds_website_testing`, configured in `phpunit.xml`):

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS ai_builds_website_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan test
```

Included test suites cover:
- Server-side verbatim excerpt verification (`FactExcerptVerificationTest`)
- Conflict detection, phone normalization, and blocking generation (`ConflictDetectionTest`)
- Blocked social link recovery & SSRF protection (`BlockedSocialHandlingTest`)
- Candidate disambiguation & discarding unchosen candidates (`CandidateSelectionTest`)
- Immutable publish snapshots, unpublish/republish, slug collisions, and user policies (`PublishAndSlugTest`)
- Full end-to-end wizard → confirm → generate → edit → regenerate → undo → publish flow (`EndToEndPipelineTest`)

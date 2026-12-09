# 5-Minute Demo Walkthrough Script (`DEMO_SCRIPT.md`)

**Preparation (before starting the 5-minute clock):**
1. Ensure MySQL is running and migrations/seeds are applied (`php artisan migrate:fresh --seed`).
2. Start the server and queue worker:
   - Terminal 1: `php artisan serve`
   - Terminal 2: `php artisan queue:work`
3. For an offline/deterministic demo, set `MOCK_AI=true` in `.env` (or provide a real `GEMINI_API_KEY` with `MOCK_AI=false`).
4. Prepare two small test files on your Desktop:
   - `cafe-menu.csv` containing:
     ```csv
     Item,Price
     Filter Coffee,INR 60
     Masala Dosa,INR 140
     ```
   - `brochure.txt` (or `.pdf`) containing:
     `Sunrise Dental Studio in Pune. Call +91 98200 77777. Hours: Mon-Sat 10 AM - 7 PM. Services: Teeth Cleaning, Dental Implants.`

---

## Part 1: Clean Business Flow (0:00 – 2:00)
*Goal: Show landing page, seeded example, and a clean end-to-end build.*

1. **0:00 – 0:30 | Landing Page & Seeded Example**
   - Open `http://127.0.0.1:8000`. Scroll briefly to show the dark-first orange/amber design, GSAP reveals, marquee, and Truth Pipeline cards.
   - Click **Open live example ↗** on `Saffron Spice Kitchen (Demo)` (`/s/demo-saffron-spice-kitchen`) to show a published, responsive, SEO-tagged public site (view source or mention JSON-LD `LocalBusiness`).

2. **0:30 – 1:15 | Sign In & Start Clean Business**
   - Sign in with `demo@aibuildsmywebsite.local` / `password` (or register a new user).
   - Click **+ New Business Website**.
   - Enter Name: `Malgudi Filter Coffee`, City: `Mysuru`.
   - Drag and drop `cafe-menu.csv` and paste notes:
     `Traditional filter coffee & breakfast in Mysuru. Open Daily 7:00 AM - 9:00 PM. Phone: +91 98450 11223. Address: 14 Sayyaji Rao Road, Mysuru.`
   - Submit → on Step 2, pick the matching candidate (or choose **None of these** to use strictly your files) → watch Step 3 live checklist (`Reading files`, `Fetching links`, `Searching the web`, `Extracting facts`) complete.

3. **1:15 – 2:00 | Confirm, Generate & Publish**
   - On Step 4 (**Confirm Facts**), point out the **source label** and **verbatim supporting excerpt** under every fact, and notice missing sections (like `testimonials`) in **Needs your input** (leave skipped).
   - Click **Confirm Facts & Generate Website →**.
   - In the Editor: notice Testimonials and Gallery are cleanly hidden (`No data`) rather than filled with fake reviews or stock images. Switch theme to **Warm Classic**, click **Publish Site Now**, and open `/s/malgudi-filter-coffee-mysuru`.

---

## Part 2: Edge Cases Showcase (2:00 – 5:00)
*Goal: Deliberately demonstrate (a) duplicate-name candidates, (b) conflicting phone numbers, and (c) a blocked Instagram link with manual paste.*

1. **2:00 – 2:45 | (a) Duplicate-Name Candidate Disambiguation**
   - Click **+ New Business Website**.
   - Enter Name: `Sunrise Dental` and **leave City blank** on purpose.
   - Add Link: `https://www.instagram.com/sunrisedentalpune/`
   - Upload `brochure.txt` (which has phone `+91 98200 77777`).
   - Click **Continue & Find Matches →**.
   - **Point out Step 2:** The app displays multiple candidates (`Sunrise Dental` in Pune vs `Sunrise Dental (West Branch)` in Mumbai) and explicitly asks **"Your city was not specified — which city is your business in?"**
   - Enter `Pune`, select the first candidate (`phone: +91 98200 11223`), and click **Start Gathering Data →**.

2. **2:45 – 3:30 | (c) Blocked Instagram Link Recovery**
   - On Step 3 (`Sources Status`), highlight that Instagram returned a login wall / 403 and was cleanly marked **`blocked`** with the friendly message:
     *"Instagram doesn't allow automatic reading. Paste your bio / about text here instead, or upload a screenshot."*
   - Proceed to **Review & Confirm Facts**.
   - Notice the `social_instagram` URL was STILL preserved as a `user_provided` link fact!
   - In the amber **Source Blocked Scraping** card, paste:
     `Cosmetic & preventive dentistry in Pune. Email: hello@sunrisedentalpune.example`
     (optionally attach a screenshot image to show Vision OCR) and click **Extract Facts from Paste / Screenshot**.

3. **3:30 – 4:15 | (b) Conflicting Phone Numbers Resolution**
   - Scroll to the **Action Required: Sources disagree on phone** box:
     - Option 1: `+91 98200 11223` (from Verified Listing)
     - Option 2: `+91 98200 77777` (from `brochure.txt`)
   - Mention that generation is blocked until conflicts are resolved. Select `+91 98200 77777` (or **Use both values**), confirm the remaining facts, and click **Confirm Facts & Generate Website →**.

4. **4:15 – 5:00 | Fact Edit → Outdated Detection → Regenerate → Publish Snapshot**
   - In the Split-View Editor, go to the **Facts** tab, edit the phone number, and save.
   - Point out that the **Contact** section automatically receives an **Outdated** badge because its `used_fact_ids` linked to that fact.
   - Click **Regenerate**, show the updated preview, switch between **Desktop / Tablet / Mobile**, and click **Publish Site Now** to create v1 live.
   - Edit a hero headline in the editor *without* republishing, refresh `/s/{slug}` to prove the live snapshot stays untouched until you click **Republish**.

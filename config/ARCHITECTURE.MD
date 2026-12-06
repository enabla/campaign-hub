# System Architecture & AI Coding Guardrails

## 1. Tech Stack & Hosting Environment
- **Framework:** Laravel 11.x, PHP 8.3, MariaDB, Filament v3.x, Blade + Alpine.js + Tailwind CSS (compiled via Vite locally; static assets served from `public/`).
- **Production Environment:** Shared cPanel hosting (no SSH/CLI access on server).
  - Configure a dedicated disk `campaign_uploads` pointing directly to `public_path('uploads')` with URL `/uploads` (avoids symlink issues on shared hosting).
  - Keep database migrations clean and idempotent so they run cleanly locally and export reliably to phpMyAdmin if needed.

## 2. Core Domain Rules
1. **Incumbent vs. Aspirant Mode:**
   - Controlled globally via `campaign_settings.candidate_mode` (`incumbent` | `aspirant`).
   - `incumbent`: highlights Before & After Project Showcase and track-record metrics.
   - `aspirant`: hides Before & After project links/sections and elevates Vision, Manifesto Sectors, and Candidate Bio.
2. **Bilingual Engine (`EN | SW`) with Human-in-the-Loop AI Translation:**
   - Public navbar includes an `EN | SW` toggle (`GET /lang/{locale}`, stored in session/cookie).
   - Dynamic models (`sectors`, `posts`, `projects`, `hero_slides`) store `*_en` and `*_sw` fields plus `sw_status` (`none`, `pending_ai`, `needs_review`, `approved`).
   - Helper `$model->trans('field')`: returns `*_sw` ONLY when `app()->getLocale() === 'sw'` AND `sw_status === 'approved'` (and non-empty); otherwise falls back to `*_en`.
   - AI translation injects `translation_glossaries` to enforce authentic Kenyan political/agricultural Kiswahili phrasing.
3. **Intuitive, Media-Rich Blog & Living Manifesto Frontend:**
   - **Motivating Hero Section:** Dynamic `hero_slides` (supports high-impact photo, uploaded MP4 video, or YouTube embed with fast-loading mobile poster thumbnail, bold headline, subtext, and primary/secondary CTAs).
   - **Normal Navbar + "More Sectors ▾" Mega-Menu:** Primary links (`Home`, `Manifesto`, `Projects` [if incumbent], `Blog & Updates`, `Share Your Views`, `EN|SW`) + `More Sectors ▾` grouped dropdown (`Agriculture`, `Infrastructure`, `Social Services`, `Economy`) populated from `sectors`.
   - **Sectioned Blog & Modular Media Attachments:** Blog posts (`posts`) support card media (`image`, `video_file`, `video_embed`) and repeatable `content_blocks` (`text`, `image`, `gallery`, `video_file`, `video_embed`, `quote`) so media can be attached in any section at any time.
4. **Geographic Hierarchy (`Wards` → `Villages`):**
   - Every `ward` contains multiple `villages` (sub-locations/polling areas).
   - Public citizen feedback forms allow selecting a `ward` and optionally narrowing down to a `village` (or typing a village name if unlisted).
   - Field coordinators, meetings, interest groups, and social events link to both `ward_id` and `village_id` for hyper-local tracking.
5. **Role-Based Field Campaigner Hierarchy (`users`):**
   - `leader` & `pa` (Personal Assistant): Full access to all modules, settings, campaigner registration, AI tools, and social event resolution.
   - `regional_coordinator`: Manages assigned wards (`assigned_ward_ids` JSON or pivot), views ward-level summaries, and logs meetings/events/views.
   - `ward_coordinator`: Scoped to their assigned `ward_id`; can register `village_mobilizer` accounts in their ward and log meetings, interest groups, social events, and citizen views.
   - `village_mobilizer`: Scoped to their assigned `ward_id` and `village_id`; focused mobile-friendly Filament access to capture grassroots citizen views, village meetings, and urgent village social events (burials, harambees).
6. **PA Urgent Social Events Envelope Counter (`topbar` Badge + One-Click Resolve):**
   - Rendered in the Filament top navigation bar (`PanelsRenderHook::TOPBAR_END` or `USER_MENU_BEFORE`) for `leader` and `pa` roles using a Livewire component (`UrgentEventsEnvelope`).
   - Displays an **envelope icon with a live unread/unresolved count badge** for `social_events` where `is_resolved = false` AND (`urgency IN ('critical', 'high')` OR `is_vip_or_high_impact = true`).
   - Clicking the envelope opens a clean slide-over/dropdown listing each urgent event (event type, deceased/host name, ward + village, date, expected attendance, and submitting campaigner) with a **"Mark Resolved"** button (`is_resolved = true`, `resolved_by = auth()->id()`, `resolved_at = now()`) that immediately reduces the counter.
   - Also triggers a Filament database notification to `leader` and `pa` users whenever a campaigner logs a `critical` or `high` urgency event.
7. **Privacy & AI Guardrails:**
   - `citizen_views`, `interest_groups`, `campaign_meetings`, `meeting_action_items`, and `social_events` are strictly internal—NEVER exposed on public routes.
   - **STRICT PII STRIPPING:** Never send `citizen_name`, `phone`, `leader_phone`, or `family_or_host_contact` to external LLM APIs (`App\Services\AI\LlmClient`).

## 3. Coding & Output Rules for AI Assistants
- Follow Laravel 11 conventions (`casts()` method, Form Requests, rate limiting + honeypot on public POST routes).
- Enforce Filament query scoping (`getEloquentQuery()`) on `CitizenViewResource`, `CampaignMeetingResource`, `SocialEventResource`, and `InterestGroupResource` so `ward_coordinator` and `village_mobilizer` users only view/manage records within their assigned territory.
- When asked to implement a phase, output ONLY new or modified files with exact file paths—do not rewrite unrelated files.
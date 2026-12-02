# LP-01 — Pre-Flight & Landing Page Audit

**Task:** LP-01 — Landing page `/` website publik SMA Terpadu Al-Mu'min  
**Mode:** Read-only audit (no source-code, DB, config, or deployment changes)  
**Date:** 2026-12-01 (Asia/Jakarta context from repo)  
**Auditor:** AI agent (safe-audit / landing-page-refactor skill context)

## Scope & Constraints

- Audited only homepage/public-landing concerns and their shared dependencies as read-only evidence.
- Did **not** modify source code, database, server config, auth/session, Profil/Informasi pages, SPMB module, CBT module, dashboards, or deployment.
- Inspected `app/Views/layouts/public.php` as shared dependency; **no changes made**.
- Did not run commands that reset/delete/overwrite local changes.

## Preflight (evidence)

| Check | Result |
|---|---|
| Branch | `main` (`git branch --show-current`) |
| `git status --short` | ` D visual/jadwal_baru.png`, ` D visual/style_bank_soal.png`, ` D visual/view_leger_nilai.png`, `?? .agents/`, `?? AGENTS.md`, `?? refactor-v2.0/` |
| `git diff --stat` | 3 deleted files under `visual/`, binary deletions only; no tracked source edits before this audit |
| Existing report dir | `refactor-v2.0/reports/` did not exist before audit; created for this report only |

**Note:** The deleted `visual/*` files and untracked `.agents/`, `AGENTS.md`, `refactor-v2.0/` are pre-existing local working-tree state. They were not modified by this audit.

## Documents Read (required)

- `AGENTS.md` (root)
- `refactor-v2.0/AGENTS.md`
- `refactor-v2.0/docs/ai-refactor/00-START-HERE.md`
- `docs/design.md`
- `refactor-v2.0/docs/design.md`
- `refactor-v2.0/docs/ai-refactor/tasks/LP-01-LANDING-PAGE.md`
- `.agents/skills/safe-audit/SKILL.md`
- `.agents/skills/landing-page-refactor/SKILL.md`
- `refactor-v2.0/docs/ai-refactor/06-REFERENCES.md`
- `refactor-v2.0/docs/ai-refactor/04-WORKFLOW-AND-OUTPUT.md`

## Files Inspected (application/source evidence)

- `routes/web.php` — route `/` → `Site\HomeController@index` (L51).
- `app/Controllers/Site/HomeController.php` — homepage data assembly, CMS/fallback logic, meta/JSON-LD.
- `app/Controllers/Site/SiteController.php` — shared render/sharedData, nav, hero/menu hero, maintenance, flash, breadcrumbs, SEO defaults.
- `app/Views/site/home.php` — homepage markup (492 lines).
- `app/Views/site/_post-card.php` — shared post card partial used by homepage news.
- `app/Views/layouts/public.php` — shared public layout (369 lines); header/nav/drawer/search/footer/SEO/theme override.
- `public/assets/css/site.css` — public CSS (2854 lines); homepage and shared selectors audited.
- `public/assets/js/site.js` — drawer/search/dropdown/hero slider/hash scroll (239 lines).
- `app/Core/SchoolProfile.php` — profile/SPMB/media helpers and fallbacks.
- `app/Core/MenuHero.php` — menu hero fallback behavior.
- `app/Core/Settings.php` — settings/palette/maintenance/theme.
- `app/Services/ContentSanitizer.php` — excerpt/plain-text/sanitize behavior.
- `app/Repositories/PostRepository.php`, `PageRepository.php`, `FaqRepository.php` — published/scheduled/nav/search data contracts.
- `public/assets/img/hero/` — fallback hero SVGs present: `hero-cbt.svg`, `hero-informasi.svg`, `hero-kontak.svg`, `hero-profil.svg`, `hero-spmb.svg`.
- `tests/Integration/AuthWebRoutesTest.php` (sampling for test style; no homepage integration test found).

---

## A. Existing Architecture

### Struktur file landing page

| Layer | File | Role |
|---|---|---|
| Route | `routes/web.php:51` | `GET /` mapped to `[HomeController::class, 'index']`. |
| Controller | `app/Controllers/Site/HomeController.php` | Builds homepage view model: profile, welcome, hero title/lead/slides, latest published news/announcements/agenda/gallery, active FAQs, active majors as programs, SPMB state, SEO meta/canonical/OG/JSON-LD. |
| Base controller | `app/Controllers/Site/SiteController.php` | Shared `render()`/`sharedData()`: settings, school profile, SPMB info, nav pages, profile/information nav children, CSRF, user, flash, maintenance, hero resolver, breadcrumbs, default JSON-LD. |
| View | `app/Views/site/home.php` | Homepage sections: hero, hero SPMB status, latest announcement strip, quick access, sekilas sekolah/facts, programs, news, agenda, empty-state, SPMB banner, gallery, FAQ, contact. |
| Partial | `app/Views/site/_post-card.php` | Reusable post card for news/other public listings; used by home news slice. |
| Shared layout | `app/Views/layouts/public.php` | **Shared dependency** for all public pages; contains `<head>` SEO/meta/fonts/CSS/theme override, skip link, maintenance note, header/nav/dropdown/search/mobile drawer, breadcrumbs, main content slot, toast, footer, `site.js`. |
| CSS | `public/assets/css/site.css` | Single public stylesheet. Homepage selectors present (`.hero`, `.hero-slide`, `.quick-grid`, `.facts-strip`, `.post-grid`, `.agenda-list`, `.spmb-banner`, `.gallery-grid`, `.faq-list`, `.contact-layout`, etc.). No `.page-home` namespace. |
| JS | `public/assets/js/site.js` | Shared public interactions: drawer open/close, search panel, desktop dropdown toggle, toast close, sticky header scroll state, hero slider autoplay/keyboard/pause, hash scroll. |
| Media | `public/assets/img/hero/*.svg` | Default hero/fallback SVGs used by quick items and MenuHero fallback. Dynamic slide/gallery/post covers come from CMS/media paths via `SchoolProfile::mediaUrl/versionedMediaUrl`. |

### Alur data dan dependensi

1. **Request**: `GET /` → `HomeController::index`.
2. **Profile/settings**: `SchoolProfile::all()`, `Settings` values (`home_welcome`, `home_hero_title`, `home_hero_lead`, etc.).
3. **Content repositories** (published/scheduled only): `PageRepository::findByPath('/profil/sambutan-kepala-sekolah')`, `PostRepository::latest('news',6)`, `latest('announcement',4)`, `upcomingAgenda(4)` fallback `latest('agenda',4)`, `latest('gallery',6)`, `FaqRepository::active('spmb',6)`.
4. **Programs**: `MajorRepository::active()` mapped to name/code; only active majors shown.
5. **Hero slides**: `heroSlides()` builds slides from available data/fallbacks; uses CMS/media URLs and sanitized/excerpted text.
6. **Render**: `$this->render('home', [...], 200)`; `SiteController::sharedData()` injects layout globals (`spmb`, nav, hero, CSRF, user, maintenance, SEO, JSON-LD).
7. **Layout output**: `layouts/public.php` renders global shell and echoes `$content`.
8. **Client behavior**: `site.js` initializes slider only where `[data-hero-slider]` has >=2 `[data-slide]`.

### Integrasi yang harus dipertahankan

- **CMS/content**: posts/pages/FAQ/gallery/majors/settings/school profile are live sources; empty states/fallbacks must remain truthful.
- **SPMB**: `SchoolProfile::spmb()` drives CTA labels/hrefs/status/period in hero strip and SPMB banner; must not change routing/logic.
- **Shared layout**: header, nav, search, drawer, footer, theme override, JSON-LD/SEO shell are shared by other public pages.
- **Routes/slugs**: `/`, `/profil`, `/spmb`, `/spmb/daftar`, `/spmb/status`, `/berita`, `/pengumuman`, `/agenda`, `/galeri`, `/faq`, `/kontak`, `/cbt` references must remain valid.
- **Accessibility/security**: escape via `$e`, ContentSanitizer for excerpts/body-derived text, CSRF in layout/forms elsewhere, no secret exposure.

---

## B. Audit UI/UX

### Kondisi desain saat ini

- **Visual tone:** “Kampus Hijau Editorial” in `site.css` header comment; palette uses forest/paper/gold tokens, Sora + Plus Jakarta Sans, light paper backgrounds, rounded cards, strong green hero/CTA. It is clean and institutional but leans toward a generic modern school-template pattern.
- **Hero:** Split grid copy + image slider; eyebrow uses active academic year; includes SPMB status card below hero. Slider has dots/arrows/keyboard/autoplay pause on hover/focus/reduced motion.
- **Information hierarchy:** Announcement strip appears after hero; quick access grid follows; then sekilas sekolah, programs, news, agenda, empty-state fallback, SPMB banner, gallery, FAQ, contact.
- **Mobile:** Responsive breakpoints at 1080px and 760px; nav becomes drawer; hero stacks; grids collapse. Tap targets generally reasonable in mobile rules (`.hero-arrow` 44px at mobile).
- **Content honesty:** Good guardrails — facts/programs/news/agenda/gallery/FAQ/contact rows render conditionally; empty-state exists when no published information.

### Kekurangan visual / UX

| Area | Observation | Evidence | Impact |
|---|---|---|---|
| Hero messaging | Headline is constrained to `max-width: 10ch` and split by last word; long configured titles can feel cramped/awkward. | `site.css:830-839`, `home.php:46-67` | P3 - visual polish/readability on certain content lengths. |
| Visual identity | Quick-access cards use decorative SVGs with dark overlay and similar card treatment; overall section rhythm is predictable card-stack. | `home.php:171-212`, `site.css:1131-1232`, `public/assets/img/hero/*.svg` | P3 - does not fully reach “Modern Islamic Editorial / premium institutional” target; still template-adjacent. |
| Hero slider media | Slider has no explicit `min-height`/fallback aspect handling beyond stage aspect ratio; missing/broken CMS image path would show broken image. | `home.php:93-110`, `site.css:882-918` | P2 - visible content defect if media missing/broken. |
| Program cards | Program cards all link to `/spmb#program` with same CTA text; limited differentiation and no state when many programs. | `home.php:268-289` | P3 - informational but low-detail; acceptable if data limited. |
| Section density | Homepage has many sections; on mobile it becomes long-scroll with repeated card styles. | `home.php` sections 57-518 | P3 - cognitive load; not a bug. |
| Contact section | Contact section repeats CTA to contact page and shows contact card; form is not on home (by design) but “Hubungi sekolah” section has two CTA-like surfaces. | `home.php:462-518` | P4 - minor conversion/layout polish. |

### Masalah responsive (audit by code inspection; no browser run)

- **760px hero actions** become full-width stacked buttons — good for touch. `site.css:3158-3167`.
- **Quick grid** becomes 1 column at 760px with `min-height:144px` — acceptable. `site.css:3238-3244`.
- **Facts strip** becomes 2 columns at 760px; 4 facts fit, but odd counts/long values may create uneven rows. `site.css:3246-3248`, `home.php:230-238`.
- **Agenda item** collapses to date+copy, arrow hidden; good. `site.css:3273-3288`.
- **Header brand subtitle hidden** at 760px; acceptable. `site.css:3142-3144`.
- **Desktop dropdown** opens by hover/focus-within and also click-toggle; mobile drawer duplicates nav links including children — functional, but focus management/trap is limited (see findings).
- **No explicit 360px/320px stress rule** beyond fluid clamps/760px breakpoint; needs browser verification during implementation.

### Rekomendasi desain baru (selaras Modern Islamic Editorial)

1. **Hero editorial:** keep real campus photo/slider, strengthen typographic hierarchy, use calmer spacing and clearer visual anchor; avoid mockup-device look and heavy gradient gimmicks.
2. **Section rhythm:** alternate paper/soft surfaces with intentional whitespace; reduce repetitive card chrome; use editorial dividers/labels consistently.
3. **Program/identity block:** present programs/facts as institutional proof points, only where data exists; avoid invented stats.
4. **CTA discipline:** one primary SPMB action, one secondary exploration action above fold; keep SPMB banner as clear conversion section.
5. **Islamic-institution character:** subtle geometric/line motif, restrained gold accent, high-quality photography treatment; no stock-photo clichés or AI-looking ornaments.
6. **Motion:** keep existing reduced-motion respect; any reveal motion should be subtle and optional.

---

## C. Bug & Technical Findings

Severity scale used: P0-P4 per governance. No P0/P1 confirmed by static audit; items below require implementation-phase validation where noted.

| ID | Severity | Lokasi | Bukti / Reproduksi | Dampak | Rekomendasi |
|---|---:|---|---|---|---|
| LP-01-F001 | P2 | `app/Views/site/home.php:93-110`, `app/Controllers/Site/HomeController.php:97-146` | Hero slide image renders `<img src=...>` directly from `$slide['image']`; no `onerror`/fallback placeholder if CMS file missing or path stale. Repro: set slide media to missing file or remove file from storage/public path; homepage shows broken image. | Broken visual in above-the-fold hero; reduces trust. | Add defensive fallback in view (or normalize in controller) to default hero SVG/media when file URL is empty/unavailable; verify with existing media contract. |
| LP-01-F002 | P2 | `public/assets/js/site.js:19-39,60-129`, `app/Views/layouts/public.php:205-250` | Mobile drawer opens and sets focus to first focusable element, but there is no focus trap and no inert/aria-hidden management for main content/header outside drawer. Search panel also lacks focus trap. Repro (keyboard): open drawer/search, press Tab repeatedly; focus can move behind overlay into page content. | Accessibility barrier for keyboard/screen-reader users; P1 only if confirmed to block core flow on target assistive tech, so classified P2 pending manual test. | Add lightweight focus trap/restore for drawer and search panel; set `aria-hidden`/inert on background where appropriate; retest keyboard-only. |
| LP-01-F003 | P3 | `app/Views/layouts/public.php:176-195`, `public/assets/js/site.js:95-109` | Desktop dropdown button has `aria-expanded` but no `aria-haspopup="true"`/`aria-controls` relationship to menu; click toggle works, hover/focus-within also opens. CSS hides menu via opacity/visibility. | Minor screen-reader semantics gap; keyboard access still partially works via focus-within. | Add `aria-haspopup="menu"` or `true`, `aria-controls`, menu id/role semantics carefully without breaking visual behavior. |
| LP-01-F004 | P3 | `app/Views/site/home.php:57`, `public/assets/css/site.css` (no `.page-home`) | Homepage has no dedicated body/page namespace. LP-01 task expects homepage-scoped styling where possible; current styles are global `.hero`, `.quick-grid`, etc. | Refactor risk: homepage CSS changes may regress other public pages sharing classes. | During implementation, introduce `.page-home` (or equivalent scoped hook) via controller `bodyClass` and scope new/changed homepage rules. Verify no shared-layout change beyond safe class hook if allowed by task; otherwise scope selectors under existing unique structure carefully. |
| LP-01-F005 | P3 | `app/Views/site/home.php:173-209` | Quick access cards use `<img ... alt="">` decorative SVGs inside anchors that already contain text; acceptable. However images are external SVG files loaded as `<img>`; no width/height attributes. | Minor CLS/layout stability risk on slow loads. | Add intrinsic `width`/`height` or CSS aspect sizing; keep decorative alt empty. |
| LP-01-F006 | P3 | `app/Views/layouts/public.php:118,366` | Shared layout uses hardcoded cache-busting query strings (`site.css?v=20261119a`, `site.js?v=20261115c`). | Operational/cache hygiene; not user-facing bug. Future changes may require manual bump and risk stale assets. | If touching these files in implementation, bump versions consistently; consider asset version helper later (backlog, not LP-01 scope creep). |
| LP-01-F007 | P3 | `app/Views/site/home.php:338-356` | Agenda date uses `strtotime` and formats; if `event_start` invalid, it falls back to `--`/empty month but link still rendered. Also agenda item has no visible year/context for far-future/past edge cases. | Minor clarity issue; rare. | Keep defensive fallback; consider including year in accessible text if needed. |
| LP-01-F008 | P4 | `app/Views/site/home.php:420-425`, `app/Views/site/_post-card.php:24-28` | Images have `alt` from CMS cover alt; decorative/fallback placeholders use text in div, not image alt. Good baseline. Gallery/news cards are entire-anchor cards; no redundant "read more" link inside anchor. | Positive observation; no defect. | Preserve this pattern. |
| LP-01-F009 | P2 | `public/assets/css/site.css:3146-3167,3213-3236` | Mobile hero controls/arrows become 44px (good), but dots remain 7px high with small hit area (`.hero-dot` width 7/20px, no padding/min target). At 760px no override. Repro: mobile tap on dots. | Touch accessibility issue for slider pagination. | Increase dot hit target to >=44x44 via padding/pseudo-element while preserving visual size. |
| LP-01-F010 | P3 | `app/Views/layouts/public.php:89-141`, `app/Controllers/Site/HomeController.php:53-83` | SEO/meta/OG/canonical present; homepage sets JSON-LD WebSite+Organization. OG image falls back to logo only when set. No explicit `og:image:alt`, `twitter:image`. | Minor SEO/social completeness gap. | Add safe meta fallbacks if fields available; do not invent images. |

### Audit checks with no confirmed defect

- **XSS/escaping:** Dynamic output in inspected home/layout partial uses `$e()`/`htmlspecialchars`; rich content excerpts use `ContentSanitizer`. No raw echo of untrusted HTML found in homepage path.
- **CSRF:** No homepage POST form; layout provides CSRF token globally. Contact form is on `/kontak`, outside LP-01.
- **Routes:** Homepage links point to existing public routes (`/profil`, `/spmb`, `/cbt`, `/berita`, `/agenda`, `/galeri`, `/faq`, `/kontak`, `/pengumuman`).
- **Dead asset references:** Quick-access SVGs exist under `public/assets/img/hero/`.
- **Reduced motion:** `site.js` checks `prefers-reduced-motion`; CSS has reduced-motion rule at end of file.
- **Empty states:** News/agenda/gallery/program/FAQ/contact/facts have conditional rendering/fallbacks.

---

## D. Refactor Recommendations

### Bagian yang perlu dipertahankan

- **Data contracts & controllers:** `HomeController` data shape, `SiteController::sharedData()`, repository methods, SPMB/profile/settings helpers.
- **Route and URL structure:** all existing hrefs/slugs/canonical paths.
- **Conditional rendering:** hide empty sections; no invented content.
- **Shared layout behavior:** skip link, maintenance note, search, drawer, footer, SEO/JSON-LD, theme override.
- **Accessibility baseline:** semantic landmarks (`header/nav/main/footer`), skip link, aria labels on slider controls, reduced-motion handling.
- **Security posture:** escaping, ContentSanitizer, no secrets/PII exposure.

### Bagian yang perlu diperbaiki (LP-01 eligible)

- **Homepage hero composition:** improve editorial hierarchy, spacing, image treatment, and responsive behavior while keeping slider/data contract.
- **Section rhythm and visual system application:** align with Modern Islamic Editorial direction using existing tokens; avoid introducing conflicting token systems.
- **Slider controls accessibility:** enlarge dot hit targets; confirm arrow/dot contrast on images.
- **Homepage scoping hook:** add safe `.page-home`/body class hook if implementation needs style isolation; confirm it does not affect shared layout contract.
- **Defensive media fallback:** handle missing slide/cover image gracefully.
- **Responsive QA:** verify 360/390/768/1024/1280/1440; long titles, missing images, empty CMS sections.

### Bagian yang perlu dikembangkan ulang (terbatas, homepage-only)

- **Hero visual layout** — likely in `home.php` + `.page-home` scoped CSS; keep data variables and CTA behavior.
- **Quick access / identity strip** — can be redesigned visually, but links/labels must remain truthful and functional.
- **Sekilas sekolah/facts/program presentation** — only if using existing data; no new claims.
- **News/agenda/gallery card presentation** — can refine styles; preserve routes and partial compatibility.

### Risiko regresi

| Risk | Why | Mitigation |
|---|---|---|
| Shared CSS regression | `public/assets/css/site.css` is used by all public pages. | Scope new homepage rules to `.page-home` or very specific homepage selectors; avoid changing shared base classes unless required and regression-tested. |
| Shared layout regression | `layouts/public.php` is shared; LP-01 forbids changing it. | Do not edit layout. If body class hook is needed, evaluate safest no-layout alternative first; if unavoidable, escalate before touching. |
| CMS empty-state regression | Homepage currently hides empty sections. | Test with empty news/agenda/gallery/FAQ/program/facts/profile fields. |
| SPMB CTA regression | SPMB labels/hrefs depend on `SchoolProfile::spmb()`. | Keep CTA variables intact; do not hardcode open/closed state. |
| Slider JS regression | `site.js` is shared and slider initializes by `[data-hero-slider]`. | Keep data attributes/markup contract or update JS compatibly; test reduced motion, keyboard, multiple slides, single slide. |
| Performance regression | Large hero images/animations/fonts can hurt LCP/CLS. | Keep image dimensions/aspect, lazy-load non-LCP media, avoid heavy JS/libs. |

---

## E. Implementation Plan

No implementation started. Plan below is for post-approval LP-01 execution.

| Step | Scope | Files likely touched | Acceptance criteria | Testing |
|---:|---|---|---|---|
| 1 | Baseline capture & scoping hook | `app/Controllers/Site/HomeController.php` (only if adding `bodyClass=>'page-home'`), `app/Views/site/home.php`, `public/assets/css/site.css` | Homepage has isolated scope hook; no visual change yet; other pages unaffected. | `php -l` touched PHP; `git diff --name-only`; quick grep for `.page-home`. |
| 2 | Hero refactor (editorial, responsive, accessible slider controls) | `app/Views/site/home.php`, `public/assets/css/site.css`, maybe `public/assets/js/site.js` only if required for accessibility contract | Hero readable at 360–1440; CTA/SPMB status preserved; slider keyboard/touch/reduced-motion OK; no broken image fallback. | Manual responsive pass; keyboard Tab/Arrow test; browser console clean; Lighthouse/axe if available. |
| 3 | Sekilas sekolah + program/facts + quick access polish | `app/Views/site/home.php`, `public/assets/css/site.css` | Truthful data only; empty states preserved; spacing/typography aligned with Modern Islamic Editorial. | Visual check with populated/empty data scenarios. |
| 4 | News/agenda/gallery/FAQ/contact rhythm and cards | `app/Views/site/home.php`, possibly `app/Views/site/_post-card.php` **only if impact confirmed safe for other listings**; `public/assets/css/site.css` | Existing links/slugs intact; cards readable; section hierarchy clear; no regression on other pages using `_post-card`. | Check `/berita`, `/pengumuman`, `/agenda` card rendering if `_post-card` touched. |
| 5 | Final QA & hardening | Touched files only | No console errors; no broken links/assets; responsive pass; PHP lint clean; tests recorded. | `php -l` on touched PHP; `vendor/bin/phpunit` (NOT RUN if env not prepared — record truthfully); `git diff --check`; manual smoke. |

### Acceptance criteria (task-level)

- Homepage `/` looks intentional and professional on desktop/mobile.
- No regression to routes, CMS data display, SPMB flow, auth/session, or shared public pages.
- No invented school facts/stats/testimonials.
- `git diff --name-only` limited to approved LP-01 files.
- Tests/statuses reported as PASS/FAIL/NOT RUN with evidence.

---

## F. Final Assessment

### Apakah landing page siap masuk tahap implementasi?

**Siap masuk tahap implementasi LP-01 dengan syarat kontrol ketat**, bukan implementasi bebas.

- Scope is clear: homepage-only, shared layout read-only dependency.
- Data flow is understandable and mostly defensive.
- No confirmed P0/P1 found in this static audit.
- Main risks are shared-CSS/shared-JS regression and accessibility gaps that should be handled during implementation.

### Blocker yang harus diselesaikan / dikunci sebelum implementasi

1. **Scope lock:** confirm whether `bodyClass` hook in `HomeController` is allowed (controller is in LP-01 allowed set) and that `layouts/public.php` remains untouched. This is needed for safe CSS scoping.
2. **Shared partial decision:** decide whether `_post-card.php` may be changed; if changed, regression-check all public listing pages because it is shared.
3. **Visual baseline capture:** capture current desktop/mobile screenshots before editing (implementation phase) for before/after evidence.
4. **Test environment readiness:** verify local PHP/PHPUnit/DB test config before claiming test pass/fail; do not point tests to production.
5. **Content/data snapshot:** confirm representative CMS data exists for hero/news/agenda/gallery/FAQ/program states, or test empty/populated states deliberately.

### Recommended implementation order

1. Add homepage scoping hook (`.page-home`) with zero visual delta.
2. Refactor hero + slider accessibility/hit targets + image fallback.
3. Refactor sekilas/facts/program/quick-access with truthful CMS data.
4. Refactor lower sections (news/agenda/SPMB banner/gallery/FAQ/contact) with shared-partial caution.
5. Responsive/a11y/performance smoke, PHP lint, PHPUnit/full checks as available, diff scope audit, report.

---

## Evidence Commands / Method

- Read-only inspections: `git status --short`, `git branch --show-current`, `git diff --stat`, `Get-Content`, `rg`, `Get-ChildItem`.
- No PHP lint/PHPUnit/browser/Lighthouse executed during this audit because task requested audit/report only and environment/runtime verification was not requested as execution step; statuses for those are **NOT RUN**.
- No application files modified; report written only to `refactor-v2.0/reports/LP-01-PREFLIGHT-AUDIT.md`.

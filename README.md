# AAMET Blocks Theme (`aamet-blocks`)

WordPress Full-Site Editing (FSE) block theme for Arutguru Acchuthadasar Musical & Educational Trust (`aametngopy.org.in`).

## Where do I edit what?

| Content Home | What Lives Here | Pages / Screens |
|---|---|---|
| **1. Page Blocks (Block Editor)** | Headings, paragraphs, leads, chips, impact cards, story prose, certificates, FAQs, contact tiles, policies, sitemap lists, course details | Home, About (Vision & Mission, Authorities), Academics (Programmes, 8 Courses, Admission), Contact, Donate, Policies, Sitemap |
| **2. wp-admin CPT Menus & AAMET Order** | Hero Slides, Gurus, Faculty, Notices, Activities, Gallery Albums, Folders, Documents, Donate Photos, Facilities + drag-and-drop ordering | Home, About Bio, Faculty, Facilities, Activities, Notifications, Gallery, Library, Archives, Publications, Inclusion, Learn-Swayam, Donate photos |
| **3. Block Sidebar (`InspectorControls`)** | Display-only settings: notice category/limit/order, activity status bucket/search toggle, explorer tree/default folder, gallery mode/default category, people variant/order, hero masthead/autoplay/dots/arrows, stats columns/icons, donate tiers/custom/QR/receipt line | Any page containing an `aamet/*` block (select the block in the editor) |
| **4. Site Settings Tabs** | Trust Identity (names, reg nos, logos, mottos), Contact (phones, WhatsApp, emails, address, map), Social Links, Donation (bank, UPI VPA, QR), Page Controls + Type sizes | Site-wide Header, Footer, Rail, Enquiry/Feedback forms, Donate transfer card, Masthead & Reg. No. scales |

## Owner Overrides & Locks
- **Donate layout**: All 5 Donate sections (`.dn-hero`, `#impact`, `#story`, `#certificates`, `#faq`) are full-bleed (`100vw`) with inner `.wrap` constraint, uniform section rhythm, `16/11` impact card covers, and equal-height card rows. Never revert to contained white-margin cards.
- **Masthead home link**: Both the inner white masthead (`.brand-a`) and home hero overlay (`.hero-mast`) wrap logos + 3-line name stack + reg captions in a single `<a>` to `pll_home_url(aamet_current_lang())`.
- **Title & body sizing**: All masthead/caption sizes are owner-controlled via **Site Settings → Page Controls → Type sizes**, per-page heading/body/small scales via **Page Controls** (`--pg-h`, `--pg-b`, `--pg-s`), and per-element title colors/shadows via **Title Colors & Shadows** (`title_styles`: `home.ta/en/hi/reg_l/reg_n` and `inner.mottos/ta/en/hi/reg_l/reg_n`, emitted as `--tf-{group}-{el}-c` / `--tf-{group}-{el}-sh`). Never hardcode-revert.
- **Title Shadow Mapping (`0–100`)**: `0` emits `none`. `s > 0` emits a two-layer shadow `0 1px {round(2*s/100)}px rgba(0,0,0,{0.70*s/100}), 2px 3px {round(5*s/100)}px rgba(0,0,0,{0.56*s/100})` (default `80` for hero titles = `0 1px 2px rgba(0,0,0,0.56), 2px 3px 4px rgba(0,0,0,0.45)`, default `0` for hero reg & inner masthead).
- **Tab pages**: subnav → content rhythm = `1.6rem` (`25.6px`) via `.content` flex gap (`1.2rem` / `19.2px` inside `.gl-wrap`); never insert empty paragraphs/spacers between tab row and content; empty blocks collapse automatically.
- **Gallery nesting**: children live only under parent; roots auto-place by date; folder = album with children.
- **Home section order**: 1 hero + ticker → 2 President's Desk + 3 notice columns → 3 `aamet/gallery-slider` → 4 The Gurus strip → 5 Programmes Offered + admissions band → 6 Faculty strip + Learn-Swayam tiles → 7 From the Gallery → 8 Inclusion → 9 stats band → 10 Heritage, Music & Archives tiles → 11 Vision & Mission (6 tiles) → donate band + footer.
- **gallery-slider**: autoplay never pauses on hover; no captions on cards; click any card = its album; drag = slide.
- **Donate method URLs (`?amount=` contract)**: Clicking `UPI`, `Bank transfer`, or `Card / NB` (or the bottom `Donate ₹N securely` button) navigates to `/donate/upi/`, `/donate/bank-transfer/`, or `/donate/card/` (and Polylang TA/HI equivalents) with `?amount=<int>` (`>= 1`). Bank/UPI/QR data remains in **Site Settings → Donation** (rendered on the dedicated method pages in the next phase).
- **Donate editability**: Donate trio (`/donate/` Money, `/donate/food/` Food, `/donate/pooja-items/` Pooja items) = 100% native blocks (`aamet/donate-tabs`, `core/cover`, `core/details`, `aamet/donate-panel`, `aamet/food-pledge`); never re-seed as HTML or shortcodes.
- **Correct Hindi Trust name**: `अरुट्गुरु अच्चुतदासर संगीत एवं शैक्षिक ट्रस्ट` (owner override 2026-12; `direction/aamet-reference.html` retains old spelling and must never be restored from).

## Query & Integration Contracts

### Activities → Gallery Album Link Contract (Phase 5 → Gallery Phase)
- Past activity cards and detail modals in `aamet/activity-list` link to the localized Gallery page with query parameter:
  - `/gallery/?album=<album-slug>` (EN)
  - `/ta/gallery-ta/?album=<album-slug>` (TA)
  - `/hi/gallery-hi/?album=<album-slug>` (HI)
- `<album-slug>` comes from the linked `aamet_album` post's `post_name` (or `_aamet_seed_id` fallback if unpublished).
- Until the Gallery phase publishes `/gallery/`, `/gallery/?album=<album-slug>` returns HTTP `404` for visitors (expected on staging). The Gallery phase must read `?album=` to open/highlight that album directly.

### Learn-Swayam Explorer Deep-Link Contract (Phase 8)
- `aamet/explorer` supports `?folder=<key>` query deep-links on:
  - `/learn-swayam/?folder=<key>` (Modules: `sw-m-beg`, `sw-m-int`)
  - `/learn-swayam/recordings/?folder=<key>` (Recordings: `sw-r-voc`, `sw-r-ins`)
  - `/learn-swayam/lectures/?folder=<key>` (Lectures / Demonstrations: `sw-l-dem`, `sw-l-lec`)
  - `/learn-swayam/collections/?folder=<key>` (Collections: `sw-c-colA`, `sw-c-colB`, `sw-c-colC`, `sw-c-colD`)
- Invalid or absent `?folder=` keys fall back cleanly to the explorer root.

### Library Explorer Deep-Link Contract (Phase 7)
- `aamet/explorer` supports `?folder=<key>` query deep-links on:
  - `/library/?folder=<key>` (Tamil Music, e.g. `ta-tolkappiyam`, `ta-thirumurai`, `ta-thiruppugazh`, `ta-trinity`, `ta-siddhargal`, `ta-masthan`)
  - `/library/elements/?folder=<key>` (Musical Elements of Tamil Literature, e.g. `el-sangam`, `el-8-thogai`, `el-10-pattu`, `el-silappathikaram`, `el-tholkappiyam`, `el-thirukkural`, `el-kanakku`)
  - `/library/sanskrit/?folder=<key>` (Sanskrit Works, e.g. `sk-acchutha`, `sk-tyagaraja`, `sk-dikshitar`, `sk-syama`)
- Invalid or absent `?folder=` keys fall back cleanly to the explorer root.

### Inclusion & Rehab Explorer Deep-Link Contract (Phase 6)
- `aamet/explorer` supports `?folder=<key>` query deep-links on:
  - `/inclusion/?folder=<key>` (Services: `inc-rec`, `inc-notes`, `inc-ot`, `inc-mh`, `inc-mt` or aliases `s1`–`s5`)
  - `/inclusion/vocational/?folder=<key>` (Vocational: `inc-voc-mridangam`, `inc-voc-veena`, `inc-voc-computer`, `inc-voc-tailoring`, `inc-voc-chair`, `inc-voc-recording` or aliases `voc1`–`voc6`)
- Invalid or absent `?folder=` keys fall back cleanly to the explorer root.

### Activities ICS Calendar Endpoint
- Endpoint: `admin-post.php?action=aamet_activity_ics&id=<post_id>&lang=<en|ta|hi>`
- Emits `Content-Type: text/calendar; charset=utf-8` with `UID:<ev_id>@aametngopy.org.in`, `URL:https://aametngopy.org.in`, `DTSTART;VALUE=DATE`, `DTEND;VALUE=DATE`, and `AAMET-activity-<ev_id>.ics` download filename.

## Archives Explorer Deep-Link Contract (Phase 9)
- `/archives/?folder=<key>` opens that archive work folder directly on load (e.g. `?folder=lahari`, `?folder=rasa-manjari`, `?folder=bhaktha-vijayam`); invalid or absent keys fall back cleanly to the Archives root.

## Publications Explorer Deep-Link Contract (Phase 10)
- `/publications/?folder=<key>` opens that publication category or folder directly on load (e.g. `?folder=journals`, `?folder=magazines`, `?folder=periodicals`, `?folder=articles`); invalid or absent keys fall back cleanly to the Publications root.

## Facilities Anchor Contract (Phase 11)
- `/facilities/#library` jumps to the Library card; `/facilities/#lab` jumps to the Musical Lab card & equipment list modal trigger.

## Gallery Deep-Link Contracts (Phase 12)
- `/gallery/?cat=<key>` (`pooja`, `govt`, `local`) filters the Gallery explorer to that category on load; invalid or absent keys fall back to `All categories`.
- `/gallery/?album=<slug>` opens that `aamet_album` post's photo/video grid directly on load (used by Activities past-event `View photos` links); invalid keys fall back to the Gallery root.

## Notifications Deep-Link Contract (Phase 13)
- `/notifications/?cat=<key>` (`events`, `releases`, `recruitment`, `admissions`, `tender`, `circulars`) opens that category tab on load; invalid or absent keys fall back to `events`.

## Contact Anchor Contract (Phase 14)
- `/contact/#address`, `/contact/#phone`, `/contact/#hours`, and `/contact/#map` jump directly to the corresponding Contact sections.

## Donate Anchor Contract (Phase 15)
- `/donate/#donate-hero`, `/donate/#impact`, `/donate/#story`, `/donate/#certificates`, and `/donate/#faq` jump to the respective Donate sections.

## Home Scroller Engines Fix Log
- **Notice Columns (`blocks/notice-list/view.js`)**: Ported reference `initNotifTickers()` rAF loop (`speed=25` px/s) with duplicated `aria-hidden="true"` track, seamless wrap, `mouseenter`/`focusin`/`touchstart` pause & `mouseleave`/`focusout`/`touchend` resume, and `pagehide` cleanup. Always-on (no `prefers-reduced-motion` gate, no pause buttons).
- **Gurus & Faculty Strips (`blocks/people-grid/view.js`)**: Ported reference `createCarousel()` 3× cloned `translate3d` stepped auto-advance (`2.2s` interval + `0.6s` ease), mouse/touch drag/swipe, `mouseenter`/`focusin`/`touchstart` pause & resume, and `pagehide` cleanup. Always-on (no `prefers-reduced-motion` gate, no pause buttons).

## Block-Native Content Controller & Polylang Rule (Phase 18)
- **CPTs**: `aamet_slide`, `aamet_guru`, and `aamet_faculty` (plus `aamet_notice`, `aamet_activity`, `aamet_album`) intentionally do NOT use Polylang translations; multilingual text lives in post meta (`_ta` / `_hi`) with English fallback.
- **Rewired Blocks**: `aamet/hero`, `aamet/people-grid` (`gurus*` / `faculty*`), `.is-style-course-grid` (`render_block` querying `/academics/` children), and `aamet/activity-list` (`thumbnail` poster support) query live WordPress CPTs / child pages ordered by `menu_order ASC`.
- **Site Settings & Order**: Obsolete Trust Content tabs (`President`, `Gurus`, `Authorities`, `Courses`, `Faculty`, `Vision`, `Hero`) are retired; menu is renamed **Site Settings** with **AAMET Order** (`jquery-ui-sortable` drag-reorder via `aamet_save_order`) underneath.

## Folders & Documents Controller (Phase 19)
- **CPTs**: `aamet_folder` (hierarchical, taxonomy `aamet_explorer` with 11 terms: `lib-tamil`, `lib-elements`, `lib-sanskrit`, `sw-modules`, `sw-recordings`, `sw-lectures`, `sw-collections`, `archives`, `publications`, `inc-services`, `inc-vocational`) and `aamet_doc` (`post_parent` = parent `aamet_folder` ID).
- **Polylang Rule**: `aamet_folder` and `aamet_doc` intentionally do NOT use Polylang translations; multilingual titles live in `_aamet_name_ta` / `_aamet_name_hi` meta with EN fallback.
- **Explorer Source**: `aamet/explorer` reads CPTs by `explorer` term (`panelKey` auto-maps `services` -> `inc-services`, `vocational` -> `inc-vocational`); setting `source="json"` reverts to the legacy `data` JSON attribute as emergency fallback.

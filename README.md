# AAMET Blocks Theme (`aamet-blocks`)

WordPress Full-Site Editing (FSE) block theme for Arutguru Acchuthadasar Musical & Educational Trust (`aametngopy.org.in`).

## Query & Integration Contracts

### Activities → Gallery Album Link Contract (Phase 5 → Gallery Phase)
- Past activity cards and detail modals in `aamet/activity-list` link to the localized Gallery page with query parameter:
  - `/gallery/?album=<album-slug>` (EN)
  - `/ta/gallery-ta/?album=<album-slug>` (TA)
  - `/hi/gallery-hi/?album=<album-slug>` (HI)
- `<album-slug>` comes from the linked `aamet_album` post's `post_name` (or `_aamet_seed_id` fallback if unpublished).
- Until the Gallery phase publishes `/gallery/`, `/gallery/?album=<album-slug>` returns HTTP `404` for visitors (expected on staging). The Gallery phase must read `?album=` to open/highlight that album directly.

### Activities ICS Calendar Endpoint
- Endpoint: `admin-post.php?action=aamet_activity_ics&id=<post_id>&lang=<en|ta|hi>`
- Emits `Content-Type: text/calendar; charset=utf-8` with `UID:<ev_id>@aametngopy.org.in`, `URL:https://aametngopy.org.in`, `DTSTART;VALUE=DATE`, `DTEND;VALUE=DATE`, and `AAMET-activity-<ev_id>.ics` download filename.

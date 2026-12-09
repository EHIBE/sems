# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Volunteers** enter results at the venues. COA creates their accounts and assigns them to events (D63). They use their own phones, often in midday sun on weak 4G, standing up, one-handed, with a paper score sheet in the other hand.
- **Judges** score judged events (rubric events such as pageants and performances). They are guests with little patience for technology, and they sign in with a handle and a six-digit PIN.
- **COA** (Commission on Audit) is the only verifier, and it manages the volunteers. Members work at a command table on a laptop or tablet, approving, rejecting and correcting results under time pressure.
- **SSG** (Supreme Student Government) runs events, points, schedules and settings from a desk.
- **TVP** (The Voice Publication) is the student publication. Staff watch the live feed from a desk and post verified results first.
- **JPG** (Junior Programmers Group) builds and administers the system and watches its health.
- **Students and the crowd** follow the standings on their phones and on TV screens around the campus, without signing in.

## Product Purpose

SEMS replaces group-chat score passing at NDDU Intramurals 2026 (Notre Dame of Dadiangas University, General Santos City). It carries a result from the venue to SSG, COA and TVP within seconds and keeps COA as the single gate for official points. Success: every official point traces to a COA decision, nothing reaches the public before its release time, and nobody at a venue loses a result to a bad signal.

## Positioning

A result has one path: volunteer or judge, then COA verification, then a delayed public release. Only COA-verified results count, staff always see the status of every result, and the public sees verified department standings only, after a release delay (120 minutes by default, set by SSG).

## Operating Context

- Five departments compete: BC Red Lions, CEAS Black Manta Rays, CEAT Orange Foxes, CHS White Wolves and SHS Yellow Tamaraws. Department colours are data, not interface chrome.
- Events are sports, academic, socio-cultural and Hiyas ng NDDU events. Only the final ranking of an event moves the standings. Round results carry no points.
- Roles and panels have general names (D55): admin (JPG), organizer (SSG), tabulator (COA) and publication (TVP), plus a super administrator who edits branding (D57). The competing teams are NDDU's departments (D56). The names, logos and accents NDDU sees are branding settings, seeded with the NDDU values (D58).
- Surfaces: four Filament panels (`/admin`, `/organizer`, `/tabulator`, `/publication`; `/jpg`, `/ssg`, `/coa`, `/tvp` until SEMS-33), the volunteer app (`/volunteer`) and judge app (`/judge`) as offline-capable PWAs, the public standings page (`/`) with a TV mode for screens, and the read-only public schedule page (`/schedule`).
- Volunteers work offline first: results wait in an outbox on the phone and are sent when a signal returns. Paper score sheets are photographed as audit evidence.
- A rehearsal edition with fake data is used for training and never reaches the public page.

## Capabilities and Constraints

- English only. Copy uses the glossary terms: edition, event, result, verified, release, standings, outbox, Sync now, Corrected, Final.
- Timestamps are shown in Manila time.
- The public page holds no personal data, judge identities, volunteer names or photos, sets no cookies and runs no analytics.
- Judges never see other judges' scores, ranks or totals.
- Volunteer and judge apps must stay small (first route under 150 KB gzipped JavaScript), work on low-end Android phones and survive weak connections.
- No new dependency without approval. Assets are self-hosted. The public page and the PWAs load no inline script and no third-party origin. The Content-Security-Policy ships in report-only mode until it is checked on the host (OI-70).
- Undecided: official department colour values (OI-23), the domain name (OI-26). Sponsor display is decided: organizers may upload sponsor graphics as TV slides, and none is seeded or invented (D130, closes OI-30).
- The public page shows no photos of people. Organizer-uploaded slide graphics appear only in TV mode (D130).

## Brand Commitments

- Name: "Scoring and Event Monitoring System", short name SEMS (D47). App names: "SEMS Volunteer" and "SEMS Judge".
- Interface chrome is NDDU green and gold (D16, UX-05). Filament panels keep NDDU green `#0B5D33` as their primary colour. Each panel carries its organisation colour (a branding accent since SEMS-33) as a 4 px top bar and its organisation logo on a white bib plate in the green header band (UX-06). Since SEMS-74 the public pages have their own look: a green gradient by default and a pale mint light theme, Tinos italic headings, DM Sans text and the KISLAP '26 identity (D263, D264).
- The NDDU seal and the SSG, COA, TVP and JPG logos are organisation marks with permission for use (OI-51, confirmed by the owner for the public page). They appear as organisation marks, never as the SEMS mark.
- A SEMS mark of its own is the favicon, app icon, wordmark and panel brand (D48).
- Voice: plain, direct and specific to intramurals, results and verification. No generic marketing copy.

## Evidence on Hand

- Organisation logos: `public/images/brand/{nddu,ssg,coa,tvp,jpg}.png`; sources in `docs/reference/brand` (read-only).
- Real schedules for the event families in `docs/reference/` (SIDHI and FLORA schedule files).
- No testimonials, sponsor list, attendance numbers or press exist. None may be invented.

## Product Principles

1. Verified is the only truth: unverified results are always labelled, and the public never sees them.
2. Venue first: large controls, little typing, one primary action per screen, nothing lost to a bad signal.
3. Status is always visible, in words plus icon plus colour.
4. Fair and blind: no screen reveals what its role may not see.
5. Fast on a cheap phone and readable on a TV across a gym.

## Accessibility & Inclusion

WCAG 2.2 AA on the public page and both apps (NFR-A11Y-001): text at least 4.5:1, UI at least 3:1, visible focus, reduced motion respected, touch targets at least 44 px (56 px rank controls in the volunteer app). Readable outdoors in sunlight and from 5 m in TV mode.

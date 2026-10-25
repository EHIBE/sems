# 16 UX and UI

| Field | Value |
|---|---|
| Topic | Screens, navigation, design tokens, wireframes and accessibility for the three surfaces that people touch: panels, PWAs and the public page |
| Answers | Which screens exist and for whom. Which colours, fonts and spacing apply. How team colours stay readable. What the key screens look like. What accessibility is required |
| Owns IDs | Screens `SC-*`, rules `UX-01` to `UX-06` |
| Decisions | D16, D18 in [26-decisions.md](26-decisions.md). Open: OI-23 (official colours), OI-51 (logo permission) |
| Related | [14-public-ranking.md](14-public-ranking.md), [02-functional-requirements.md](02-functional-requirements.md), [03-non-functional-requirements.md](03-non-functional-requirements.md) |
| Status | Moved from the PRD and corrected in TB-2, 2026-10-09. Contrast ratios were recomputed with the WCAG relative luminance formula on 2026-10-09 and match, except one rounding (1.02) |

## Rules

| ID | Rule |
|---|---|
| UX-01 | Venue first. Large controls, little typing, one primary action per screen |
| UX-02 | Never lose work. Every form autosaves locally |
| UX-03 | Status is always visible. Badges use text plus icon plus colour |
| UX-04 | Unverified is loud. Staff screens mark it clearly. The public page never shows it |
| UX-05 | UI chrome is NDDU green and gold. Team colours carry data only (D16) |
| UX-06 | Filament panels keep NDDU green as the primary colour. Each panel gets a 4 px top bar in its organisation colour and its organisation logo in the sidebar. A panel provider sets this with `colors()`, `brandLogo()` and, if a custom theme is needed, `viteTheme()` (all exist in the installed Filament 5.10.1) |

## URL map

| Surface | Path on one domain (example `sems.nddu.edu.ph`, OI-26) |
|---|---|
| JPG panel | `/jpg` |
| SSG panel | `/ssg` |
| COA panel | `/coa` |
| TVP panel | `/tvp` |
| Volunteer PWA | `/volunteer` |
| Judge PWA | `/judge` |
| Public page (Inertia) | `/` (root) |
| Public snapshot (static file) | `/board/standings.json` |
| API | `/api/v1` |
| Realtime | `/app` over WSS, proxied to Reverb (default Reverb port 8080 behind Nginx) |

One domain removes CORS problems and lets cookie sessions and tokens coexist.

## Screen inventory

| ID | Surface | Screen | Roles | Pri |
|---|---|---|---|---|
| SC-JPG-01 | JPG | Dashboard with health cards | JPG | M |
| SC-JPG-02 | JPG | Users and roles | JPG | M |
| SC-JPG-03 | JPG | Volunteer and judge reset tools | JPG | M |
| SC-JPG-04 | JPG | Failed jobs | JPG | M |
| SC-JPG-05 | JPG | Settings and feature flags | JPG | M |
| SC-SSG-01 | SSG | Dashboard (today, awaiting results, queue size) | SSG | M |
| SC-SSG-02 | SSG | Edition settings and release delay | SSG | M |
| SC-SSG-03 | SSG | Departments, categories, venues | SSG | M |
| SC-SSG-04 | SSG | Events list and event form (format, points, entries) | SSG | M |
| SC-SSG-05 | SSG | Sessions calendar and reschedule | SSG | M |
| SC-SSG-06 | SSG | Volunteer accounts and assignments | SSG | M |
| SC-SSG-07 | SSG | Judging setup (judges, PINs, criteria, method) | SSG | M |
| SC-SSG-08 | SSG | Tie-break rule list | SSG | M |
| SC-SSG-09 | SSG | All results monitor | SSG | M |
| SC-SSG-10 | SSG | Rehearsal editions | SSG | M |
| SC-SSG-11 | SSG | CSV import preview | SSG | R2 |
| SC-COA-01 | COA | Verification queue | COA | M |
| SC-COA-02 | COA | Result review (photo side by side, actions) | COA | M |
| SC-COA-03 | COA | Standings (official and projected, tie flags) | COA | M |
| SC-COA-04 | COA | Judging progress and tabulation | COA | M |
| SC-COA-05 | COA | Audit log | COA | M |
| SC-COA-06 | COA | Champion certification | COA | R2 |
| SC-COA-07 | COA | Reports | COA | R2 |
| SC-TVP-01 | TVP | Live feed | TVP | M |
| SC-TVP-02 | TVP | Result detail with copy summary | TVP | M |
| SC-TVP-03 | TVP | Projected standings | TVP | M |
| SC-VOL-01 | Volunteer | Login | Volunteer | M |
| SC-VOL-02 | Volunteer | Home (Today, Upcoming, Finished) | Volunteer | M |
| SC-VOL-03 | Volunteer | Event detail | Volunteer | M |
| SC-VOL-04 | Volunteer | Result form (round or final) | Volunteer | M |
| SC-VOL-05 | Volunteer | Photo capture and review | Volunteer | M |
| SC-VOL-06 | Volunteer | Submit review | Volunteer | M |
| SC-VOL-07 | Volunteer | Outbox (Queued, Sent) | Volunteer | M |
| SC-VOL-08 | Volunteer | Finished tasks | Volunteer | M |
| SC-VOL-09 | Volunteer | Forfeit report | Volunteer | M |
| SC-JDG-01 | Judge | PIN login | Judge | M |
| SC-JDG-02 | Judge | Assigned events and rounds | Judge | M |
| SC-JDG-03 | Judge | Entry list for a round | Judge | M |
| SC-JDG-04 | Judge | Score entry per entry | Judge | M |
| SC-JDG-05 | Judge | Review and lock | Judge | M |
| SC-JDG-06 | Judge | My locked scores (read-only) | Judge | M |
| SC-PUB-01 | Public | Standings and recent results | Anyone | M |
| SC-PUB-02 | Public | Category tabs | Anyone | R2 |

## Navigation rules

- COA panel opens on the queue. A badge on the menu shows the count and the oldest age.
- SSG panel opens on the dashboard with "awaiting results" highlighted.
- TVP panel opens on the live feed.
- Volunteer PWA opens on Today. A sticky banner shows the outbox count when above zero.
- Judge PWA opens on the one active round when only one exists.

## Brand extraction

Method: the seal `nddu-logo.jpg` (2048 x 2048) was resized to 256 x 256. Pixels with saturation or brightness below 0.25 were ignored (white, gray, black). Remaining pixels were binned at 16 levels per channel and the mean color of each bin was reported.

| Rank | Hex | Share of colored pixels | Reading |
|---|---|---|---|
| 1 | `#029347` | 23.8% | Seal green |
| 2 | `#D99625` | 22.0% | Rope gold |
| 3 | `#D9A547` | 3.0% | Lighter gold edge |
| 4 | `#179855` | 2.8% | Green edge |

Other org logos (same method, coarser bins): SSG yellow `#E6AF10`, blue `#348BCD` and red, COA navy `#243E64`, TVP maroon `#4F0315` to `#63041C`, JPG near-black `#0A0102` with dark red `#4F0202`. These are image means and may differ slightly from each org's official brand colors. Official hex values are OI-23. Logo usage permission is OI-51.

## Design tokens

Contrast ratios below were computed with the WCAG 2.x relative luminance formula. WCAG 2.2 uses the same contrast formula.

**Core colors, light theme**

| Token | Hex | Use | Contrast |
|---|---|---|---|
| `bg` | `#FFFFFF` | Page | |
| `surface` | `#F4F7F5` | Cards | |
| `text` | `#111827` | Body | 17.74 on white |
| `text-muted` | `#4B5563` | Secondary | 7.56 on white |
| `border` | `#6B7280` | Inputs and outlines | 4.83 on white |
| `brand-green` | `#029347` | Large fills, icons, focus rings | 3.99 on white. Passes 3:1 for UI and large text only |
| `brand-green-ink` | `#0B5D33` (derived darker shade) | Text links, primary button background | 7.99 on white, white text on it 7.99 |
| `brand-gold` | `#D99625` | Accent fills, selected highlights | Text `#111111` on it 7.50 |
| `brand-gold-ink` | `#8A5A0B` (derived) | Gold used as text | 5.92 on white |
| `danger` | `#B42318` | Errors, reject | 6.57 on white |
| `warning-bg` / `warning-ink` | `#FFF4DB` / `#8A5A0B` | Unverified banner | 5.42 |
| `success-bg` / `success-ink` | `#E6F4EC` / `#0B5D33` | Verified badge | 7.05 |

Brand gold on white as text is 2.52, so gold is never used as text on white. Brand green as small text on white is 3.99, so use `brand-green-ink`.

**Core colors, dark theme**

| Token | Hex | Contrast on `#0F1511` |
|---|---|---|
| `bg` | `#0F1511` | |
| `text` | `#E8EDE9` | 15.60 |
| `text-muted` | `#A7B3AB` | 8.52 |
| `brand-green` | `#3DBE7A` | 7.79 |
| `brand-gold` | `#E8B04A` | 9.46 |

**Panel identity cue (subtle, D16).** All panels keep NDDU green as the primary color. Each panel gets a 4 px top bar and its org logo in the sidebar.

| Panel | Bar color | Source | Contrast on white |
|---|---|---|---|
| SSG | `#348BCD` | Logo blue | 3.67 (passes 3:1 for UI) |
| COA | `#243E64` | Logo navy | 10.78 |
| TVP | `#63041C` | Logo maroon | 13.42 |
| JPG | `#6E0201` | Proposal based on the logo dark red (extracted mean `#4F0202`), OI-23 | 12.56 |

**Department colors (data only).** The hex values below are a proposal derived from the colour names given (red, black, orange, white, yellow). Official values are OI-23.

| Dept | Fill | Text on fill | Fill as text on white | Accessible text variant | Dark-theme treatment |
|---|---|---|---|---|---|
| BC Red Lions | `#C8102E` | White 5.88 | 5.88 | same | Fill `#C8102E` plus light outline. As text use `#FF6B7D` (6.74 on dark) |
| CEAS Black Manta Rays | `#111111` | White 18.88 | 18.88 | same | Fill `#111111` with a 2 px `#D4D4D4` outline (12.47 on dark). Plain black on dark is 1.02 and invisible |
| CEAT Orange Foxes | `#F26B0F` | Black 6.89 | 3.05 (fails) | `#B84A00` 5.23 | Fill works as is (6.06 on dark) |
| CHS White Wolves | `#FFFFFF` with 2 px `#6B7280` outline | Black 21.00 | 1.00 (invisible) | `#111827` | Fill white works (18.49 on dark) |
| SHS Yellow Tamaraws | `#FFD400` | Black 14.67 | 1.43 (fails) | `#8A6D00` 4.92 | Fill works as is (12.92 on dark) |

Rules:
1. Never use a department color as the only signal. Always show the short code (BC, CEAS, CEAT, CHS, SHS) and team name.
2. Department text on white uses the accessible text variant.
3. White and yellow chips always carry an outline.
4. Charts, if added, use pattern or label markers in addition to color.

**Type scale.** Base 16 px, line height 1.5. Scale 12, 14, 16, 18, 20, 24, 32. Minimum body text on mobile 16 px.

**Font.** System UI font stack for the PWAs and panels (no font download, instant on low-end phones, works offline). The public page may load one self-hosted variable sans font under 40 KB. Choice and licence are open for SSG and TVP. The starter kit currently loads Instrument Sans through the `@fonts` directive and `vite.config.ts`, which differs from this decision and is listed in [../CLAUDE.md](../CLAUDE.md). Reason: web fonts cost data on weak connections, and Filament already uses its own default.

**Spacing, radius, elevation.** 4 px base grid. Radius 8 px for controls, 12 px for cards. Elevation one shadow level for cards and one for dialogs. Touch targets at least 44 x 44 px.

**Motion.** Fades and 150 ms transitions only. Respect `prefers-reduced-motion`.

## Component list

| Component | Where used |
|---|---|
| App shell with sync indicator | Volunteer, Judge |
| Status badge (Draft, Queued, Sent, Submitted, Under review, Approved, Corrected, Rejected, Locked) | Everywhere |
| Rank list editor (tap to assign rank, drag to reorder) | Volunteer |
| Photo capture and preview with retake | Volunteer |
| Score input with stepper and numeric keypad | Judge |
| Weighted total bar | Judge |
| Outbox list | Volunteer, Judge |
| Queue row with age timer | COA |
| Side-by-side compare viewer | COA |
| Diff view (before and after) | COA, audit |
| Standings card and table | Public, COA, TVP |
| Department chip | Everywhere |
| Release countdown | COA, TVP |
| Banner (Unverified, Offline, Maintenance) | Everywhere |
| Empty state and error state | Everywhere |

Component library for the Vue apps (planned, needs approval): **shadcn-vue 2.8.2** components on Reka UI 2.11.0 with Tailwind CSS 4.3.3 (installed) and lucide-vue-next 1.0.0. Reason and rejected options are in ADR-07 ([25-adrs.md](25-adrs.md)).

## Wireframes

**SSG event form (SC-SSG-04)**

```
+--------------------------------------------------------------+
| Event: [ Basketball          ]  Category: [ Sports v ]       |
| Format: ( ) Rank points  ( ) Round robin  ( ) Rubric         |
| Scored: [x]   Judged: [ ]    Tie policy: [ average v ]       |
|--------------------------------------------------------------|
| Points table (rank -> points)                                |
|  1 [  ]   2 [  ]   3 [  ]   4 [  ]   5 [  ]   [Copy from..]  |
|--------------------------------------------------------------|
| Entries: [x] BC [x] CEAS [x] CEAT [x] CHS [x] SHS            |
| Sessions: Day 1 10:00 Covered Area 1 [Edit]  [+ Add session] |
| Volunteers: [Vic (primary)] [Dan]   [+ Assign]               |
|                                         [Cancel]  [Save]     |
+--------------------------------------------------------------+
```

**Volunteer result entry (SC-VOL-04, 360 px)**

```
+------------------------------+
| Basketball - Final ranking   |
| Status: Draft   [Outbox 0]   |
|------------------------------|
| Rank 1  [ BC            v ]  |
| Rank 2  [ CEAT          v ]  |
| Rank 3  [ CEAS          v ]  |
| Rank 4  [ SHS           v ]  |
| Rank 5  [ CHS           v ]  |
| [ ] Report a forfeit         |
| Remarks [                  ] |
|------------------------------|
| [ Add photo of score sheet ] |
|        [ Review ]            |
+------------------------------+
```

**Judge scoring (SC-JDG-04)**

```
+------------------------------+
| Talent Show - Entry 3 of 5   |
| CEAT Orange Foxes            |
|------------------------------|
| Stage presence (30%)   [9.0] |
| Technique (40%)        [8.5] |
| Audience impact (30%)  [8.5] |
| Weighted total: 86.5 / 100   |
|------------------------------|
|  [ Back ]      [ Next ]      |
|  Lock round (after review)   |
+------------------------------+
```

**COA queue and review (SC-COA-01, SC-COA-02)**

```
Queue (oldest first)                       Review: Basketball final
 14:02  Futsal  Final     12 min  [Open]   +----------------+----------------+
 14:10  Chess   Final      4 min  [Open]   | Submitted      | Sheet photo    |
 14:12  Darts   Round 2    2 min  [Open]   | 1 BC           |   [ image ]    |
                                           | 2 CEAT         |   [zoom][rot]  |
                                           | 3 CEAS         +----------------+
                                           | Volunteer: Vic | Remarks: ...   |
                                           +----------------+----------------+
                                           [Reject]  [Correct]  [Approve]
```

**TVP live feed (SC-TVP-01)**

```
Live feed                       Filters: [All v] [Today v]
 [VERIFIED]    Basketball  1 BC 2 CEAT 3 CEAS...   [Copy summary]
 [UNVERIFIED]  Futsal      1 SHS 2 BC ...  (can change)
 [CORRECTED]   Chess       was 1 CHS, now 1 CEAS
```

**Public page (SC-PUB-01)**

```
NDDU Intramurals 2026               Updated 16:05
 1  BC   Red Lions      27 pts   G2 S1 B0
 2  CEAT Orange Foxes   26 pts   G1 S2 B0
 3  CEAS Black Manta... 19 pts
 ...
Recent results
 Basketball (Sports)  1 BC 2 CEAT 3 CEAS   16:05
 Chess (Sports)  Corrected 15:20
```

## Accessibility checklist

- Semantic landmarks and headings, visible focus rings (brand green, 3:1 against adjacent colors).
- All status badges carry text.
- Form errors announced with `aria-live`.
- Numeric inputs use `inputmode="numeric"`.
- Photo capture has a keyboard-accessible file input fallback.
- Automated checks with axe via Playwright (`@axe-core/playwright` 4.13.0, planned, needs approval) on every PWA and public route in CI.

## Staff panel polish (TB-11)

The four Filament panels share one theme, `resources/css/filament/panel/theme.css`, registered with `viteTheme()` in `FeaturePanelProvider`. Each panel provider passes only a `PanelAccent` (accent, ink for text in light mode, a lighter shade for dark mode, and the login caption). The provider injects those values as CSS variables and nothing from a request reaches a style.

| Panel | Accent (kept from the providers) | Ink in light | Dark mode | Login caption |
|---|---|---|---|---|
| jpg | `#6E0201` | `#6E0201` | `#E05A5A` | JPG administration |
| ssg | `#FFC000` | `#8A5A0B` (amber is never used as text on white) | `#FFC000` | SSG operations |
| coa | `#243E64` | `#243E64` | `#7FA6DB` | COA verification |
| tvp | `#63041C` | `#63041C` | `#E0708A` | TVP display desk |

The accent is applied to the page top bar, the active sidebar item (left border and tint), section headers (top border), the table container (left border), stat tiles, input focus rings and the auth screen (gradients, dot pattern, glass card, accent caption, button hover lift). Hover motion is switched off under `prefers-reduced-motion`. The docs value for the SSG bar (`#348BCD`) is superseded by the provider value, as the owner decided. The organisation logo in the sidebar (UX-06) is still not built.

**Navigation.** Groups are the cases of `App\Shared\Filament\PanelNavigationGroup`, registered once in the shared provider in this order: Verification, Results, Events, Judging, Directory, Edition, Accounts, System. Live count badges: review queue (waiting results) and unlock requests (pending).

**Dashboards.** Every panel uses `PanelDashboard` (grid 1, 2 and 4 columns). Widgets live in the feature that owns the data, in `Filament/<Panel>/Widgets`, and are discovered per panel. Edition-scoped widgets resolve the current edition and carry the label "(Rehearsal)" when it is a rehearsal edition. Queues and standings poll every 15 to 30 s, the rest load once. A widget re-checks its policy in `canView()` and when loading data and fails to an empty state.

| Panel | Widgets |
|---|---|
| jpg | Edition overview, users by role, health summary, submissions over time (line), release status, recent audit activity |
| ssg | Edition overview, event status overview, results by state (bar), standings by department (bar), upcoming releases |
| coa | Queue overview (poll 15 s), recent decisions, decisions over time (bar), judged events awaiting lock |
| tvp | Release status, upcoming releases, standings preview, recent results |

**Form and table rules.** Forms are titled Sections with an icon and a description, two columns with explicit spans, no orphan cell, helper text, placeholders and units. Tables use enum-backed badges with colour and icon (`HasColor`, `HasIcon`, `HasLabel` on the enum), a description under the primary column, toggleable secondary columns, a deliberate default sort and an empty state with an icon.

## Scoreboard redesign of the public page and the PWAs (TB-11)

**Brief.** Sports scoreboard feel for the public page (bold tabular numerals, rank first, lane-line rules, bib plates, a live "updated" stamp) and the same language, calm and plain, in the two PWAs. English only, plain direct copy. It must never feel like a generic card dashboard.

**One token source for the PWAs.** `frontend/packages/ui/src/tokens.css`. Per-app accent through `data-app="volunteer"` (green-led) or `data-app="judge"` (gold-led) on `<html>`, hooks `--sems-app-accent`, `-ink`, `-soft`, `-hover`, `-edge`, `-text`. Added tokens: lane rule `--sems-lane`, plate `--sems-plate` and `--sems-plate-ink`, numeral scale `text-score-md|lg|xl` (28, 40, 64 px, tabular), motion `ease-sems` and 120, 180, 240 ms. All new pairs are asserted in `tokens.test.ts` (accent ink on accent 7.5 to 9.7, plate ink 15.6 to 17.7). The weakest point is the gold fill on white (2.52:1), identified by its label (7.5:1) and dark edge. The public page keeps its own `--pub-*` set in `public-theme.css` with the same hex values and the added `--pub-gold`, `--pub-lane`, `--pub-plate`, `--pub-numeral`, `--pub-ease`.

**Component vocabulary** (`@sems/ui`): `Wordmark`, `ScoreNumeral`, `RankPlate` (leader, tie), `LaneList` and `LaneRow` (rows separated by lane rules instead of cards), `PageHeader`, `SyncPill` (queued, sending, synced, failed, conflict; icon, words and colour), `OfflineBanner`, `InstallPrompt`, `ErrorState`, `OfflinePage`, `SkeletonRows`, `ConfirmDialog` (states the consequences, double-tap guard). `Card` defaults to the lane look.

**Public page** (`/`, Inertia `Ranking`): header with wordmark and theme toggle, the leaderboard first (rank plate, department bib plate, points, movement in words, leader on the gold lane, explicit tie notes), a By event view from the per-event ranks in the recent results, a timeline of recent results, how results are verified and released, partners, FAQ, footer. TV mode (`?tv=1` or the toggle): large type, clock and updated stamp, no navigation. Subtle motion (row reorder 240 ms, points tick 120 ms, transform and opacity only, off under reduced motion). States: not released, loading, stale, offline, fetch error, single department, ties, long names, very large numbers, final. The snapshot has no movement or per-event standings field: movement is derived in the client from consecutive snapshots.

**PWAs.** Wordmark header with an app label and one persistent sync pill; Volunteer: error prevention first (live ranking sentence, 56 px rank controls, review step, `ConfirmDialog` on send, photo size feedback); Judge: blind scoring first (range, step and weight visible, running total of the judge's own scores only, lock dialog that states the consequences). Both have a route-level offline page, a presentational install prompt (`beforeinstallprompt`), distinct manifest names ("SEMS Volunteer", "SEMS Judge") and distinct install icons; the browser favicon stays the NDDU seal.

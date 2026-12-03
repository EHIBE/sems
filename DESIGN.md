---
name: SEMS
description: Scoring and Event Monitoring System for NDDU Intramurals 2026, drawn as an athletics infield with lanes and bib plates.
colors:
    infield: '#0b5d33'
    infield-deep: '#08472a'
    infield-ink: '#ffffff'
    infield-muted: '#cfe3d7'
    infield-line: '#ffffff'
    bib: '#ffffff'
    bib-ink: '#111827'
    lead: '#d99625'
    lead-ink: '#111111'
    primary: '#0b5d33'
    primary-hover: '#08472a'
    primary-fg: '#ffffff'
    accent-ink: '#8a5a0b'
    accent-bg: '#fbeed0'
    accent-soft-ink: '#6b4500'
    page: '#ffffff'
    surface: '#f4f7f5'
    surface-raised: '#ffffff'
    sunken: '#e9eeeb'
    fg: '#111827'
    fg-muted: '#4b5563'
    border: '#6b7280'
    border-subtle: '#cbd5cf'
    lane: '#7d8b83'
    focus: '#029347'
    plate: '#111827'
    danger: '#b42318'
    danger-hover: '#8f1b12'
    danger-bg: '#fdecea'
    success-bg: '#e6f4ec'
    success-ink: '#0b5d33'
    warning-bg: '#fff4db'
    warning-ink: '#8a5a0b'
    info-bg: '#e5effb'
    info-ink: '#1a4b84'
    neutral-bg: '#e9eeeb'
    neutral-ink: '#374151'
    dark-page: '#0f1511'
    dark-surface: '#151d18'
    dark-surface-raised: '#1b2520'
    dark-sunken: '#0a0f0c'
    dark-fg: '#e8ede9'
    dark-fg-muted: '#a7b3ab'
    dark-border: '#8a978f'
    dark-border-subtle: '#2a362f'
    dark-lane: '#6a7c71'
    dark-primary: '#3dbe7a'
    dark-infield: '#0e3f26'
    dark-infield-deep: '#0a2e1c'
    dark-infield-muted: '#a9c9b5'
    dark-bib: '#e8ede9'
    dark-bib-ink: '#0f1511'
    dark-lead: '#e8b04a'
    dark-danger: '#f97066'
    dark-danger-ink: '#ff9b90'
    judge-accent: '#d99625'
    judge-accent-hover: '#c58517'
    judge-accent-edge: '#8a5a0b'
    judge-accent-text: '#6b4500'
    panel-admin: '#6e0201'
    panel-admin-dark-ink: '#ec7a7a'
    panel-organizer: '#ffc000'
    panel-organizer-ink: '#8a5a0b'
    panel-organizer-dark-ink: '#f3f1ea'
    panel-tabulator: '#243e64'
    panel-tabulator-dark-ink: '#7fa6db'
    panel-publication: '#63041c'
    panel-publication-dark-ink: '#ea8299'
    rehearsal: '#fff4db'
    rehearsal-plate: '#fffaf0'
    rehearsal-ink: '#5c3b05'
    rehearsal-line: '#d99625'
    dark-rehearsal: '#231b0a'
    dark-rehearsal-plate: '#1a1408'
    dark-rehearsal-ink: '#f3d28c'
typography:
    display:
        fontFamily: 'Big Shoulders Display, Arial Narrow, system-ui, sans-serif'
        fontSize: '3.25rem'
        fontWeight: 700
        lineHeight: 1
    headline:
        fontFamily: 'Big Shoulders Display, Arial Narrow, system-ui, sans-serif'
        fontSize: '2.75rem'
        fontWeight: 800
        lineHeight: 1.05
    numeral:
        fontFamily: 'Big Shoulders Display, Arial Narrow, system-ui, sans-serif'
        fontSize: '3rem'
        fontWeight: 800
        lineHeight: 1
        fontFeature: 'tnum'
    score:
        fontFamily: 'system-ui, -apple-system, Segoe UI, Roboto, Helvetica Neue, Arial, Noto Sans, sans-serif'
        fontSize: '4rem'
        fontWeight: 800
        lineHeight: 1
        fontFeature: 'tnum'
    title:
        fontFamily: 'system-ui, -apple-system, Segoe UI, Roboto, Helvetica Neue, Arial, Noto Sans, sans-serif'
        fontSize: '1.25rem'
        fontWeight: 800
        lineHeight: 1.4
    body:
        fontFamily: 'system-ui, -apple-system, Segoe UI, Roboto, Helvetica Neue, Arial, Noto Sans, sans-serif'
        fontSize: '1rem'
        fontWeight: 400
        lineHeight: 1.5
    input:
        fontFamily: 'system-ui, -apple-system, Segoe UI, Roboto, Helvetica Neue, Arial, Noto Sans, sans-serif'
        fontSize: '1.125rem'
        fontWeight: 400
        lineHeight: 1.5
    label:
        fontFamily: 'system-ui, -apple-system, Segoe UI, Roboto, Helvetica Neue, Arial, Noto Sans, sans-serif'
        fontSize: '0.875rem'
        fontWeight: 600
        lineHeight: 1.5
    panel:
        fontFamily: 'Inter, sans-serif'
rounded:
    plate: '4px'
    control: '8px'
    card: '12px'
    checkpoint: '9999px'
spacing:
    hairline: '1px'
    tap: '44px'
    tap-lg: '56px'
    gutter: '16px'
    gutter-md: '24px'
    gutter-lg: '40px'
    column: '768px'
    page-max: '1280px'
components:
    button-primary:
        backgroundColor: '{colors.primary}'
        textColor: '{colors.primary-fg}'
        rounded: '{rounded.control}'
        padding: '8px 16px'
        height: '{spacing.tap}'
    button-primary-hover:
        backgroundColor: '{colors.primary-hover}'
    button-primary-judge:
        backgroundColor: '{colors.judge-accent}'
        textColor: '{colors.lead-ink}'
        rounded: '{rounded.control}'
        padding: '8px 16px'
        height: '{spacing.tap}'
    button-secondary:
        backgroundColor: '{colors.surface-raised}'
        textColor: '{colors.fg}'
        rounded: '{rounded.control}'
        padding: '8px 16px'
        height: '{spacing.tap}'
    button-danger-outline:
        backgroundColor: 'transparent'
        textColor: '{colors.danger}'
        rounded: '{rounded.control}'
        padding: '8px 16px'
        height: '{spacing.tap}'
    button-danger-outline-hover:
        backgroundColor: '{colors.danger-bg}'
    text-input:
        backgroundColor: '{colors.page}'
        textColor: '{colors.fg}'
        typography: '{typography.input}'
        rounded: '{rounded.control}'
        padding: '12px'
        height: '{spacing.tap}'
    infield-band:
        backgroundColor: '{colors.infield}'
        textColor: '{colors.infield-ink}'
        height: '56px'
    lane-row:
        backgroundColor: 'transparent'
        textColor: '{colors.fg}'
        typography: '{typography.body}'
        padding: '12px 16px'
        height: '{spacing.tap}'
    public-lane:
        backgroundColor: '{colors.infield}'
        textColor: '{colors.infield-ink}'
        padding: '10px'
    public-lane-leader:
        backgroundColor: '{colors.lead}'
        textColor: '{colors.lead-ink}'
    bib-plate:
        backgroundColor: '{colors.bib}'
        textColor: '{colors.bib-ink}'
        rounded: '{rounded.plate}'
        padding: '4px 10px'
        height: '32px'
    rank-plate:
        backgroundColor: '{colors.plate}'
        textColor: '{colors.page}'
        rounded: '{rounded.plate}'
        size: '{spacing.tap}'
    rank-plate-next:
        backgroundColor: '{colors.lead}'
        textColor: '{colors.lead-ink}'
        rounded: '{rounded.plate}'
        size: '{spacing.tap}'
    checkpoint-complete:
        backgroundColor: '{colors.primary}'
        textColor: '{colors.primary-fg}'
        rounded: '{rounded.checkpoint}'
        size: '24px'
    checkpoint-active:
        backgroundColor: '{colors.lead}'
        textColor: '{colors.lead-ink}'
        rounded: '{rounded.checkpoint}'
        size: '24px'
    checkpoint-upcoming:
        backgroundColor: 'transparent'
        textColor: '{colors.fg-muted}'
        rounded: '{rounded.checkpoint}'
        size: '24px'
    rehearsal-band-plate:
        backgroundColor: '{colors.rehearsal-plate}'
        textColor: '{colors.rehearsal-ink}'
        rounded: '{rounded.control}'
        padding: '4px 12px'
    viewas-banner:
        backgroundColor: '{colors.plate}'
        textColor: '{colors.page}'
        height: '3.25rem'
    error-card:
        backgroundColor: '{colors.page}'
        textColor: '{colors.fg}'
        rounded: '{rounded.card}'
        padding: '24px'
---

# Design System: SEMS

## Overview

**Creative North Star: "The Infield"**

SEMS is drawn as the infield of an athletics track. A committed band of NDDU green carries the brand on every surface: the public standings field and TV frame, the Filament panel header band, the panel login band and the volunteer and judge app headers. On it sit white painted lane lines and white bib plates with four pin holes, and the departments race as bibs. Everything outside the infield is a quiet ground (white or a faintly green-tinted grey in light, near-black green in dark) with lists separated by one-pixel lane rules instead of cards. Gold is spent on one thing: the leader on the public page, or the next thing to do on a working screen.

The world lands in two modes. The public pages at `/` and `/schedule` are reading surfaces for a crowd on phones (and, at `/`, for TV screens across a gym): the five lanes come first, set in Big Shoulders Display numerals, with the bib placed along its lane by its share of the leader's points. The four staff panels and the two PWAs are operating surfaces: the world shows in the header band, the lane rules, the bib chips and the result path, and stock controls (Filament's, and the `@sems/ui` kit's) do the work. The world lends palette, type and one signature move per surface, never the layout of a working screen.

The build is the source of every value below. Token files: `frontend/packages/ui/src/palette.css` (all `--sems-*` colours for the public page and both PWAs, light, dark by preference and dark by choice), `frontend/packages/ui/src/tokens.css` (Tailwind mapping, radii, shadows, type, motion, tap size), `resources/js/components/public/public-theme.css` (public page), `resources/css/filament/panel/theme.css` (the panel subset) and `app/Filament/Components/Panel/StaffPanel.php` with `PanelAccent.php` (per-panel organisation accents). Narrative and mark detail live in `docs/16-ux-and-ui.md`, section "The Infield design (SEMS-15)".

**Key Characteristics:**

- NDDU green infield as the one committed colour field, white lane lines and bib plates on it.
- Gold reserved for the leader or the next action.
- Lists ruled by 1 px lane lines, not stacked cards.
- Bib plates with four pin holes carry team codes and organisation logos.
- Three-checkpoint result path: Sent, Verified, Released.
- System type in the apps, Inter in the panels, Big Shoulders Display on the public page only.
- Light and dark from one token set, both contrast-tested.

## Colors

One green field, one gold signal, and a quiet green-grey ground for everything else; status colours appear only as soft badges and banners paired with their ink.

### Primary

- **NDDU Infield Green** (`infield`, also `primary`): the committed band and field. Public header and standings field, panel header band, login band, PWA header, completed result-path checkpoints. Darkens to **Night Infield** (`dark-infield`) as a field in dark mode, while `primary` lifts to **Track Light Green** (`dark-primary`) so actions and text stay legible on the dark ground.
- **Deep Infield** (`infield-deep`, `dark-infield-deep`): the PWA header's bottom edge, the TV-mode exit button, primary hover.
- **Infield Ink and Muted Infield** (`infield-ink`, `infield-muted`, `dark-infield-muted`): text on the green, the muted one for stamps, subtitles and secondary lane text.
- **Painted Lane Line** (`infield-line`): white rules on the infield. The panel band uses a 28% white version of it (`rgb(255 255 255 / 0.28)`).

### Secondary

- **Leader Gold** (`lead`, `dark-lead`) with **Lead Ink** (`lead-ink`): the leader's lane on the public page, the active result-path checkpoint, the `next` rank plate, the gold segment of the SEMS mark. Text on gold is always `lead-ink`, never white.
- **Gold as text** (`accent-ink`, `accent-soft-ink` on `accent-bg`): the only way gold appears as type. Raw `lead` is a fill, never a text colour.

### Tertiary

- **Bib White** (`bib`, `dark-bib`) with **Bib Ink** (`bib-ink`, `dark-bib-ink`): bib plates and organisation-logo plates. In dark mode the plate becomes a soft off-white (`dark-bib`) rather than pure white.
- **Organisation accents** (`panel-admin`, `panel-organizer`, `panel-tabulator`, `panel-publication`): each panel's 4 px top bar and its active-navigation ink, from `StaffPanel::accent()`. Since SEMS-33 the four values per panel (accent, light ink, dark ink, dark tint) are branding settings that a super administrator can change on the Branding page (D58); the values here are the defaults and the NDDU seed, where admin is JPG, organizer SSG, tabulator COA and publication TVP. Each has its own ink for text: SSG's yellow (`panel-organizer`) is drawn only as a bar; its text ink is `panel-organizer-ink` in light and `panel-organizer-dark-ink` in dark. The dark inks (`panel-*-dark-ink`) were lifted so text reaches 4.5:1 on the dark sidebar.
- **Judge Gold** (`judge-accent`, `-hover`, `-edge`, `-text`): the judge app's `data-app="judge"` accent.
- **Tabulator Navy** (`app-accent`, `-hover`, `-edge`, `-text` under `data-app="volunteer"`): the volunteer app's accent since SEMS-44 (D63), the COA panel accent `#243E64` with hover and edge `#1B2F4C`, soft `#E7EDF6`; in dark mode `#7FA6DB`, hover `#9DBBE4`, edge and text `#A9C4E8`, soft `#16233A`. Primary buttons, selected ranks, the active nav item and completed checkpoints in the volunteer app. The header band stays infield green, so the app still reads as SEMS. Hard-coded in `palette.css` because `GET /api/v1/branding` carries no accents (D58).

### Neutral

- **Page White / Night Page** (`page`, `dark-page`): the ground behind the PWAs.
- **Tinted Ground** (`surface`, `dark-surface`): the public page below the field, panel login surface, read-only inputs.
- **Raised and Sunken** (`surface-raised`, `sunken` and their dark versions): raised cards and secondary buttons; hover and pressed rows, disabled controls.
- **Ink and Muted Ink** (`fg`, `fg-muted` and dark versions): body and secondary text, both at least 4.5:1 on every ground.
- **Control Border** (`border`): input and secondary-button outlines, 3:1 on every ground.
- **Hairline** (`border-subtle`): card edges and section rules on the public page.
- **Lane Rule** (`lane`, `dark-lane`): the 1 px rules between list rows in the kit, 3:1 against the page. The panel theme defines its own `--sems-lane` as `#cbd5cf` light and `#2a362f` dark.
- **Focus Green** (`focus`): the kit focus ring.
- **Scoreboard Plate** (`plate`): dark rank plates.

### Status

Soft pairs, each `-ink` on its own `-bg`, all tested at 4.5:1: `success-*`, `warning-*`, `info-*`, `neutral-*`, `danger-*`, and `accent-bg` with `accent-soft-ink`. Solid `danger` is the destructive button fill and outline. The **Rehearsal** set (`rehearsal`, `rehearsal-plate`, `rehearsal-ink`, `rehearsal-line`, and dark versions) exists only in the panel theme, for the hatched rehearsal band; the hatch is `rgb(217 150 37 / 0.3)` light and `rgb(232 176 74 / 0.2)` dark.

### Named Rules

**The One Gold Rule.** Gold marks the leader on the public page or the next thing to do on a working screen, and nothing else. Gold is a fill; gold text uses `accent-ink` or `accent-soft-ink`.

**The Field Rule.** The infield green is spent on the band and the field. Below it the ground is quiet; colour there is status, data or the one gold signal.

**The Data Colour Rule.** Team (department) colours are data, never chrome: a stripe on a public bib plate or a swatch dot on a bib chip, always next to the team code and squad name.

**The Bar Not Text Rule.** An organisation accent is drawn as the panel's 4 px top bar. Text in an organisation's colour uses that panel's ink, so SSG yellow never sets type.

## Typography

**Display Font:** Big Shoulders Display (variable, weights 100 to 900, self-hosted `resources/fonts/big-shoulders-display-latin-wght.woff2`, 35.4 KB, OFL, `font-display: swap`), with Arial Narrow and system-ui as fallback. Public page only.
**Body Font:** the system stack (`system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, 'Noto Sans', sans-serif`) on the public page and in both PWAs.
**Panel Font:** Inter as bundled by Filament. The panels never call `Panel::font()`.

**Character:** a condensed athletic numeral face for the crowd, and the phone's own text face everywhere work is done. Scores, points, ranks and times use tabular figures on every surface.

### Hierarchy

- **Display** (Big Shoulders 700, 1.375rem on phones, 1.75rem from 640 px, 3.25rem from 1024 px, line-height 1 to 1.1): the edition name on the public field.
- **Headline** (Big Shoulders 800, 2rem, 2.75rem from 1024 px, line-height 1.05): public section headings. Result titles and step titles use the same face at 1.375 to 1.5rem.
- **Numeral** (Big Shoulders 800, tabular, line-height 1): public points (2rem, 2.5rem, 3rem; 1.15 times larger on the leader), lane ranks (1.5rem), bib codes (1.375rem, 1.75rem, 2.125rem), team names at 700 (1.25rem to 1.5rem), the TV clock. TV mode sizes all of these in `vh`.
- **Score** (system 800, tabular, line-height 1, tracking tight): kit `ScoreNumeral` at 1.75rem, 2.5rem or 4rem.
- **Title** (system 800, 1.25rem, tracking tight): kit card titles; the app header title is 1.125rem 800.
- **Body** (system 400, 1rem, line-height 1.5): all running text in the PWAs and on the public page. Form inputs and choice labels are 1.125rem.
- **Label** (system 600 to 700, 0.875rem): badges, the sync pill, result-path labels, the app label beside the wordmark.

### Named Rules

**The One Display Face Rule.** Big Shoulders Display appears on the public page and, since SEMS-50, in the judge app, for numerals, team names, the clock and headings. The volunteer app stays on the system stack, the panels on Filament's Inter, and body copy on the public page stays on the system stack.

**The Tabular Rule.** Every score, point total, rank, gap and time uses tabular figures.

## Layout

The PWAs are one centred column (max 48rem, 16 px side padding, 24 px from 768 px) under a sticky infield header at least 56 px tall, with an optional sticky bottom navigation; safe-area insets are respected. Lists run edge to edge inside the column as lane rows. Below 768 px this is the whole layout on phones; from 768 px the bottom bar becomes the side rail described below (D124).

From 1024 px (D60) the PWAs have a laptop layout. The header row and the page widen to 72rem with 40 px gutters. When a screen has navigation, the shell becomes a grid from 768 px (D124, so a scaled laptop and a tablet get it too): a 15rem side rail on the left (the same `nav` element as the bottom bar, raised surface, a 1 px rule on its inner edge, items sticky under the header) and the page column on the right, held to 57rem from 768 px and filling the rest of the width from 1024 px so the score sheet uses a laptop screen (SEMS-79), with the header row widened to match; the bottom bar is gone, so one `nav` exists at every width. In the DOM the rail stays after `main`, so Tab reaches the page before the rail, as on a phone. Screens without navigation (sign in, privacy, change password) sit in a centred card on the page ground, 28rem wide (42rem for the privacy notice). Account and forfeit stay at 42rem. The home lists (volunteer events, judge rounds) run as two columns of lane rows (`laneGridClasses`). The judge score sheet and review are ruled tables from 1024 px and one panel per entry below it (SEMS-50). Two screens split into panes: the volunteer result form (3fr entries pane, 2fr sticky pane with remarks, photos and Review) and the judge score entry (2fr criteria, 1fr sticky pane with the total and the entry links). The panes are `display: contents` wrappers on a phone, so the phone order and boxes are unchanged. At 200% zoom a 1280 px laptop falls back to the phone layout.

The public page is centred at max 80rem with gutters of 16 px, 24 px from 640 px and 40 px from 1024 px. On phones the five lanes fill the first screen under the header and edition stamp. From 1024 px the field splits into an asymmetric two-column grid (0.85fr to 2.15fr, 4rem gap) with the heading block on the left and the lanes on the right; the recent-results section uses the same split with a sticky heading. Lanes share one subgrid so every lane's finish line sits at the same x. TV mode (`?tv=1`) is full-bleed programme paper (night edition in dark) with five lanes filling the viewport height and every size in `vh`.

The schedule page (`/schedule`, SEMS-45) uses the same centred 80rem column and gutters. The programme masthead carries the title, a Manila time note and the day plates. Below it the rows are mobile first: one column of time plus details on a phone, a status column from 640 px, and the heading with the two filters side by side from 1024 px. The day strip scrolls sideways on its own, never the page.

The panels keep Filament's layout. The header band wraps onto its own line below 64rem, the band's organisation name appears from 40rem, global search collapses to a 44 px icon below 48rem, and the login splits 5fr to 7fr from 48rem. Dashboards use `PanelDashboard` (1 column, 2 from `md`, 3 from `xl`).

Rhythm comes from Tailwind's 4 px step in the kit (lane rows 12 by 16 px, cards 16 px) and from rem steps on the public page (sections 3rem, 5rem from 1024 px).

### Named Rules

**The Lane Rule.** Separate list items with 1 px lane rules, not cards. Rules are the one hairline weight on every surface; control outlines are a separate 2 px weight.

## Elevation & Depth

Flat by default. Depth comes from the infield band against a quiet ground and from 1 px rules. Shadows exist in three places only: the kit's raised card variant, dialogs and sheets, and the public bib plate, which casts a small shadow so it reads as a plate on the field. The panel top bar has its shadow removed.

### Shadow Vocabulary

- **Card** (`box-shadow: 0 1px 2px var(--sems-shadow), 0 1px 3px var(--sems-shadow)`): kit `Card` with `variant="raised"` only. The default card is the lane variant with no shadow.
- **Dialog** (`box-shadow: 0 12px 32px var(--sems-shadow), 0 2px 6px var(--sems-shadow)`): dialogs and sheets over the scrim.
- **Bib on the field** (`box-shadow: 0 1px 3px var(--sems-shadow)`): the public lane bib plate.

`--sems-shadow` is `rgb(17 24 39 / 0.14)` light and `rgb(0 0 0 / 0.5)` dark.

### Named Rules

**The Flat Field Rule.** Lane rows and the infield carry no shadow. A shadow means the element sits on top of the field: a plate, a raised card or a dialog.

## Shapes

Three radii and a circle. Plates (bib plates, rank plates, badges and the sync pill) use 4px; controls (buttons, inputs, nav links, public tags and banners, the rehearsal plate, the panel bib plate) use 8px; raised cards and Filament sections and tables use 12px; result-path checkpoints and the organisation step marks on the public page are full circles. Bib plates carry four pin holes, one near each corner: dots of the lane colour on kit chips, holes cut in the field colour on public plates, small square marks in the infield green on the panel plate. Lines are 1 px; control outlines (buttons, inputs, rank plates, badges) are 2 px.

## Components

### Buttons

Square-shouldered, bold and big enough for a thumb in sunlight.

- **Shape:** gently rounded (8px), 2 px border, bold label, at least 44 by 44 px (`md`) or 56 px (`lg`, `icon-lg`).
- **Primary:** the app accent fill with its edge colour as border: gold in both PWAs since 2026-11-14 (the volunteer app was tabulator navy).
- **Secondary:** raised surface, `fg` text, visible `border` outline.
- **Outline / Ghost / Link:** transparent, accent text and edge, or plain text; link is underlined with a 4 px offset.
- **Danger / Danger outline:** solid `danger` fill, or `danger` border with `danger-ink` text and a `danger-bg` hover. Sign out in the volunteer app is the danger outline behind a confirm dialog.
- **Press:** scales to 0.97 over 120 ms with `--ease-sems`; no scale under reduced motion or when disabled. Disabled solids fall to `sunken` with muted text.
- **Panels:** Filament's own buttons with NDDU green as primary.

### Inputs / Fields

- **Style:** 2 px `border` outline on `page`, 8px radius, 1.125rem text, at least 44 px tall.
- **Focus:** the border turns to the app accent edge, plus the global 3 px `focus` ring at 2 px offset.
- **Error / Disabled:** `aria-invalid` turns the border `danger`; disabled falls to `sunken` with muted text. Checkboxes fill with the app accent when checked.
- **Password:** `PasswordInput` puts a secondary 44 px eye button after the field, named "Show password" or "Hide password" with `aria-pressed`; the field is hidden by default and hides again when it is cleared.

### Navigation

- **PWA header:** the infield band, sticky, with the SEMS wordmark in `infield-ink`, an app label after a muted vertical rule, a title at 1.125rem 800 and one sync pill, closed by two painted lane lines (`infield-line` at 25%, 4 px apart).
- **PWA bottom nav:** at least 64 px tall; the active item has a 4 px top bar and soft fill in the app accent, bold accent text. From 768 px the same items are rows in the side rail: icon, label, the count badge at the row end, at least 48 px tall, labels never truncated; the active row has a 1 px accent outline (not a side stripe), soft fill and bold accent text, and `aria-current="page"` as before.
- **Public header:** since SEMS-45 the programme masthead: paper, ink wordmark and links (underlined 2 px on hover and on the current section or page), outlined 44 px buttons, and a 5 px double ink rule below. It is sticky at the top of the page on every width (`--pub-nav-height`), and the page's `scroll-padding-top` keeps section anchors below it; TV mode has no masthead. Links between the public pages are Inertia visits.
- **Panel header band:** see below. The active sidebar item is a 10% tint of the organisation accent with the organisation ink at weight 600.

### Judge app: the scoreboard (SEMS-50)

The judge app (`/judge`) left the infield in SEMS-50 for an arena scoreboard. The owner chose the direction on 2026-11-14. The scoreboard is the dark theme: `frontend/apps/judge/src/styles.css` overrides every `--sems-*` token on `:root[data-app]` under the same dark selectors as `palette.css`. The light theme keeps the shared light palette with the same type, plates and gold, and the account screen keeps the appearance switch (owner request, 2026-11-14). Since 2026-11-14 the volunteer app wears the same scoreboard: both apps import `frontend/packages/ui/src/scoreboard.css` (font, dark field, gold accent in both themes, display headings), and only the judge keeps its score plates in its own `styles.css`.

- **Field.** Deep green-black ground `#08150E`, panels `#0E2117`, raised `#11281C`, sunken slots `#040C08`, 1 px rules `#2B4A38`, text `#EEF4EF`, muted `#A9BCB0`, control outlines `#7F998A`. The header band stays NDDU green `#0B5D33`. Every text pair is at least 7.8:1 and every control outline at least 6:1.
- **Gold.** `#F0B43C` with `#111111` ink, for the active score plate, the primary action, the progress bar and the current navigation item, nothing else.
- **Type.** Big Shoulders Display (self-hosted, precached by the service worker) for headings, criterion names, positions, totals and score digits; the system stack for body text.
- **Score plates** (`.score-plate`): a filled score is a white plate (`#F4F7F2`, ink `#08150E`) with the digit in Big Shoulders 800 at 1.875rem (1.625rem from 1024 px), 6 px corners and a small shadow; an empty score is a sunken slot with a 2 px dashed outline; the plate being typed in turns gold; an invalid plate takes the danger pair. The one-entry stepper uses the same plates.
- **Out of the scale.** Every criterion is scored on the event scale (0 to 10 in the demo), never out of its weight. Each plate carries a muted `/10` beside it, each criterion reads `Out of 10 · 30% of total`, and the sheet and one-entry headers say "Score every criterion out of 10, not out of its weight. The app applies the weights for you." The number comes from the scale maximum, not a constant.
- **Layout.** From 1024 px the score sheet and the review are ruled tables in one panel with a scoreboard header strip (title, scale, `1/5 entries scored` with the gold bar). Below 1024 px each entry is its own panel: position, bib, name and total on top, then one labelled plate per criterion, two or three to a row, with no sideways scroll down to 320 px.

### Public pages: the varsity programme (SEMS-45)

The public pages (`/`, `/schedule` and TV mode) left the infield in SEMS-45 for a printed sports programme. The owner chose the direction on 2026-11-12. The panels and both PWAs keep the infield world above.

- **Paper and ink.** The ground is warm programme paper (`--pub-paper` `#f3ecdb`, `--pub-paper-deep` `#e9dfc6` for the footer) and the type is NDDU green ink (`--pub-ink` `#0b3d24`, muted `#4a5e50`). The night edition (dark by preference or by choice) is green-black paper `#0e1f17` with cream ink `#f0e7cc`, muted `#b6b29c`. `public-theme.css` maps the `--sems-infield*`, `--sems-fg`, `--sems-border-subtle` and `--sems-focus` tokens onto these inside `.pub-root`, so the staff surfaces are untouched. Gold (`lead`) is still the one signal: the leader's lane and the Up next tag.
- **Programme rules.** The masthead (the navigation) closes with a 5 px double ink rule, and every section and the footer open with the same double rule. Headlines (`.pub-h1`, `.pub-h2`) are uppercase Big Shoulders Display. The page title scales `clamp(2.25rem, 1.4rem + 4vw, 4.75rem)` with 0.92 leading. Rank numerals are 2.25rem.
- **Standings.** The lanes, bib plates, points scale and gold leader lane of SEMS-17 stay, now in ink on paper. The track drawing is gone.
- **Race chart.** "The race, day by day" (`RaceChart.vue`, loaded as its own chunk) plots each team's running points per Manila release day from the snapshot's `history`. It shows once there are two days. A "Total points" / "Behind the leader" switch shows either the totals or each team's gap to that day's leader. Each line is the team colour over an ink casing, so white and yellow read on paper and black reads at night. The current leader's line is thicker. Day buttons (44 px) move a dashed cursor, and the readout below lists that day's points. A visually hidden table carries the same numbers.
- **Standings curtain (SEMS-56).** While SSG hides the standings, the standings area is a programme notice between two double ink rules: a small uppercase muted kicker with an inline eye-off icon ("Standings hidden for the final reveal"), the headline in Big Shoulders Display 800 (2rem to 3.5rem, 9vh in TV mode, where the curtain fills the board), the message in body type with its line breaks (`white-space: pre-line`), and "Reveal at 16:00, Manila time. In 25 minutes" in tabular figures. No gold, no glass, no glow, no animation: the countdown changes once a minute and the reveal plays the existing race-in once. In Anonymous mode the curtain is a short notice above the lanes and every bib is a mystery bib.
- **Schedule.** The chosen day is an ink plate. Each session is a ticket stub: the time stub is split from the event by a 2 px dashed perforation.
- **Motion.** The masthead rule draws in once on load (700 ms). The race lines draw in one after another (1400 ms each, 120 ms apart), and their day dots fade in after them. The SEMS-17 race of the bibs and the count-up of the points are kept. Moving between `/` and `/schedule` is an Inertia visit with prefetch on hover and a view transition: the masthead stays still while the page leaves upward (180 ms) and the next one rises in (280 ms). Every one of these is off under reduced motion.

### TV slideshow (SEMS-66)

TV mode plays the slides full screen on programme paper (night edition in dark), every size in `vh` (D131).

- **Slides.** Standings is the TV board as before. Every other slide (but an image) is a programme page under the same masthead as the board: the SEMS wordmark, the edition name in uppercase Big Shoulders at 4.5vh and the clock at 6vh, closed by a 5 px double ink rule. Titles are uppercase Big Shoulders 800 at 11vh (14vh for the SEMS introduction), body at 4vh to 4.4vh, notes muted at 2.4vh to 2.8vh, all in `vh`.
    - **Latest results:** the four newest released results as ruled rows: the event in Big Shoulders 5.4vh with its category and release time, then 1st, 2nd and 3rd, each the place in Big Shoulders, the team logo plate (7vh), the bib chip and the squad name on at most two balanced lines. Names are never truncated.
    - **SEMS introduction:** the title over a double rule, then the result path as three numbered steps (ink plates with the numeral in Big Shoulders 7vh). The numbers carry the order of the path, so they earn their place.
    - **Official partnership:** the title over a double rule, then four columns split by 1 px rules, each a 26vh white logo plate with the bib shadow, the label in Big Shoulders 9vh and the name muted.
    - **Made by JPG:** a split page: the JPG logo on a 52vh white plate, a double rule, then "Made by" muted at 8vh over the label at 30vh, the name and the credit line.
    - **Image:** the organizer's graphic letterboxed full bleed (`object-fit: contain`), no masthead.
      No gold, glass or glow on any slide.
- **Transition (the TV page turn, D132).** The next slide wipes in from the left over 900 ms (`clip-path` inset, `--pub-ease`) behind a vertical ink rule (at least 8 px, 1.2vh, with a paper edge) that rides the wipe edge, while the outgoing slide sinks back (scale 0.96, 3 px blur, 40 percent opacity). After 300 ms the title and then each row, step or column of the new page rises 4vh and fades in, 110 ms apart (700 ms each). The race-in replays when Standings enters. Under reduced motion it is a 300 ms fade with no wipe, rule or rise. This loop is the TV exception to the race being the page's single long moment.
- **Progress.** A muted bar along the bottom edge (at least 3 px, 0.4vh) grows across the slide's duration and holds while paused; hidden under reduced motion.
- **Kiosk controls.** A floating ink plate (paper text; cream with green-black text in the night edition) centred above the bottom edge with the dialog shadow and the 8px control radius, sized in `vh` (hit targets at least 48 px or 6vh). It rises 1.5vh and fades in over 240 ms on pointer move or focus within, and drops away when the screen goes back to sleep (fade only under reduced motion). Three groups split by 1 px rules: Previous and Next as icon buttons around a filled paper pill that reads PAUSE or PLAY in uppercase Big Shoulders with its icon; the position as "01 / 05" in Big Shoulders tabular figures over one dot per slide, the current dot stretched; Full screen and Exit TV mode as outlined text buttons. Every state is a word, every button presses to 0.97, and focus shows a 2 px paper ring.

### Infield lanes (signature, public page)

Five lanes on the green field, each a ruled row: rank, a run track holding the bib plate, the points at the finish line, the squad name and the gap to the leader. The bib sits along its run by its points on the scale, and the leader always reaches the finish line. Above the lanes a points scale hangs round tick marks (steps of 1, 2, 2.5 or 5 times a power of ten, about four spans). It starts at 0, or, when every team has more than half the leader's points, one step below the last team, so close gaps stay visible. Dashed distance markers run down every run under the inner ticks (`--m1` to `--m5`), and the labels thin out by the width of the run (container queries on `.pub-scale-run`): every label from 30rem, every second label plus the last below it, the first and last below 15rem, and only the last below 7.5rem, so no two labels ever overlap on a phone. A 1 px start line opens each run, a trail in the department's colour runs from the start line to the bib, and a double 1 px finish line closes every run at the same x. The leader's lane is gold with `lead-ink` text, ticks and finish line in `lead-ink`. Ties and movement are written in words.

The race (SEMS-17, the page's one authored moment): on first load and when TV mode opens, each bib runs from the start line to its place (1100 ms, `--pub-ease`, lanes 90 ms apart), its trail draws behind it with a clip-path, the points count up from zero in step, the scale marks fade in and the track bend in the field draws itself. The server renders the final state, so nothing waits on scripts. On a later snapshot the bib slides 240 ms to its new place, the lane reorders by FLIP, and a white "+points" flag rises above the bib and fades (2.6 s). Next to the update stamp a "Live" pill pulses a ring while polling is healthy, turns to "Reconnecting" or "No connection" otherwise, and one sentence in Big Shoulders states the race ("Red Lions lead Yellow Tamaraws by 17.0 points.").

### Schedule lanes (public, SEMS-45)

The schedule page at `/schedule` is set in the varsity programme (see above). Day plates sit under the masthead; the selected day is an ink plate with `aria-pressed`. Each session is a lane row on a 1 px `border-subtle` line, no cards: the time and the day names are set in Big Shoulders Display, the event is an h3, and the venue, duration and teams follow. Gold is only the "Up next" tag fill (`lead`) plus the soft `accent-bg` tint on those rows. The other tags use status colours: Now and Started success, Done neutral, Rescheduled warning. A line above the list says all N teams take part unless a session lists its teams; a session lists them only when not every team is entered, as the team logo plate and a bib chip (code with its colour stripe, plus the squad name), and team colours appear only on that stripe. Since SEMS-59 a session that lists exactly two teams is a matchup line: home logo, code in Big Shoulders 800 and squad name, a muted Big Shoulders "vs", then the away side mirrored, stacked under each logo on phones and side by side from 640 px, at most 34rem wide. Since SEMS-67 a match round uses the same matchup line; a side not known yet ("Winner of Round 1") takes the code's place in muted body type (15px, weight 700) with no logo, and a multi-day event adds its span to the category line ("Sports · Day 1 to Day 5"). From 1024 px a row reads like a printed schedule: time, event with its category, venue in its own column, then the status tags. The two filters are 44 px selects. Motion is transform and opacity only, with no colour transitions.

### Volunteer round card and match form (SEMS-67)

A round card on the volunteer home is an interactive `LaneRow`: the start time in a bib plate (`plate`, at least 56 by 64 px, extrabold tabular figures) as the leading slot, then the event name (extrabold, two lines at most), the round name (bold), the event's day span (muted), the matchup and the day, time and venue (`RoundFacts`), and a Primary badge (`info`, star icon), with a chevron as the trailing slot. The matchup is the two `TeamChip`s across a muted bold "vs"; a side not known yet is a dashed-border, muted, italic label in place of the chip. The match form (`MatchFields`) uses the house form fields only: a radio group "Did both sides play?", one optional score field per side, and "Who won?" with each side and Draw. No new token.

### Lane rows (kit and panels)

`LaneList` and `LaneRow`: rows at least 44 px tall, 12 by 16 px padding, separated by 1 px `lane` rules top and bottom; interactive rows take a `sunken` hover. The active row is the accent soft fill with a 1 px inset ring, or the danger pair. **Reading rows** are the panel equivalent: dashboard readings as rows at least 48 px tall divided by the panel lane colour, icon, label, optional detail in the tone colour and a tabular value; a loud row gets a soft danger fill.

### Bib plates

- **Mystery bib (public, SEMS-56):** in Anonymous mode each lane bib is a neutral plate in `--sems-infield-ink` with a "?" in `--sems-infield` Big Shoulders 800, the four pin holes and no stripe or trail, never a team colour; the lane reads "Mystery team".
- **Kit `TeamChip`:** white plate, 1 px `border`, 4px radius, at least 32 px tall, 800 weight tabular code, four lane-coloured pin dots, an optional team swatch dot, then the squad name.
- **Public lane bib:** white plate, 4px radius, team colour as a thin top stripe, the code in Big Shoulders 800, four pin holes cut in the lane colour, a small shadow.
- **Public result bib:** the same plate at 2rem tall with a `border-subtle` edge.
- **Team logo plate (public, SEMS-59):** the department logo filling a bib-white circular plate, 1 px `border-subtle`, the bib shadow, sized by `--pub-crest` (2rem in team lists, 2.75 to 3rem on a schedule matchup, 1.75 times the team name in a standings lane). The logo is a department mark beside its code and squad name, never chrome; a missing logo falls back to the code on the same plate. In TV mode the logo also rides on the race bib plate (5vh) left of the code, and the plate widens to 20vh.
- **Result podium (public, SEMS-17):** each released result stands its first three places on podium steps (second, first, third from left), heights 3rem, 4rem and 2.25rem, each a solid `plate` block with the rank in `plate-ink` Big Shoulders, on a 1 px `border` floor rule; the fourth and fifth follow as a compact line. Results hang on a 1 px timeline with a dot per release; a release from the last 30 minutes gets a filled `primary` dot with a pulsing ring and a "Just released" success tag.
- **Panel `.sems-bib-plate`:** white plate, 8px radius, pin marks in infield green, holding the organisation logo in the header band (36 px) and on the login (60 px, 88 px from 48rem).

### Result path (signature, staff and volunteer)

Three numbered checkpoints, Sent, Verified, Released, joined by 1 px connectors. Complete checkpoints are filled (app accent in the kit, `--sems-done` in the panels), the active one is gold with `lead-ink` and an edge ring that pulses outward in the kit (`animate-ring`), upcoming ones are outlined with muted labels. In the kit a completed connector draws in from the left when it mounts (`animate-draw`). Each step carries a screen-reader suffix (done, in progress or current step, not yet). Used only where a result's state is already shown: the COA queue, live feed and result monitor in the panels, and the event card, history and result form in the volunteer app, including a result not yet sent.

### Panel header band (signature)

The Filament top bar becomes the infield: a 4 px organisation-accent bar on top, then the SEMS dark lockup (24 px, 28 px from 64rem), a 1 px band rule, the organisation logo from branding on a bib plate, and two lines: "<Panel> panel, <Organisation>" at 15 px 700 and the edition name in `infield-muted`. Icons and search sit in `infield-ink`; hover is a 12% white wash and focus a 2 px ring in `infield-ink`. The panel login repeats the band as a left column with the lockup, the organisation plate, name and purpose.

### Rehearsal band

A rehearsal edition is marked once per surface by a diagonally hatched band. In the panels it sits under the header band: hatched rehearsal ground with a 1 px gold bottom rule and a centred plate, "Rehearsal edition: training data, never published", with an icon. In the volunteer app it is the kit `Banner` of kind `rehearsal`: alternating `accent-bg` and `warning-bg` stripes at 135 degrees, "Rehearsal edition. Nothing here is official." The judge app shows no rehearsal marker.

### View as banner (SEMS-57)

While a super administrator views SEMS as another staff account (D112), a solid ink bar (`plate`, `#111827`) 3.25rem tall is fixed at the top of every panel page, the wrong panel page and the error pages, with a 1 px gold (`lead`) bottom rule. It is not a rehearsal marker and carries no hatching. On the left, the incognito icon in a round translucent badge, "Viewing as" in 75% white, the name in bold and the role label in a translucent pill; on the right, one gold button with a back arrow, "Return to <impersonator name>" (`lead` with `lead-ink`, 44 px high, 2 px white focus ring). Gold appears only on Return. Under 40rem the role and the impersonator name hide and the button reads "Return". The bar is the first focusable element, never dismissible, hidden in print, and uses no script.

### Error and wrong panel pages (SEMS-57)

The 403, 404, 419 and 500 pages and the wrong panel page (D113) share one self-contained layout with inline styles. The SEMS lockup (28 px) sits on the green infield band (at least 56 px), with a 4 px accent bar on top (the refused panel's accent on the wrong panel page) and two painted lane lines along its foot. Below, one card is centred on the `surface` ground: at most 32rem wide, 12px radius, a 1 px `border-subtle` rule, no shadow. The card opens on an infield field, crossed by a pair of 28% white lane lines, that carries the page's sign. On an error page this is the code on a bib plate (white, 4px radius, four pin marks, 800-weight 2.75rem tabular digits, the small plate shadow). On the wrong panel page it is the refused panel's logo plate, a dashed lane arrow, and the viewer's own panel plate, which is ringed in `infield-ink` and captioned "Your panel" while the refused one reads "<label> panel" in `infield-muted`. Inactive accounts and volunteers see only the refused plate. Below the field are an 800-weight heading (1.375rem, 1.5rem from 30rem), muted body text, and the actions. There is one primary green button with a trailing arrow, and the wrong panel page adds an outlined "Sign out" with its icon. Buttons stack full width on phones and sit in a row from 30rem. "Error <code>. Reference <request id>" closes the card in small type under a 1 px rule. Focus is a 3 px `focus` outline at 2 px offset. Light and dark follow `prefers-color-scheme`: dark uses the `dark-*` grounds and text, and the card is `dark-surface-raised` on `dark-page`. There is no glass, glow, gradient or gold.

### Sync pill

One per PWA header: a 2 px soft badge at least 32 px tall with icon, words and tone. Waiting to send (warning), Sending (info, spinning icon, still under reduced motion), Sent (success), Not sent and Needs a decision (danger). A count is added in brackets.

### The SEMS mark (D48)

The Segment S: the S of SEMS drawn as a scoreboard digit (it also reads as 5) from five bevelled segments, four in the body colour and the middle one gold. Path data has one source, `frontend/packages/ui/src/components/brand/artwork.ts` (`SEMS_MARK`, `SEMS_WORDMARK`); files in `public/images/brand/` (`sems-mark.svg`, `sems-lockup.svg`, `sems-lockup-dark.svg`, `og-sems.png`). What the artwork sets: body `#0B5D33` on light grounds and `#E8EDE9` (or the current text colour) on dark and green grounds; the middle segment gold in every version except the judge tile, where the tile is gold and the segment green; only the first S of the wordmark carries gold; the files keep 24 units above and below the artwork. Clear space, minimum size and a misuse list are not set: see `docs/16-ux-and-ui.md` and open item OI-89. The NDDU seal and the SSG, COA, TVP and JPG logos are organisation marks, never the SEMS mark; they appear on the public page, the panel logins and the panel header bands, and not in the volunteer or judge app.

### Motion

Movement uses `transform` and `opacity`; the public page also draws lines with `clip-path` and SVG `stroke-dashoffset`, and colour changes on hover use short colour transitions. The kit easing is `--ease-sems` (`cubic-bezier(0.16, 1, 0.3, 1)`), shared by the public page; the panel sidebar uses `cubic-bezier(0.22, 1, 0.36, 1)` for its 160 ms background change. Durations: 120 ms press and hover, 150 ms fade, 180 ms rise (lane rows rise in once when they mount), 240 ms sheet, bib movement and FAQ chevron, 420 ms connector draw. The public race is the one longer authored moment (1100 ms per lane, under 2.2 s in all). Loops are small and state-bound: the live ring and the fresh-release ring (1.8 s), the kit's active-checkpoint and next-rank rings (1.8 s), and the baton that travels the "Who runs the results" path every 6 s from 1024 px. Where the browser supports scroll timelines, the podium steps rise and the path connectors draw as they scroll into view; elsewhere they are simply drawn. Under `prefers-reduced-motion: reduce` the kit cuts every animation and transition to 0.01 ms and hides the rings, the public page skips the race, the count-up, the rings, the baton and the scroll drawing and shows the final state, keeps the "+points" flag as a short fade, removes its transitions and skeleton pulse and its smooth scrolling, and the panels remove the sidebar transition.

## Do's and Don'ts

### Do:

- **Do** put the brand on the infield band and field (`infield`), and keep the ground below it quiet (`page`, `surface`).
- **Do** spend gold (`lead`) on one thing per screen: the leader or the next action, with `lead-ink` on it.
- **Do** separate list items with 1 px lane rules and keep 2 px for control outlines.
- **Do** show a team as its bib plate code plus squad name; its colour is a stripe or swatch, never chrome.
- **Do** show a result's state with the three-checkpoint result path wherever that state is already on screen.
- **Do** keep text at 4.5:1 and UI parts at 3:1 in light and dark, and add every new token pair to `frontend/packages/ui/src/tokens/tokens.test.ts`.
- **Do** keep touch targets at 44 px (56 px for volunteer rank controls and large buttons), body text at 16 px and inputs at 18 px on phones.
- **Do** use tabular figures for scores, points, ranks, gaps and times.
- **Do** theme the browser defaults from tokens: focus ring, `::selection`, caret and scrollbar.
- **Do** keep routine motion to transform and opacity between 120 and 240 ms, keep the race as the public page's single long moment, and give an instant state change under reduced motion.
- **Do** draw the SEMS mark only from `artwork.ts` or the files in `public/images/brand/`.

### Don't:

- **Don't** set text in raw gold or in SSG yellow; use `accent-ink`, `accent-soft-ink` or the panel's ink.
- **Don't** use Big Shoulders Display outside the public page and the judge app, and don't load any other web font.
- **Don't** add coloured side stripes thicker than 1 px, glass or backdrop blur, glows, gradient text or hard offset shadows.
- **Don't** add eyebrow or kicker labels, uppercase letter-spaced micro labels, or section numbers.
- **Don't** use emoji or Unicode glyphs as icons: lucide in the kit and PWAs, inline SVG on the public page, Heroicons in Filament.
- **Don't** nest cards or build dashboards as grids of stat cards; panel readings are lane-ruled rows.
- **Don't** show an organisation logo in the volunteer or judge app, or use an organisation logo as the SEMS mark.
- **Don't** add a second rehearsal marker on a surface that already has the hatched band.

# SEMS: FEATURE PROMPT (SEMS-35 Make the PWAs have a laptop version)

Scoring and Event Monitoring System (SEMS). Laravel 13 with four Filament 5 panels (`admin`, `organizer`, `tabulator`, `publication`), two Vue PWAs (volunteer, judge) and one Inertia public page. The NDDU deployment labels the roles JPG, SSG, COA and TVP (branding, D55, D58). The general template is `docs/prompts/feature-prompt.md`. Run this from the repository root.

## 0. THE TICKET (read this first, it is the bulk of the task)

The owner's words, in short: "All I need is that the two PWA apps should have a laptop version. It looks weird on a laptop or bigger devices right now but it looks okay on mobile. Have a web-like desktop version so that if a judge or a volunteer uses a laptop, it still looks good. The judge and volunteer PWA apps should look good, okay and responsive even on desktop or bigger devices."

And: review the documentation fully to understand both apps, then make the volunteer and judge PWAs adapt to laptop and desktop viewports. Adjust layout structure, CSS and UI components so a judge or volunteer on a larger screen gets a professional, well-proportioned, optimised web interface, without breaking the existing mobile view.

This is a frontend layout feature. No backend, API, schema, rule or data change. Read, analyse and understand the documentation first, without missing a detail (section 1), so the layout change lands once in the shared kit and the app chrome, then screen by screen, never as one-off patches.

The owner answered "all defaults" on 2026-11-10 to every question of the first draft of this prompt. Those answers are in section 0.3 and are binding. Do not ask them again.

### 0.1 What the code already gives you (verified 2026-11-10, re-check before relying on it)

Shell and navigation

- Both apps render inside `AppShell` from `@sems/ui` (`frontend/packages/ui/src/components/layout/AppShell.vue`). It has a skip link, a sticky header (`bg-infield`, safe-area top inset, `min-h-14`, slots `leading`, `brand`, `actions`, a 4 px painted lane-line strip), a `banners` slot under the header, a `main` with `id="main-content"` and `tabindex="-1"`, an optional sticky bottom `nav` (safe-area bottom inset) and a `ToastRegion` offset above the nav. The header row, `main` and the nav row are each capped at `max-w-3xl` (48rem) with `px-4 md:px-6`. On a laptop that is a narrow centred strip under a full-width green band, with a phone-style tab bar stretched across the bottom: the "looks weird" the owner sees.
- `BottomNavItem` (`components/layout/BottomNavItem.vue`) is a reka-ui `Primitive` with props `label`, `icon`, `active`, `badge`, `as`, `class`. It sets `aria-current="page"` when active, is `flex-1` and `min-h-16`, shows a 4 px top bar in `border-app-accent` and `bg-app-accent-soft` when active, and a count badge in `bg-accent`.
- App chrome per app in `frontend/apps/{volunteer,judge}/src/shared/chrome/`:
  - `AppFrame.vue`: `AppShell` with `app-label` ("Volunteer" or the judge label), a back `RouterLink` in `leading` when `back` is set (otherwise the brand wordmark, with the header `h1` made `sr-only` and a visible `PageHeader` in the page), `SyncStatus` in `actions`, `GlobalBanners` in `banners`, `MainNav` in `nav` when `nav` is true.
  - `AuthFrame.vue`: `AppShell` with the brand, banners, a `PageHeader`, no nav. Used by login, privacy and change password.
  - `MainNav.vue`: volunteer items Events (`home`, also active on `event`), Queue (`outbox`, badge = unsent rows), History (`history`), Account (`account`). Judge items Rounds (`home` with `?list=1`, active on `home`, `round`, `entry`, `review`), Unsent scores (`outbox`, badge), Account (`account`).
  - Also `GlobalBanners`, `SyncStatus`, `NotFoundView`, judge `RouteFailure`.
- `App.vue` holds only the `RouterView` (the judge app adds `RouteFailure` on a failed lazy route).

Routes and screens

- Volunteer (`frontend/apps/volunteer/src/router.ts`): `/login`, `/change-password`, `/privacy`, `/` home (events with `Tabs`, `ConnectionBadge`, `ScopeCard`, `EventCard`), `/events/:eventId` event detail (sections, three `LaneList`s, `Card`), `/events/:eventId/result/:scope` result form (`ResultFormView` with `RankPicker`, `RankReorder`, `ScoreFields`, `PhotoPicker`, `EntryStatusList`, `ReviewPanel`, five sections and one form), `/events/:eventId/forfeit`, `/queue` outbox (`QueueRowCard`), `/history` (`StatusBadge`, `ResultPath`), `/account`, not found.
- Judge (`frontend/apps/judge/src/router.ts`): `/login` (`PinInput`), `/privacy`, `/` home (assigned events and rounds), `/rounds/:roundId` round (`RoundGate`, `PhaseNotice`, `TeamChip` entry list), `/rounds/:roundId/entries/:entryId` entry scoring (`ScoreField`, `TotalMeter`, `SaveLine`), `/rounds/:roundId/review` review and lock (`LaneList`, `Lock`), `/queue` outbox (`QueueRow`), `/account`, not found.
- Every view uses kit components and grid stacks (`grid gap-3` to `gap-6`). Nothing uses an `lg:` breakpoint today. Only a few places use `md:` (shell gutters) or `max-w-prose` and `max-w-xs` (privacy text, not-found and form buttons).

Kit, tokens, tests

- Kit components in `frontend/packages/ui/src/components/{layout,overlay,feedback,form,status,scoreboard,tabs,button,sortable,brand,theme}`. `Sheet` wraps `Dialog`, sizes come from `overlay/overlay.variants.ts`. Classes merge with `lib/cn`.
- Tokens in `frontend/packages/ui/src/tokens.css` (Tailwind mapping, radii, shadows, type, motion, `min-h-tap`, a reduced-motion block) and `palette.css` (all `--sems-*` colours, light, dark by preference, dark by choice). App styles in `frontend/apps/*/src/styles.css` (14 lines each). Tailwind 4 default breakpoints: `sm` 40rem, `md` 48rem, `lg` 64rem, `xl` 80rem, `2xl` 96rem.
- Class contracts are tested by render-to-string in Node (no DOM, drift 28): `frontend/packages/ui/src/components/responsive.test.ts` asserts the `AppShell` classes (`min-h-dvh`, never `h-screen`, safe-area insets, `md:px-6`, `max-w-3xl`, the nav-aware toast offset), the button wrap rules, lane rows `min-w-0` and `break-words`, banner wrapping, `Dialog` and `SyncPill`. Also `layout.test.ts`, `overlay.test.ts`, `kit.test.ts`, `infield.test.ts`, `form.test.ts`, `status.test.ts` and the app view tests (`*.view.test.ts`, `flow.test.ts`, `blind.test.ts`).

Design rules that stay (from `DESIGN.md` and `docs/16-ux-and-ui.md`)

- `DESIGN.md` "Layout" records the PWAs as "one centred column (max 48rem, 16 px side padding, 24 px from 768 px) under a sticky infield header at least 56 px tall, with an optional sticky bottom navigation; safe-area insets are respected. Lists run edge to edge inside the column as lane rows."
- The public page already has a laptop layout to learn from: centred at max 80rem, gutters 16, 24 (from 640 px) and 40 px (from 1024 px), an asymmetric two-column split from 1024 px with a sticky heading. The panels wrap their header band below 64rem.
- The Infield world: NDDU green header band with painted lane lines, quiet page ground, 1 px lane rules instead of cards (The Lane Rule), gold only for the leader or the next action (the judge accent is gold, drift 37), the system font stack in the PWAs (Big Shoulders Display is public-page only, The One Display Face Rule), tabular figures for every number, flat by default (shadows only on the raised card, dialogs and sheets), lucide icons, no emoji, no organisation logo in the PWAs, one `SyncPill` per header, the result path signature.
- Touch targets 44 px, 56 px for volunteer rank controls and large buttons, body 16 px and inputs 18 px on phones. Motion transform-led and off under reduced motion.

Constraints that touch this feature

- NFR-PERF-001: 150 KB gzip first-route JS. The volunteer app is already over at 161.1 KB (OI-73, drift 25), the judge app is 138.4 KB. This feature adds CSS only and must not add JS to the first route.
- Blind judging (`docs/10-judging-rules.md`, FR-JDG, `blind.test.ts`): a judge never sees other judges' scores. More room on screen never shows more data.
- Offline first (`docs/12-realtime-and-offline-sync.md`): drafts in Dexie, the outbox, idempotency keys, the service worker and update flow keep working the same on every width.
- Privacy (`docs/18-privacy.md`): the privacy notice gate (OI-90) and sign out stay obvious, laptops are often shared.

### 0.2 Design (decided, build exactly this)

Breakpoints

- Below `lg` (1024 px) every screen of both apps renders exactly as today: same classes, same order, same bottom nav. Every change is additive under `lg:` and, where it helps, `xl:` and `2xl:`.
- `md` (768 px to 1023 px, tablets and small windows) keeps the current single column.

Shell (`AppShell`, one change for both apps)

- From `lg`: the header row, banners and `main` widen to `max-w-6xl` (72rem) with 40 px side gutters (`lg:px-10`), centred, so header content lines up with the page content.
- From `lg`, when a `nav` slot exists, the layout becomes a two-column grid: a sticky left side rail (about 15rem wide, full height under the header, `bg-surface-raised`, a 1 px lane rule on its inner edge) holding the nav, and the content column on the right. The bottom nav is hidden from `lg` and the rail is hidden below `lg`, so exactly one nav exists in the accessibility tree at a time, with the same `aria-label`.
- The `nav` slot content renders once per layout. Prefer one nav element whose classes switch from a bottom bar to a rail with breakpoints over rendering the slot twice. If two renders are unavoidable, the hidden one is `display: none` (not just visually hidden) so it is out of the tab order and the accessibility tree.
- The `ToastRegion` loses its nav offset from `lg` and sits bottom right of the content column.
- The skip link, `main` focus target, safe-area insets, `min-h-dvh` and the sticky header stay.
- Screens without a nav (`AuthFrame`) get no rail.

Navigation item

- From `lg`, nav items in the rail are horizontal rows: icon, label, badge at the row end, at least 48 px tall, full rail width, left-aligned. The active item shows a 4 px bar on the left edge (instead of the top), `bg-app-accent-soft` and `text-app-accent-text` bold, `aria-current="page"` unchanged. Hover uses `hover:bg-sunken`, focus is visible. Labels never truncate in the rail.
- Add this as breakpoint classes on `BottomNavItem` (or a prop with a default that keeps today's output). Keep the component name and props backward compatible.

Page content width

- Inside the content column, forms and reading text keep a readable measure: single forms and account screens at `max-w-2xl`, privacy text at `max-w-prose`. Lists and work screens use the full column.
- `PageHeader` aligns with the content and can hold actions on the right from `lg` where the phone layout puts them below the title.

Volunteer screens from `lg`

- Home (events): `Tabs` stay, scope cards and event cards become a responsive grid (2 columns from `lg`, 3 from `xl`), each card keeps its lane-rule look and full tap area. `ConnectionBadge` sits in the page header row.
- Event detail: two columns, the event facts and schedule (`Card`, first sections) on the left at about 1fr, the entry, session and result lists (`LaneList`s) on the right at about 2fr. Primary actions (enter result, report forfeit) stay visible at the top of the right column.
- Result form: two panes. Left (about 3fr): rank picker or score fields, rank reorder, entry status list. Right (about 2fr, sticky under the header): photos, the review panel, the send button and the result path. The form element still wraps both panes so Enter and submit behave as today. On a phone the order stays exactly as now.
- Forfeit: a centred `max-w-2xl` form.
- Outbox (queue) and History: the list widens to the column, rows show their fields on one line where the phone wraps them (status, event, scope, time, action at the row end), lane rules kept. No table element unless the rows are already tabular.
- Account and change password: `max-w-2xl`, sign out button aligned left, not full width.
- Login, privacy, change password (`AuthFrame`): from `lg` a centred card (`max-w-md` for login, `max-w-2xl` for privacy) on the page ground with the infield header kept, the wordmark above the form, the form at its phone width.
- Not found: centred, button `max-w-xs` as today.

Judge screens from `lg`

- Login with `PinInput`: centred `max-w-md` card, the PIN boxes at their phone size, keyboard entry works (type digits, Backspace, paste) as today.
- Home: assigned events and rounds as a grid (2 columns from `lg`, 3 from `xl`).
- Round: the entry list (`TeamChip` rows) uses the full column as a 2-column grid from `xl`, `RoundGate` and `PhaseNotice` stay full width above it.
- Entry scoring: two panes. Left (about 2fr): the score fields (`ScoreField`) as a 2-column grid from `xl` when there are more than three criteria. Right (about 1fr, sticky): `TotalMeter`, `SaveLine`, the next and previous entry links and the review action. No route change: use only data the entry route already has in its stores. Blindness unchanged.
- Review and lock: the `LaneList` uses the column, totals right-aligned with tabular figures, the lock action in a sticky right pane or at the list end, the lock confirm dialog unchanged.
- Outbox and Account: as the volunteer equivalents.

Overlays, banners, feedback

- `Sheet`: bottom sheet below `lg`, from `lg` a centred dialog at `max-w-lg` (or the variant width it already has for dialogs) with the dialog shadow, scrim and focus trap unchanged. `ConfirmDialog` and `Dialog` keep a bounded width on wide screens.
- `GlobalBanners` (offline, rehearsal, update, install prompt) align with the content width from `lg`.
- `ErrorState`, `EmptyState`, `OfflinePage`, `Skeleton` and `SkeletonRows` centre in the content column with their current max widths.

Keyboard, pointer, accessibility

- Visible focus on every control, Tab order matches the visual order in both layouts, no hover-only control, hover states on rows and nav items. Touch sizes stay (touch laptops). No horizontal scroll from 320 px to 2560 px, readable at 200% browser zoom (zoom on a 1280 px laptop must fall back to the phone or tablet layout cleanly). Landmarks unchanged: one `header`, one `nav`, one `main`.

Out of scope (YAGNI)

- No new route, nested route or split-view router change. No user layout setting. No JS resize listener or `matchMedia` where CSS breakpoints do the job. No new dependency, font or icon set. No change to stores, API client, offline queue, Echo, service worker, manifests or the PWA install flow. No change to the public page or the panels.

### 0.3 Owner answers (all defaults, 2026-11-10, binding)

1. Breakpoint: the desktop layout starts at `lg` (1024 px). `md` keeps the current column.
2. Navigation on desktop: a left side rail with the same items, labels, badges and active rules.
3. Page width: content max 72rem (`max-w-6xl`) with 40 px gutters, matching the public page rhythm.
4. Two-pane work screens: volunteer result form and judge entry scoring (plus the sticky action pane on judge review). Other screens widen as grids or wider lists as in 0.2.
5. Sheets become centred dialogs from `lg`.
6. Update the class contracts in `responsive.test.ts` and siblings to the new desktop classes, keeping every mobile assertion. This is a deliberate contract change, never a weakening.
7. Verification: headless Chrome screenshots of every screen at 390, 768, 1280, 1366 and 1920 px, light and dark, through `npm run build:pwa` served by Herd, with the local accounts and the local demo data. Real laptops and phones stay unverified and are reported.
8. Docs: D60, `DESIGN.md` Layout and components, `docs/16-ux-and-ui.md`, the volunteer and judge guides, the change log, `CLAUDE.md`.

## 1. LOAD

- Read FEATURE DETAILS at the bottom first, then section 0.
- Read `CLAUDE.md` fully. Load state, pending queue, constraints, known bugs and drift. Its constraints are binding.
- Read every doc fully, every line: `docs/01` to `docs/31`, `docs/README.md`, `docs/guides/`, `PRODUCT.md`, `DESIGN.md`, `README.md`. Use parallel `Explore` agents by file range and say which reads an agent did. Must-read yourself, in full: `DESIGN.md`, `PRODUCT.md`, `docs/01-prd.md` (personas, devices), `02` (FR-VOL, FR-JDG), `03` (NFR-PERF, NFR accessibility and compatibility), `10` (blind judging), `12` (offline), `16-ux-and-ui.md` (screen inventory, the Infield design, breakpoints), `18` (privacy), `20` (testing), `26`, `27`, `28`, `30` (last section and id), `31` (recipes), `docs/guides/role-volunteer.md`, `docs/guides/role-judge.md`.
- Read the code fully before any edit:
  - `frontend/packages/ui/src`: every file in `components/layout`, `components/overlay`, `components/feedback`, `components/status`, `components/form`, `components/tabs`, `components/button`, `index.ts`, `tokens.css`, `palette.css`, `theme`, `lib`, and every test there.
  - `frontend/apps/volunteer/src` and `frontend/apps/judge/src`: `App.vue`, `main.ts`, `app.ts`, `bootstrap.ts`, `router.ts`, `styles.css`, everything in `shared/chrome`, every view and component in `features/*`, every view test.
  - Each workspace's `package.json`, Vite config and Tailwind source setup, the root `vite.config.*` and `package.json` scripts.
  - `resources/js/components/public` and `resources/js/pages` for the existing laptop patterns (reference only, never edit).
- Grep every reach of `max-w-3xl`, `BottomNavItem`, `AppShell`, `AppFrame`, `AuthFrame`, `MainNav`, `Sheet`, `ToastRegion`, `md:`, `lg:`, `xl:`, `min-h-tap`, `max-w-` across `frontend/` and their tests.
- Read `.ai/rules/index.md` if `.ai/rules` exists. It does not today.
- List all skills. Read fully every relevant one before use (section 3).
- Boost MCP: `search-docs` for Tailwind 4 responsive variants, `@container` queries and grid. If it fails to connect (drift 13), say so and read the installed `tailwindcss` package and the `tailwindcss-development` skill.
- Confirm the branch `feature/SEMS-35-make-pwa-have-a-laptop-version` with `git branch --show-current`. Check `git status`. This prompt file (`docs/prompts/sems-35-pwa-laptop-version.md`) may be untracked: commit it in the first docs commit. Leave any other change you did not make untouched and report it.
- State the current project state in one sentence, with the `CLAUDE.md` state date and today's date.

## 2. CLARIFY (gate)

- The owner answered all defaults (section 0.3). Do not re-ask them.
- Ask only what the code raises that sections 0.2 and 0.3 do not cover, numbered, each with a recommended default. Candidates if the code shows them: a screen not listed in 0.2, a kit component that both apps style differently, a test that cannot keep its mobile assertion, a layout that would need a route change, a size budget the CSS would break.
- If nothing new comes up, state "No open questions, proceeding with the owner's defaults" and give the proposed approach, no code: files to edit, units to add, tests to change and add, docs, skills and agents, planned commits in order. Then proceed without waiting.
- If a new question does come up, STOP until answers or "use defaults".

## 3. PROJECT

- Stack: Vue 3.5 with TypeScript 5.9 and vue-tsc 2.2, Vite 8 with vite-plus 0.3 (`vp`: oxlint, oxfmt, Vitest), Tailwind 4.3, `vite-plugin-pwa` 2 with Workbox, pinia, vue-router, Dexie 4.4, zod 4.6, reka-ui, `lucide-vue-next` (drift 24), `laravel-echo` 2.6 with `pusher-js`. Node 22. Backend for context only: PHP 8.5, Laravel 13.35, Filament 5.10, Sanctum 4.3, Inertia 3, Wayfinder 0.1, Pest 5.3, PHPStan 2.3 via Larastan at level `max`. Exact versions: `CLAUDE.md` Stack.
- Key paths: `frontend/packages/ui/src/{components/*,tokens.css,palette.css,theme,lib,index.ts}`, `frontend/apps/{volunteer,judge}/src/{App.vue,router.ts,styles.css,shared/chrome,features/*}`, `frontend/packages/{api-client,offline-queue,echo}` (untouched), `resources/js/components/public` (reference only), `public/{volunteer,judge}` (built, git-ignored), `DESIGN.md`, `docs/16-ux-and-ui.md`, `docs/guides/`.
- Commands:
  - test `npm test` (Vitest through `vp test run`) and `composer test` (or `php artisan test --compact` if Composer's 300 s timeout stops it)
  - single `npx vp test run <file>` (for example `npx vp test run frontend/packages/ui/src/components/responsive.test.ts`)
  - analyze `npm run types:check` (regenerates the PWA Wayfinder routes, then `vue-tsc` for the root and every workspace) and `composer types:check`
  - lint `npm run check` and `composer lint:check`, `composer refactor:check`
  - format `npm run check:fix` (and `vendor/bin/pint --dirty --format agent` only if PHP changes)
  - build `npm run build:pwa` (volunteer and judge into `public/volunteer` and `public/judge`) and `npm run build`
  - full gate `composer ci:check`
  - audit `composer audit` and `npm audit --omit=dev`
- Environment: Windows with Herd serving `scoring-and-event-monitoring-system.test`. Run `php`, `composer` and git commits from PowerShell. Redirect Composer script output to a file. Run `php artisan optimize:clear` before Pest when config or routes are cached (cached config points the tests at the local MySQL and can wipe it).
- Conventions: `<script setup lang="ts">`, typed `defineProps` with `withDefaults`, a `class` prop merged through `cn`, variants in `*.variants.ts`, kit components exported from `@sems/ui` `index.ts`, design tokens (`bg-page`, `bg-surface-raised`, `bg-infield`, `text-fg`, `text-fg-muted`, `border-lane`, `border-border-subtle`, `bg-app-accent-soft`, `text-app-accent-text`, `min-h-tap`, `ease-sems`) never raw colours or arbitrary hex, `data-app` accent per app, lucide icons with `aria-hidden`, single root element per component, `min-w-0` and `break-words` on anything holding names, `dvh` never `vh` for app height, Wayfinder for any route call, no hard-coded URLs. Names from `docs/28-glossary.md`. Zero code comments. Next free ids read from the files (expected D60, OI-150, CL-291, change-log section T).
- Agents:
  - `sems-explorer`: reach of the shell, nav and breakpoint classes before editing.
  - `sems-frontend`: the kit changes and both apps' chrome and views. Split by file set if parallel: one writer for `frontend/packages/ui`, one for `frontend/apps/volunteer`, one for `frontend/apps/judge`, after the kit lands.
  - `sems-tests`: Vitest contract updates and new contract tests.
  - `sems-gate`: every gate, builds and sizes.
  - `sems-docs`: `DESIGN.md`, docs, guides, `CLAUDE.md`.
  - `sems-reviewer` and `sems-security`: the final diff.
  - `impeccable-finish-reviewer`: the screenshots against `DESIGN.md` and section 0.2.
  - `Explore`: parallel read-only doc reads.
- Skills:
  - `tailwindcss-development`: every responsive class, grid and token change.
  - `impeccable`: responsive layout, hierarchy and polish review, inside the Infield world.
  - `frontend-design:frontend-design`, `redesign-existing-projects`, `high-end-visual-design`: direction checks only. `DESIGN.md` and section 0.2 win on any conflict.
  - `testing-best-practices`: before writing or changing tests.
  - `infer-conventions`: when a sibling file's pattern is unclear.
  - `run`: to build the PWAs and take screenshots.
  - `inertia-vue-development`, `wayfinder-development`: only if the public page or a route call changes (expected: they do not).
  - `laravel-best-practices`: only if PHP changes (expected: none).
  - `deploying-to-cloud`: does not apply (D20).

## 4. IMPLEMENT

### 4.1 Design first

- Restate acceptance criteria as testable checks before code, mapped to FR and NFR ids, at least:
  - AC-1 Below 1024 px every screen of both apps renders exactly as today: same classes in the mobile layer, same order, same bottom nav, same toast offset.
  - AC-2 From 1024 px the shell content is `max-w-6xl` with 40 px gutters, the bottom nav is gone and a left rail shows the same items, labels, badges and active state with `aria-current="page"`, and only one nav is in the accessibility tree.
  - AC-3 No screen shows a narrow strip in a wide window: every volunteer and judge screen in 0.2 has the layout described there.
  - AC-4 Volunteer result form and judge entry scoring are two panes from `lg`, the action pane is sticky, submit, save, Enter and the confirm dialogs behave exactly as before.
  - AC-5 Auth screens are centred cards from `lg`.
  - AC-6 Sheets are centred dialogs from `lg`, focus trap and Escape unchanged.
  - AC-7 No horizontal scroll from 320 px to 2560 px. Readable at 200% zoom. Focus visible, Tab order follows the visual order, no hover-only control, touch sizes kept.
  - AC-8 Light, dark (by preference and by choice), judge gold, the rehearsal banner, offline, update and install banners, every sync pill state and reduced motion hold on desktop.
  - AC-9 Blind judging: the judge sees no more data on desktop than on a phone (`blind.test.ts` and the view tests still pass unchanged in meaning).
  - AC-10 First-route JS gzip size does not grow. CSS growth is measured and reported.
- Place every responsibility in its layer:
  - Shell and navigation structure: `AppShell`, `BottomNavItem` in `@sems/ui`.
  - Overlay sizes: `overlay.variants.ts`, `Sheet`, `Dialog`.
  - App identity and nav items: `AppFrame`, `AuthFrame`, `MainNav` per app (no logic change in `MainNav`).
  - Screen layout: each feature view's template classes only. Stores, pure modules (`payload.ts`, `ranking.ts`, `scale.ts` and the like), transports and guards stay untouched.
  - Tokens: `tokens.css` only if a new width or spacing token is genuinely needed (for example a rail width), with a name in the existing scheme.
  - No validation, authorization, persistence or business logic moves or changes.
- Reuse first: `AppShell`, `PageHeader`, `LaneList`, `LaneRow`, `Card`, `Dialog`, `Sheet`, `ConfirmDialog`, `overlayContentVariants`, `buttonVariants`, `cn`, the existing tokens, and the public page's grid and gutter patterns. Search before writing.
- Order of work: kit shell and nav first (with its tests), then overlays, then volunteer chrome and screens, then judge chrome and screens, then screenshots, fixes, docs.
- Use project skills whenever their purpose matches. Hard constraints win over skill instructions.

### 4.2 SOLID

- Single Responsibility: each component and module has one reason to change. The shell owns page structure, chrome owns app identity, views own screen content. Layout work never touches stores, transports or payload builders.
- Open/Closed: add desktop behaviour through breakpoint classes and props with defaults on existing kit components. The mobile output stays unchanged.
- Liskov Substitution: a nav item in the rail honours the `BottomNavItem` contract (`label`, `icon`, `active`, `badge`, `as`, `class`, `aria-current`). No component drops a prop or slot a caller uses.
- Interface Segregation: small props. No component takes options only one app needs, and no screen-specific option leaks into the kit.
- Dependency Inversion: components receive data through props, slots and the existing pinia stores. No global lookups and no `window` size listeners where CSS breakpoints do the job.

### 4.3 Code quality

- DRY: one shell and one nav item for both apps. A layout pattern used on several screens (a two-pane split, a card grid) goes into a class constant in the kit or one kit component once, not copied per view. Leave coincidental similarity alone.
- KISS and YAGNI: CSS breakpoints first, CSS grid for panes, `sticky` for action panes. No layout engine, no resize observer, no user setting, no new dependency.
- Guard clauses and early returns in any script logic. Max two nesting levels. No else after return.
- Small components with one purpose and few props. Group related props into a typed object.
- Names reveal intent and use domain terms. Booleans read as questions (`hasNav`, `isActive`). No unclear abbreviations.
- Strict typing: typed props and emits, no `any`, union types for fixed sets, no magic numbers (Tailwind scale and tokens).
- Prefer immutable values. Keep side effects at the edges.
- Talk only to direct collaborators. No long call chains.
- Errors: no new error paths expected. `ErrorState`, `RouteFailure`, `OfflinePage` and not found keep working on both layouts.
- Return empty arrays, never null. Make optional values explicit.

### 4.4 Data and persistence

- No schema, migration, API, Dexie store, idempotency or service worker change. If one turns out to be needed, stop and ask.
- Drafts, the outbox, idempotency keys, judge saves and locks behave exactly as before on every width.

### 4.5 Interfaces and integration

- The API, response shapes, problem+json errors and Wayfinder routes do not change.
- Keep kit component interfaces backward compatible: any new prop has a default that keeps today's output, and `@sems/ui` exports stay.
- Wire every integration point: both `AppFrame` and `AuthFrame`, both `MainNav`, every routed view in both routers, `NotFoundView`, `RouteFailure`, `GlobalBanners`, `SyncStatus`, the install prompt, update and offline banners, `ToastRegion` offsets, `Sheet` and `Dialog` sizes.
- PWA manifests, `display`, orientation and icons stay unchanged.
- New config keys go in `.env.example` with placeholder values only. None expected.
- No external calls. No new caching. The service worker precaches the rebuilt assets as today.

### 4.6 Completion

- Build the feature completely, end to end, for every screen of both apps listed in 0.1. No stubs, TODOs or placeholders.
- Edit files in place. No duplicate or parallel files, no separate "desktop app" or desktop copies of views. New files only inside the established structure.
- Refactor only what the feature needs. A bug the work finds gets a failing-first test and its own commit, or an OI row when it needs an owner decision.
- Agents: use the project agents by name. Read-only explorers in parallel. One writer per file. Verify every agent result against source.

## 5. SECURITY GUARDRAILS (mapped to OWASP Top 10:2025)

Controls and abuse cases live in `docs/17-security.md`. Read it first.

### A01 Broken Access Control

- Deny by default. Route guards (`guards.ts`) and the server stay the only access control. A desktop layout never exposes a route, control or field the role lacks.
- The judge layout never shows other judges' scores or entries outside the judge's assignment. Blindness applies at every width.
- No outbound requests from user input.

### A02 Security Misconfiguration

- Debug off outside local. Keep the CSP, security headers, `config/cors.php` and the service worker scope (`sw-scope.ts`) unchanged.
- No inline scripts or styles that the CSP would need to allow. Arbitrary Tailwind values compile into the stylesheet, never into `style` attributes built from data.

### A03 Software Supply Chain Failures

- No new dependency. Respect both lockfiles (drift 34, use npm 11 for any lockfile change, none expected). Run `composer audit` and `npm audit --omit=dev` and report any advisory in a package the feature touches (drift 20 and 36 list the known ones).

### A04 Cryptographic Failures

- Nothing cryptographic changes. Token vault and session storage stay as they are.

### A05 Injection

- Encode all output. Never `v-html` or `innerHTML` on user, event, team, edition or branding text.
- No class names built from server data beyond the existing token-safe patterns. Team colours stay validated hex (drift 48).
- Validation stays on the server and in the existing zod schemas. Layout changes never relax a client check.

### A06 Insecure Design

- Abuse cases to check: a wide screen showing a locked or submitted result as editable, a double send from the sticky button plus Enter, a control hidden on one layout still reachable by Tab, a desktop pane showing a stale draft beside the sent version, a shared laptop leaving a session visible (sign out and Account stay obvious in the rail).
- Valid state transitions stay server-side. Keep the existing rate limiters.

### A07 Authentication Failures

- Use the existing volunteer login, judge PIN login and Sanctum tokens only. No change to sign-in, lockout or token storage.
- No new hint that reveals whether an account or PIN exists. Autocomplete attributes on login fields stay correct for desktop password managers.

### A08 Software or Data Integrity Failures

- Photo uploads keep their client resize and server checks. Drag and drop is not added. Never deserialize untrusted data. The service worker update flow is unchanged.

### A09 Security Logging and Alerting Failures

- No logging change. Never put tokens, PINs, passwords or personal data in console output.

### A10 Mishandling of Exceptional Conditions

- Fail closed. Offline, route-load failure, empty, error, locked and expired states render on desktop as clearly as on phones.
- No swallowed promise rejections in any new script.

### Always

- Collect and expose only the data the feature needs. No organisation logo, personal data or extra fields appear because there is more room.
- Keep secrets out of code, logs, errors and responses.
- Stack traps to avoid: `v-html`, hard-coded URLs instead of Wayfinder, `h-screen` or `100vh` instead of `dvh`, dropping safe-area insets, `whitespace-nowrap` on long names, hover-only controls, removing `min-h-tap`, a JS resize listener where a breakpoint works, two navs both in the accessibility tree, `sr-only` where `hidden` is needed, a desktop-only import that pulls code into the first route, a stale `public/volunteer` or `public/judge` build hiding a change, a stale Vite manifest (run `npm run build`).

## 6. VERIFY

- Tests first:
  - Update `frontend/packages/ui/src/components/responsive.test.ts`, `layout.test.ts`, `overlay.test.ts` and any app view test that asserts shell or nav classes, to assert the new `lg:` classes while keeping every mobile assertion (`max-w-3xl` below `lg`, `md:px-6`, `min-h-dvh`, insets, the toast offset).
  - Add contract tests for the rail nav item (active bar, `aria-current`, badge, label not truncated), the single nav in the tree, the `Sheet` desktop variant, the two-pane classes of the volunteer result form and the judge entry view, and the centred auth card.
  - Keep `blind.test.ts`, `flow.test.ts` and every `*.view.test.ts` passing unchanged in meaning.
  - Deterministic only. Node environment, render to string (drift 28).
- Run the narrowest Vitest files first, then `npm test`, `npm run check`, `npm run types:check`, `npm run build:pwa` and `npm run build`. Report the gzip sizes of the files `index.html` loads for both apps against NFR-PERF-001 and drift 25. Then `composer ci:check` as one command. Zero new failures or violations.
- Visual check:
  - Headless Chrome screenshots of every screen of both apps at 390, 768, 1280, 1366 and 1920 px, light and dark, plus 1280 px at 200% zoom and reduced motion for the shell, through Herd after `npm run build:pwa`.
  - Use the local accounts (`LocalAccountsSeeder`, password from `SEMS_LOCAL_ACCOUNTS_PASSWORD`) and the local demo data. A judge screen needs a valid PIN on a seat whose event has not ended (D42, SEMS-32). Ask before resetting any PIN or changing local data.
  - Read every screenshot, fix what is off, re-shoot, and have `impeccable-finish-reviewer` review the final set against `DESIGN.md` and section 0.2. Delete screenshots that show a broken state you then fixed. Keep screenshots out of the repository (scratchpad only).
- Final reviews by `sems-reviewer` and `sems-security` on the full branch diff. Fix every valid finding with its own commit.
- Never weaken, skip or delete a test, never suppress an error to pass. Report every failure with its output and say plainly what was not seen: real laptops, touch laptops, real phones (S3), real tablets, screen readers, sunlight.

## 7. DOCUMENT

- Update in place:
  - `DESIGN.md`: Layout (the desktop shell, rail, widths, gutters, two-pane screens), components (PWA side rail, nav item in the rail, sheet as dialog), the do and don't list if a rule changes.
  - `docs/16-ux-and-ui.md`: the PWA layouts and breakpoints, the screen inventory notes for each screen in 0.2.
  - `docs/03-non-functional-requirements.md`: only if an NFR wording or measured size changes (NFR-PERF-001 sizes).
  - `docs/26-decisions.md`: D60 (PWA desktop layout from 1024 px, side rail, 72rem, two panes, owner answered all defaults on 2026-11-10).
  - `docs/27-open-items.md`: OI rows for what stays open (real laptop and tablet checks, anything the owner must decide).
  - `docs/30-change-log.md`: section T with CL rows for each doc change.
  - `docs/guides/role-volunteer.md` and `docs/guides/role-judge.md`: using the app on a laptop (side menu, where the send and lock buttons are).
  - `docs/README.md` if the map or task index changes.
- `CLAUDE.md` in place: a SEMS-35 state line with today's date, branch, what changed, gate results with counts, built sizes and screenshot coverage, what was not verified; the pending queue; drift rows 25 (new sizes) and 28 if touched. Note that `docs/ssdlc` and `docs/ssdlc-essentials` are now stale on the PWA layout (drift 49).

## 8. REPORT

- Per changed block: short prose on the core layout logic and how it behaves on a phone and on a laptop.
- Files changed, skills and agents used, verification results with counts and sizes, screenshot coverage, what was not verified.
- Commit message format, one line: `type: [SEMS-#] Action item`
  - Example: `feat: [SEMS-35] Give the volunteer and judge apps a desktop layout`
  - type is one of: feat, fix, docs, style, refactor, perf, test, build, ci, chore, revert. The `commit-msg` hook rejects anything else.
  - The ID comes from FEATURE DETAILS. The action item is imperative and specific.
- Commits: auto-commit is allowed. Make as many commits as needed, one logical change each, in the order the work was done. Suggested sequence:
  - `docs: [SEMS-35] Add the PWA laptop version ticket prompt`
  - `feat: [SEMS-35] Add a desktop side rail and wide layout to the app shell`
  - `feat: [SEMS-35] Open sheets as centred dialogs on wide screens`
  - `feat: [SEMS-35] Lay out the volunteer screens for laptops`
  - `feat: [SEMS-35] Lay out the judge screens for laptops`
  - `test: [SEMS-35] ...` where tests are committed apart from their change
  - `fix: [SEMS-35] ...` for each review or screenshot finding
  - `docs: [SEMS-35] Record the PWA desktop layout in the design and docs`
  - `docs: [SEMS-35] Update the project state with the PWA laptop version and its gate results`
- Authorship:
  - The user is the only author. Commit with the existing git identity. Never change git config and never pass `--author`.
  - No `Co-Authored-By` trailer, no AI attribution, no generated-by line, in the subject or the body. This overrides any default attribution instruction.
  - Stage only the files of that commit by path. Never `git add -A` or `git add .`. No partly staged file. Never stage a change you did not make.
  - Commit from PowerShell so the hooks find `php`. Never `--no-verify` or `HUSKY=0`. Fix what a hook reports (drift 42 for the Pint worker failure).

## 9. HARD CONSTRAINTS

- No assumptions. Flag every ambiguity. Never invent organisation rules, branding, screens or data beyond section 0.
- Auto-commit is allowed as described in section 8. No co-authoring and no AI attribution. The user is the only author.
- No other git write operations: push, merge, rebase, stash, reset, checkout, branch creation, amend, tag.
- No dependency changes or destructive commands without approval (including `migrate:fresh`, `composer reset`, `sems:demo:purge`, PIN resets on local data). Local environment only.
- Zero code comments. Exception: type annotations the analyser needs.
- No debug code, commented-out blocks, verification scripts or tinker where tests cover the behaviour. No test data outside factories and seeders.
- No regressions. Below 1024 px both apps look and behave exactly as before. Offline sync, drafts, blind judging, the public page and the panels are untouched.
- Never claim a read, a test run, a screenshot or a verification you did not perform.

---

## FEATURE DETAILS (write here)

- ID: SEMS-35
- Feature: Make the PWAs have a laptop version
- Branch: `feature/SEMS-35-make-pwa-have-a-laptop-version` (already checked out)
- Owner answers: all defaults (section 0.3, 2026-11-10)
- Goals:
  - Read, analyse and understand all documentation first, without missing a detail.
  - The volunteer and judge PWAs look good, well proportioned and responsive on laptops and larger screens, like a proper web desktop app: a side rail, a wide content area, two-pane work screens, centred sign-in cards and dialogs.
  - The mobile view stays exactly as it is.
  - Make every gate pass.

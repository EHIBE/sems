# 25 Architecture decision records

| Field | Value |
|---|---|
| Topic | The record of architecture decisions with their status, reasons and rejected options |
| Answers | Why a technology or structure was chosen. Which decision replaced which. What was rejected |
| Owns IDs | `ADR-01` to `ADR-32` |
| Related | [26-decisions.md](26-decisions.md) (product and process decisions D1 to D37), [06-tech-stack.md](06-tech-stack.md), [04-architecture.md](04-architecture.md) |
| Status | ADR-01 to ADR-19 moved from the PRD with a status column. ADR-20 to ADR-31 added in TB-2, 2026-10-09. ADR-32 added in TB-10, 2026-10-09 |

A superseded ADR keeps its number and its text. The status column says what replaced it. IDs are never reused.

## Decisions from the PRD

| ADR | Status | Decision | Reason | Rejected options |
|---|---|---|---|---|
| ADR-01 | Accepted | One Laravel app as a modular monolith with Feature-Action slices | Small team, one deploy, strong boundaries without microservice cost | Microservices, a single flat app |
| ADR-02 | Accepted. Laravel 13.35.0 installed. `composer.json` requires PHP `^8.4` since TB-10 | Laravel 13.x on PHP 8.4 floor, 8.5 preferred | Current major with support to 2028. Pest 5 needs 8.4 | Laravel 12 (bug fixes end 2026-08-13 per support table), PHP 8.3 |
| ADR-03 | Accepted. Verified in the installed Filament 5.10.1 source | Four Filament 5 panels in one app | Verified: one provider per panel, `discoverResources`, per-panel `canAccessPanel` | One panel with role-based menus (weaker isolation) |
| ADR-04 | **Superseded by ADR-21** | MariaDB 11.8 LTS, MySQL 8.4 LTS accepted | The team's usual stack. Laravel 13 supports both. Row-level locking and JSON are enough | PostgreSQL (fine, but the host is unknown and the team's stack is MySQL family) |
| ADR-05 | Accepted. Matches `.env.example` | `database` driver for queue, cache and sessions in MVP, Valkey optional | The host may not allow extra daemons. Load is low ([infrastructure and deployment](19-infrastructure-and-deployment.md)). Laravel notes the database queue is not recommended for high volume, which this is not | Redis plus Horizon (needs a daemon) |
| ADR-06 | Accepted. Reverb is planned, not installed | Reverb for staff, volunteers and judges. Polling for the public page | About 120 sockets in total. Public traffic does not need sockets | Sockets for every public visitor |
| ADR-07 | Accepted. Planned, needs approval to add | shadcn-vue + Reka UI + Tailwind 4 for the Vue apps (the two PWAs and the Inertia public page) | Small bundles, accessible primitives, tokens map to the design system, components live in the repo | PrimeVue, Vuetify, Nuxt UI |
| ADR-08 | **Amended by ADR-20**. Two PWAs and shared packages remain. The public app is removed | npm workspaces monorepo: 3 apps (volunteer, judge, public) and shared packages | Shared offline queue and API client, small public bundle, one repo | One combined SPA (public page would carry PWA code), three separate repos |
| ADR-09 | Accepted. Sanctum is planned, not installed | Sanctum tokens for the PWAs, sessions for panels, PIN to token for judges | Verified in Sanctum docs: token abilities and expiry. Tokens suit offline replay | Cookie SPA auth for PWAs (needs the same site and CSRF handshake offline) |
| ADR-10 | Accepted in principle. The package needs approval to install. Until then roles are the `users.role` column (OI-56) | `spatie/laravel-permission` 8.3.0 with explicit policies. Shield optional | Roles are few (5). Policies are tested by the access matrix test | Shield-generated policies as the only control |
| ADR-11 | Accepted | Custom append-only `audit_log` table | Needs transaction-bound writes, reasons and diffs by design. Activitylog 5 needs PHP 8.4 and is built for model events | Spatie activitylog |
| ADR-12 | Accepted. Planned, needs approval to add | `vite-plugin-pwa` 2.0.0 with `injectManifest` and Dexie 4.4.6 | Custom sync logic in the worker and a typed IndexedDB layer | `generateSW` only (no custom sync), localStorage |
| ADR-13 | **Superseded by ADR-23** | TypeScript 6.0.3, not 7.x | vue-tsc failed on 7.0.2 as of 2026-07-10. Re-check for newer vue-tsc before the freeze | TypeScript 7 |
| ADR-14 | Accepted for R2 | DomPDF for PDFs, Laravel Excel for Excel | Pure PHP, no Chromium on a small server | Browsershot or `spatie/laravel-pdf` with Chromium (heavy) |
| ADR-15 | Accepted | Client-side canvas resize. Intervention Image only for thumbnails | Saves bandwidth. No stale client library | `browser-image-compression` (last published 2023) |
| ADR-16 | Accepted. Arch tests are not written yet | Pest arch tests enforce feature isolation. Deptrac is the fallback | Already in the stack, no extra tool | Deptrac first |
| ADR-17 | Accepted | Notification channels in layers: Reverb, database notifications, then Telegram and web push | Core path needs no outside service | Messenger first |
| ADR-18 | Accepted. Timing in D29 | Public release by a minute scheduler and a timestamp | Survives restarts, easy to audit | Two-hour delayed queue job |
| ADR-19 | **Amended by ADR-23**. Vitest comes with vite-plus as a dependency. Playwright is planned | Pest 5 for PHP, Vitest 5 and Playwright 1.63 for the frontend | Matches stack |  |

## Decisions added in TB-2

| ADR | Status | Decision | Reason | Rejected options |
|---|---|---|---|---|
| ADR-20 | Accepted | The volunteer and judge apps are standalone Vue PWAs on `/api/v1` with Sanctum tokens. The public ranking page is an Inertia page at `/`. This replaces the "public" workspace app in ADR-08 (D18) | The starter kit is Inertia. The public page needs a server-rendered shell and share tags. The PWA code stays out of the public bundle. One build pipeline serves the Inertia app | A third standalone SPA for the public page (ADR-08 as first written). One combined SPA |
| ADR-21 | Accepted | MySQL 8.4 LTS in production and local. SQLite in memory for tests (D19). Supersedes ADR-04 | The team's stack. Laravel 13 supports it. Row-level locking and JSON are enough | MariaDB 11.8 or 12.3, MySQL 9.7 LTS, PostgreSQL |
| ADR-22 | Accepted | The target is a university server with a VPS fallback. Laravel Cloud is not the target (D20) | The university provides the host and domain. Data may need to stay on campus | Laravel Cloud. `boost.json` and `AGENTS.md` still mention it, see [../CLAUDE.md](../CLAUDE.md) |
| ADR-23 | Accepted | The JS toolchain is what is installed: TypeScript 5.9, vue-tsc 2.2, Vite 8 through vite-plus 0.3 (oxlint, oxfmt and Vitest come as its dependencies), Node 22 (D23). Supersedes ADR-13 and amends ADR-19 | It is the starter kit's tested set. A second toolchain adds cost without a need | TypeScript 6.0.3 pin, ESLint, a separate Vitest install |
| ADR-24 | Accepted | PHPStan runs at level `max`. PHPDoc is used only for analyser types. There are no code comments otherwise (D24, D25) | Strong types without noise. `max` is the level name since PHPStan 2.0 | Level 7 (the starter kit setting, replaced in TB-10), explanatory comments |
| ADR-25 | Accepted | Migrations, factories and seeders are central in `database/`. Tests live inside each feature in `Tests/` (D21) | Migration order stays simple. A feature owns its tests | Per-feature `Database/` folders (the PRD draft and the source sample). A root `tests/` only |
| ADR-26 | Accepted | Result versions keep immutable content and a mutable lifecycle. Each lifecycle change is paired with an audit row, and from the first COA action also with an append-only decision row (D26) | Keeps "never updated" true for the data that matters, and lets the state machine move | Strict append-only with a projection table. The unqualified "never updated" wording |
| ADR-27 | Accepted | The public shell is cached by nginx and served stale when PHP or MySQL errors. The page polls the static snapshot with a plain fetch. The public route has no session or cookies so it is cacheable (D27) | Keeps FR-PUB-013 and NFR-AVAIL-002 true with an Inertia page | A static fallback HTML written by the release command. Relaxing the requirement |
| ADR-28 | Accepted | The PWAs call routes through Wayfinder output shared by a `frontend/packages/api-client` package. CI runs `wayfinder:generate` first (D35) | Keeps the rule "no hard-coded URLs". The plugin has a configurable output path | A hand-written client tested against `route:list` |
| ADR-29 | Accepted | Judge login is one login per event. Handle plus PIN issues `judge:event:{id}`. Lockout counters live on `judges`. The lockout response is identical for real and unknown handles (D32) | PIN is per judge per event. A login screen with no event list reveals nothing | An event picker before the PIN |
| ADR-30 | Accepted | Round results are result versions with a `round_id` and go through the same COA state machine. `events.official_version_id` points to the final ranking only. The public page shows final rankings only (D28) | Rounds are verified in the queue and the wireframe. One state machine, not two | Informational rounds that are never verified |
| ADR-31 | Accepted | A feature that must change another feature's data calls that feature's public Action inside its own transaction. It never imports the other feature's models (FEA-04) | Keeps isolation and keeps one transaction for "COA approves" | Letting Verification write other features' tables. Domain events for the synchronous steps |

## Decisions added in TB-10

| ADR | Status | Decision | Reason | Rejected options |
|---|---|---|---|---|
| ADR-32 | Accepted | Checks run locally through Husky 9 git hooks and in CI through one gate. `commit-msg` enforces `type: [TB-#] Action item`. `pre-commit` runs Rector, `ide-helper:generate`, `ide-helper:models -RW`, Pint and `vp check --fix`, then re-stages only the files that were already staged, and it refuses a file that is partly staged. `pre-push` and CI both run `composer ci:check`. Rector 2.7, `phpstan-strict-rules` 2.1 and ide-helper 3.7 are dev dependencies. The generated `_ide_helper.php` and `.phpstorm.meta.php` are git-ignored. Rector skips `database/migrations`, because an applied migration is never edited, and keeps its cache in `storage/framework/cache/rector` so it does not share the machine's temp cache with other projects (D37) | A failure is caught on the developer machine before it costs CI minutes or reaches the remote. One gate cannot drift between local and CI. Rector and the strict rules keep the code on the conventions in D24 and D25 | CI only. A hook that stages everything (`git add .`). Stash-based handling of partly staged files. Separate lists of checks in the hook, the workflow and the docs. Committing the generated ide-helper files |


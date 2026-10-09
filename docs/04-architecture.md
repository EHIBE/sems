# 04 Architecture

| Field | Value |
|---|---|
| Topic | How the system is built: style, surfaces, layers, rules, folder layout |
| Answers | Which surfaces exist and how they connect. Where a responsibility lives. What an Action may and may not do. Where files go. How Filament, API and Inertia share logic |
| Owns IDs | Rules `ARC-01` to `ARC-14` |
| Decisions | ADR-01, ADR-03, ADR-08, ADR-09, ADR-16, ADR-20, ADR-25, ADR-27, ADR-28 in [25-adrs.md](25-adrs.md) |
| Related | [05-feature-map.md](05-feature-map.md) (features and contracts), [07-data-model.md](07-data-model.md), [08-api.md](08-api.md), [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) |
| Status | Baseline written in TB-2, 2026-10-09 |

## Style

One Laravel application, one deployment, one database, organised as a **vertical slice modular monolith in Feature-Action style** (ADR-01). Each business capability is a feature folder that owns its actions, models, API, Filament classes, enums, DTOs, events and provider. There is no global `app/Http/Controllers` or `app/Models` for domain code.

The starter kit leaves four files in the global folders: `app/Models/User.php`, `app/Providers/Filament/AdminPanelProvider.php`, an empty `app/Http/Controllers/Controller.php` and `app/Http/Middleware/HandleInertiaRequests.php`. `User` moves into the Accounts feature and the panel provider into the four panel providers only when the feature that owns them is built. The empty base controller stays unused. `HandleInertiaRequests` stays, because Inertia needs it, and is tightened (see the frontend table). Until then they stay where they are.

## Surfaces

| Surface | Technology | Path | Authentication | Calls |
|---|---|---|---|---|
| JPG panel | Filament 5 on Livewire 4. Panel id `jpg` | `/jpg` | Session, `web` guard, `canAccessPanel` | Actions in process |
| SSG panel | Filament panel id `ssg` | `/ssg` | Same | Actions in process |
| COA panel | Filament panel id `coa` | `/coa` | Same | Actions in process |
| TVP panel | Filament panel id `tvp` | `/tvp` | Same | Actions in process |
| Volunteer app | Vue 3 PWA, standalone, `frontend/apps/volunteer` | `/volunteer` | Sanctum token, ability `volunteer` | `/api/v1` |
| Judge app | Vue 3 PWA, standalone, `frontend/apps/judge` | `/judge` | Sanctum token, ability `judge:event:{id}` | `/api/v1` |
| Public ranking page | Inertia (Vue 3) page under `resources/js/pages`, route in `routes/web.php` | `/` | None | Static snapshot `/board/standings.json` |
| API | Laravel routes in `routes/api.php` (file not created yet) | `/api/v1` | Bearer token | Actions |
| Realtime | Laravel Reverb behind nginx | `/app` over WSS | Channel authorisation | n/a |

Decisions behind this table: D1, D18, D27 (see [26-decisions.md](26-decisions.md)). Everything is on one origin, so CORS is disabled by design. This needs a change in the repo: there is no `config/cors.php`, so Laravel's framework default applies, with `HandleCors` in the global middleware and `api/*` allowing every origin. A `config/cors.php` with no allowed origins is added when the API is built (see [../CLAUDE.md](../CLAUDE.md)).

## Context

```mermaid
flowchart LR
    subgraph People
        STAFF[JPG, SSG, COA, TVP staff]
        VOL[Volunteers]
        JDG[Judges]
        PUB[Public viewers]
    end
    subgraph USS[TrackBase USS on one server]
        NGX[nginx]
        APP[Laravel app: Actions, Filament, API, Inertia]
        WS[Reverb]
        DB[(MySQL 8.4)]
        FS[(Private storage: score-sheet photos)]
        SNAP[[standings.json snapshot file]]
    end
    TG[Telegram Bot API, R2]
    STAFF -->|session and Livewire| NGX
    VOL -->|PWA shell and bearer API calls| NGX
    JDG -->|PWA shell and bearer API calls| NGX
    PUB -->|page shell, then poll every 30 s| NGX
    NGX -->|PHP-FPM| APP
    NGX -->|wss /app| WS
    NGX -->|serves file, no PHP| SNAP
    APP -->|reads and writes in transactions| DB
    APP -->|stores photos| FS
    APP -->|broadcasts after commit| WS
    APP -->|writes atomically on release| SNAP
    APP -->|R2 notifications| TG
    WS -->|private channels| STAFF
    WS -->|private channels| VOL
```

The public viewer never touches the database. After the first page load the only recurring request is the poll for `standings.json`, which nginx serves from disk.

## Containers on one server

```mermaid
flowchart TB
    NGX[nginx 1.30: TLS, static files, page cache, WebSocket proxy]
    FPM[PHP-FPM 8.4 or 8.5: Laravel 13, Filament 5, API, Inertia]
    Q[Queue worker x2, database driver]
    CRON[cron: schedule:run every minute]
    RVB[Reverb on :8080]
    DB[(MySQL 8.4 LTS)]
    CS[(Cache and sessions: database driver)]
    BUILD[Static PWA builds: public/volunteer, public/judge]
    SNAP[[Snapshot file: standings.json]]
    NGX -->|fastcgi| FPM
    NGX -->|static| BUILD
    NGX -->|static, no PHP| SNAP
    NGX -->|wss| RVB
    FPM -->|SQL| DB
    FPM -->|sessions, cache| CS
    Q -->|jobs, notifications| DB
    CRON -->|runs uss:release-due| FPM
    FPM -->|broadcast| RVB
```

Sizing and process limits are in [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md).

## Public page resilience (D27, ADR-27)

The public page is Inertia, so PHP renders the shell at `/`. To keep FR-PUB-013 and NFR-AVAIL-002 true when PHP or MySQL is down, nginx caches the shell and serves it stale on upstream errors. The page then polls the static JSON with a plain `fetch`, not an Inertia visit.

```mermaid
flowchart LR
    subgraph UP[PHP and MySQL up]
        B1[Browser] -->|GET /| N1[nginx page cache]
        N1 -->|miss or expired| P1[PHP-FPM renders Inertia shell]
        B1 -->|GET /board/standings.json, ETag| N1b[nginx static file]
    end
    subgraph DOWN[PHP or MySQL down]
        B2[Browser] -->|GET /| N2[nginx page cache serves stale shell]
        B2 -->|GET /board/standings.json| N2b[nginx static file, last good snapshot]
    end
```

What differs between the two cases: only the first arrow. The poll path never depended on PHP. The exact nginx directives are part of the deployment spike S5 and the sample config under `deploy/` (not created yet).

## Layers and where responsibilities live

| Responsibility | Lives in | Never in |
|---|---|---|
| Entry point (parse, authorise, delegate, respond) | Invokable controllers in `Api/Controllers`. Filament resources, pages and actions in `Filament/<Panel>`. Console commands. Inertia routes in `routes/web.php` | Business rules |
| Validation | Form Requests in `Api/Requests`. Filament form rules. DTO construction | Models, Actions (Actions receive already valid DTOs and still guard state) |
| Authorisation | Policies in `Policies`. `User::canAccessPanel` per panel id. Sanctum abilities. `Gate::forUser($actor)->authorize(...)` inside every privileged Action | Hidden buttons as the only control |
| Business logic | Action classes in `Actions`. Pure engines (`ComputeEventPoints`, `ComputeStandings`, judging tabulators) | Controllers, Filament classes, Vue components, Eloquent models |
| Persistence | Eloquent models in `Models`. Migrations, factories and seeders in central `database/` | Cross-feature relations (see [05-feature-map.md](05-feature-map.md)) |
| Presentation | API Resources (allow-list serialisers) in `Api/Resources`. Filament tables and forms. Vue pages and components | Raw model serialisation |

## Rules

| ID | Rule |
|---|---|
| ARC-01 | Filament and the API call the same Action. A rule is never duplicated across the two |
| ARC-02 | An Action class name ends in `Action`, has one public method `execute`, and does one thing. It starts with guard clauses and returns early. Nesting depth is at most two |
| ARC-03 | Multi-step writes run in one `DB::transaction` inside the Action. The audit row is written in the same transaction ([11-verification-and-audit.md](11-verification-and-audit.md)) |
| ARC-04 | Domain events are past tense (`ResultApproved`) and implement `ShouldDispatchAfterCommit`. Listeners queue their work, so nothing is sent before the commit |
| ARC-05 | Dependencies come through the Laravel container by constructor or method type-hint. Contracts are bound in the feature provider. No `app()`, `resolve()`, `config()` or domain-service facades inside Actions and engines |
| ARC-06 | Time is injected through a `Clock` contract wherever behaviour depends on "now". `CarbonImmutable` is already the app-wide date class (`AppServiceProvider`) |
| ARC-07 | Pure engines take plain data and return plain data. They use no database, clock or randomness. Same input gives the same output |
| ARC-08 | DTOs are `readonly` classes. Actions receive validated DTOs, never raw request arrays |
| ARC-09 | Errors are specific typed domain exceptions. Catch only what can be handled. Convert at the boundary to RFC 9457 problem+json (API) or a Filament notification. Never swallow |
| ARC-10 | No repository layer. No interface with a single implementation unless a feature boundary needs it (YAGNI) |
| ARC-11 | Queries are eager loaded, select only needed columns, and lists are paginated (cursor pagination for feeds and history, 25 default, 100 max). No per-item queries in loops |
| ARC-12 | Result versions, result entries, verification decisions, locked judge scores, tie decisions and audit rows are append-only in content. See D26 and [07-data-model.md](07-data-model.md) |
| ARC-13 | Public Livewire and Filament properties are untrusted input. Ids that must not change are locked |
| ARC-14 | New config keys go in `.env.example` with placeholder values, are read through a `config/` file, and `env()` is never called outside `config/` |

SOLID mapped to this codebase:

| Principle | How it shows up |
|---|---|
| Single responsibility | Entry points translate. Actions decide. Engines compute. Models persist |
| Open/closed | New behaviour arrives as a new Action, listener or enum case. Existing logic changes only where the feature requires it |
| Liskov | A contract implementation never narrows inputs, widens outputs or throws a surprise exception |
| Interface segregation | Small role-specific contracts in each feature's `Contracts` folder |
| Dependency inversion | Actions depend on contracts bound in the feature provider |

## Backend layout per feature

```text
app/
  Features/<Feature>/
    Actions/              <Verb><Noun>Action.php, one public execute()
    Api/
      Controllers/        invokable, one per endpoint
      Requests/
      Resources/          allow-list serialisers
    Contracts/            interfaces other features may use
    DTOs/                 readonly
    Enums/                TitleCase cases, snake_case string values
    Events/               past tense, ShouldDispatchAfterCommit
    Exceptions/           typed domain exceptions (created on first use)
    Filament/<Panel>/     Resources, Pages, Widgets for that panel only
    Listeners/
    Models/
    Policies/
    Providers/            <Feature>FeatureProvider.php
    Tests/                Pest tests for this feature
  Shared/
    Core/                 only if a real shared concern appears
    Support/              Clock contract and similar (YAGNI until used)
  Providers/
    AppServiceProvider.php
    Filament/             JpgPanelProvider, SsgPanelProvider, CoaPanelProvider, TvpPanelProvider
bootstrap/providers.php   app, panel and feature providers
database/                 migrations, factories, seeders (central)
routes/                   web.php, api.php, channels.php, console.php
```

Decisions: migrations, factories and seeders stay central in `database/` so ordering is simple (ADR-25). Tests live inside each feature in `Tests/`. Cross-feature tests (architecture rules, the access-matrix dataset, browser tests) stay under root `tests/` by default (OI-53).

Deployment note: because feature tests live under `app/`, release builds must exclude `app/Features/*/Tests` from the production artefact ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md)).

## Panels and Filament placement

- Provider files live in `app/Providers/Filament/` and are listed in `bootstrap/providers.php`. Each sets a unique `id`, `path`, the shared `web` auth guard, and discovers only its own components.
- Verified in the installed Filament 5.10.1 source (`Panel/Concerns/HasComponents.php`): `discoverResources(string $in, string $for)`, `discoverPages(string $in, string $for)`, `discoverWidgets(string $in, string $for)`.
- A small helper `FeaturePanelDiscovery::register($panel, 'Coa')` loops over `app/Features/*/Filament/Coa/` and calls the three discover methods per match. Spike S6 proves Livewire component discovery works with this layout.
- A feature that serves two panels keeps one subfolder per panel, for example `app/Features/Events/Filament/Ssg/Resources/EventResource.php` and `app/Features/Events/Filament/Coa/Resources/EventReadOnlyResource.php`.
- Actions inside Filament classes are `Filament\Actions\Action`. Tables register them with `recordActions()`, `toolbarActions()` and `headerActions()` (verified in `filament/tables` and `filament/actions` 5.10.1).
- Panel entry is blocked by `canAccessPanel(Panel $panel)` on the user model (contract `FilamentUser`, verified), which checks the role against `$panel->getId()`.
- The skeleton panel is `admin` at `/admin`. It is replaced by the four panels when the Accounts and panel work is built.
- Filament's package config (`vendor/filament/support/config/filament.php`, not published in this repo yet) has a commented `broadcasting.echo` block for Pusher-compatible servers with `authEndpoint` `/broadcasting/auth`. Reverb uses it ([12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md)).
- Filament 5.10.1 ships `multiFactorAuthentication()` on the panel with app-based and email providers. This is the base for FR-ACC-011.

## Frontend layout

| Area | Location | Notes |
|---|---|---|
| Inertia app (public page, any future Inertia page) | `resources/js/pages`, entry `resources/js/app.ts` | Built by `vp build` (vite-plus). `HandleInertiaRequests` must share only the user fields a page needs, and the public page shares no user. Today the starter shares the whole `auth.user` model (minus hidden attributes), which is tracked in [../CLAUDE.md](../CLAUDE.md) |
| Volunteer PWA | `frontend/apps/volunteer/src/features/{auth,events,results,outbox,history}`, `src/shared` | Standalone build, output `public/volunteer` |
| Judge PWA | `frontend/apps/judge/src/features/{auth,rounds,scoring}`, `src/shared` | Standalone build, output `public/judge` |
| Shared packages | `frontend/packages/{api-client,offline-queue,ui,echo}` | `api-client` wraps Wayfinder-generated route functions with problem+json handling and idempotency (D35, ADR-28). `offline-queue` holds the Dexie schema and sync engine |

Each PWA feature follows the backend pattern: `api/`, `components/`, `composables/`, `stores/`, `types/`. Cross-feature imports go through the feature's `index.ts` only. Calls to Laravel routes use Wayfinder imports, never hard-coded URLs. The Wayfinder plugin has a configurable `path` option, so the PWA builds can read the generated output; CI runs `wayfinder:generate` before PWA type-check and build.

Repository drift to resolve when the PWA work starts: the root `package.json` has no `workspaces` field, and `pnpm-workspace.yaml` is a starter-kit leftover. The decided package manager is npm with workspaces (ADR-08, amended by ADR-20).

## Request flow: COA approves

```mermaid
sequenceDiagram
    participant UI as Filament COA queue page
    participant A as ApproveResultAction, Verification
    participant G as Gate and policies
    participant SUB as Submissions public Action
    participant EVT as Events public Action
    participant STD as Standings public Action
    participant AUD as Audit public Action
    participant L as Listeners, queued
    UI->>A: execute(actor, versionId, expectedVersionNumber)
    A->>G: Gate::forUser(actor) authorize approve
    G-->>A: allowed, or AuthorizationException and audit of the denial
    A->>A: begin one DB transaction, append the verification decision
    A->>SUB: TransitionResultVersionAction, guard state and expected version, set approved_at and release_at
    A->>EVT: SetOfficialVersionAction, point the event at the version
    A->>STD: RecomputeStandingsAction, pure ComputeStandings, store the snapshot
    A->>AUD: RecordAuditAction
    A->>A: commit
    A-->>L: after commit, ResultApproved dispatches
    L-->>UI: notifications queued, Reverb and database
    Note over A,L: The public snapshot changes only when uss:release-due runs after release_at
```

The same Action is called by an API controller if a staff REST route is ever added. That route would live in a COA-only group behind session authentication, never behind a PWA token ([15-roles-and-permissions.md](15-roles-and-permissions.md)).

## Corrections to the source architecture sample

The Gemini sample in `docs/reference/trackbase-information.txt` was verified against current documentation and installed source. These corrections are applied.

| # | Issue in the sample | Correction applied | Status |
|---|---|---|---|
| 1 | `Filament::registerResources` and `Filament::serving` | Register through each panel provider with `discoverResources(in:, for:)` | Applied |
| 2 | `Tables\Actions\Action` and `->actions()` | `Filament\Actions\Action` with `recordActions()`, `toolbarActions()`, `headerActions()` | Applied, verified in installed source |
| 3 | One `Filament/Resources` folder per feature | One subfolder per panel inside each feature | Applied |
| 4 | Provider referenced a `Database/Migrations` folder missing from its own tree | Migrations, factories and seeders are central in `database/` (ADR-25). The earlier PRD draft that showed per-feature `Database/` folders is corrected | Applied |
| 5 | Events fired inside a transaction | `ShouldDispatchAfterCommit` | Applied, interface verified |
| 6 | Sanctum cookie SPA auth for the PWAs | Tokens, because cookie SPA auth needs the same top-level domain and a CSRF handshake that is awkward offline (ADR-09) | Applied |
| 7 | PHPStan "level 10" | `max` is the level name. Valid since PHPStan 2.0 (ADR-24) | Applied. `phpstan.neon` is level `max` since TB-10 |
| 8 | Filament closure injection of Action classes | Not assumed. Spike S2 proves it or documents the fallback | Open, spike S2 |
| 9 | Isolation by convention only | Pest `arch()` tests, Deptrac as fallback (ADR-16) | Applied in design, tests not written yet |
| 10 | Feature providers not registered | List them in `bootstrap/providers.php` | Applied in design |

## Conventions

| Topic | Rule |
|---|---|
| PHP | `declare(strict_types=1)`, `final` classes by default, readonly DTOs, constructor property promotion, curly braces on every control structure, explicit parameter and return types |
| Comments | Zero code comments. PHPDoc only for analyser types (generics, array shapes, `@property`, `@return`) (ADR-24) |
| Naming | Actions end in `Action` with one public `execute`. Enum cases TitleCase, string values snake_case. Booleans read as questions (`is`, `has`, `can`). Domain terms from [28-glossary.md](28-glossary.md) |
| Files | Create with `php artisan make:` commands and `--no-interaction` |
| Git | Short-lived task branches, one logical change per commit, message `type: [TB-#] Action item`, conventional types only |
| Checks | `composer ci:check` is the one gate, and the pre-push hook and the CI workflow both run it. `commit-msg` enforces the message format and `pre-commit` fixes and formats (D37). The parts of the gate, the hooks and the planned gates are in [20-testing.md](20-testing.md) |
| Releases | Tag per deployable build. Release notes in the repo |
| Secrets | `.env` only on the server. Nothing in the repo |

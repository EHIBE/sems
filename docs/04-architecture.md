# 04 Architecture

| Field | Value |
|---|---|
| Topic | How the system is built: style, surfaces, layers, rules, folder layout |
| Answers | Which surfaces exist and how they connect. Where a responsibility lives. What an Action may and may not do. Where files go. How Filament, API and Inertia share logic |
| Owns IDs | Rules `ARC-01` to `ARC-19` |
| Decisions | ADR-01, ADR-03, ADR-08, ADR-09, ADR-16, ADR-20, ADR-25, ADR-27, ADR-28, ADR-33 to ADR-44 in [25-adrs.md](25-adrs.md). D38, D39, D43, D54, D55, D64 in [26-decisions.md](26-decisions.md) |
| Related | [05-feature-map.md](05-feature-map.md) (features and contracts), [07-data-model.md](07-data-model.md), [08-api.md](08-api.md), [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) |
| Status | Matches the code as of 2026-11-01, after SEMS-15, and the SEMS-19 Directory follow-up as of 2026-11-03, with the SEMS-20 corrections of 2026-11-06. Panel layout, panel ids and roles as of 2026-11-09 (SEMS-33, ADR-44, D54, D55). Public schedule page `/schedule` as of 2026-11-12 (SEMS-45, D64). The Telegram feature, its webhook and its Bot API calls as of 2026-11-25 (SEMS-60, D117 to D119). The database is MariaDB 10.11 in production as of 2026-12-04 (SEMS-81, D223, ADR-47). The Coverage feature as of 2026-12-04 (SEMS-81, D224 to D229). Where they differ the code wins. History in [30-change-log.md](30-change-log.md) sections L, O, R and AJ |

## Style

One Laravel application, one deployment, one database, organised as a **vertical slice modular monolith in Feature-Action style** (ADR-01). Each business capability is a feature folder that owns its actions, models (with the traits that build their Filament forms, tables and infolists), API, enums, DTOs, events and provider. The Filament panel classes live in `app/Filament`, one folder per panel (ADR-44). There is no global `app/Http/Controllers` or `app/Models` for domain code, and a Pest `arch()` test fails the build if one appears.

All seventeen features exist. Reporting was added in SEMS-53, Telegram in SEMS-60 and Coverage in SEMS-81. What every feature needs and none owns (actors and roles, audit entry types, settings keys, the clock, problem+json, the photo store) lives in the shared kernel `app/Shared` (ADR-33).

The starter kit's global files are resolved. `User` moved into Accounts, `AdminPanelProvider` was replaced by four panel providers, the empty base controller was deleted, and `app/Http/Middleware/HandleInertiaRequests.php` stays because Inertia needs it. It shares only the application name. The public pages share no user.

## Surfaces

| Surface | Technology | Path | Authentication | Calls |
|---|---|---|---|---|
| Admin panel (NDDU: JPG) | Filament 5 on Livewire 4. Panel id `admin`, the default panel | `/admin` | Session, `web` guard, `canAccessPanel` | Actions in process |
| Organizer panel (NDDU: SSG) | Filament panel id `organizer` | `/organizer` | Same | Actions in process |
| Tabulator panel (NDDU: COA) | Filament panel id `tabulator`. `/tabulator` redirects to the verification queue `/tabulator/queue`, and the dashboard is `/tabulator/dashboard` | `/tabulator` | Same | Actions in process |
| Publication panel (NDDU: TVP) | Filament panel id `publication`. `/publication` redirects to the live feed `/publication/result-feed`, and the dashboard is `/publication/dashboard` | `/publication` | Same | Actions in process |
| Volunteer app | Vue 3 PWA, standalone, `frontend/apps/volunteer`, built to `public/volunteer` | `/volunteer/` | Sanctum token, ability `volunteer` | `/api/v1` |
| Judge app | Vue 3 PWA, standalone, `frontend/apps/judge`, built to `public/judge` | `/judge/` | Sanctum token, ability `judge:event:{id}` | `/api/v1` |
| Public ranking page | Inertia (Vue 3) page `resources/js/pages/Ranking.vue`. The route is registered by the PublicRanking provider (`Api/public-routes.php`). `routes/web.php` holds only the session-less PWA shell routes | `/` | None. No session, cookies or user | Static snapshot `/board/standings.json` |
| Public schedule page | Inertia (Vue 3) page `resources/js/pages/Schedule.vue`. The route is registered by the Events provider (`Api/public-routes.php`) inside `PublicPageRouteGroup`, the session-less group it shares with `/` | `/schedule` | None. No session, cookies or user | Inertia prop (D64) |
| API | Each feature's `Api/routes.php`, registered by its provider through `ApiRouteGroup` (prefix `api/v1`, middleware group `api`). There is no `routes/api.php` | `/api/v1` | Bearer token, except login, `public/standings`, `privacy-notice` and `health`. A guest on a protected route gets 401 problem+json even without an `Accept` header | Actions |
| Private files | Score-sheet photos on a private disk, served by an authorised route | `/staff/attachments/{attachment}` (staff session), `/api/v1/attachments/{attachment}` (volunteer token) | Session or token, ownership checked. The staff route also refuses a deactivated account or one that must change its password (`EnsureUsableStaffAccount`) | `ShowAttachmentAction` |
| Realtime | Laravel Reverb behind nginx | `/app` over WSS. Channel authorisation at `/broadcasting/auth` | Panel session or Sanctum token (`auth:web,sanctum`), then `EnsureUsableStaffAccount` | n/a |

Decisions behind this table: D1, D18, D27, D43, D55 (see [26-decisions.md](26-decisions.md)). The panel paths were `/jpg`, `/ssg`, `/coa` and `/tvp` until SEMS-33, and the old paths have no redirect (D55). Panel labels, names, descriptions, logos and accents come from the branding settings (D58), the paths stay fixed. Everything is on one origin, so CORS is disabled by design. `config/cors.php` exists since TB-11 with `paths` set to `api/*` and no allowed origins, so a browser on another origin gets no cross-origin access.

## Context

```mermaid
flowchart LR
    subgraph People
        STAFF[Admin, organizer, tabulator, publication staff]
        VOL[Volunteers]
        JDG[Judges]
        PUB[Public viewers]
    end
    subgraph SEMS[SEMS on one server]
        NGX[nginx]
        APP[Laravel app: Actions, Filament, API, Inertia]
        WS[Reverb]
        DB[(MariaDB 10.11)]
        FS[(Private storage: score-sheet photos)]
        SNAP[[standings.json snapshot file]]
    end
    TG[Telegram Bot API]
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
    APP -->|staff alerts and command replies, HTTPS| TG
    TG -->|webhook POST /api/v1/telegram/webhook| NGX
    WS -->|private channels| STAFF
    WS -->|private channels| VOL
```

Telegram is optional (D117 to D119). The app calls the Bot API over outbound HTTPS with Laravel's HTTP client, and Telegram sends updates to the webhook with a secret header. The queue workers send and answer, so no new process runs (INF-01). With the flag off or no chat id set, nothing is sent.

The public viewer of `/` never touches the database. (`/schedule` is rendered by PHP and read from the database on a cache miss.) After the first page load the only recurring request is the poll for `standings.json`, which nginx serves from disk.

## Containers on one server

```mermaid
flowchart TB
    NGX[nginx 1.30: TLS, static files, page cache, WebSocket proxy]
    FPM[PHP-FPM 8.4 or 8.5: Laravel 13, Filament 5, API, Inertia]
    Q[Queue worker x2, database driver]
    CRON[cron: schedule:run every minute, sems:health:check every 5 minutes]
    RVB[Reverb on 127.0.0.1:8080]
    DB[(MariaDB 10.11 LTS)]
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
    CRON -->|runs sems:release-due| FPM
    FPM -->|broadcast| RVB
```

Sizing and process limits are in [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md). The process layout above is the template in `deploy/` (ADR-36): supervisor runs two queue workers and one Reverb process, cron runs the scheduler. The template carries placeholder host values (OI-26, OI-35, OI-36) and was not run on a host in TB-11 (OI-70).

## Public page resilience (D27, ADR-27, ADR-39)

`/schedule` has the same session-less shell cache, but only the stale shell: it has no static JSON fallback, so with PHP or MySQL down it serves the data of its last render (D64).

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

What differs between the two cases: only the first arrow. The poll path never depended on PHP. The directives are in `deploy/nginx/sems.conf`:

| Path | As built |
|---|---|
| `/` | FastCGI cache zone `sems_shell`, 200 responses valid 60 s, `fastcgi_cache_use_stale error timeout invalid_header updating http_500 http_502 http_503 http_504`, `fastcgi_cache_lock` and background update on. A request with an Inertia header bypasses the cache and is not stored in it. `HTTP_HOST` is the normalised `$host` |
| `/board/standings.json` | `alias` of the snapshot file under the shared storage, `etag on`, `Cache-Control: public, max-age=15, stale-while-revalidate=60`. A 404 from the file system falls through to PHP, which answers from the file, then from the newest `published_snapshots` row, then with a 404 and a plain message |
| `/volunteer/` and `/judge/` | Static builds. `assets/` immutable for a year. `sw.js`, `registerSW.js`, `workbox-*.js` and the manifest `no-cache`. Every other path falls back to the app's `index.html`. nginx serves them, so `SecurityHeaders` never runs for them. These locations send HSTS and Referrer-Policy themselves, and the shell location also sends `X-Frame-Options`, `Permissions-Policy` and a report-only CSP |
| Any other host name | Two catch-all `default_server` blocks: port 80 answers 444 and port 443 refuses the TLS handshake |

The stale shell was not tested against a stopped PHP-FPM on a host, so spike S5 is still open (OI-70).

## Layers and where responsibilities live

| Responsibility | Lives in | Never in |
|---|---|---|
| Entry point (parse, authorise, delegate, respond) | Invokable controllers in `Api/Controllers`. Filament resources, pages and actions in `app/Filament/<Panel>` and `app/Filament/Components`. Console commands. The Inertia route of the public page (`RankingPageController`, registered by the PublicRanking provider, and `SchedulePageController`, registered by the Events provider) | Business rules |
| Validation | Form Requests in `Api/Requests`. Filament form rules. DTO construction | Models, Actions (Actions receive already valid DTOs and still guard state) |
| Authorisation | Policies and access classes in `Policies`. `User::canAccessPanel` per panel id. Sanctum abilities. Every privileged Action carries `#[RequiresAbility]` and calls its feature authorizer (`Support/<Feature>Authorizer`), or in Directory and Scoring an access class in `Policies` (`DirectoryAccess`, `RoundAccess`), which uses `Gate::forUser($actor)` and writes an `auth.denied` audit row before it throws | Hidden buttons as the only control |
| Business logic | Action classes in `Actions`. Pure engines in `Actions/Engines` (seven as built: `ComputeEventPoints`, `ValidateRanking`, `ComputeStandings`, `ComputeOverallScores`, `TabulateAverage`, `SnapshotBuilder`, `RefreshDirectoryIdentity`) | Controllers, Filament classes, Vue components, Eloquent models |
| Persistence | Eloquent models in `Models`. Contract implementations and read-side query objects in `Models/Queries`, except three implementations that live in `Support` (ARC-19). Migrations, factories and seeders in central `database/` | Cross-feature relations (see [05-feature-map.md](05-feature-map.md)) |
| Presentation | API Resources (allow-list serialisers) in `Api/Resources`. Filament tables, forms and infolists, built by the model traits in `Models/Traits` and wired by `app/Filament`. Vue pages and components | Raw model serialisation |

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
| ARC-15 | `app/Shared` is the shared kernel. It holds only types that every feature needs and none owns: actors and roles, audit entry types and the recorder contract, settings keys and the reader contract, the clock, problem+json, HTTP middleware, limiters and the PWA shell controller, the branding reader (`Branding`, `BrandingLabel`), the photo store and the rehearsal purge contract. The panel identity (`StaffPanel`, `PanelAccent`, `PanelNavigationGroup`) moved to `app/Filament/Components/Panel` in SEMS-33. It never imports a feature, and a Pest `arch()` test fails the build if it does (ADR-33, D38) |
| ARC-16 | An Action receives the actor as `ActorData`: a user, a judge or the system. Console commands call Actions as `ActorData::system()`, and the scheduler only runs those commands. The one exception is the scheduler heartbeat, which has no privilege and takes no actor. Authorisation goes through the feature's authorizer, so every denial is audited before the exception |
| ARC-17 | A pure engine lives in `Actions/Engines`, is `final`, and has one public `execute`. The hygiene test rejects facades, `Illuminate\Database`, `Str`, Carbon, the clock, `config()`, `app()`, time functions and random functions in `Engines` folders |
| ARC-18 | API routes are declared in the feature's `Api/routes.php` and registered by its provider through `ApiRouteGroup::register`, with the named throttles `sems-login`, `sems-api-write` and `sems-api-read`. Apart from the Filament panels and the framework's own routes (`/up`, `/broadcasting/auth`, Livewire), the only routes outside that group are the public ranking routes `/` and `/board/standings.json` and the public schedule route `/schedule` (loaded by the Events provider from `Api/public-routes.php`), and the staff attachment route `/staff/attachments/{attachment}`, which the PublicRanking and Submissions providers load (`Api/public-routes.php`, `Api/staff-routes.php`), and the session-less PWA shell routes `/volunteer/{path?}` and `/judge/{path?}` in `routes/web.php` (`PwaShellController`, the fallback when nginx does not serve the shell) |
| ARC-19 | A contract in `Contracts` is implemented in `Models/Queries` by an `Eloquent<Name>` class and bound in the feature provider. A feature that needs a fact only a higher feature knows declares the contract with a null default, and the higher feature rebinds it (FEA-12). Example: Directory's `DirectoryChangeFollowUp` (null default `NoDirectoryFollowUp`, rebound by PublicRanking, D52). As built three implementations are not in `Models/Queries` and carry no `Eloquent` prefix: `NoDirectoryFollowUp` (Directory), `RefreshAfterDirectoryChange` (PublicRanking) and `RecomputeAfterScoringChange` (Standings, implements `StandingsRefresh`) live in each feature's `Support` |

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
  Features/<Feature>/                 17 features
    Actions/                          <Verb><Noun>Action.php, one public execute()
      Engines/                        pure engines, final, one public execute()
    Api/
      Controllers/                    invokable, one per endpoint
      Middleware/                     EnforceIdempotency (Submissions), EnsureJudgeToken (Judging)
      Requests/
      Resources/                      allow-list serialisers
      routes.php                      registered by the provider through ApiRouteGroup (PublicRanking and Events also have public-routes.php, Submissions staff-routes.php)
    Broadcasting/                     channel authorisers (Notifications)
    Console/                          thin artisan commands that call an Action as the system actor
    Contracts/                        interfaces other features may use
    DTOs/                             readonly
    Enums/                            TitleCase cases, snake_case string values
    Events/                           past tense, ShouldDispatchAfterCommit
    Exceptions/                       typed domain exceptions
    Jobs/                             queued jobs (Health)
    Listeners/                        queued listeners
    Models/
      Queries/                        Eloquent<Name> contract implementations, read-side query objects
      Traits/{Forms,Tables,Infolists}/ <Model>FormTrait, <Model>TableTrait, <Model>InfolistTrait: static getForm, getTableSchema, getFilters, getInfolist (ADR-44)
    Policies/                         policies and access classes
    Providers/                        <Feature>FeatureProvider.php
    Support/                          feature-private collaborators: authorizers, writers, guards
    Tests/                            Pest tests for this feature (Feature, Unit, Support)
  Shared/                             shared kernel, never imports a feature (ADR-33)
    Audit/                            AuditAction, AuditSubject, AuditEntryData, AuditRecorder
    Authorization/                    Role, ActorKind, ActorData, Actor, TokenBearer, PasswordChangeAware, ActivityAware, TokenAbilities, RequiresAbility
    Core/                             Problems (RFC 9457, also RecordInUseException and PasswordChangeRequiredException), Exceptions (ImmutableRecordException)
    Http/                             ApiRouteGroup, RateLimiters, PwaShellController, Middleware (AssignRequestId, SecurityHeaders, EnsurePasswordChanged, EnsureUsableStaffAccount)
    Media/                            PhotoStore, StoredPhoto
    Rehearsal/                        RehearsalPurger, PurgeOrder
    Settings/                         SettingKey, SettingType, SettingsReader, Branding, BrandingLabel
    Support/                          Clock, SystemClock, ScenarioClock (demo data, D50)
  Providers/
    AppServiceProvider.php
    Filament/                         FeaturePanelProvider (abstract), PanelDashboard, PanelLanding, RedirectToLandingPage, Admin, Organizer, Tabulator and Publication panel providers
  Filament/                           panel code (ADR-44)
    Admin/, Organizer/, Tabulator/, Publication/
      Resources/<Plural>/             <Name>Resource.php, Pages/, Schemas/<Name>Form.php, Tables/<Name>Table.php, RelationManagers/
      Pages/, Widgets/, Livewire/     discovered by the panel provider
      Tests/                          panel tests, outside the discovered folders
    Components/<Kind>/                shared by panels: Actions, Auth, Concerns, Filters, Forms, Infolists, Labels, Livewire, Notification, Pages, Panel, Queries, Resources, Support, Tables, Widgets (some with Tests/)
    Tests/                            panel tests grouped by feature
  Http/Middleware/HandleInertiaRequests.php
bootstrap/providers.php               app, feature and panel providers
config/                               sems.php, backup.php, broadcasting.php, reverb.php, filament.php, sanctum.php, cors.php and the framework files
database/                             migrations, factories, seeders (central)
deploy/                               nginx, supervisor, cron, deploy.sh, rollback.sh (ADR-36)
frontend/                             npm workspaces: apps/{volunteer,judge}, packages/{api-client,offline-queue,echo,ui} (ADR-36)
resources/js/                         Inertia app: pages/Ranking.vue and Schedule.vue, components/public, components/schedule
routes/                               web.php (PWA shell routes only), channels.php, console.php. No api.php
tests/                                Architecture, AccessMatrix, Feature, Unit, Spikes, Fixtures, Support
```

Decisions: migrations, factories and seeders stay central in `database/` so ordering is simple (ADR-25). Tests live inside each feature in `Tests/`. Cross-feature tests stay under root `tests/` (OI-53, default applied): `tests/Architecture` (isolation, class rules, hygiene), `tests/AccessMatrix` (every `#[RequiresAbility]` class and every authenticated API route must be in the matrix), `tests/Feature` (end-to-end paths and shared HTTP behaviour) and `tests/Spikes`. Browser tests do not exist yet (OI-71).

Panel tests live in `app/Filament/<Panel>/Tests`, `app/Filament/Components/<Kind>/Tests` and `app/Filament/Tests`, never inside a folder the panel provider discovers, because Filament loads every file there (`StructureTest`, ADR-44).

Deployment note: because tests live under `app/`, `deploy/deploy.sh` removes every `Tests` folder under `app/` (the feature tests and the panel tests under `app/Filament`) from the release before it optimises.

## Panels and Filament placement

- Provider files live in `app/Providers/Filament/` and are listed in `bootstrap/providers.php`. The abstract `FeaturePanelProvider` sets what the four panels share: `id` and `path` from the panel id, the login page `SemsLogin` (`app/Filament/Components/Auth`), database notifications with 30 s polling, `strictAuthorization()`, the brand name `SEMS <label>` with the label from branding (D58), the SEMS lockups as brand logo, the favicon, the NDDU green primary colour, the shared theme, the navigation groups, `PanelDashboard`, the accent CSS variables (render hook `HEAD_END`), the header band (`TOPBAR_LOGO_AFTER`, `resources/views/filament/panel/band.blade.php`), the rehearsal band while the current edition is a rehearsal (`TOPBAR_AFTER`), the session middleware stack, and `RequirePasswordChange` as auth middleware. A panel provider only returns its `App\Filament\Components\Panel\StaffPanel` case, an optional top bar component (the edition switcher in the admin and organizer panels) and whether it is the default panel (admin). `StaffPanel` reads its label, organisation name, description, logo and `PanelAccent` from the `Branding` reader. `StaffPanel` and `PanelAccent` live in `app/Filament/Components/Panel` (until SEMS-33 in `app/Shared/Filament`). `SemsLogin` and the panel providers both read `StaffPanel`.
- Landing pages (SEMS-15). `PanelLanding` lists the panels whose root is not the dashboard: `tabulator` (`App\Filament\Tabulator\Pages\ReviewQueuePage`, `/tabulator/queue`) and `publication` (`App\Filament\Publication\Resources\ResultFeed\ResultFeedResource` index, `/publication/result-feed`). For those panels the provider registers an authenticated route `/` named `home` that `RedirectToLandingPage` answers with a redirect, and `PanelDashboard::getRoutePath()` moves the dashboard to `/dashboard` (`/tabulator/dashboard`, `/publication/dashboard`). The admin and organizer panels keep the dashboard at the panel root.
- A guest who opens a protected non-API, non-panel page is redirected to the default panel's login (`Filament::getDefaultPanel()->getLoginUrl()`, `/admin/login`) in `bootstrap/app.php`. `staff/*`, `broadcasting/*` and `api/*` get 401 instead. Before SEMS-15 the redirect named a `login` route that does not exist.
- Result path (SEMS-15). `App\Features\Submissions\Enums\ResultPathStep` maps a version state and its published flag to the step of Sent, Verified, Released. `App\Filament\Components\Labels\ResultPath` renders the Blade view `resources/views/filament/components/result-path.blade.php` for the organizer result monitor, the publication live feed and the tabulator `ReviewQueuePage`.
- Verified in the installed Filament 5.10.1 source (`Panel/Concerns/HasComponents.php`): `discoverResources(string $in, string $for)`, `discoverPages(string $in, string $for)`, `discoverWidgets(string $in, string $for)`.
- `FeaturePanelProvider` calls `discoverResources`, `discoverPages`, `discoverWidgets` and `discoverLivewireComponents` on `app/Filament/<Panel>/Resources`, `Pages`, `Widgets` and `Livewire` (ADR-44). `FeaturePanelDiscovery`, which looped over `app/Features/*/Filament/<Panel>`, was deleted in SEMS-33. `tests/Spikes/PanelFolderDiscoveryTest.php` proves each panel loads only its own folder, and `app/Filament/Tests/PanelDiscoveryTest.php` checks which panel registers the edition screens.
- A resource is a folder `Resources/<Plural>/` with `<Name>Resource.php`, `Pages`, `Schemas/<Name>Form.php`, `Tables/<Name>Table.php` and `RelationManagers`. `Schemas` and `Tables` classes are a thin `configure()` that calls static methods on the model (`getForm`, `getTableSchema`, `getFilters`, `getInfolist`, and named variants such as `getVolunteerForm`), defined in the traits `app/Features/<Feature>/Models/Traits/{Forms,Tables,Infolists}/<Model>{Form,Table,Infolist}Trait.php`. A screen that serves two panels has one resource per panel, for example `app/Filament/Organizer/Resources/Events/EventResource.php` and `app/Filament/Tabulator/Resources/Events/EventReadOnlyResource.php`. What two panels share goes in `app/Filament/Components/<Kind>`.
- `tests/Architecture/FilamentLayoutTest.php`: `App\Filament` never uses `DB`, `ConnectionInterface` or `AuditRecorder` (writes go through Actions); a feature reaches `App\Filament` only from its `Models\Traits` (and its tests); model traits never use `DB`, `ConnectionInterface`, `AuditRecorder` or the feature's `Actions`.
- Actions inside Filament classes are `Filament\Actions\Action`. Tables register them with `recordActions()`, `toolbarActions()` and `headerActions()` (verified in `filament/tables` and `filament/actions` 5.10.1). Action closures receive container classes by type-hint: `tests/Spikes/FilamentActionInjectionTest.php` proves it (spike S2).
- Panel entry is blocked by `canAccessPanel(Panel $panel)` on `Accounts\Models\User` (contract `FilamentUser`), which admits an active user whose role maps to `$panel->getId()` through `Role::panelId()`.
- The four panels are `admin` (default), `organizer`, `tabulator` and `publication` (D55). Until SEMS-33 they were `jpg`, `ssg`, `coa` and `tvp`. A `super_admin` signs in to the `admin` panel (`Role::panelId()`, D57).
- `config/filament.php` is published with only a `broadcasting.echo` block. It configures Echo for Reverb with `authEndpoint` `/broadcasting/auth` when `REVERB_APP_KEY` is set, and is `null` otherwise ([12-realtime-and-offline-sync.md](12-realtime-and-offline-sync.md)).
- Filament 5.10.1 ships `multiFactorAuthentication()` on the panel with app-based and email providers. It is not enabled in TB-11 because FR-ACC-011 is Release 2 (D34, OI-76).

## Frontend layout

| Area | Location | Notes |
|---|---|---|
| Inertia app (the public pages) | `resources/js/pages/Ranking.vue` and `Schedule.vue`, components in `resources/js/components/public` and `resources/js/components/schedule`, entry `resources/js/app.ts` | Built by `vp build` (vite-plus) into `public/build`. `HandleInertiaRequests` shares only the application name, and the page needs no user. The page polls `/board/standings.json` with a plain `fetch` every 30 s, backs off to 300 s on failures and pauses while the tab is hidden |
| Volunteer PWA | `frontend/apps/volunteer/src/features/{auth,events,history,outbox,realtime,results}`, `src/api`, `src/shared` | Standalone build, base `/volunteer/`, output `public/volunteer` |
| Judge PWA | `frontend/apps/judge/src/features/{auth,outbox,realtime,rounds,scoring}`, `src/api`, `src/shared` | Standalone build, base `/judge/`, output `public/judge` |
| Shared packages | `frontend/packages/{api-client,offline-queue,echo,ui}` | `api-client`: Wayfinder route functions generated into `src/generated`, Zod response schemas, problem+json errors, idempotency (D35, ADR-28). `offline-queue`: Dexie schema, blob store, outbox, sync engine, storage guard. `echo`: the Reverb client and the channel authoriser. `ui`: the shared component kit and design tokens, written by hand on Reka UI |

A PWA feature folder is flat: views (`*View.vue`), components, Pinia stores (`use*Store.ts`) and plain model modules, each with its test beside it. `src/api` holds the app's gateway to `@sems/api-client` and `src/shared` holds the app frame (`chrome`), the runtime wiring (`runtime.ts`, `services.ts`), the local read-through cache and the config. There is no `index.ts` barrel per feature, and no test enforces a boundary between PWA features. Calls to Laravel routes use Wayfinder imports, never hard-coded URLs: `npm run wayfinder:pwa` writes the generated functions before `npm run types:check` and the PWA builds. The one exception is `/broadcasting/auth`: the framework route has no name, so `@sems/api-client` holds it as the literal `BROADCASTING_AUTH_PATH`, and `tests/Feature/Shared/BroadcastingAuthPathTest.php` compares it with the registered route.

The root `package.json` declares the npm workspaces `frontend/apps/*` and `frontend/packages/*` (ADR-08, amended by ADR-20, ADR-36). The starter kit's `pnpm-workspace.yaml` was removed.

## Request flow: a tabulator approves

```mermaid
sequenceDiagram
    participant UI as Filament tabulator review page
    participant A as ApproveResultAction, Verification
    participant G as VerificationAuthorizer and Gate
    participant SUB as Submissions TransitionResultVersionAction
    participant EVT as Events SetOfficialVersionAction or Scoring SetOfficialRoundVersionAction
    participant STD as Standings RecomputeStandingsAction
    participant AUD as AuditRecorder, shared contract
    participant L as Listeners, queued
    UI->>A: execute(actor, ApproveResultData with version id and expected version number)
    A->>G: authorise approve
    G-->>A: allowed, or an auth.denied audit row and a refusal
    A->>A: begin one DB transaction, guard the version number, the claim and the photos
    A->>SUB: transition Approve, set approved_at and release_at from the release delay
    SUB->>AUD: result.approved row
    A->>EVT: point the event (final ranking) or the round at the version
    EVT->>AUD: event.updated row
    A->>STD: recompute the official and projected standings, final rankings only
    STD->>AUD: standings.recomputed row
    A->>A: append the verification decision
    A->>A: commit
    A-->>L: after commit, ResultApproved dispatches
    L-->>UI: notifications queued, Reverb and database
    Note over A,L: Public numbers change only when sems:release-due runs after release_at. A team or category save can republish identity only (D52)
```

Each called Action authorises, guards and writes its own audit row inside the shared transaction (FEA-04), so Verification does not write a lifecycle audit row itself. It writes its own rows only for the decision (`verification_decisions`), notes, photo waivers, disqualifications and denials.

The same Action is called by an API controller if a staff REST route is ever added. That route would live in a tabulator-only group behind session authentication, never behind a PWA token ([15-roles-and-permissions.md](15-roles-and-permissions.md)).

## Corrections to the source architecture sample

The Gemini sample in `docs/reference/trackbase-information.txt` was verified against current documentation and installed source. These corrections are applied.

| # | Issue in the sample | Correction applied | Status |
|---|---|---|---|
| 1 | `Filament::registerResources` and `Filament::serving` | Register through each panel provider with `discoverResources(in:, for:)` | Applied |
| 2 | `Tables\Actions\Action` and `->actions()` | `Filament\Actions\Action` with `recordActions()`, `toolbarActions()`, `headerActions()` | Applied, verified in installed source |
| 3 | One `Filament/Resources` folder per feature | One subfolder per panel inside each feature (TB-11), replaced in SEMS-33 by one folder per panel in `app/Filament` (ADR-44) | Applied |
| 4 | Provider referenced a `Database/Migrations` folder missing from its own tree | Migrations, factories and seeders are central in `database/` (ADR-25). The earlier PRD draft that showed per-feature `Database/` folders is corrected | Applied |
| 5 | Events fired inside a transaction | `ShouldDispatchAfterCommit` | Applied, interface verified |
| 6 | Sanctum cookie SPA auth for the PWAs | Tokens, because cookie SPA auth needs the same top-level domain and a CSRF handshake that is awkward offline (ADR-09) | Applied |
| 7 | PHPStan "level 10" | `max` is the level name. Valid since PHPStan 2.0 (ADR-24) | Applied. `phpstan.neon` is level `max` since TB-10 |
| 8 | Filament closure injection of Action classes | Not assumed. Spike S2 proves it or documents the fallback | Resolved in TB-11: a table action closure receives a container class by type-hint, no fallback needed (`tests/Spikes/FilamentActionInjectionTest.php`) |
| 9 | Isolation by convention only | Pest `arch()` tests, Deptrac as fallback (ADR-16) | Applied in TB-11: `tests/Architecture` (isolation per feature against `FeatureMap.php`, class rules, hygiene). Deptrac was not needed |
| 10 | Feature providers not registered | List them in `bootstrap/providers.php` | Applied, and a test fails the build when a `Providers` class is missing from the list |

## Conventions

| Topic | Rule |
|---|---|
| PHP | `declare(strict_types=1)`, `final` classes by default, readonly DTOs, constructor property promotion, curly braces on every control structure, explicit parameter and return types |
| Comments | Zero code comments. PHPDoc only for analyser types (generics, array shapes, `@property`, `@return`) (ADR-24) |
| Naming | Actions end in `Action` with one public `execute`. Enum cases TitleCase, string values snake_case. Booleans read as questions (`is`, `has`, `can`). Domain terms from [28-glossary.md](28-glossary.md) |
| Files | Create with `php artisan make:` commands and `--no-interaction` |
| Git | Short-lived task branches, one logical change per commit, message `type: [SEMS-#] Action item`, conventional types only |
| Checks | `composer ci:check` is the one gate, and the pre-push hook and the CI workflow both run it. `commit-msg` enforces the message format and `pre-commit` fixes and formats (D37). The gate is `composer check`, then `npm test` (the frontend Vitest suites), then `composer test`. The parts of the gate, the hooks and the planned gates are in [20-testing.md](20-testing.md). The Vitest suites run without a DOM (OI-74) |
| Architecture tests | `tests/Architecture`: `StructureTest` (actions, engines, controllers, events, listeners, DTOs, `final`, provider registration, no horizontal folders), `FeatureIsolationTest` (one test per feature against the map, and shared never imports a feature), `HygieneTest` (no debug helpers, no `env()` in `app`, strict types, pure engines), `RawSqlTest` (no MySQL reserved word as an alias in raw SQL) |
| Releases | Tag per deployable build. Release notes in the repo |
| Secrets | `.env` only on the server. Nothing in the repo |

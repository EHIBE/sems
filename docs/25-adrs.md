# 25 Architecture decision records

| Field | Value |
|---|---|
| Topic | The record of architecture decisions with their status, reasons and rejected options |
| Answers | Why a technology or structure was chosen. Which decision replaced which. What was rejected |
| Owns IDs | `ADR-01` to `ADR-47` |
| Related | [26-decisions.md](26-decisions.md) (product and process decisions D1 to D65), [06-tech-stack.md](06-tech-stack.md), [04-architecture.md](04-architecture.md) |
| Status | ADR-01 to ADR-47, checked 2026-11-01. ADR-47 records MariaDB in production and supersedes ADR-21 (2026-12-04, SEMS-81, D223). ADR-46 records the pageant segment model and the credential vault (2026-11-30, SEMS-71, D157 to D166). ADR-45 records the generated bracket design (2026-11-30, SEMS-70, D148 to D155). ADR-34 lists the SEMS-18 contracts (2026-11-02). ADR-39 notes the SEMS-19 republish (2026-11-03, D52). ADR-44 moves the panel code to `app/Filament` (2026-11-09, SEMS-33, D54). ADR-39 covers `/schedule` too (2026-11-12, SEMS-45, D64). ADR-17 status updated for Telegram (2026-11-25, SEMS-60, D117 to D119). Long entries have a detail section. History in [30-change-log.md](30-change-log.md) sections L, N, O, R, AP and AQ |

A superseded ADR keeps its number and its text. The status column says what replaced it. IDs are never reused.

## Decisions from the PRD

| ADR | Status | Decision | Reason | Rejected options |
|---|---|---|---|---|
| ADR-01 | Accepted | One Laravel app as a modular monolith with Feature-Action slices | Small team, one deploy, strong boundaries without microservice cost | Microservices, a single flat app |
| ADR-02 | Accepted. Laravel 13.35.0 installed. `composer.json` requires PHP `^8.4` since TB-10 | Laravel 13.x on PHP 8.4 floor, 8.5 preferred | Current major with support to 2028. Pest 5 needs 8.4 | Laravel 12 (bug fixes end 2026-08-13 per support table), PHP 8.3 |
| ADR-03 | Accepted. Verified in the installed Filament 5.10.1 source | Four Filament 5 panels in one app | Verified: one provider per panel, `discoverResources`, per-panel `canAccessPanel` | One panel with role-based menus (weaker isolation) |
| ADR-04 | **Superseded by ADR-21** | MariaDB 11.8 LTS, MySQL 8.4 LTS accepted | The team's usual stack. Laravel 13 supports both. Row-level locking and JSON are enough | PostgreSQL (fine, but the host is unknown and the team's stack is MySQL family) |
| ADR-05 | Accepted. Matches `.env.example` | `database` driver for queue, cache and sessions in MVP, Valkey optional | The host may not allow extra daemons. Load is low ([infrastructure and deployment](19-infrastructure-and-deployment.md)). Laravel notes the database queue is not recommended for high volume, which this is not | Redis plus Horizon (needs a daemon) |
| ADR-06 | Accepted. Reverb 1.12.0 installed in TB-11, see ADR-37 | Reverb for staff, volunteers and judges. Polling for the public page | About 120 sockets in total. Public traffic does not need sockets | Sockets for every public visitor |
| ADR-07 | Accepted. A shadcn-vue style UI kit was approved in TB-11 (D43). It is written by hand on Reka UI in `frontend/packages/ui`, and the `shadcn-vue` package is not installed | shadcn-vue + Reka UI + Tailwind 4 for the Vue apps (the two PWAs and the Inertia public page) | Small bundles, accessible primitives, tokens map to the design system, components live in the repo | PrimeVue, Vuetify, Nuxt UI |
| ADR-08 | **Amended by ADR-20**. Two PWAs and shared packages remain. The public app is removed. The workspaces exist since TB-11 (ADR-36) | npm workspaces monorepo: 3 apps (volunteer, judge, public) and shared packages | Shared offline queue and API client, small public bundle, one repo | One combined SPA (public page would carry PWA code), three separate repos |
| ADR-09 | Accepted. Sanctum 4.3.3 installed in TB-11. Volunteer tokens last 14 days, judge tokens follow D42 | Sanctum tokens for the PWAs, sessions for panels, PIN to token for judges | Verified in Sanctum docs: token abilities and expiry. Tokens suit offline replay | Cookie SPA auth for PWAs (needs the same site and CSRF handshake offline) |
| ADR-10 | Accepted in principle. The package needs approval to install and is not installed. Roles are the `users.role` column, cast to the shared `Role` enum (OI-56) | `spatie/laravel-permission` 8.3.0 with explicit policies. Shield optional | Roles are few (5). Policies are tested by the access matrix test | Shield-generated policies as the only control |
| ADR-11 | Accepted | Custom append-only `audit_log` table | Needs transaction-bound writes, reasons and diffs by design. Activitylog 5 needs PHP 8.4 and is built for model events | Spatie activitylog |
| ADR-12 | Accepted. `vite-plugin-pwa` 2.0.0 and Dexie 4.4.6 installed in TB-11. The service worker is written by hand and built with `injectManifest`. Not yet run on real devices (OI-71) | `vite-plugin-pwa` 2.0.0 with `injectManifest` and Dexie 4.4.6 | Custom sync logic in the worker and a typed IndexedDB layer | `generateSW` only (no custom sync), localStorage |
| ADR-13 | **Superseded by ADR-23** | TypeScript 6.0.3, not 7.x | vue-tsc failed on 7.0.2 as of 2026-07-10. Re-check for newer vue-tsc before the freeze | TypeScript 7 |
| ADR-14 | **Amended in SEMS-53 (D69)**. DomPDF writes every PDF. openspout, a direct dependency, writes XLSX, and plain `fputcsv` writes CSV. Laravel Excel is not used | DomPDF for PDFs, openspout for Excel | Pure PHP, no Chromium on a small server. openspout was already locked through Filament and streams rows | Browsershot or `spatie/laravel-pdf` with Chromium (heavy), Laravel Excel (a second spreadsheet stack), Filament queued `ExportAction` (files kept on disk, a second engine, see D69) |
| ADR-15 | Accepted. The volunteer app resizes on a canvas. The server decodes, re-orients and re-encodes with GD in `PhotoStore` (JPEG or WebP, 1.5 MB), so `intervention/image` is installed and unused (OI-77) | Client-side canvas resize. Intervention Image only for thumbnails | Saves bandwidth. No stale client library | `browser-image-compression` (last published 2023) |
| ADR-16 | Accepted. The arch tests were written in TB-11 (`tests/Architecture`, ADR-34). Deptrac was not needed | Pest arch tests enforce feature isolation. Deptrac is the fallback | Already in the stack, no extra tool | Deptrac first |
| ADR-17 | Accepted. Layers one and two (Reverb, database) were built in TB-11. Telegram was built in SEMS-60 as staff group alerts and a read-only bot, with no channel package (D117 to D119). Web push and email are not built (OI-67) | Notification channels in layers: Reverb, database notifications, then Telegram and web push | Core path needs no outside service | Messenger first |
| ADR-18 | Accepted. Timing in D29. Built in TB-11 as `sems:release-due`, every minute (ADR-39) | Public release by a minute scheduler and a timestamp | Survives restarts, easy to audit | Two-hour delayed queue job |
| ADR-19 | **Amended by ADR-23**. Vitest comes with vite-plus as a dependency. Playwright is planned | Pest 5 for PHP, Vitest 5 and Playwright 1.63 for the frontend | Matches stack |  |

## Decisions added in TB-2

| ADR | Status | Decision | Reason | Rejected options |
|---|---|---|---|---|
| ADR-20 | Accepted | The volunteer and judge apps are standalone Vue PWAs on `/api/v1` with Sanctum tokens. The public ranking page is an Inertia page at `/`. This replaces the "public" workspace app in ADR-08 (D18) | The starter kit is Inertia. The public page needs a server-rendered shell and share tags. The PWA code stays out of the public bundle. One build pipeline serves the Inertia app | A third standalone SPA for the public page (ADR-08 as first written). One combined SPA |
| ADR-21 | **Superseded by ADR-47** | MySQL 8.4 LTS in production and local. SQLite in memory for tests (D19). Supersedes ADR-04 | The team's stack. Laravel 13 supports it. Row-level locking and JSON are enough | MariaDB 11.8 or 12.3, MySQL 9.7 LTS, PostgreSQL |
| ADR-22 | Accepted | The target is a university server with a VPS fallback. Laravel Cloud is not the target (D20) | The university provides the host and domain. Data may need to stay on campus | Laravel Cloud. `boost.json`, generated by `laravel/boost`, still mentions it, see drift 6 in the [drift list](27-open-items.md#repository-drift) |
| ADR-23 | Accepted | The JS toolchain is what is installed: TypeScript 5.9, vue-tsc 2.2, Vite 8 through vite-plus 0.3 (oxlint, oxfmt and Vitest come as its dependencies), Node 22 (D23). Supersedes ADR-13 and amends ADR-19 | It is the starter kit's tested set. A second toolchain adds cost without a need | TypeScript 6.0.3 pin, ESLint, a separate Vitest install |
| ADR-24 | Accepted | PHPStan runs at level `max`. PHPDoc is used only for analyser types. There are no code comments otherwise (D24, D25) | Strong types without noise. `max` is the level name since PHPStan 2.0 | Level 7 (the starter kit setting, replaced in TB-10), explanatory comments |
| ADR-25 | Accepted | Migrations, factories and seeders are central in `database/`. Tests live inside each feature in `Tests/` (D21) | Migration order stays simple. A feature owns its tests | Per-feature `Database/` folders (the PRD draft and the source sample). A root `tests/` only |
| ADR-26 | Accepted | Result versions keep immutable content and a mutable lifecycle. Each lifecycle change is paired with an audit row, and from the first COA action also with an append-only decision row (D26) | Keeps "never updated" true for the data that matters, and lets the state machine move | Strict append-only with a projection table. The unqualified "never updated" wording |
| ADR-27 | Accepted. Built in TB-11 (ADR-39). Spike S5 on a real host is open (OI-70) | The public shell is cached by nginx and served stale when PHP or MySQL errors. The page polls the static snapshot with a plain fetch. The public route has no session or cookies so it is cacheable (D27) | Keeps FR-PUB-013 and NFR-AVAIL-002 true with an Inertia page | A static fallback HTML written by the release command. Relaxing the requirement |
| ADR-28 | Accepted. Built in TB-11: `npm run wayfinder:pwa` writes `frontend/packages/api-client/src/generated` | The PWAs call routes through Wayfinder output shared by a `frontend/packages/api-client` package. CI runs `wayfinder:generate` first (D35) | Keeps the rule "no hard-coded URLs". The plugin has a configurable output path | A hand-written client tested against `route:list` |
| ADR-29 | Accepted. Built in TB-11 (`LoginJudgeAction`). The failure count of an unknown handle is kept in the cache for 30 days, because the persisted `judges.failed_attempts` of a real handle never decays, and a shorter memory let the two answer differently | Judge login is one login per event. Handle plus PIN issues `judge:event:{id}`. Lockout counters live on `judges`. The lockout response is identical for real and unknown handles (D32) | PIN is per judge per event. A login screen with no event list reveals nothing | An event picker before the PIN |
| ADR-30 | Accepted | Round results are result versions with a `round_id` and go through the same COA state machine. `events.official_version_id` points to the final ranking only. The public page shows final rankings only (D28) | Rounds are verified in the queue and the wireframe. One state machine, not two | Informational rounds that are never verified |
| ADR-31 | Accepted. Stands with the shared kernel (ADR-33) and the dependency map (ADR-34) | A feature that must change another feature's data calls that feature's public Action inside its own transaction. It never imports the other feature's models (FEA-04) | Keeps isolation and keeps one transaction for "COA approves" | Letting Verification write other features' tables. Domain events for the synchronous steps |

## Decisions added in TB-10

| ADR | Status | Decision | Reason | Rejected options |
|---|---|---|---|---|
| ADR-32 | Accepted | Checks run locally through Husky 9 git hooks and in CI through one gate. `commit-msg` enforces `type: [SEMS-#] Action item`. `pre-commit` runs Rector, `ide-helper:generate`, `ide-helper:models -RW`, Pint and `vp check --fix`, then re-stages only the files that were already staged, and it refuses a file that is partly staged. `pre-push` and CI both run `composer ci:check`. [Detail](#adr-32) | A failure is caught on the developer machine before it costs CI minutes or reaches the remote. One gate cannot drift between local and CI. Rector and the strict rules keep the code on the conventions in D24 and D25 | CI only. A hook that stages everything (`git add .`). Stash-based handling of partly staged files. Separate lists of checks in the hook, the workflow and the docs. Committing the generated ide-helper files |

## Decisions added in TB-11

| ADR | Status | Decision | Reason | Rejected options |
|---|---|---|---|---|
| ADR-33 | Accepted | The shared kernel is `app/Shared`. `Authorization` holds `Role`, `ActorKind`, `ActorData`, `Actor`, `TokenBearer`, `PasswordChangeAware`, `ActivityAware`, `TokenAbilities` and `RequiresAbility`. `Audit` holds `AuditAction`, `AuditSubject`, `AuditEntryData` and the `AuditRecorder` contract, which the Audit feature binds to `RecordAuditAction`. `Settings` holds `SettingKey`, `SettingType` and the `SettingsReader` contract, which the Settings feature binds. `Media` holds `PhotoStore` and `StoredPhoto`. `Rehearsal` holds `RehearsalPurger` and `PurgeOrder`. `Core` holds the problem+json types and the shared exceptions. `Http` holds `ApiRouteGroup`, `RateLimiters` and the request-id, security-header, password-change and usable-staff-account middleware. `Support` holds `Clock` and `SystemClock`. [Detail](#adr-33) | Every feature needs the actor, audit, settings and error types. [Detail](#adr-33) | Keeping `Role`, `ActorData`, `RecordAuditAction` and `SettingsReader` inside their features, as the TB-2 contract table had them. A kernel that holds Eloquent models or business rules |
| ADR-34 | Accepted | The allowed cross-feature dependencies are the map in `tests/Architecture/FeatureMap.php`. [Detail](#adr-34) | The rule "no cross-feature models" is not enough on its own: a feature that may import every public namespace of every feature is not isolated. A map in one file makes a new edge a visible, reviewed change, and a null default keeps arrows downward without an event for a synchronous read | Deptrac (still the fallback, ADR-16). Domain events for synchronous reads. Letting a lower feature import a higher one |
| ADR-35 | Accepted | A rehearsal edition is reset by `Editions\ResetRehearsalEditionAction`, run by `sems:rehearsal:reset`. [Detail](#adr-35) | FR-SET-005 needs a rehearsal that can be run again before the event. Result data is append-only (D26), so the one exception has to be narrow, ordered because of foreign keys, audited and impossible against a real edition | A truncate script outside the application. A reset that also removes the scenario. A soft delete of rehearsal results |
| ADR-36 | Accepted | The repository has two more top-level folders. `frontend/` is the npm workspace root: `apps/volunteer` and `apps/judge`, and `packages/api-client`, `packages/offline-queue`, `packages/echo` and `packages/ui`. [Detail](#adr-36) | One build pipeline and one lockfile for the Inertia app, the PWAs and the shared packages (ADR-08, ADR-20). Release directories with a symlink switch make a rollback one command and leave the previous release on disk | Separate repositories for the PWAs (ADR-08). A `packages/` folder at the root. Keeping the deployment steps only in the docs |
| ADR-37 | Accepted | One authorisation route, `/broadcasting/auth`, is registered through `withBroadcasting` with the middleware `web`, `auth:web,sanctum` and `EnsureUsableStaffAccount` (ADR-41). [Detail](#adr-37) | A second route would duplicate the channel rules. Polling keeps the bell correct when a socket drops, which is likely on venue networks | A second authorisation route for tokens. Sockets without polling |
| ADR-38 | Accepted | Every POST that creates a result, a photo or a forfeit report passes `EnforceIdempotency`. [Detail](#adr-38) | Volunteers and judges retry from an outbox over weak networks, so a repeated request must return the first answer instead of creating a second result. The limit keys must not be chosen by the client | A body field for the key (the PRD draft). Storing failures. Keying limits on the bearer string alone |
| ADR-39 | Accepted | The routes `/` and `/schedule` are the `web` group without cookie encryption, queued cookies, session start, error sharing and CSRF, and send `Cache-Control: public, max-age=15, stale-while-revalidate=60`. [Detail](#adr-39) | The file is a derived copy of a database row, so a lost file is repaired on the next minute and a half-written file is never served. The session-less route makes the shell cacheable (D27, ADR-27) | A static fallback HTML written by the release command (ADR-27). Writing the file in place. A queue job per release (ADR-18) |
| ADR-40 | Accepted | Backups use `spatie/laravel-backup`. [Detail](#adr-40) | NFR-BACK-001 asks for nightly full backups and 15-minute database backups during event hours only. A flag lets JPG turn the 15-minute dump on for event days without a deploy | An always-on 15-minute dump. A backup script outside the application |

The off-server destination is not chosen (OI-79), so by default the archives stay on the application host. No restore was rehearsed in TB-11 (OI-70). The values in ADR-36 and ADR-40 that name a host, a domain or a path are templates until OI-26, OI-35 and OI-36 are answered.

## Decisions added after the TB-11 review pass

| ADR | Status | Decision | Reason | Rejected options |
|---|---|---|---|---|
| ADR-41 | Accepted | A route that uses a staff web session or token and sits outside the panels and the API rechecks the account. `Accounts\Models\User` implements `ActivityAware` (`isActive()`) next to `PasswordChangeAware`, and `App\Shared\Http\Middleware\EnsureUsableStaffAccount` answers 403 when the account is inactive or must change its password. [Detail](#adr-41) | A panel request is checked by the panel's own middleware (`canAccessPanel` and `RequirePasswordChange`), but these two routes are not panel routes. Without the check, an account that was deactivated, or told to change its password, would keep reading photos and joining channels for as long as its web session or remember cookie answered | Relying on the session deletion at deactivation alone |
| ADR-42 | Accepted | The Verification Actions that change a result take the row lock of the result version before they decide. `ApproveResultAction`, `CorrectResultAction`, `RejectResultAction`, `WaivePhotosAction`, `OpenResultAction` and `ReleaseClaimAction` read the version through `Subjects::lockedVersion`, which calls `ResultVersions::findForUpdate` (`SELECT ... FOR UPDATE`), and the claim through `Claims::findForUpdate`. [Detail](#adr-42) | Checking the expected number on an unlocked read leaves a window in which two members both pass the check and both write. The lock closes the window at the cost of one row lock per decision | Optimistic concurrency alone (the TB-2 text) |
| ADR-43 | Accepted | Revoking access rotates the remember token and ends web sessions. `AccountAccessRevoker::revoke` deletes the account's tokens, and with `endSessions` (the default) deletes its rows in `sessions` and replaces `remember_token`. [Detail](#adr-43) | A remember cookie outlives a deleted session. After a password change, an old session on another device must not stay signed in | Deleting the current session as well, which would sign the person out of the page they just used |

## Decisions added in SEMS-33

| ADR | Status | Decision | Reason | Rejected options |
|---|---|---|---|---|
| ADR-44 | Accepted. Amends ADR-01 and ADR-34 for panel code, replaces the TB-11 rule FEA-10 | Panel code lives in `app/Filament/{Admin,Organizer,Tabulator,Publication}` and `app/Filament/Components/<Kind>`, and the Filament forms, tables and infolists are built by traits on the feature's models. [Detail](#adr-44) | The owner asked for the layout of the team's payment-gateway project (decisions 3 and 4, 2026-11-09, D54). One folder per panel makes each panel readable on its own, and shared helpers that had been copied across features are merged once | Keeping `app/Features/*/Filament/<Panel>` with `FeaturePanelDiscovery` (the TB-11 layout). Putting the form and table definitions in the resource classes instead of the model traits |

## Decisions added in SEMS-70

| ADR | Status | Decision | Reason | Rejected options |
|---|---|---|---|---|
| ADR-45 | Accepted | A generated bracket is ordinary match rounds and sides with four placement columns on `rounds` (`bracket`, `bracket_round`, `bracket_position`, `is_conditional`), written once by `GenerateBracketAction` from a pure planner per competition format (`BracketPlanner`, picked by `BracketPlanners`). The bracket is never stored resolved: one read model (`BracketView`, `EloquentBracketView`) loads the rounds, sides and official match results in a fixed number of queries, and the pure engines `ResolveBracket`, `DeriveBracketPlacings` and `ComputeLeagueTable` advance winners, drop losers and place teams on each read. One Filament page base (`EventBracketPageBase`) and Blade views serve the three staff panels. D148 to D155 | Rounds and sides already model a bracket (D133), so the volunteer API, the COA state machine, the D136 guard, the public schedule and the lock work on generated rounds unchanged. Reading on demand means a COA approval or correction moves the bracket at once with no second write to keep in step, and what if picks use the same engine without touching storage | A separate `brackets` table. Storing resolved sides or a `skipped_at` on the reset. A client-side bracket library in the panels |
| ADR-46 | Accepted | A pageant segment is an ordinary event with `parent_event_id` and `segment_weight`, one level deep, so it reuses criteria, judges, PINs, rounds, sessions, volunteers, results and the COA state machine with no new path. One rule, `EventData::countsTowardStandings()`, keeps segments out of every standings and release path. The pageant ranking is computed by a pure engine (`ComputePageantRanking`) from the approved segment scores and submitted by a queued listener (`SubmitPageantRanking`) as the system actor, the pattern of ADR-45 and D152. Issued credentials sit in a `CredentialVault` contract backed by an encrypted cache entry with a 30-minute life. D157 to D166 | Judging, tabulation and verification already work per event, so a segment needs no new table or state, and the workbook weights flatten exactly. The vault keeps plain credentials out of tables, sessions and Livewire state | Stage tables or weighted rounds (`weighted_rounds`, OI-92) inside one event, which would need per-round criteria and a second score path. A credential column or a session flash |

## Decisions added in SEMS-81

| ADR | Status | Decision | Reason | Rejected options |
|---|---|---|---|---|
| ADR-47 | Accepted | Production runs MariaDB 10.11 LTS. Local development may use MySQL 8.4 LTS, tests keep SQLite in memory. All application SQL and migrations stay portable to both engines: no `JSON_` functions, `GROUP_CONCAT`, `FIELD(` or `ON DUPLICATE KEY`, enforced by `MariaDbSyntaxTest`. CHECK constraints guarded by the `mysql` driver name are skipped under the `mariadb` driver (OI-301). D223. Supersedes ADR-21 | The owner confirmed the server runs MariaDB (SEMS-81 answer 13). The query builder, row locks and the schema the app uses behave the same on both | Moving production to MySQL 8.4 (a server change the owner did not ask for). A MariaDB test job in CI (no CI change in SEMS-81; the hand replay is OI-300) |

## Details

The full text of each ADR whose cells were too long for its table. The table keeps the first sentence.

### ADR-32

Decision:

- Checks run locally through Husky 9 git hooks and in CI through one gate. `commit-msg` enforces `type: [SEMS-#] Action item`. `pre-commit` runs Rector, `ide-helper:generate`, `ide-helper:models -RW`, Pint and `vp check --fix`, then re-stages only the files that were already staged, and it refuses a file that is partly staged. `pre-push` and CI both run `composer ci:check`.
- Rector 2.7, `phpstan-strict-rules` 2.1 and ide-helper 3.7 are dev dependencies.
- The generated `_ide_helper.php` and `.phpstorm.meta.php` are git-ignored.
- Rector skips `database/migrations`, because an applied migration is never edited, and keeps its cache in `storage/framework/cache/rector` so it does not share the machine's temp cache with other projects (D37)

### ADR-33

Decision:

- The shared kernel is `app/Shared`. `Authorization` holds `Role`, `ActorKind`, `ActorData`, `Actor`, `TokenBearer`, `PasswordChangeAware`, `ActivityAware`, `TokenAbilities` and `RequiresAbility`. `Audit` holds `AuditAction`, `AuditSubject`, `AuditEntryData` and the `AuditRecorder` contract, which the Audit feature binds to `RecordAuditAction`. `Settings` holds `SettingKey`, `SettingType` and the `SettingsReader` contract, which the Settings feature binds. `Media` holds `PhotoStore` and `StoredPhoto`. `Rehearsal` holds `RehearsalPurger` and `PurgeOrder`. `Core` holds the problem+json types and the shared exceptions. `Http` holds `ApiRouteGroup`, `RateLimiters` and the request-id, security-header, password-change and usable-staff-account middleware. `Support` holds `Clock` and `SystemClock`.
- It never imports a feature, every concrete class in it is `final`, and architecture tests enforce both (D38)

Reason:

- Every feature needs the actor, audit, settings and error types.
- Held inside Accounts, Audit and Settings they would put those three features in every dependency list, and Accounts and Audit would need each other: an account change is audited and an audit row names its actor.
- Under the TB-2 map those features depend on nothing, so Accounts could not call `RecordAuditAction` without breaking its own list

### ADR-34

Decision:

- The allowed cross-feature dependencies are the map in `tests/Architecture/FeatureMap.php`.
- For every feature, a generated `arch()` test forbids the internal namespaces (`Api`, `Listeners`, `Models`, `Policies`, `Providers`; `Filament` until SEMS-33, ADR-44) of every other feature, and forbids the public namespaces (`Actions`, `Contracts`, `DTOs`, `Enums`, `Events`, `Exceptions`) of every feature the map does not list for it.
- Notifications and Health may import the `Events` of any feature.
- Where a lower feature must ask a question only a higher feature can answer, it declares the contract and binds a null default, and the higher feature rebinds it in `boot` (`EventResultGuard`, `RejectionReasons`, `EditionCloseGuard`).
- SEMS-18 (D51) uses the same rule without a new edge. Editions declares `OverallScoring` (bound in Editions), `EditionScoringFacts` (bound by Events to `EloquentEditionScoringFacts`) and `StandingsRefresh` (bound by Standings to `RecomputeAfterScoringChange`). The last two have no null default in Editions, so a missing binding fails when the Action is resolved instead of saving without its checks or its recompute.
- Two extensions to the TB-2 map are approved (Accounts to Directory, Submissions to Scoring).
- Three were added by the build and need confirmation (OI-65) (D39)

### ADR-35

Decision:

- A rehearsal edition is reset by `Editions\ResetRehearsalEditionAction`, run by `sems:rehearsal:reset`.
- It locks the edition row, refuses a real edition, and runs every `RehearsalPurger` bound to the container tag in `#[PurgeOrder]` order inside one transaction: event pointers 10, round pointers 11, verification 15, judging 16, results 20, standings 30, notification log 40.
- It then writes one `rehearsal.reset` audit row.
- Photo files are deleted after the transaction commits, in an `afterCommit` callback of the two purgers that hold files (results and judging), so a failing purger leaves its rows and its files.
- Audit rows, the scenario (events, entries, points tables, assignments, rounds, judge seats) and accounts stay.
- No other code path deletes result versions, result entries, verification rows or judge scores (D40)

### ADR-36

Decision:

- The repository has two more top-level folders. `frontend/` is the npm workspace root: `apps/volunteer` and `apps/judge`, and `packages/api-client`, `packages/offline-queue`, `packages/echo` and `packages/ui`.
- Each app builds to `public/<app>` with the base path `/<app>/`, and registers a hand-written service worker through `vite-plugin-pwa` `injectManifest` with `registerType: prompt`. `deploy/` holds `nginx/sems.conf`, `supervisor/sems.conf` (two queue workers, one Reverb), `cron/sems`, `deploy.sh` and `rollback.sh`. `deploy.sh` takes a release directory that already holds the CI builds, links the shared `.env` and storage, installs production dependencies, removes the feature tests, takes a database-only backup when a current release exists, migrates, optimises, switches the `current` symlink, restarts the workers and runs three smoke requests. `rollback.sh` switches the symlink back and does not restore the database, which is a manual step.
- Neither script was run in TB-11 (D43)

### ADR-37

Decision:

- One authorisation route, `/broadcasting/auth`, is registered through `withBroadcasting` with the middleware `web`, `auth:web,sanctum` and `EnsureUsableStaffAccount` (ADR-41).
- A panel session or a PWA token reaches it, a failed authentication answers 401 with no redirect, and a deactivated account or one that must change its password answers 403. `routes/channels.php` maps six private channels: `role.coa.{edition}`, `role.ssg.{edition}`, `role.tvp.{edition}`, `role.jpg`, `user.{id}` and `judge.{assignment}`.
- A role channel admits that role for an edition that exists. `user.{id}` admits that user only. `judge.{assignment}` admits the judge who holds that active seat with a token carrying the ability of the seat's event.
- Panels also poll database notifications every 30 s, and `config/filament.php` turns Echo on only when `REVERB_APP_KEY` is set.
- Notifications delivers to the `database` and `reverb` channels.
- A rehearsal edition never uses an external channel (D3, ADR-17).
- Spike S1 passes: one test per guard, and a test that no second route exists under `/api/v1`

### ADR-38

Decision:

- Every POST that creates a result, a photo or a forfeit report passes `EnforceIdempotency`.
- The `Idempotency-Key` header must be a UUID v4.
- A 30 s cache lock serialises duplicates and waits up to 5 s before it answers 409.
- A successful JSON response is stored in `idempotency_keys` for 7 days with a fingerprint of the route, the route parameters and the canonical input, with files hashed.
- A replay returns the stored body with 200 and `Idempotency-Replayed: true`.
- The same key with another actor, route or payload answers 422 `idempotency-key-reused`. `result_versions.client_uuid` is unique, and `SubmitResultAction` returns the existing version for the same user and content.
- An edit is a `PUT` with `expected_version_number`, and a mismatch is 409.
- The limiters key on the token hash only once the request is authenticated and on the address otherwise, so a rotating fake bearer cannot dodge a limit. `sems-login` is 5 a minute per address and per lower-cased username or handle, `sems-api-write` is 60 and `sems-api-read` is 240 a minute

### ADR-39

Decision:

- The routes `/` and `/schedule` are the `web` group without cookie encryption, queued cookies, session start, error sharing and CSRF, and send `Cache-Control: public, max-age=15, stale-while-revalidate=60`. The page `Schedule` (D64) has no snapshot file: nginx caches its shell for 60 s and serves it stale on errors.
- It renders the Inertia page `Ranking` with the newest `published_snapshots` payload. `sems:release-due` runs every minute without overlap as the system actor: for the active real edition it marks due final-ranking versions published in one transaction, recomputes the `released` standings, appends a `published_snapshots` row with the next version, then writes `config('sems.public_snapshot.path')` through a temporary file, `fsync` and `rename`, and dispatches `ReleaseCompleted`.
- A run with nothing due rewrites a missing or stale file from the newest row, and `ReleaseCompleted` is dispatched only when a run released at least one version.
- The payload carries `edition.id`.
- A run that finds no snapshot of the current edition removes the file and writes a `release.run` audit row (reason `snapshot_file_removed`).
- When the edition is closed it writes one final snapshot. `/board/standings.json` is served by nginx from the file and falls back to the application on a 404, which answers from the file only when its `edition.id` is the current edition's, then from the newest row, then 404.
- A rehearsal edition is never released
- Since D52 (SEMS-19) a department or category save also appends a `published_snapshots` row through `RepublishSnapshotAction`: the last released standings with only the department and category identity refreshed, written through the same atomic file path, with no `ReleaseCompleted` ([14-public-ranking.md](14-public-ranking.md#republish-after-a-team-or-category-change))

### ADR-40

Decision:

- Backups use `spatie/laravel-backup`.
- The archive holds a database dump and `storage/app/private` without its `backups` folder, is encrypted when `SEMS_BACKUP_ARCHIVE_PASSWORD` is set, and is written to the local disk `backups` (`storage/app/private/backups`) and to the disk named by `SEMS_BACKUP_OFFSITE_DISK` when that is set. `backup:run --isolated` runs daily at 02:00 and `backup:clean` at 02:30, both in Asia/Manila (`sems.display_timezone`).
- Cleanup keeps all backups for 7 days, daily ones for 16 days, weekly for 8 weeks, monthly for 4 months and yearly for 2 years, and removes the oldest beyond 5000 MB. `sems:health:backup-frequent` runs every 15 minutes and queues a database-only backup (`RunBackupJob`, timeout 600 s, one try, `--isolated=75` so that exit code 75 means another backup holds the lock and is not a failure) only while the setting `flags.backup.frequent` is on, and it is off by default.
- JPG can start a backup from the panel. `deploy.sh` takes a database-only backup with `--isolated` before it migrates.
- In production with an empty archive password, the panel action, `RunBackupJob` and the 15-minute queueing refuse, the Last backup card is Critical and raises an alert, and the nightly run and `deploy.sh` still write an unencrypted archive (OI-83)

### ADR-41

Decision:

- A route that uses a staff web session or token and sits outside the panels and the API rechecks the account. `Accounts\Models\User` implements `ActivityAware` (`isActive()`) next to `PasswordChangeAware`, and `App\Shared\Http\Middleware\EnsureUsableStaffAccount` answers 403 when the account is inactive or must change its password.
- It runs on `POST` and `GET /broadcasting/auth` (the group is `web`, `auth:web,sanctum`, then the middleware) and on `GET /staff/attachments/{attachment}` (`web`, `auth`, then the middleware).
- A guest on any `api/*` path gets 401 problem+json even without an `Accept` header, because the guest redirect is switched off for `api/*`, `staff/*` and `broadcasting/*` (`bootstrap/app.php`)

### ADR-42

Decision:

- The Verification Actions that change a result take the row lock of the result version before they decide. `ApproveResultAction`, `CorrectResultAction`, `RejectResultAction`, `WaivePhotosAction`, `OpenResultAction` and `ReleaseClaimAction` read the version through `Subjects::lockedVersion`, which calls `ResultVersions::findForUpdate` (`SELECT ... FOR UPDATE`), and the claim through `Claims::findForUpdate`.
- They then check the state, `expected_version_number` and the ownership of the claim under that lock.
- Two COA members who act at once queue on the row, and the second sees the state the first left or the claim the first took (`ClaimHeldException`, 409). `app/Features/Verification/Tests/Feature/Actions/ClaimRaceTest.php` proves it: a rival takes the claim between the first read and the lock, and the Action honours it.
- This replaces the sentence in [11-verification-and-audit.md](11-verification-and-audit.md) that said optimistic concurrency, not row locks, decides a race

### ADR-43

Decision:

- Revoking access rotates the remember token and ends web sessions. `AccountAccessRevoker::revoke` deletes the account's tokens, and with `endSessions` (the default) deletes its rows in `sessions` and replaces `remember_token`.
- Deactivation, a role change and a password reset use it.
- A password change from the panel (`ChangePasswordAction` with `ChangePasswordData::keepSessionId`) ends every other web session of the account and rotates the remember token, and keeps the current session.
- A password change through the API carries a token id instead (`keepTokenId`) and leaves the web sessions alone, because a volunteer has none

### ADR-44

Decision:

- Panel code moved out of `app/Features/*/Filament` into `app/Filament/<Panel>/{Resources,Pages,Widgets,Livewire}` for the panels `Admin`, `Organizer`, `Tabulator` and `Publication`, and into `app/Filament/Components/<Kind>` for what panels share (`Actions`, `Auth`, `Concerns`, `Filters`, `Forms`, `Infolists`, `Labels`, `Livewire`, `Notification`, `Pages`, `Panel`, `Queries`, `Resources`, `Support`, `Tables`, `Widgets`). `app/Shared/Filament` moved to `app/Filament/Components/Panel`.
- A resource is `Resources/<Plural>/` with `<Name>Resource.php`, `Pages`, `Schemas/<Name>Form.php`, `Tables/<Name>Table.php` and `RelationManagers`. `Schemas` and `Tables` hold a thin `configure()` that calls static methods of the model (`getForm`, `getTableSchema`, `getFilters`, `getInfolist`, and named variants such as `getVolunteerForm`), defined in `app/Features/<Feature>/Models/Traits/{Forms,Tables,Infolists}/<Model>{Form,Table,Infolist}Trait.php`.
- `FeaturePanelDiscovery` was deleted. `App\Providers\Filament\FeaturePanelProvider` discovers `app/Filament/<Panel>/{Resources,Pages,Widgets,Livewire}`. `tests/Spikes/FeaturePanelDiscoveryTest.php` became `tests/Spikes/PanelFolderDiscoveryTest.php`.
- Panel tests live in `app/Filament/<Panel>/Tests`, `app/Filament/Components/<Kind>/Tests` and `app/Filament/Tests`, never in a discovered folder, because Filament loads every file there. `StructureTest` enforces it.
- `tests/Architecture/FilamentLayoutTest.php`: `App\Filament` never uses `DB`, `ConnectionInterface` or `AuditRecorder`; a feature reaches `App\Filament` only from its `Models\Traits`; model traits never write and never call the feature's Actions. `ClassRules::forbiddenGlobalFolders` no longer lists `Filament`, and `FeatureMap` no longer counts `Filament` as a feature-internal namespace.
- Duplicate helpers were merged on the way: `PanelActor`, `HaltsOnProblem`, the problem notifications (`ProblemNotification`, `EventProblemNotification`, `DetailedProblemNotification`) and the action feedback classes (`ActionFeedback` and its variants).
- Panel code is no longer inside a feature, so the feature isolation test does not cover it. It reads feature models directly and must write only through Actions, which `FilamentLayoutTest` enforces

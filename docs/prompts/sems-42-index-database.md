# SEMS: FEATURE PROMPT (SEMS-42 Index the database and optimise slow paths)

Scoring and Event Monitoring System (SEMS). Laravel 13 with four Filament 5 panels (`admin`, `organizer`, `tabulator`, `publication`), two Vue PWAs (volunteer, judge) on `/api/v1` and one Inertia public page. The NDDU deployment labels the roles JPG, SSG, COA and TVP (branding, D55, D58). The general template is `docs/prompts/feature-prompt.md`. Run this from the repository root.

## 0. THE TICKET (read this first, it is the bulk of the task)

The owner's words, in short: "Read, analyse and understand all the documentation to get the full and complete context of the project, without missing any detail. Go over the migrations and see which tables need indexes to make the system faster. This is an optimisation ticket: the database and the system must be fast and optimised. Find other faults in the system too and make sure it is strict and secure, but really fast, smooth and optimised. It should not lag and no request should take too long. Make it good, make it nice, make it secure, make it smooth and fast."

And: audit every doc, schema and migration for full context. Then find and add the database indexes the queries actually need, looking at foreign keys, soft-delete columns, search fields and compound filter paths, to remove query bottlenecks. At the same time, inspect the whole codebase for performance flaws, N+1 queries, over-fetching and security faults, and fix them in a strict, secure, production-ready way.

This is a backend and database optimisation ticket. The goal is measured speed. No business rule, API shape, permission or screen changes. Every optimisation has to prove itself: a lower query count, a better `EXPLAIN` plan or a faster stress run, measured before and after. An index or cache with no query that needs it is a cost, not a gain.

The owner answered the first draft's questions on 2026-11-10 (section 0.3). Those answers are binding. Do not ask them again.

### 0.1 What the code already gives you (verified 2026-11-10, re-check before relying on it)

Schema

- `database/migrations` holds 48 migrations: the three starter ones (`0001_01_01_*`), the TB-11 set (`2026_10_10_*`), SEMS-18 (`2026_11_02_*`) and SEMS-33 (`2026_11_08_*`, `2026_11_09_*`). Explicit indexes in them: 34 `->index(`, 29 `->unique(`, 6 `->primary(`, 59 `foreignId` and 58 `->constrained(`, plus 5 `->foreign(`.
- `docs/07-data-model.md` is the data dictionary. It lists the intended indexes per table: for example `result_versions` (`state`, `submitted_at`), (`created_by`, `submitted_at`), (`release_at`, `published_at`); `audit_log` (`edition_id`, `occurred_at`), `action`, (`subject_type`, `subject_id`); `notification_log` (`edition_id`, `created_at`), (`notification_type`, `created_at`), (`status`, `created_at`); `standing_snapshots` (`edition_id`, `view`, `computed_at`); `event_sessions` (`event_id`, `starts_at`) and (`starts_at`); `judge_scores` natural key plus (`round_id`, `revision`). Check each one against the migration, because code wins for what exists.
- Rules: DM-06 says to index every column used in lookups, joins and sorting, and edition-scoped lists put `edition_id` first. DM-07 covers unique keys over nullable columns, which need a generated key. DM-08 says check constraints are MySQL-only, behind a driver guard. DM-12 says migrations are reversible, never edited once applied, and run on MySQL 8.4 and SQLite.
- Foreign key indexes (`docs/07` "Indexes on foreign keys"): InnoDB creates an index for every foreign key on MySQL, but SQLite does not. A single-column index on a foreign key column duplicates what MySQL already has. What a foreign key often lacks is a composite index that matches the real filter and sort.
- Soft deletes (DM-04): `users`, `teams`, `events`, `event_sessions` and `event_entries` have `deleted_at`, and none of them indexes it. As built, `DeleteTeamAction` calls `forceDelete()` and no Action deletes a user (accounts are deactivated, OI-112), so `deleted_at` is almost always NULL. A standalone `deleted_at` index is useless at that selectivity. Add `deleted_at` only as the last column of a composite index whose query the `SoftDeletes` scope filters.
- Table names after SEMS-33 (D56): `departments` became `teams` and their columns follow. On MySQL, two foreign keys keep their old constraint names (drift 51, OI-145). Do not rename them in this ticket.

Known slow paths (`docs/27-open-items.md` OI-69, measured in SEMS-17 with the demo data, 52 scored events and 31 result versions)

- Tabulator event lifecycle page: about 91 queries. `EventLifecycle::row` calls `ResultVersions::latestPerScope`, `ResultVersions::find` (official version) and `EventCatalog::sessions` once per row, with up to 100 rows per page.
- Tabulator dashboard: about 72 queries. Publication result feed: about 56. Tabulator activity pages: 37 to 40 (`Decisions::feed` reads each decision's result version one by one). Tabulator review page: 18 to 19. The review queue reads round names once per event through `RoundCatalog` and caps at 100 rows with no paging.
- ARC-11 forbids queries in loops. The fix OI-69 names is batch methods on the cross-feature contracts (`ResultVersions`, `EventCatalog`, `RoundCatalog`, `Decisions`), keeping the contract and DTO boundary.
- Other known costs: OI-66 (no nightly standings comparison, P2) and the standings recompute inside every approval, correction and tie decision transaction (D51, D52). Measure them, do not redesign them.

Tools that already exist

- `QueryCounter::during(Closure): int` in `app/Features/Submissions/Tests/Support/` and `app/Features/Verification/Tests/Support/` (the same class twice). Query-count tests already exist in `Submissions/Tests/Feature/Queries/*`, `Submissions/Tests/Feature/Api/VolunteerReadApiTest.php` and `Verification/Tests/Feature/Queries/{DecisionQueriesTest,ReviewQueueTest}.php`. Follow their style for every new budget.
- `Model::shouldBeStrict(! app()->isProduction())` in `AppServiceProvider` blocks lazy loading, silently discarded attributes and missing attributes outside production. An N+1 through a relation fails in tests. N+1s through contracts and queries in loops do not, so count them.
- `DemoIntramuralsSeeder` (testing and local, D50) gives realistic volume in a test. The local MySQL `sems` holds the demo edition, the rehearsal edition and the local accounts.
- Rate limiters in `app/Shared/Http/RateLimiters.php`: `sems-login` (5 per minute by IP and by identifier), `sems-api-write` (60 per minute per token), `sems-api-read` (240 per minute per token), read from `config/sems.php` `rate_limits`. They stay as they are.
- Pagination (API-06): cursor pagination for lists that grow, `limit` 25 by default and 100 at most, short lists exempt.

Targets (`docs/03-non-functional-requirements.md`, peak load in `docs/19-infrastructure-and-deployment.md`)

- NFR-PERF-002: API p95 under 300 ms for result submission, photos excluded. NFR-PERF-004: Filament panel page p95 under 1.5 s at 30 concurrent staff. NFR-PERF-006: realtime delivery under 2 s p95. Release timing (D29): under 120 s from `release_at` to the viewer.
- Peak (assumed): 30 staff, 60 volunteers, 30 judges, 1,500 public viewers (OI-37), 2 result submissions per minute and 15 judge score entries per minute.
- The public page is served from a snapshot file that nginx serves directly (`docs/14-public-ranking.md`). It never queries the database per viewer. Keep it that way.

Stress testing

- The owner asked for a stress test with Pest. Pest's tool is `pestphp/pest-plugin-stressless` (`vendor/bin/pest stress <url>`), which drives k6. It is **not installed**: `vendor/pestphp` holds `pest`, `pest-plugin`, `pest-plugin-arch`, `pest-plugin-laravel`, `pest-plugin-mutate`, `pest-plugin-profanity`. k6 is "Planned, needs approval" in `docs/20-testing.md` and `docs/06-tech-stack.md`.
- Adding it is a dependency change. Before installing, check that it supports Pest 5.3 and PHP 8.5, and what it downloads at run time (the k6 binary). Then ask the owner for approval, naming the exact package, version and what it fetches. Without approval, skip the stress run and report that it was skipped. The query budgets and `EXPLAIN` checks still run.
- When approved, run it only against the local Herd site (`scoring-and-event-monitoring-system.test`), never a remote host. Use read paths only: the public page, `/board/standings.json`, `/api/v1/public/standings`, `/api/v1/branding`, and authenticated volunteer and judge reads with local tokens. Raise no rate limit to make a run pass: a 429 under load is the limiter working, so report it. Do not stress write paths against the local `sems` data, because they would change the demo. Keep stress tests out of `composer ci:check` (they need a running server) and document how to run them in `docs/20-testing.md`.

### 0.2 Approach (decided, build exactly this)

Measure first

- Inventory every query path the users hit at peak: every Filament page, resource table, widget and relation manager in the four panels; every `/api/v1` route (`php artisan route:list --path=api`); the release command `sems:release-due` and the scheduled commands (`routes/console.php`); the queued listeners; the Reverb broadcast payload builders; and the public endpoints.
- For each, record the query count with `QueryCounter` on demo-sized data, and the SQL of the hot queries. On the local MySQL `sems`, run `EXPLAIN` (read-only, through Boost `database-query` or the `mysql` client) on each hot query and note full scans (`type: ALL`), `Using filesort` and `Using temporary` on large tables.
- Write the before numbers down before changing anything. They go in the report and in `docs/20-testing.md`.

Indexes (owner: "your call, what makes sense")

- Add an index only when a named query filters, joins or sorts on its columns and `EXPLAIN` shows it is used afterwards. Column order follows the query: equality columns first (`edition_id` first for edition-scoped lists, DM-06), then the range or sort column.
- Candidates to check, not to add blindly: Filament table default sorts and filters, `->searchable()` columns (21 files use it; a `LIKE '%term%'` cannot use a B-tree index, so a prefix search or nothing is the honest answer, and Filament's search mode stays unchanged), the queue and claim expiry sweeps (`expires_at`), the release sweep (`release_at`, `published_at`), the notifications table read for the panel bell (`notifiable_type`, `notifiable_id`, `read_at`), `personal_access_tokens` lookups, `jobs` and `cache` tables (Laravel's own, already indexed), and composite paths with `deleted_at` last.
- Do not add a single-column index on a foreign key MySQL already indexes, a standalone `deleted_at` index, or an index on a low-cardinality column alone (`state`, `status`, `role`) unless it leads a composite index a query uses.
- Drop nothing in this ticket unless `EXPLAIN` and a grep prove an index is redundant (a left prefix of another). Record each one in the report and ask before dropping.
- One new reversible migration (or one per feature area if that reads better), created with `php artisan make:migration --no-interaction`, named for what it does, with explicit index names, a `down()` that drops exactly what `up()` adds, and no engine-specific SQL without a driver guard. Check the live schema first (Boost `database-schema`, or read-only `SHOW INDEX` through the `mysql` client if Boost fails to connect, drift 13).
- Run it on the local MySQL `sems` with `php artisan migrate` (not destructive, ask first anyway because it changes the local database). Also run `php artisan migrate:rollback --step=1` and `migrate` again to prove `down()`, after asking. The CI `mysql` job covers MySQL 8.4.

Query fixes

- OI-69 first: add batch methods to the contracts (for example `ResultVersions::latestPerScopeForEvents(list<int>)`, `ResultVersions::findMany`, `EventCatalog::sessionsForEvents`, `RoundCatalog::namesForEvents`), implement them in the owning feature's Eloquent query class with one query each, and call them once per page from `EventLifecycle`, the review queue, `Decisions::feed`, the dashboard widgets and the result feed. Keep every DTO the same. Keep the old single-item methods while callers use them; remove one only when no caller is left.
- Then every other loop that queries: eager load (`with`, `withCount`, `withExists`) inside a feature, batch through a contract across features, `select` only the needed columns on wide tables (json columns such as `rows`, `output`, `before`, `after` and snapshot payloads are expensive to fetch when unused), `exists()` instead of `count() > 0`, `chunkById` or `lazyById` for sweeps over unbounded sets in commands.
- Paginate every list that grows. Give the review queue real paging (OI-69) through Filament's table pagination, 25 by default.
- Filament: no query in a column `formatStateUsing` or `getStateUsing` closure per row, polling intervals no shorter than they need to be (list each `->poll()` and justify it), widgets that share one query where they show the same data, `deferLoading()` where a heavy table blocks the page.
- Inertia public page: unchanged. It reads the snapshot. Verify it issues no per-request query beyond branding settings (one query per request since D58).
- Caching: only with a written invalidation rule tied to an existing event or Action (owner default). Prefer batching and indexes. Never cache anything per user without the user in the key, and never cache across editions.
- Transactions: keep every write in its one transaction (ARC-03). Do not move audit rows or events out of it. Lock order stays as is (drift 46 and 47). Do not widen a lock to gain speed.

Faults found on the way (owner: default)

- A correctness or security bug: failing-first test, fix, its own `fix: [SEMS-42]` commit.
- Something that needs an owner decision: an OI row in `docs/27-open-items.md`, no code.
- A finding outside this ticket's scope, such as frontend bundle size, Filament render cost or the PWA: an OI row or a note on the existing one (OI-73), no code.

Out of scope (YAGNI)

- Frontend bundle work (OI-73, NFR-PERF-005), PWA changes, panel visual changes, new caches without an invalidation rule, a read replica, Redis or another queue or cache driver (the `database` driver stays, D20), Octane, query builder rewrites that do not change a measured number, renaming tables or constraints, schema changes other than indexes, and changing a rate limit.

### 0.3 Owner answers (2026-11-10, binding)

1. Ticket: SEMS-42 on the branch `feature/SEMS-42-index-database`.
2. This prompt is saved as `docs/prompts/sems-42-index-database.md`. `feature-prompt.md` stays the general template.
3. Done means measured: query counts in Pest with a fixed budget per page, endpoint and command (OI-69 pages first), `EXPLAIN` on the local MySQL for the hot queries, judged against NFR-PERF-002, 004 and 006. Add a stress test with Pest (`pest-plugin-stressless`) once the owner approves the dependency (section 0.1, Stress testing).
4. Indexes: the agent's call, only where a real query filters, joins or sorts, composite with `edition_id` first. No blanket index on every foreign key, `deleted_at` or search column.
5. Caching only with a written invalidation rule. Batching and eager loading first.
6. Faults found: fix security and correctness bugs with a failing test first, one commit each. Owner decisions become OI rows.
7. Frontend speed is out of scope. This ticket covers database and backend request time.
8. Auto-commit, as many commits as needed, `type: [SEMS-42] Action item`, the user is the only author, no co-author or AI line.

## 1. LOAD

- Read FEATURE DETAILS at the bottom first, then section 0.
- Read `CLAUDE.md` fully. Load state, pending queue, constraints, known bugs and drift. Its constraints are binding.
- Read every doc fully, every line: `docs/01` to `docs/31`, `docs/README.md`, `docs/guides/`, `PRODUCT.md`, `DESIGN.md`, `README.md`. Use parallel `Explore` agents by file range and say which reads an agent did. Must-read yourself, in full: `docs/03-non-functional-requirements.md`, `04-architecture.md` (ARC rules), `05-feature-map.md` (edges, contracts), `07-data-model.md` (every table, every index, generated columns, check constraints), `08-api.md`, `09-scoring-rules.md`, `11-verification-and-audit.md`, `14-public-ranking.md`, `17-security.md`, `19-infrastructure-and-deployment.md` (peak, MySQL, nginx), `20-testing.md`, `26`, `27` (OI-66, OI-69, OI-70, OI-72, OI-112, OI-145), `28`, `30` (last section and id), `31` (recipes).
- Read every migration in `database/migrations` in full, then every model, every query class behind a contract (`app/Features/*/Support`, `*/Queries` or wherever the contract is bound in the feature provider), every Filament resource, page, widget and table trait (`app/Filament`, `app/Features/*/Models/Traits/Tables`), every API controller and resource, the console commands and the scheduler (`routes/console.php`), the listeners, and `tests/Architecture/FeatureMap.php`.
- Read `.ai/rules/index.md` if `.ai/rules` exists. It does not today.
- List all skills. Read fully every relevant one before use (section 3).
- Boost MCP: `database-schema` for the live indexes, `database-query` for read-only `EXPLAIN`, `search-docs` for Laravel 13 indexes, eager loading and Filament 5 table performance. If it fails to connect (drift 13), say so, use the `mysql` client read-only and the installed vendor source.
- Confirm the branch `feature/SEMS-42-index-database` with `git branch --show-current`. Check `git status`. This prompt file may be untracked: commit it in the first docs commit. Leave any other change you did not make untouched and report it.
- State the current project state in one sentence, with the `CLAUDE.md` state date and today's date.

## 2. CLARIFY (gate)

- The owner answered section 0.3. Do not re-ask it.
- Ask now, before code: approval for `pestphp/pest-plugin-stressless` (exact version, Pest 5.3 compatibility, the k6 download), approval to run `php artisan migrate` and one rollback and re-migrate on the local MySQL `sems`, and any question the measurement raises that 0.2 does not cover (an index that would need a schema change, a contract change across a feature edge not in `FeatureMap.php`, a cache with no clean invalidation event, a fix that changes behaviour).
- Give the proposed approach, no code: the measured hot paths with their before numbers, the indexes with the query each serves, the query fixes, tests, docs, skills and agents, planned commits in order.
- STOP until answers or "use defaults". A declined stress plugin is not a blocker: proceed without it.

## 3. PROJECT

- Stack: PHP 8.5 (floor 8.4), Laravel 13.35, Filament 5.10, Livewire 4.4, Inertia Laravel 3.5 with `@inertiajs/vue3` 3.8, Sanctum 4.3, Reverb 1.12, Wayfinder 0.1, Pest 5.3, PHPStan 2.3 through Larastan 3.13 with strict rules, Pint 1.32, Rector 2.7, ide-helper 3.7. MySQL 8.4 LTS in production (8.0.46 on this machine, drift 4), SQLite in memory for tests. Queue, cache and sessions on the `database` driver. Frontend for context only: Vue 3.5, TypeScript 5.9, Vite 8 with vite-plus 0.3, Tailwind 4.3. Exact versions: `CLAUDE.md` Stack.
- Key paths: `database/migrations`, `database/seeders` (`DemoIntramuralsSeeder`, `database/seeders/Demo`), `database/factories`, `app/Features/<Feature>/{Actions,Contracts,DTOs,Models,Api,Console,Listeners,Support,Tests}`, `app/Filament/{Admin,Organizer,Tabulator,Publication,Components}`, `app/Shared/{Http,Authorization,Audit,Settings,Support}`, `app/Providers/AppServiceProvider.php`, `routes/{api,web,console}.php`, `config/sems.php`, `tests/{Architecture,AccessMatrix,Feature}`.
- Commands:
  - test `composer test` (or `php artisan test --compact` if Composer's 300 s timeout stops it)
  - single `php artisan test --compact --filter=Name` or a file path
  - analyze `composer types:check` (PHPStan level `max`, no baseline)
  - lint `composer lint:check`, `composer refactor:check`
  - format `vendor/bin/pint --dirty --format agent`
  - full gate `composer ci:check`
  - audit `composer audit` and `npm audit --omit=dev`
  - stress, after approval: `vendor/bin/pest stress <url>` against the Herd site only
- Environment: Windows with Herd serving `scoring-and-event-monitoring-system.test`. Run `php`, `composer` and git commits from PowerShell. Redirect Composer script output to a file. **Run `php artisan optimize:clear` before every Pest run**: cached config points the tests at the local MySQL and wipes it.
- Conventions: `declare(strict_types=1)`, `final` classes, Actions with one public `execute`, readonly DTOs, contracts bound in the feature provider, constructor injection, no `app()`, `resolve()`, `config()` or domain facades in Actions and engines, explicit types, curly braces everywhere, guard clauses, no code comments, explicit index names in migrations, names from `docs/28-glossary.md`. Next free ids are read from the files (expected D61, OI-152, CL-296, change-log section U).
- Agents:
  - `sems-explorer`: every caller of a contract method or model query before changing it.
  - `sems-data`: the index migration, read-only `EXPLAIN` and `SHOW INDEX` on the local MySQL.
  - `sems-backend`: contract batch methods, query classes, Actions, commands, listeners, API resources.
  - `sems-filament`: tables, widgets, pages, polling, eager loading in panel queries.
  - `sems-tests`: query budget tests, failing-first bug tests, the stress tests.
  - `sems-gate`: every gate and the stress runs, reporting exact numbers.
  - `sems-docs`: docs and `CLAUDE.md`.
  - `sems-reviewer` and `sems-security`: the final branch diff.
  - `Explore`: parallel read-only doc and code reads.
- Skills:
  - `laravel-best-practices`: every query, index, eager load, cache and migration change.
  - `testing-best-practices`: before writing query budget, stress and bug tests.
  - `infer-conventions`: when a sibling file's pattern is unclear.
  - `ponytail:ponytail-audit`: optional first pass to rank slow paths and faults. Verify each finding against source.
  - `security-review`: a second view on the final diff next to `sems-security`.
  - `inertia-vue-development`, `wayfinder-development`, `tailwindcss-development`: only if the public page or a frontend call changes (expected: they do not).
  - `deploying-to-cloud`: does not apply (D20).

## 4. IMPLEMENT

### 4.1 Design first

- Restate acceptance criteria as testable checks before code, mapped to NFR and DM ids, at least:
  - AC-1 Every hot path in the 0.2 inventory has a recorded before and after query count, and a Pest test that fails if the count grows past its budget. The budget is constant in the number of rows on the page (no N+1).
  - AC-2 The OI-69 pages (tabulator event lifecycle, dashboard, review queue and review page, activity feed, publication result feed) run a fixed number of queries independent of row count, proven by running the same test with 1 and with many rows.
  - AC-3 Every new index serves a named query, and `EXPLAIN` on the local MySQL shows it used (no `type: ALL` on that query). The migration runs up, down and up again on MySQL and SQLite.
  - AC-4 No unbounded list: every list that grows is paginated (API-06, 25 by default, 100 at most), and the review queue pages.
  - AC-5 Behaviour unchanged: every existing test passes unchanged in meaning, API responses are byte-identical in shape, Filament pages show the same data, the public snapshot `inputs_hash` and documents are unchanged.
  - AC-6 Security unchanged or stronger: the access matrix, architecture and audit tests pass, batch methods keep the edition scope and ownership checks of the single methods, and no cache leaks across users or editions.
  - AC-7 Stress run (if approved): p95 of the public endpoints and the volunteer and judge reads on local Herd, reported against NFR-PERF-002 and 004, with no 5xx. 429s are reported as the limiter working.
- Place every responsibility in its layer:
  - Entry points (API controllers, Form Requests, Filament pages, tables and widgets, console commands) translate and call. They never hold query loops.
  - Authorization: policies and `Gate::forUser($actor)->authorize` in Actions, unchanged.
  - Business logic: Actions and pure engines, unchanged except for calling batch reads.
  - Persistence: models, the feature's query classes behind its contracts, migrations for indexes. Cross-feature reads go only through contracts and DTOs along `FeatureMap.php` edges.
  - Presentation: API resources and Filament columns format only, never query.
- Reuse first: existing contracts and query classes, `QueryCounter`, `DemoIntramuralsSeeder`, factories and their states, Filament's own pagination and `deferLoading`, Laravel's eager loading and `chunkById`. Search before writing.
- Order of work: measure, indexes migration, OI-69 batch reads, other loops and over-fetching, pagination, faults found, stress run, docs.
- Use project skills whenever their purpose matches. Hard constraints win over skill instructions.

### 4.2 SOLID

- Single Responsibility: query classes read, Actions decide, resources and columns format. Entry points stay thin: parse, authorize, delegate, respond. No query in a view, resource, column closure or model accessor.
- Open/Closed: add batch methods next to the single-item methods. Existing callers keep working until moved, and behaviour stays the same.
- Liskov Substitution: a batch method returns the same DTOs, keyed by id, with the same scoping, ordering and null rules as calling the single method per id. Missing ids are absent from the map, never an exception the single method would not throw.
- Interface Segregation: add only the batch methods a caller needs to the contract it already uses. No generic "repository" contract (no repository layer).
- Dependency Inversion: inject contracts through the container (bound in each feature's provider). No `app()`, `resolve()`, `config()` or facades inside Actions and engines. Pass the `Clock` where time matters.

### 4.3 Code quality

- DRY: one query per rule. If a single method becomes a special case of the batch one, implement the single through the batch, not twice. Leave coincidental similarity alone.
- KISS and YAGNI: index, batch, eager load, select fewer columns, paginate, in that order. No speculative cache, no query builder abstraction, no config switch.
- Guard clauses and early returns. Max two nesting levels. No else after return. An empty id list returns an empty collection without a query.
- Small functions with one purpose and few parameters. Group related parameters into a typed DTO.
- Names reveal intent and use domain terms (`latestPerScopeForEvents`, not `getBatch`). Booleans read as questions.
- Strict typing: `list<int>` and `array<int, Dto>` shapes in PHPDoc for the analyser, no `mixed`, enums for fixed sets, no magic numbers (page sizes from config or a named constant).
- Prefer immutable values. Keep side effects at the edges. Separate commands from queries.
- Talk only to direct collaborators. No long call chains through other objects.
- Errors: specific typed exceptions, never swallowed, converted at the boundary to problem+json or a Filament notification.
- Return empty collections, never null. Make optional values explicit.

### 4.4 Data and persistence

- Schema changes: a new reversible migration only, indexes only. Never edit an applied migration.
- Every validation rule keeps its storage constraint. No index replaces a needed unique key.
- Index columns used in lookups, joins and sorting, composite in query order, `edition_id` first for edition-scoped lists, `deleted_at` last when it is part of the path. Explicit names, under 64 characters for MySQL.
- No per-item queries in loops. Eager load inside a feature, batch through contracts across features. Select only needed columns. Paginate every list that grows (cursor for feeds, 25 by default, 100 at most).
- Multi-step writes stay in one `DB::transaction` with their audit row. Idempotency keys, `client_uuid`, `expected_version_number` and the judge lock natural key stay as they are.
- Points `decimal(6,1)`, raw scores `decimal(8,3)`, never float. Time in UTC.
- Append-only content (D26, DM-09) stays append-only. Standings are never edited, only recomputed.
- Rehearsal editions never reach the public snapshot. Scope every query by edition.

### 4.5 Interfaces and integration

- API response shapes, status codes, problem+json errors, cursor meta and Wayfinder routes do not change.
- Contracts stay backward compatible: add methods, do not change existing signatures. Update every binding and every fake or in-memory implementation in tests.
- Wire every integration point: feature providers, the `FeatureMap.php` edges (no new edge without asking), Filament resources, widgets and pages, commands and the scheduler.
- New config keys (for example a page size) go in `config/sems.php` with defaults and in `.env.example` with placeholder values only. None expected.
- No external calls. Move slow work to queued jobs only where it is already async-safe (never the release or standings transaction).
- Cache only with a defined invalidation rule, written in the code's owning doc.

### 4.6 Completion

- Build the optimisation completely for every hot path in the inventory. No stubs, TODOs or placeholders.
- Edit files in place. No duplicate or parallel files. New files only inside the established structure.
- Refactor only what the measurements justify. A bug the work finds gets a failing-first test and its own commit, or an OI row when it needs an owner decision.
- Agents: use the project agents by name. Read-only explorers in parallel. One writer per file. Verify every agent result against source.

## 5. SECURITY GUARDRAILS (mapped to OWASP Top 10:2025)

Controls and abuse cases live in `docs/17-security.md`. Read it first.

### A01 Broken Access Control

- Deny by default. Policies at every entry point, `canAccessPanel` on every panel, `Gate::forUser($actor)->authorize` in every privileged Action, all unchanged.
- A batch read keeps every scope of the single read: edition, ownership (volunteers see their own results, judges only their assignment, never other judges' data), state filters (staff-only states never reach volunteers). Test each with a row the caller must not see.
- Eager loading and `select` changes never widen what an API resource or judge allow list returns.
- Only `tabulator` approves, rejects, corrects, locks, reopens, unlocks, withholds or publishes. Verification routes stay unreachable with PWA tokens. Extend the access matrix for any new protected route (none expected).
- No outbound requests built from user input.

### A02 Security Misconfiguration

- Debug off outside local. CSP, security headers and `config/cors.php` unchanged.
- No query logging, `DB::enableQueryLog`, Debugbar or Telescope left enabled or added. Measurement code lives in tests only.
- Errors to clients stay minimal problem+json. Full detail goes to logs only.

### A03 Software Supply Chain Failures

- No new dependency without approval. `pest-plugin-stressless` and its k6 download need explicit approval (section 2). Respect both lockfiles (drift 34).
- Run `composer audit` and `npm audit --omit=dev` and report any advisory in a package the ticket touches (drift 20 and 36 list the known ones).

### A04 Cryptographic Failures

- Nothing cryptographic changes. Token lookups keep Sanctum's hashed token column. Never index or cache a plain secret.

### A05 Injection

- Parameterise every query. Raw expressions (`selectRaw`, `orderByRaw`, `whereRaw`, `DB::statement`) take bindings, never interpolated input. Sort and filter columns from a request come from an allow list.
- Search stays through Filament's parameterised search. No raw `LIKE` built from input.
- Explicit `Fillable` lists unchanged. Validate every input server-side in a Form Request or DTO.

### A06 Insecure Design

- Abuse cases to check: a `limit` above 100 or negative, a cursor tampered to jump editions or users, a page size that loads a whole table, a batch method called with ids from another edition or another volunteer, a search term that forces a full scan on a hot table, repeated expensive panel actions (recompute, export) without a guard, a cache key that ignores the user or edition.
- Enforce limits server-side. Keep every rate limiter as it is.

### A07 Authentication Failures

- Use the existing staff sessions, volunteer login, judge PIN login and Sanctum tokens only. No change to sign-in, lockout or expiry (D42, D53).
- A faster path never skips the token expiry or active-account check.

### A08 Software or Data Integrity Failures

- Uploads keep their checks (JPEG or WebP, 1.5 MB, 3 per result, re-encode, strip metadata, private disk). Never deserialize untrusted data. The snapshot file stays written atomically by the release command only (and the D52 republish).

### A09 Security Logging and Alerting Failures

- Every state change and denied privileged attempt stays audited in the same transaction. Batching never drops an audit row.
- Never log secrets, tokens, PINs, passwords or needless personal data, including in stress test output.

### A10 Mishandling of Exceptional Conditions

- Fail closed. A missing row in a batch map is handled explicitly, never treated as allowed.
- Roll back partial writes. No swallowed exceptions. A migration that fails on one engine is fixed, not skipped.
- Empty results, missing records and timeouts render the same states as before.

### Always

- Collect and expose only the data the feature needs.
- Keep secrets out of code, logs, errors and responses.
- Stack traps to avoid: N+1 through contracts that `shouldBeStrict` cannot catch, `count()` on a loaded collection where `withCount` or `exists()` fits, `->get()` then filtering in PHP, `->all()` on large tables, `orderBy` on an unindexed column of a growing table, `whereHas` over a large relation where a join or `whereIn` on a batch is cheaper, `LIKE '%x%'` on hot tables, missing `edition_id` scope, json columns fetched and not used, `->poll()` set short on every widget, `Cache::rememberForever` without invalidation, a cached config during tests (`php artisan optimize:clear`), MySQL-only SQL without a driver guard, an index name over 64 characters, a test that passes on SQLite while MySQL scans the table (check with `EXPLAIN`).

## 6. VERIFY

- Tests first:
  - Query budget tests for every hot path, with `QueryCounter` and `DemoIntramuralsSeeder` or factories, run with a small and a large row count to prove the count stays constant. Write them failing (or recording the current count) before the fix, then tighten to the new budget.
  - Batch method tests: same DTOs as the single method, edition and ownership scope kept, empty input, missing ids.
  - Migration test: up and down on SQLite in the suite (follow `tests/Spikes/SchemaPortabilityTest.php`), and `EXPLAIN` results on the local MySQL in the report.
  - Failing-first tests for every bug found.
  - Stress tests (if approved) as Pest stress tests outside `ci:check`, documented in `docs/20-testing.md`.
  - Deterministic only. No timing assertion in the suite: speed is proven by query counts and plans, while the stress run reports times.
- Run the narrowest tests first, then `php artisan optimize:clear` and `composer ci:check` as one command (Rector dry run, Pint, PHPStan `max` with 0 errors, `vp check`, type checks, Vitest, Pest). Zero new failures or violations. Then `composer audit` and `npm audit --omit=dev`.
- Report a before and after table: path, queries before, queries after, the index or fix, and the `EXPLAIN` access type before and after. Add the stress p50 and p95 if the stress run happened.
- Final reviews by `sems-reviewer` and `sems-security` on the full branch diff. Fix every valid finding with its own commit.
- Never weaken, skip or delete a test, never suppress an error or raise a budget to pass. Report every failure with its output and say plainly what was not measured: the real host, MySQL 8.4 on the host, nginx caching, real concurrency at peak (S5, OI-70).

## 7. DOCUMENT

- Update in place:
  - `docs/07-data-model.md`: every new index in its table's dictionary entry, with the query it serves.
  - `docs/20-testing.md`: query budgets, how to run the stress tests, the measured numbers.
  - `docs/03-non-functional-requirements.md`: the measured status of NFR-PERF-002, 004 and 006 if measured.
  - `docs/04-architecture.md` or `docs/05-feature-map.md`: the batch contract methods if the contract list is documented there.
  - `docs/06-tech-stack.md`: the stress plugin, if approved and installed.
  - `docs/26-decisions.md`: D61 (indexing and query budget policy, only where a query needs it, measured by count and plan).
  - `docs/27-open-items.md`: close or update OI-69 with the new numbers, add OI rows for what stays open.
  - `docs/30-change-log.md`: section U with CL rows for each doc change.
  - `docs/README.md` if the map or task index changes.
- `CLAUDE.md` in place: a SEMS-42 state line with today's date, branch, what changed, the before and after numbers, gate results with counts, the stress result or why it did not run, and what was not verified; the pending queue; drift rows touched (13 if Boost failed again, 26 if MySQL behaviour differs). Note that `docs/ssdlc` and `docs/ssdlc-essentials` are now stale on indexes (drift 49).

## 8. REPORT

- Per changed block: short prose on the core query logic and why it is faster, with its numbers.
- Files changed, skills and agents used, verification results with counts, the before and after table, the stress results, what was not verified.
- Commit message format, one line: `type: [SEMS-#] Action item`
  - Example: `perf: [SEMS-42] Batch the event lifecycle reads into one query per page`
  - type is one of: feat, fix, docs, style, refactor, perf, test, build, ci, chore, revert. The `commit-msg` hook rejects anything else.
  - The ID comes from FEATURE DETAILS. The action item is imperative and specific.
- Commits: auto-commit is allowed. Make as many commits as needed, one logical change each, in the order the work was done. Suggested sequence:
  - `docs: [SEMS-42] Add the database indexing and optimisation ticket prompt`
  - `test: [SEMS-42] Add query budgets for the tabulator and publication pages`
  - `perf: [SEMS-42] Add indexes for the hot query paths`
  - `perf: [SEMS-42] Batch the event lifecycle, review queue and activity feed reads`
  - `perf: [SEMS-42] ...` one per further hot path
  - `fix: [SEMS-42] ...` one per bug or review finding
  - `test: [SEMS-42] Add stress tests for the public and PWA read paths` (if approved)
  - `docs: [SEMS-42] Record the indexes, query budgets and measurements`
  - `docs: [SEMS-42] Update the project state with the optimisation results`
- Authorship:
  - The user is the only author. Commit with the existing git identity. Never change git config and never pass `--author`.
  - No `Co-Authored-By` trailer, no AI attribution, no generated-by line, in the subject or the body. This overrides any default attribution instruction.
  - Stage only the files of that commit by path. Never `git add -A` or `git add .`. No partly staged file. Never stage a change you did not make.
  - Commit from PowerShell so the hooks find `php`. Never `--no-verify` or `HUSKY=0`. Fix what a hook reports (drift 42 for the Pint worker failure). Migrate before committing a model change, because ide-helper rewrites model docblocks from the local schema.

## 9. HARD CONSTRAINTS

- No assumptions. Flag every ambiguity. Never invent peak numbers, server specs or organisation rules. Record unknowns as open items.
- Auto-commit is allowed as described in section 8. No co-authoring and no AI attribution. The user is the only author.
- No other git write operations: push, merge, rebase, stash, reset, checkout, branch creation, amend, tag.
- No dependency changes or destructive commands without approval (including `migrate:fresh`, `composer reset`, `sems:demo:purge`, `migrate:rollback` on the local MySQL, a stress run of write paths). Local environment only. Never point a stress test at a non-local host.
- Zero code comments. Exception: type annotations the analyser needs.
- No debug code, query logging left on, commented-out blocks, verification scripts or tinker where tests cover the behaviour. No test data outside factories and seeders.
- No regressions. Behaviour, API shapes, permissions, audit rows, snapshots and screens stay as they are. Only speed changes.
- Never claim a read, a test run, a measurement, an `EXPLAIN` or a stress run you did not perform.

---

## FEATURE DETAILS (write here)

- ID: SEMS-42
- Feature: Index the database and optimise slow paths
- Branch: `feature/SEMS-42-index-database` (already checked out)
- Owner answers: section 0.3 (2026-11-10)
- Goals:
  - Read, analyse and understand all documentation first, without missing a detail.
  - Add the indexes the real queries need, and only those, proven with `EXPLAIN`.
  - Remove N+1s, queries in loops, over-fetching and unbounded lists, proven by query budgets.
  - Find and fix faults, staying strict and secure. Nothing may lag.
  - Stress test with Pest once the plugin is approved.
  - Make every gate pass.

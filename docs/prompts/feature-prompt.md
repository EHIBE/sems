# SEMS: FEATURE PROMPT

Scoring and Event Monitoring System for NDDU Intramurals 2026. JPG builds it. SSG, COA and TVP use it. Paste this whole file as the task prompt, fill in FEATURE DETAILS at the bottom, and run it from the repository root.

## 1. LOAD

- Read FEATURE DETAILS at the bottom first.
- Read `CLAUDE.md` fully. Load state, pending queue, constraints, known bugs and drift. Its constraints are binding and win over this prompt where they are stricter.
- Read `docs/README.md`, then every doc that covers the feature. Docs and code disagree: code wins for what exists, docs win for intent. Report the difference and record it in the drift list of `CLAUDE.md`.
- Read `.ai/rules/index.md` and every matching rule file if `.ai/rules` exists. It does not exist today.
- Read every file related to the feature before any edit: affected code, callers, dependencies, tests, factories, seeders, migrations and related docs.
- List all available skills (`.claude/skills`, user skills, plugin skills). Read fully every skill relevant to the feature before using it.
- Laravel Boost MCP: use `search-docs` before any Laravel ecosystem API, `database-schema` before migrations and models, `database-query` for read-only SQL. The MCP has failed to connect before (drift 13). If it fails, say so and fall back to the installed source in `vendor/` and the generated skills.
- Work on the branch that is checked out. Confirm its name with `git branch --show-current` and report it.
- FEATURE DETAILS empty: propose the top pending-queue item from `CLAUDE.md` and confirm it.
- State the current project state in one sentence, with the date of the `CLAUDE.md` state line and today's date.

## 2. CLARIFY (gate)

- Ask numbered questions, each with a recommended default: scope and acceptance criteria (mapped to FR ids in `docs/02-functional-requirements.md`), roles and permissions (`docs/15-roles-and-permissions.md`), inputs and validation, data changes, API and panel interfaces, UI states (empty, loading, error, offline, conflict, locked), edge cases, abuse cases, security, docs to update. Skip what the files answer.
- Ticket ID missing from FEATURE DETAILS: ask for it. IDs are `SEMS-#`. Tickets up to TB-14 keep their `TB-#` id.
- Never invent point values, judging formulas, organisation rules, dates, names, phone numbers or server specs. Ask, or record an open item in `docs/27-open-items.md`.
- Any change that needs approval (a dependency, a destructive command, a new base folder, a new feature edge in `tests/Architecture/FeatureMap.php`, a breaking API change): list it and ask.
- Give a proposed approach, no code: files to edit, units to add, docs to update, skills and agents to use, planned commits.
- STOP until answers or "use defaults".

## 3. PROJECT

- Stack: PHP 8.5 target (floor 8.4), Laravel 13.35, Filament 5.10 panels, Livewire 4.4, Inertia 3 with Vue 3.5 and TypeScript 5.9, Wayfinder 0.1, Sanctum 4.3, Reverb 1.12, spatie/laravel-backup 10, Vite 8 with vite-plus 0.3 (`vp`: oxlint, oxfmt, Vitest), Tailwind 4.3, Pest 5.3, Larastan 3.13 on PHPStan 2.3 with strict rules, Pint, Rector 2.7, Husky 9. PWAs use pinia, vue-router, workbox, vite-plugin-pwa, Dexie 4, zod 4, laravel-echo, reka-ui. MySQL 8.4 in production, SQLite in memory for tests. Queue, cache and sessions on the `database` driver. Host: university server or VPS with nginx, supervisor and cron (unknown, OI-35, OI-36). Exact versions: `CLAUDE.md` Stack and `docs/06-tech-stack.md`.
- Key paths: `app/Features/<Feature>/{Actions,Actions/Engines,Api/{Controllers,Requests,Resources,Middleware},Broadcasting,Console,Contracts,DTOs,Enums,Events,Exceptions,Filament/<Panel>,Jobs,Listeners,Models,Models/Queries,Policies,Providers,Support,Tests/{Unit,Feature,Support}}`, `app/Shared/{Audit,Authorization,Core/Problems,Filament,Http,Media,Rehearsal,Settings,Support}`, `app/Providers/Filament`, `bootstrap/app.php`, `bootstrap/providers.php`, `config/sems.php`, `database/{migrations,factories,seeders}`, `routes/{web.php,channels.php}`, each feature's `Api/routes.php`, `resources/js/pages`, `resources/js/components/{public,landing}`, `resources/css/filament/panel/theme.css`, `frontend/apps/{volunteer,judge}`, `frontend/packages/{api-client,offline-queue,echo,ui}`, `tests/{Architecture,AccessMatrix,Feature,Spikes,Unit,Fixtures,Support}`, `deploy/`, `docs/`, `docs/prompts/`, `PRODUCT.md`, `DESIGN.md`.
- Commands: test `composer test` | single `php artisan test --compact --filter=Name` or a file path | analyze `composer types:check` and `npm run types:check` | lint `composer lint:check`, `composer refactor:check` and `npm run check` | format `vendor/bin/pint --dirty --format agent` and `npm run check:fix` | frontend tests `npm test` | all static checks `composer check` | full gate `composer ci:check` (14 to 25 minutes locally) | audit `composer audit` and `npm audit --omit=dev` (and `npm audit` for dev tooling) | build `npm run build` and `npm run build:pwa`.
- Environment: Windows with Herd. Run `php`, `composer`, `artisan` and git commits from PowerShell, because the hooks need `php` and it is not on the Bash PATH. Composer scripts that run scripts hang when piped, so redirect their output to a file.
- Conventions: `declare(strict_types=1)`, `final` classes, constructor promotion, explicit types, curly braces always. Actions are `<Verb><Noun>Action` with one public `execute`. Events past tense with `ShouldDispatchAfterCommit`, listeners `ShouldQueue`. Invokable `final` API controllers. `readonly` DTOs. Enum cases TitleCase with snake_case values. Glossary terms from `docs/28-glossary.md`. Create files with `php artisan make:* --no-interaction`. Errors are RFC 9457 problem+json (`ProblemType`, `ProvidesProblem`, `ProblemJsonRenderer`, base URL `SEMS_PROBLEM_BASE_URL`). Every response carries `X-Request-Id`. Times ISO 8601 with `+08:00` in responses, stored UTC, shown Asia/Manila. Points `decimal(6,1)`, raw scores `decimal(8,3)`, engines in integer tenths and thousandths, never float. Frontend calls use Wayfinder imports (`@/actions`, `@/routes`, and the generated client in `frontend/packages/api-client`). Named routes with `route()`. Zero code comments. Docs IDs are stable and never renumbered.
- Agents: `Explore` for parallel read-only search and doc audits, `Plan` for implementation plans, `general-purpose` for multi-step research, `claude-code-guide` for Claude Code questions. For UI work: `impeccable-finish-reviewer` (review a build against its direction), `impeccable-documenter` (record `DESIGN.md` from shipped code), `impeccable-asset-producer`, `impeccable-manual-edit-applier`.
- Skills:
  - `laravel-best-practices`: any backend PHP (Actions, models, migrations, requests, policies, jobs, commands, queries).
  - `testing-best-practices`: before writing or reviewing any test.
  - `inertia-vue-development`: the public page and other Inertia pages in `resources/js/pages`.
  - `wayfinder-development`: any frontend code that calls a backend route.
  - `tailwindcss-development`: any Tailwind class or theme work.
  - `impeccable` (with `PRODUCT.md` and `DESIGN.md`): design, critique, audit or polish of any SEMS screen.
  - `dataviz`: any chart, standings visual or dashboard tile.
  - `artifact-diagramming` and `artifact-design`: only when a published page is requested.
  - `code-review` and `security-review`: review the branch diff before the final report.
  - `simplify`: quality pass on changed code.
  - `infer-conventions`: only when the user asks for it by name. It writes `.ai/rules`.
  - `deploying-to-cloud`: does not apply. Hosting is a university server (D20).
  - Other user-level design skills (taste, brutalist, minimalist, image generation): only when the user asks for them. SEMS has a fixed design system in `DESIGN.md`.

## 4. IMPLEMENT

### 4.1 Design first

- Restate acceptance criteria as testable checks before writing code, each mapped to an FR, NFR, SEC, ARC or OI id.
- Place every responsibility in its layer:
  - Entry points translate only: invokable controllers in `Api/Controllers`, Filament resources, pages and actions in `Filament/<Panel>`, console commands that run as `ActorData::system()`.
  - Validation: Form Requests in `Api/Requests`, Filament form rules, `readonly` DTOs. Actions still guard state.
  - Authorization: `Policies` plus the feature authorizer in `Support/<Feature>Authorizer` using `Gate::forUser($actor)->authorize`, `#[RequiresAbility]` on every privileged Action, `canAccessPanel` through `Role::panelId()`, Sanctum token abilities (`volunteer`, `judge:event:{id}`) on API routes.
  - Business logic: Actions decide inside one `DB::transaction` with the audit row (`AuditRecorder`). Pure engines in `Actions/Engines` compute with no database, clock, randomness, `config()` or facades.
  - Persistence: Eloquent models in `Models` with explicit `#[Fillable]` lists, contract implementations in `Models/Queries/Eloquent<Name>`, migrations, factories and seeders central in `database/`. No repository layer.
  - Presentation: allow-list API Resources in `Api/Resources`, Filament tables and infolists, Inertia pages, PWA views on `@sems/ui`.
- Filament and the API call the same Action. Never duplicate a rule across them.
- A feature reaches another feature only through a `Contracts` interface, a DTO or a public Action, and only along an edge in `tests/Architecture/FeatureMap.php`. A new edge needs approval and a decision row.
- Reuse existing units first: `Clock`, `ActorData`, `AuditRecorder`, `PhotoStore`, `RehearsalPurger`, `PanelAccent`, `StaffPanel`, the `<Feature>World` test builders, the factories and their states. Search before writing.
- Use project skills whenever their purpose matches. Hard constraints win over skill instructions.

### 4.2 SOLID

- Single Responsibility: one reason to change per class and function. Entry points parse, authorize, delegate and respond. Business rules never live in controllers, Filament classes, Vue views or models.
- Open/Closed: add behaviour through new Actions, listeners, contracts or Filament discovery. Change existing logic only where the feature needs it, without changing current behaviour.
- Liskov Substitution: contract implementations honour the interface. No narrowed inputs, widened outputs, surprise exceptions or empty overrides. Null-default contracts rebound by a higher feature (FEA-12) keep the same shape.
- Interface Segregation: small role-specific contracts in `Contracts`. No single-implementation interface unless a feature boundary needs it.
- Dependency Inversion: inject through the Laravel container (constructor injection, provider bindings in each feature's `Providers`). No `app()`, `resolve()`, `config()`, `now()` or domain facades inside Actions and engines. Pass `Clock` where time matters.

### 4.3 Code quality

- DRY for real duplication only. One source per rule (for example `RawScore::INPUT_PATTERN`). Leave coincidental similarity alone.
- KISS and YAGNI. Simplest design that meets the criteria. No speculative options or layers.
- Guard clauses and early returns. At most two nesting levels. No else after return.
- Small functions with one purpose and few parameters. Group related parameters into a `readonly` DTO.
- Names use the glossary terms. Booleans read as questions (`is`, `has`, `can`). No unclear abbreviations.
- Strict types: declared parameter and return types, no untyped or `mixed` values, enums for fixed sets, no magic strings or numbers. PHPDoc only for generics, array shapes, `@property` and `@return`.
- Immutable values. Side effects at the edges. Commands separate from queries.
- Talk only to direct collaborators. No long call chains.
- Throw specific typed domain exceptions that implement `ProvidesProblem`. Convert to problem+json at the API boundary and to a Filament notification in panels. Catch only what you can handle. Never swallow.
- Return empty collections, never null. Make optional values explicit.
- Frontend: typed props and emits, zod schemas at the API edge, no `any`, Wayfinder routes, `@sems/ui` components and kit tokens before new ones.

### 4.4 Data and persistence

- Inspect with `database-schema` first. Schema changes go in a new reversible migration from `php artisan make:migration`. Never edit an applied one. Migrations run on MySQL 8.4 and SQLite, with a driver guard for anything engine-specific. No column aliased to a MySQL reserved word in raw SQL (`RawSqlTest`).
- Back every validation rule with a storage constraint: unique, foreign key, not null, check.
- Index columns used in lookups, joins and sorting.
- No per-item queries in loops. Eager load. Select only needed columns. Paginate lists: cursor pagination for feeds, 25 default, 100 max, `meta.next_cursor`.
- One `DB::transaction` per multi-step write, with the audit row inside it. Events dispatch after commit.
- Append-only: content of result versions, result entries, attachments, verification decisions, locked judge scores, tie decisions, snapshots, tabulations, notification log and audit rows. Only the lifecycle columns of `result_versions` move (D26). Standings are recomputed, never edited.
- Idempotent creates: `Idempotency-Key` (UUID v4) on every PWA create, stored in `idempotency_keys` for 7 days, a replay returns 200 with `Idempotency-Replayed: true`, a changed payload 422. Unique `client_uuid` on result versions. `expected_version_number` on updates, 409 on mismatch.
- Scope every query by edition. Rehearsal editions never reach the public snapshot or external channels.
- Points and scores as exact decimals. Time stored in UTC.
- After a model change, migrate before committing, because the pre-commit hook rewrites model docblocks from the local schema (`ide-helper:models -RW`).

### 4.5 Interfaces and integration

- Match existing response shapes, status codes (401, 403, 404 for another actor's id, 409, 422, 429 with `Retry-After`) and the problem types PT-01 to PT-11 in `docs/08-api.md`.
- Keep `/api/v1` backward compatible. A breaking change needs `/v2` and approval.
- Wire every integration point: the feature's `Api/routes.php` through `ApiRouteGroup`, Filament discovery under `Filament/<Panel>`, navigation groups, policies, the access-matrix dataset, `routes/channels.php` for any new channel, providers in `bootstrap/providers.php`, `config/sems.php`, the scheduler, queued listeners, Wayfinder regeneration (`npm run types:check` runs `wayfinder:pwa`).
- New config keys go in `.env.example` with placeholder values only, read through `config/`.
- Set timeouts on every external call. Retry only idempotent calls, with a limit. Move slow work to queued jobs.
- Cache only with a defined invalidation rule. The public snapshot is rebuilt only by the release command, except the identity-only republish after a department or category save (D52), and is always written atomically.

### 4.6 Completion

- Build the feature completely, end to end. No stubs, TODOs or placeholders.
- Edit files in place. No duplicate or parallel files. New files only inside the established structure. No new base folders without approval.
- Refactor only what the feature needs.
- Agents: use project agents by name. Read-only explorers in parallel. One writer per file. Verify every agent result against source before relying on it, and never claim a read an agent did instead of you without saying so.

### 4.7 Planning and documentation work

Use this section in full when FEATURE DETAILS is a planning, docs or project-completeness task (for example SEMS-16 Plan next steps). For a code feature, apply only the doc updates in section 7.

Read everything first.
- Read every file in `docs/` fully, every line: the 30 numbered files, `docs/README.md`, `docs/reference/README.md`, then `PRODUCT.md`, `DESIGN.md`, `README.md`, `CLAUDE.md`, `deploy/`, `.github/`, `composer.json`, `package.json` and `phpunit.xml`. Use parallel `Explore` agents split by file range, then read yourself every file you will edit.
- Check each doc claim against code, lockfiles, configs, CI and hooks. List every contradiction with `file:line` on both sides.
- Check each doc's status line against its content and against `CLAUDE.md`. Flag stale claims (built things called planned, missing things called built, old counts, old dates, old ID ranges).

Plan the next steps.
- Compare today's date with the milestones in `docs/21-delivery-plan.md` (checkpoint, freeze, rehearsal, event days) and the "Needed by" dates in `docs/27-open-items.md`.
- Build one ordered plan that makes the project complete and ready for the event. Group it as: decisions the owners must make (P1 open items by owner: SSG, COA, TVP, NDDU IT, DPO, JPG), verification the build could not do (real phones S3, host S5, browser tests S7, HTTPS, restore drill, load test, accessibility, MySQL 8.4), approvals waiting (dependency updates and new packages from the drift list), remaining build work (MVP and Release 2 items, open bugs from OI rows), docs and training, event-day readiness (runbook, fallback kit, contacts).
- For each step give: why it matters, the owner role, what it depends on, the exit check, an estimate only where the docs give one, and the latest safe date against the milestones. Never invent a date, a name or an hour figure. Mark unknowns as open items.
- Show the critical path. Say plainly what cannot fit before the event and which fallback in `docs/22-risks-and-contingencies.md` covers it.

Fix and extend the docs for AI readers.
- Keep the existing system: one topic per numbered file, the header table (topic, answers, owned IDs, decisions, related, status), stable IDs, tables before prose, link instead of repeating, one owner per fact.
- Fix every contradiction in the file that owns the fact. Keep IDs. Mark superseded items with a status, never delete or renumber.
- Shorten status lines to the current state plus the date. Move change history to `docs/30-change-log.md` as new CL rows.
- Split long table cells into short rows or bullet lists. Put the answer first in each section.
- Add the missing AI context: a "how to add" recipe per entry point (API endpoint, Filament action, Action, engine, migration, channel, access-matrix row, PWA screen), each with real class names and the tests it needs, and a task-to-files index that tells an agent which files to read for a kind of task.
- Every file an agent reads costs context. Remove duplicated facts, keep each file focused, and keep `docs/README.md` an exact map with a read order per task type.

Add docs for human readers.
- Write for SSG officers, COA members, TVP staff, volunteers, judges, event-day operators and new JPG developers. Each human doc names its reader in the first line.
- Plain words, short sentences, active voice, no internal ID soup in the body (put the IDs in a "Sources" line at the end). Sound like a person on the team wrote it. No marketing tone, no filler.
- Recommended set (confirm names and folder in CLARIFY, recommended folder `docs/guides/`): a one-page project overview, a roadmap and next-steps page, a role guide each for SSG, COA, TVP, volunteers and judges, an event-day operator checklist, a "what happens to a result" explainer, a new developer onboarding tour, a deploy and restore walkthrough written as steps to rehearse.
- Use Mermaid where a picture helps a human: the result path from venue to public page, the result state machine, the system context (users, panels, PWAs, public page, server processes), deployment topology, the gate pipeline from commit to CI, a Gantt of phases against today, the fallback ladder decision tree, an incident triage flowchart, a role-to-screen map. One claim per diagram, every arrow labelled, labels short, no colour that carries meaning on its own.
- Every Mermaid block must render on GitHub. Check syntax by reading it back. Quote labels that contain punctuation.
- Human docs link to the numbered docs for detail and never become a second owner of a fact.

Finish.
- Update `docs/README.md` (map, read order, which docs are for humans and which for agents), `CLAUDE.md` (state, pending queue, drift rows fixed or added) and `docs/30-change-log.md`.
- Commit in small reviewable steps (section 8).

## 5. SECURITY GUARDRAILS (mapped to OWASP Top 10:2025)

Controls and abuse cases AB1 to AB11 live in `docs/17-security.md`. Read it before any change to a protected surface.

### A01 Broken Access Control

- Deny by default. Authorize every entry point on the server: policy at the controller or Filament action, `Gate::forUser($actor)->authorize` inside every privileged Action through the feature authorizer, `#[RequiresAbility]` on the Action, `canAccessPanel` on every panel, Sanctum abilities on every API route, `routes/channels.php` for every private channel by role and edition.
- Check ownership on every record read, update and delete (volunteer assignment per event, judge assignment per round). Look up API records through the actor and answer 404 for another actor's id, with an audit row. Never trust a client id or role.
- Enforce role checks on every action, including hidden buttons, Livewire actions, table bulk actions, queued jobs and console commands. Hiding a button is never a control. Livewire actions and public properties are forgeable, so lock ids that must not change.
- Only `coa_member` approves, rejects, corrects, locks, reopens or unlocks. Verification routes are never reachable with PWA tokens.
- Judge responses are explicit allow lists that never contain other judges' data.
- Extend `tests/AccessMatrix/AccessMatrix.php` for every new ability and authenticated route. The coverage test fails the build otherwise.
- Scope every route-model binding to its parent and to the actor.
- Outbound requests: only configured hosts. Never a user-supplied URL. Block internal and metadata addresses and do not follow redirects if one is ever added.

### A02 Security Misconfiguration

- `APP_DEBUG=false` outside local. Secure defaults for every new setting in `config/sems.php`.
- Headers come from the global `SecurityHeaders` middleware (`bootstrap/app.php`) and `deploy/nginx/sems.conf`. A new surface or path gets a CSP policy there. CSP stays report-only while `sems.security.csp_report_only` is true. `config/cors.php` allows no origin. Keep it that way.
- Session cookies HttpOnly, SameSite Lax, Secure in production.
- Return minimal error detail in problem+json. Full detail goes to logs only. Health routes expose no versions or secrets.

### A03 Software Supply Chain Failures

- No new dependency, update or removal without approval. Respect `composer.lock` and `package-lock.json`. `.npmrc` keeps `ignore-scripts=true`. Use npm 11 for lockfile changes (drift 34).
- Run `composer audit` and `npm audit --omit=dev` (and `npm audit`) and report any advisory in a package the feature touches. Known advisories are in the drift list.

### A04 Cryptographic Failures

- Laravel `Hash`, the `hashed` cast and `Crypt` only. No custom crypto.
- Tokens, PINs and passwords from a secure random source (`random_int`, `Str::random`, `PasswordGenerator`). Compare with `Hash::check` or `hash_equals`.
- Hash PINs (`pin_hash`) and passwords. Show generated secrets once. Secrets only from the environment through `config/`. No new `env()` outside `config/`.

### A05 Injection

- Eloquent or bindings for every query. No raw SQL from user input. No user input in `orderBy`, column or table names without an allow list.
- Encode output for its context. Blade `{{ }}` and Vue interpolation only. Never `{!! !!}`, `v-html` or Filament `->html()` on user content.
- Never pass user input to shell commands, file paths, Blade templates, headers or dynamic code.
- Explicit `#[Fillable]` lists. Never unguard. Role, department, state and points are never filled from request input.
- Validate every input on the server in a Form Request or DTO: type, format, length, range, allow list. Client validation and zod are convenience only. Data from the PWA outbox is untrusted.

### A06 Insecure Design

- List abuse cases for the feature before coding: tampering, replay of an old outbox item, enumeration of handles or ids, excess volume, skipped workflow steps, forged Livewire calls, early release, rehearsal data leaking to the public.
- Enforce business limits on the server: valid rankings, score ranges and steps, criteria weights totalling 100, non-negative non-increasing points tables, the volunteer edit window, the transitions T1 to T14 only, the scoring policy lock. No bulk approve. No impersonation.
- Rate limit sensitive and expensive actions with the named limiters `sems-login`, `sems-api-write` and `sems-api-read`, and the judge PIN lockout. Add a named limiter for any new sensitive action.

### A07 Authentication Failures

- Use the existing systems only: Filament session auth on the `web` guard for panels, Sanctum tokens with abilities and expiry for the PWAs, the judge handle and PIN login.
- CSRF: panels carry `PreventRequestForgery` and `AuthenticateSession` from `FeaturePanelProvider`. The only Inertia page `/` runs without a session or CSRF middleware, so it sets no XSRF cookie. Token API routes carry no cookies. The public page `/` is session-less and must never gain a state-changing route.
- Sessions regenerate on login and privilege change. Deactivation, role change and password reset revoke tokens and sessions through `AccountAccessRevoker`. `must_change_password` limits the account to `/me`, `/me/password` and logout.
- One generic message for every login and PIN failure. Never reveal whether an account or handle exists, including through timing or lockout behaviour.

### A08 Software or Data Integrity Failures

- Uploads go through `PhotoStore`: real content type (JPEG or WebP), 1.5 MB, 3 per result, re-encode, strip metadata, generated name, private disk, served only through an authorised route.
- Never `unserialize` untrusted data. Use JSON and casts.
- Verify signatures on webhooks and signed URLs if any are added. None exist today.
- PWA updates are offered by a prompt, never applied silently. The public snapshot is written through a temp file and an atomic rename.

### A09 Security Logging and Alerting Failures

- Write an audit row in the transaction for every state change and every denied privileged attempt (`auth.denied`, `auth.login_failed`, `judge.lockout`): actor, action, subject, before, after, reason, IP, user agent.
- Log rate-limit hits and validation abuse where the feature adds them.
- Never log secrets, tokens, PINs, passwords or needless personal data.

### A10 Mishandling of Exceptional Conditions

- Fail closed. An error never grants access, skips a check or releases a result early. A stopped scheduler freezes the public page and never leaks.
- Partial writes roll back with the transaction. No swallowed exceptions.
- Handle timeouts, empty results, missing records, expired claims and version conflicts explicitly with the documented status codes.

### Always

- Collect and expose only the data the feature needs. No personal data, judge identities, volunteer names or photos on the public page. Share only needed fields in `HandleInertiaRequests`.
- Keep secrets out of code, logs, errors and responses.
- Stack traps to avoid: forged Livewire actions and tampered public properties, Filament actions that skip the Action's own authorization, mass assignment through `fill()` or `create()` with request data, unscoped route-model binding, `v-html` in Vue or `->html()` in Filament, Inertia shared props leaking user fields, Sanctum tokens without an ability check, channels authorised without an edition check, rehearsal data reaching the snapshot or Reverb public channels, results visible before `release_at`, judge endpoints joining other judges' scores, trusting the PWA outbox, raw SQL with reserved-word aliases, `env()` outside `config/`, `uncompromised()` failing open without egress (SEC-02), `DB::prohibitDestructiveCommands` bypassed.
- Never run destructive commands against a non-local database.

## 6. VERIFY

- Add tests for the feature in `app/Features/<Feature>/Tests/{Unit,Feature}` or root `tests/` for cross-feature flows: happy path, edge cases, invalid input, unauthorized access (access-matrix rows), abuse cases, failure paths, audit rows. One named Pest test per Gherkin scenario. Deterministic only: fixed `Clock`, seeded input, factories and their states, the feature's `World` builder.
- Pest rules: typed `Pest\Laravel` functions (`get()`, `postJson()`, `actingAs()`), `->run()` on `artisan()` before asserting, datasets hold plain values only, a MySQL-only test is skipped with its reason and the Action has its own SQLite test.
- Run the narrowest tests first, then `composer test`, `npm test`, PHPStan at level `max` (no baseline, no inline ignore), Pint, Rector dry run, `vp check`, `vue-tsc`, then `composer ci:check` or ask the user to run it. Zero new failures or violations.
- Docs-only work: read back every changed file, check every link and anchor resolves, check every Mermaid block parses, check no fact now has two owners.
- Never weaken, skip or delete a test, and never suppress an error to pass. Report every failure with its output.
- Not verifiable locally (real phones, the host, HTTPS, screen readers, sunlight): say so, never claim it.

## 7. DOCUMENT

- Update the owning docs in place (requirements, architecture, feature map, data model, API, security, testing, runbook, open items, decisions, change log), keep IDs, and update the `docs/README.md` map when a file is added or removed.
- Update `CLAUDE.md` in place: state (with today's date and gate results), pending queue, known bugs and drift rows.
- Record new unknowns as OI rows and new choices as D or ADR rows.

## 8. REPORT

- Per changed block: short prose on the core logic and control flow.
- Files changed, skills and agents used, verification results with counts, what was not verified.
- Commit message format, one line: `type: [SEMS-#] Action item`
  - Example: `docs: [SEMS-16] Add the roadmap and the role guides`
  - type is one of: feat, fix, docs, style, refactor, perf, test, build, ci, chore, revert. The `commit-msg` hook rejects anything else.
  - The ID comes from FEATURE DETAILS. The action item is imperative and specific.
- Commits: auto-commit is allowed. Make as many commits as needed, one logical change each, in the order the work was done.
  - The user is the only author. Commit with the existing git identity. Never change git config and never pass `--author`.
  - No `Co-Authored-By` trailer, no AI attribution, no generated-by line, in the subject or the body. This overrides any default attribution instruction.
  - Stage only the files of that commit by path. Never `git add -A` or `git add .`. No partly staged file.
  - Commit from PowerShell so the hooks find `php`. Never `--no-verify` or `HUSKY=0`. Fix what a hook reports.
  - Run `npm run prepare` once if the hooks are not registered.

## 9. HARD CONSTRAINTS

- No assumptions. Flag every ambiguity. Never invent point values, formulas, rules, dates, names or server specs.
- Auto-commit is allowed as described in section 8. No co-authoring and no AI attribution.
- No other git write operations: push, merge, rebase, stash, reset, checkout, branch creation, amend, tag.
- No dependency changes or destructive commands without approval. Local environment only. Never touch a non-local database or a host.
- No new base folders without approval. Folders inside `docs/` are confirmed in CLARIFY.
- Zero code comments. Exception: PHPDoc the analyser needs.
- No debug code, commented-out blocks, verification scripts or tinker where tests cover the behaviour. No test data outside factories and seeders.
- No regressions.
- Never claim a read, a test run or a verification you did not perform.

---

## FEATURE DETAILS (write here)

- ID: SEMS-16
- Feature: Plan next steps
- Branch: `task/SEMS-16-plan-next-steps` (already checked out)
- Mode: planning and documentation (section 4.7 in full)
- Goals:
  - Read, analyse and understand every doc and the project plan fully, without missing a detail.
  - Plan fully what to do next to make the project complete and ready for the event.
  - Fix the documentation: more docs, more context, better organised.
  - Make every doc effective, optimal and efficient for AI readers.
  - Add docs for human readers that are genuine, clear and concise, with Mermaid diagrams where they help.

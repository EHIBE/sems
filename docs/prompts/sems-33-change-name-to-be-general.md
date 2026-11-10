# SEMS: FEATURE PROMPT (SEMS-33 Change name to be general)

Scoring and Event Monitoring System (SEMS). Built for NDDU Intramurals 2026 by JPG, used by SSG, COA and TVP. This ticket makes SEMS general, so that any organisation can run it under its own names and logos. The NDDU setup becomes seeded data, not code. The general template is `docs/prompts/feature-prompt.md`. Run this from the repository root.

## 0. THE TICKET (read this first, it is the bulk of the task)

The owner's words, in short: "Change the names and such. Make it general, because we will use these terms more later on. Instead of departments, use teams. Move all Filament folders out of the features, the way payment-gateway does it. Make /admin customizable, like a proper customizable app, with a place for the logo of the organizer, the tabulator and the publication, because many organisations outside NDDU may use the system. Retain all panel accounts. Make it secure, audit everything, fix everything that is broken. This is a big change, so test everything and make sure nothing breaks."

Read, analyse and understand all the documentation first, without missing a detail (section 1). The change touches every feature, all four panels, the API, both PWAs, the public page, the seeders and the docs.

The owner decided these on 2026-11-09. They are binding. Do not reopen them.

### 0.1 Panels and roles (decision 5)

| Today | Panel path | Role value | Default label (seeded) |
|---|---|---|---|
| JPG, `jpg_admin` | `/jpg` becomes `/admin` | `admin` | JPG |
| SSG, `ssg_officer` | `/ssg` becomes `/organizer` | `organizer` | SSG |
| COA, `coa_member` | `/coa` becomes `/tabulator` | `tabulator` | COA |
| TVP, `tvp_staff` | `/tvp` becomes `/publication` | `publication` | TVP |
| `volunteer` | no panel | `volunteer` | Volunteer |

- Rename everywhere: the `Role` enum cases and values, `StaffPanel` cases, the panel providers (`JpgPanelProvider` to `AdminPanelProvider`, and so on), panel ids and paths, the ability names, policies, `canAccessPanel`, `PanelAccent`, the landing and dashboard routes (`/coa/dashboard` becomes `/tabulator/dashboard`), Filament folder names per panel, the access matrix, the arch tests, factories, seeders, tests, the TypeScript types and copy in the PWAs and the public page.
- Stored `users.role` values move in a new reversible migration. Every existing account keeps its id, email, username, password and role (decision "retain all Filament panel accounts").
- Audit rows are append-only. Never rewrite an old row. The audit viewer and any reader of old rows map the old values (`jpg_admin`, `ssg_officer`, `coa_member`, `tvp_staff`) to the new labels.
- No redirects from the old paths. Nothing is in production yet.
- The words "admin", "organizer", "tabulator" and "publication" are generic code terms. The names people see (JPG, SSG, COA, TVP, or another organisation's names) come from branding settings (0.4).

### 0.2 Superadmin (decisions 1 and 2)

- New role `super_admin`. It signs in at `/admin`. Only `super_admin` can change branding and labels (0.4). `admin` keeps every ability `jpg_admin` has today, and no more.
- Seed the superadmin in the local-only `LocalAccountsSeeder`: email `ehibe@ehibe.com`, name Ehibe, password read from the new env key `SEMS_SUPERADMIN_PASSWORD` through `config/sems.php`. The owner sets `SEMS_SUPERADMIN_PASSWORD=NdduJpgSsgCoaTvp-2026` in the local `.env`. `.env.example` gets the key with a placeholder only. Never write the password in code, tests, docs or a log. The seeder refuses to run outside `local` and `testing`, as it does today, and refuses when the key is empty.
- The password satisfies the existing password rule. Do not weaken the rule.
- A `super_admin` cannot be deactivated or demoted by an `admin`. The last active `super_admin` cannot be deactivated or demoted by anyone. Audit every attempt.

### 0.3 Departments become teams (decision 6)

- Rename the concept everywhere: the `departments` table to `teams`, `Department` to `Team`, `DepartmentData` to `TeamData`, `DepartmentSeeder` to `TeamSeeder`, every `department_id` and `department_ids` column to `team_id` and `team_ids`, every key, route, label, class, DTO, contract, enum, factory, test, TypeScript type and string in the PWAs and the public page.
- The old `team_name` column (for example `Red Lions` for the team `Business College`) becomes `squad_name`, labelled "Squad name". It is the more specific name a team plays under.
- New reversible migrations only. Never edit an applied migration. Keep the foreign keys, unique indexes and the colour columns. Run on MySQL 8.4 and SQLite.
- Append-only content (result versions and entries, verification decisions, locked judge scores, tie decisions, audit rows) is renamed at the column level only. Never rewrite stored values.
- API v1 and the public JSON (`/api/v1/public/standings`, `/board/standings.json`, the snapshot document) rename `department` to `team` and `team_name` to `squad_name`. Old `published_snapshots` versions stay as stored. New snapshots get a new schema version, and the reader accepts both. Update the zod schemas, the generated client and every consumer.
- Contracts and events follow the rename (`DirectoryChangeFollowUp`, `RefreshAfterDirectoryChange`, audit reason `department_identity_changed` for new rows becomes `team_identity_changed`, old rows keep theirs).
- The Word SSDLC set in `docs/ssdlc` and `docs/ssdlc-essentials` stays as built. Record it as stale in drift 49.

### 0.4 Branding and labels in /admin (decisions 7, 8 and 9)

- A super admin edits, in one Branding page in `/admin`: the organisation name and short name, each panel's display label and description (admin, organizer, tabulator, publication) and its accent colours (the four `PanelAccent` values), each panel's logo, the organisation logo, the public page title and logo, and the role labels shown on staff screens, the PWAs and the public page.
- URL paths stay fixed. Never read a panel path from the database.
- Reuse the Settings feature (`Setting`, `SettingGroup`, `UpdateSettingAction`, `ApplySettingChangesAction`, `SettingPolicy`) with a new branding group, unless reading it shows it cannot hold a file reference. Then ask before adding a table.
- Logo uploads: PNG, JPEG or WebP only, checked by real content type, at most 1.5 MB, re-encoded with GD, metadata stripped, saved under a random name on the public disk (login pages and the public page show logos before sign-in). No SVG, it can carry script. Reuse or extend `app/Shared/Media/PhotoStore` instead of writing a second pipeline. Replacing a logo removes the old file after commit.
- Every branding change is one transaction with its audit row (old and new value, never the file bytes). A denied attempt is audited as `auth.denied`.
- Readers (`StaffPanel::logoPath`, `accent`, labels, `SemsLogin`, the panel header band, the public page, the PWA shells, `og:image` and the titles) take values from branding settings with the seeded defaults as fallback. Cache with an invalidation on save, or not at all.
- Colour inputs are six-digit hex, validated on the server and backed by a storage constraint or a typed value object (drift 48 shows what happens without one).
- Labels are plain text, length-limited, and always escaped. Never `{!! !!}`, `v-html` or `->html()`.
- Seeder (decision 9): a new `BrandingSeeder`, called by `DatabaseSeeder`, seeds today's values. Organisation NDDU, Notre Dame of Dadiangas University, General Santos City. Admin label JPG, Junior Programmers Group. Organizer label SSG, Supreme Student Government. Tabulator label COA, Commission on Audit. Publication label TVP, The Voice Publication. Descriptions from today's `StaffPanel::description`. Accents from today's `StaffPanel::accent`. Logos from `public/images/brand/{nddu,jpg,ssg,coa,tvp}.png`, copied through the upload pipeline. Running the seeder twice changes nothing. After `migrate:fresh --seed` every screen looks exactly as it does today.
- Remove hard-coded NDDU, JPG, SSG, COA and TVP wording from code and UI copy. Keep it only in the seeder, tests that check the seeded defaults, `docs/reference/` (historical) and the docs that describe the NDDU deployment.

### 0.5 Filament moves out of the features (decisions 3 and 4)

Follow the reference project `C:\Users\ADMIN\Documents\Work\Freelance\payment-gateway` exactly. Read it first, read-only, and list what you copy:
- Panel code lives in `app/Filament/<Panel>/{Resources,Pages,Widgets}`, here `app/Filament/{Admin,Organizer,Tabulator,Publication}`. Each resource is `app/Filament/<Panel>/Resources/<Plural>/{<Name>Resource.php,Pages,Schemas,Tables}`.
- Panel providers discover with `discoverResources(in: app_path('Filament/<Panel>/Resources'), for: 'App\Filament\<Panel>\Resources')`, and the same for pages and widgets. This replaces `FeaturePanelDiscovery`.
- Shared Filament pieces (today `app/Shared/Filament`, each feature's `Filament/Support` and `Filament/Concerns`, `SemsLogin`, `PinCard`) live in `app/Filament/Components` by kind, as in the reference (`Fields`, `Infolists`, `TableColumns`, `Notification`, and so on).
- `Schemas/<Name>Form.php`, `Tables/<Name>Table.php` and infolist classes are thin `configure()` methods that call static methods on the model: `Model::getForm()`, `Model::getTableSchema()`, `Model::getFilters()`, `Model::getInfolist()`.
- Those definitions live in traits in `app/Features/<Feature>/Models/Traits/{Forms,Tables,Infolists}/<Model>{Form,Table,Infolist}Trait.php`, used by the model.
- Tests for panel code move with it (the reference keeps them next to the code, `Tests` subfolders). Keep every existing test. Move, never delete.
- Change the arch rules the move breaks: `tests/Architecture/ClassRules.php` `forbiddenGlobalFolders` drops `Filament`, and `tests/Architecture/FeatureMap.php` stops treating `Filament` as feature-internal. Add rules that keep the new layout honest: `app/Filament` holds no business rule and calls Actions, the model traits only build Filament components and never write, and a trait never imports another feature's model (cross-feature options come through `Contracts`). Record the decision as a D row and an ADR.
- Filament and the API still call the same Action. No rule moves into a trait, a page or a resource.

### 0.6 Order of work on the current branch (decision 4)

Work only on `feature/SEMS-33-change-name-to-be-general`. Finish each phase with a full gate run and its commits before you start the next:
1. The Filament move (0.5), a pure refactor. Every test passes, nothing behaves differently.
2. Panels and roles (0.1).
3. Departments to teams (0.3).
4. Superadmin, branding and the seeder (0.2, 0.4).
5. A security and correctness audit of the whole branch, the fixes it finds (each tested), and the docs.

## 1. LOAD

- Read FEATURE DETAILS at the bottom first, then section 0.
- Read `CLAUDE.md` fully. Load state, pending queue, constraints, known bugs and drift. Its constraints are binding. Where section 0 changes one of them (the `app/Filament` rule, panel names), section 0 wins and the change is recorded.
- Read every doc fully, every line: `docs/01` to `docs/31`, `docs/README.md`, every file in `docs/guides/`, `PRODUCT.md`, `DESIGN.md`, `README.md`. Use parallel `Explore` agents split by file range, then read yourself every file you edit or depend on. Never claim a read an agent did without saying so. Must-read: `04-architecture`, `05-feature-map`, `07-data-model`, `08-api`, `14-public-ranking`, `15-roles-and-permissions`, `16-ux-and-ui`, `17-security`, `25-adrs`, `26-decisions`, `28-glossary`.
- Read the reference project's `app/Filament`, `app/Providers/Filament` and `app/Features/*/Models/Traits` fully, read-only.
- Read the code fully before any edit: `app/Providers/Filament/*`, `app/Shared/{Filament,Authorization,Media}`, every `app/Features/*/Filament` folder (181 files on 2026-11-09), `app/Features/{Directory,Settings,Accounts,Audit,PublicRanking}`, `tests/{Architecture,AccessMatrix,Feature}`, `database/{migrations,factories,seeders}`, `resources/js`, `frontend/apps`, `frontend/packages`, `routes/*`, `config/sems.php`, `.env.example`. Find every reach with a grep for `jpg`, `ssg`, `coa`, `tvp`, `department`, `team_name` (case-insensitive) in code, tests and frontend.
- Docs and code disagree: code wins for what exists, docs win for intent. Report the difference and record it in the drift list of `CLAUDE.md`.
- Read `.ai/rules/index.md` and every matching rule file if `.ai/rules` exists. It does not exist today.
- List all available skills. Read fully every skill relevant to the task before using it.
- Laravel Boost MCP: `search-docs` before any Filament, Laravel or Inertia API, `database-schema` before migrations, `database-query` for read-only checks. If it fails to connect (drift 13), say so and use the `vendor/` source.
- Confirm the branch with `git branch --show-current` (expected `feature/SEMS-33-change-name-to-be-general`). Check `git status`, leave any change you did not make unstaged and untouched, and report it.
- State the current project state in one sentence, with the date of the `CLAUDE.md` state line and today's date.

## 2. CLARIFY (gate)

Section 0 answers the big questions. Ask only what is still open, numbered, each with a recommended default:
- A name in 0.1 or 0.3 that reading the code shows does not fit what the role or table does. Recommend a better generic name, or keep it.
- Anything in the Settings feature that cannot hold branding (0.4).
- Any breaking change not covered in section 0, any new feature edge in `FeatureMap.php`, any dependency, any destructive command (`migrate:fresh` on the local database to show the new seed needs approval).
- Ticket ID missing from FEATURE DETAILS: ask for it.
- Give a proposed approach, no code: phases, files to move and edit, units to add, migrations, tests, docs, skills and agents, planned commits.
- STOP until answers or "use defaults".

## 3. PROJECT

- Stack: PHP 8.5 target (floor 8.4), Laravel 13.35, Filament 5.10, Livewire 4.4, Inertia 3 with Vue 3.5 and TypeScript 5.9, Wayfinder 0.1, Sanctum 4.3, Reverb 1.12, Vite 8 with vite-plus 0.3 (`vp`: oxlint, oxfmt, Vitest), Tailwind 4.3, Pest 5.3, Larastan 3.13 on PHPStan 2.3 with strict rules, Pint, Rector 2.7, Husky 9. PWAs: pinia, vue-router, workbox, vite-plugin-pwa 2, Dexie 4, zod 4, laravel-echo, reka-ui. Local MySQL `sems`, SQLite in memory for tests. Exact versions: `CLAUDE.md` Stack and `docs/06-tech-stack.md`.
- Key paths: `app/Features/<Feature>/{Actions,Api,Contracts,DTOs,Enums,Events,Exceptions,Models,Models/Traits,Policies,Providers,Support,Tests}`, `app/Filament/{Admin,Organizer,Tabulator,Publication,Components}` (new), `app/Providers/Filament`, `app/Shared`, `database/{migrations,factories,seeders}`, `resources/js/{pages,components/public}`, `frontend/apps/{volunteer,judge}`, `frontend/packages/{api-client,offline-queue,echo,ui}`, `tests/{Architecture,AccessMatrix,Feature}`, `routes`, `config/sems.php`, `docs/`.
- Commands: test `composer test` (or `php artisan test --compact` if Composer's 300 s timeout stops it) | single `php artisan test --compact --filter=Name` or a file path | analyze `composer types:check` and `npm run types:check` | lint `composer lint:check`, `composer refactor:check` and `npm run check` | format `vendor/bin/pint --dirty --format agent` and `npm run check:fix` | frontend tests `npm test` | builds `npm run build` and `npm run build:pwa` | full gate `composer ci:check` | audit `composer audit` and `npm audit --omit=dev`.
- Environment: Windows with Herd, site `scoring-and-event-monitoring-system.test`. Run `php`, `composer`, `artisan` and git commits from PowerShell. Composer scripts hang when piped, so redirect their output to a file. Run `php artisan optimize:clear` before tests when config or routes are cached. Migrate the local database before committing a model change, because the pre-commit hook runs `ide-helper:models -RW`.
- Conventions: `declare(strict_types=1)`, `final` classes (traits excepted), constructor promotion, explicit types, curly braces always. Actions `<Verb><Noun>Action` with one public `execute`. Invokable API controllers. `readonly` DTOs. Enum cases TitleCase with snake_case values. Events past tense, `ShouldDispatchAfterCommit`. Errors RFC 9457 problem+json. Times stored UTC, ISO 8601 with `+08:00` in responses, shown Asia/Manila. Points `decimal(6,1)`, raw scores `decimal(8,3)`. Wayfinder imports in the frontend. Names from `docs/28-glossary.md`, updated for the new terms. Zero code comments. Doc ids stable, next free D, ADR, OI, CL and change-log section read from the files.
- Agents: `Explore` for parallel read-only reading and reach searches, `Plan` for the phase plans, `general-purpose` for multi-step research, `impeccable-finish-reviewer` for the Branding page and the rebranded screens. One writer per file.
- Skills:
  - `laravel-best-practices`: Actions, migrations, policies, the upload path.
  - `testing-best-practices`: before writing any test.
  - `inertia-vue-development` and `wayfinder-development`: the public page and any frontend call to a renamed route.
  - `tailwindcss-development` and `impeccable`: the Branding page and screens that read branding.
  - `run`: open every panel, the public page and both PWAs on the local site.
  - `code-review`, `security-review`, `simplify`: review the branch diff in phase 5.
  - `deploying-to-cloud`: does not apply (D20).

## 4. IMPLEMENT

### 4.1 Design first

- Restate acceptance criteria as testable checks before code, mapped to FR ids, at least:
  - Each panel answers at its new path, and only its role reaches it. The old paths answer 404.
  - Every account that existed before the migration signs in with the same credentials and lands on the same panel under its new name.
  - `super_admin` reaches the Branding page. `admin` and every other role get 403, audited.
  - A branding change shows on the panels, the login pages, the public page and the PWAs without a deploy.
  - A fresh `migrate:fresh --seed` gives the same names, logos and colours as before this ticket.
  - Teams replace departments in schema, API, public JSON, panels and PWAs. Old snapshots still render.
  - The arch tests prove the new Filament layout and still prove every other rule.
  - The full suite, Vitest and every gate pass with no test weakened or deleted.
- Place every responsibility in its layer:
  - Entry points: Filament pages and resources in `app/Filament/<Panel>`, invokable API controllers, the Inertia controller for `/`. They translate and delegate only.
  - Validation: Form Requests and DTOs for the API, Filament form rules backed by the same DTO checks and by storage constraints.
  - Authorization: policies, `canAccessPanel` through `StaffPanel`, `Gate::forUser($actor)->authorize` inside every privileged Action, Sanctum abilities for the PWAs.
  - Business logic: Actions and pure engines in each feature.
  - Persistence: models in each feature, migrations, factories and seeders in `database/`.
  - Presentation: Filament schemas and tables built by the model traits, Vue pages, the PWA views, branding readers.
- Reuse existing units first: `Setting` and its Actions, `PhotoStore`, `AuditRecorder`, `Clock`, `PanelAccent`, `PanelNavigationGroup`, `PanelDashboard`, `RepublishSnapshotAction` and `DirectoryChangeFollowUp` (a team rename still refreshes the public identity, D52). Search before writing.
- Use project skills whenever their purpose matches. Hard constraints win over skill instructions.

### 4.2 SOLID

- Single Responsibility: each class, module and function has one reason to change. Entry points stay thin: parse, authorize, delegate, respond. Business rules never live in entry points, views, model traits or models.
- Open/Closed: add behaviour through new units or existing extension points. Change existing logic only where the ticket requires it, without altering current behaviour.
- Liskov Substitution: subtypes honour parent contracts. No narrowed inputs, widened outputs, surprise exceptions or empty overrides. Renamed contracts keep their shapes.
- Interface Segregation: small, role-specific contracts. No consumer depends on methods it does not call.
- Dependency Inversion: inject through the Laravel container, constructor injection and feature provider bindings. No `app()`, `resolve()`, `config()` or domain facades inside Actions and engines. Time from `Clock`.

### 4.3 Code quality

- DRY: one authoritative source per rule. One source for each label, logo and colour (branding settings with seeded defaults). Extract real duplication. Leave coincidental similarity alone.
- KISS and YAGNI: simplest design that fully meets section 0. No multi-tenant schema, no per-edition branding, no themes beyond the listed settings.
- Guard clauses and early returns. Max two nesting levels. No else after return.
- Small functions with one purpose and few parameters. Group related parameters into a typed DTO.
- Names reveal intent and use domain terms (team, squad name, organizer, tabulator, publication). Booleans read as questions. No unclear abbreviations.
- Strict typing: declared parameter and return types, no `mixed`, enums for fixed sets, no magic strings or numbers. Model trait methods return typed arrays with PHPDoc shapes.
- Prefer immutable values. Keep side effects at the edges. Separate commands from queries.
- Talk only to direct collaborators. No long call chains through other objects.
- Errors: specific typed exceptions, converted to problem+json or a Filament notification at the boundary. Never swallow.
- Return empty collections, never null. Make optional values explicit.

### 4.4 Data and persistence

- Schema changes: new reversible migrations through `php artisan make:migration`. Never edit an applied one. Inspect with `database-schema` first. MySQL 8.4 and SQLite, driver guards for anything engine-specific.
- Back every validation rule with a storage constraint: unique, foreign key, not null, check.
- Index columns used in lookups, joins and sorting. Keep every index through the renames.
- No per-item queries in loops. Eager load relations. Select only needed columns. Paginate every list (25 default, 100 max, cursor for feeds).
- One `DB::transaction` per multi-step write, with the audit row in it. Events dispatch after commit. Repeat submissions stay idempotent (Idempotency-Key, `client_uuid`, `expected_version_number`).
- Append-only content is never rewritten. Standings are recomputed, never edited. Store time in UTC.

### 4.5 Interfaces and integration

- Match existing response shapes, status codes and problem types exactly, apart from the renames section 0 approves. Update `docs/08-api.md`, the zod schemas and the generated client together.
- Ask before any breaking change section 0 does not cover.
- Wire every integration point: routes, panel providers and `bootstrap/providers.php`, discovery paths, policies, abilities, the access matrix, navigation groups, landing redirects, Reverb channels, notifications, scheduled commands, config.
- New config keys go in `.env.example` with placeholder values only, read through `config/sems.php`. No new `env()` outside `config/`.
- No external calls are expected. If one appears: timeouts, limited retries for idempotent calls, slow work in jobs.
- Cache branding only with invalidation on save.

### 4.6 Completion

- Build the ticket completely, end to end. No stubs, TODOs or placeholders.
- Move and edit files in place with `git mv` where a file moves. No duplicate or parallel files. New folders only where section 0 names them.
- Refactor only what the ticket needs. Fix every bug, inconsistency and misalignment the work finds, each with a failing-first test and its own commit. Record what needs an owner decision as an OI row.
- Agents: read-only explorers in parallel, one writer per file, verify every agent result against source.

## 5. SECURITY GUARDRAILS (mapped to OWASP Top 10:2025)

Controls and abuse cases live in `docs/17-security.md`. Read it before changing roles, panels or uploads.

### A01 Broken Access Control

- Deny by default. Authorize every entry point server-side with policies, `canAccessPanel`, and `Gate::forUser($actor)->authorize` inside every privileged Action. Hiding a button is never a control, Livewire actions are forgeable.
- Check ownership on every record. Never trust a client-supplied id or role. A user cannot change their own role.
- Only `tabulator` approves, rejects, corrects, locks, reopens or unlocks results. Verification routes stay unreachable with PWA tokens. Only `super_admin` changes branding. Extend the access-matrix dataset for every renamed and new action.
- No outbound requests from user input.

### A02 Security Misconfiguration

- Debug off outside local. Secure defaults for every new setting (empty branding falls back to the seeded defaults, never to an error page).
- Keep the security headers, CSP and `config/cors.php` (no allowed origin). Uploaded logos are served with their real content type and `X-Content-Type-Options: nosniff`.
- Minimal error detail in problem+json and notifications. Full detail to logs only.

### A03 Software Supply Chain Failures

- No new dependency. Respect both lockfiles. Run `composer audit` and `npm audit --omit=dev` and report any advisory in a package the ticket touches (drift 36 lists the known ones).

### A04 Cryptographic Failures

- Laravel hashing and `Crypt` only. The superadmin password is hashed, never stored or logged in plain text, and comes from the environment only.
- Random file names and tokens from a secure source (`Str::random`, Sanctum).

### A05 Injection

- Eloquent and bindings only. No string-built queries.
- Encode all output. Branding labels and names never pass through `{!! !!}`, `v-html` or `->html()`. Colours are injected into CSS only after hex validation.
- Never build a file path, CSS or HTML from user input. Logo paths come from the upload pipeline only.
- Explicit `$fillable` lists on every renamed and new model.
- Validate every input on the server: type, format, length, range, allowlist.

### A06 Insecure Design

- Abuse cases to test: an `admin` or a forged Livewire call changing branding, a user raising their own role, deactivating the last `super_admin`, an SVG or a polyglot file renamed `.png`, an oversized logo, a label with script, a colour with CSS injection, an old role value in a request, an old panel path, a team rename that publishes an unreleased result.
- Enforce limits server-side: file size and type, label length, valid role transitions.
- Keep the existing rate limiters. Rate limit the branding upload.

### A07 Authentication Failures

- Use the existing Filament login (`SemsLogin`) and Sanctum tokens only.
- CSRF through Laravel's session middleware on every panel form. Token API routes carry no cookies.
- Regenerate the session on sign-in and on a role change. Sign-in messages never reveal whether an account exists.
- Existing sessions and PWA tokens of renamed roles keep working or are revoked on purpose, tested either way.

### A08 Software or Data Integrity Failures

- Uploads: real content type (PNG, JPEG, WebP), 1.5 MB, re-encode, strip metadata, random name. No SVG.
- Never `unserialize` untrusted data. Snapshot documents and PWA data are parsed through typed readers and zod.

### A09 Security Logging and Alerting Failures

- Audit every role change, every branding change, every account change and every denied privileged attempt.
- Never log passwords, tokens, PINs, file bytes or needless personal data.

### A10 Mishandling of Exceptional Conditions

- Fail closed. A missing setting, an unknown old role value or a missing logo never grants access.
- Roll back partial writes. A failed upload leaves the old logo in place. No swallowed exceptions.
- Handle missing files, empty settings and missing records explicitly.

### Always

- Collect and expose only the data the ticket needs. No personal data, judge identities, volunteer names or photos on the public page.
- Keep secrets out of code, logs, errors, responses and docs.
- Stack traps to avoid: a Filament action without an authorization check, a policy keyed on the old role value, a model trait that queries another feature's model, a panel path read from the database, `->html()` on a label, an SVG logo, a migration that rewrites append-only rows, a stale route or config cache hiding a broken rename, a test helper that still builds the old role.

## 6. VERIFY

- Tests first for each new behaviour (superadmin, branding, upload, role migration, team migration, snapshot reader, arch rules). Cover happy path, edge cases, invalid input, unauthorized access, the abuse cases in A06, failure paths. Deterministic only: fixed `Clock`, factories, fakes for storage.
- Moved and renamed tests keep their assertions. Never weaken, skip or delete a test.
- Pest rules: typed `Pest\Laravel` functions, `->run()` on `artisan()` before asserting, datasets with plain values.
- After each phase: the narrowest tests, then `php artisan test --compact`, `npm test`, PHPStan at level `max` (no baseline, no inline ignore), Pint, Rector dry run, `vp check`, `npm run types:check`, `npm run build`, `npm run build:pwa`. At the end, `composer ci:check` as one command. Zero new failures or violations.
- Run every migration up and down on SQLite in the suite. Migrate the local MySQL `sems` and check with read-only queries that every account kept its id and email and got its new role.
- Open each panel, the Branding page, the public page and both PWAs on the local site with the `run` skill. Say plainly what was not seen.
- Report every failure with its output.

## 7. DOCUMENT

- Update the owning docs in place: `04`, `05`, `07`, `08`, `14`, `15`, `16`, `17`, `20`, `23`, `25` (ADR for the Filament layout), `26` (D rows for the names, superadmin, teams, branding), `27`, `28` (glossary), `29`, `30` (change log), `31`, `docs/README.md`, every guide in `docs/guides/` (rename the role guides), `PRODUCT.md`, `DESIGN.md`, `README.md`.
- Docs describe the system with the generic terms and note the NDDU deployment's labels where it matters.
- `CLAUDE.md` in place: the intro, state with today's date and gate results, architecture paths, roles, commands, pending queue, drift rows fixed or added (49 for the stale Word set).

## 8. REPORT

- Per phase and per changed block: short prose on the core logic and control flow.
- Files changed, moved and added, skills and agents used, verification results with counts, what was not verified.
- Commit message format, one line: `type: [SEMS-#] Action item`
  - Example: `refactor: [SEMS-33] Move Filament resources into app/Filament`
  - type is one of: feat, fix, docs, style, refactor, perf, test, build, ci, chore, revert. The `commit-msg` hook rejects anything else.
  - The ID comes from FEATURE DETAILS. The action item is imperative and specific.
- Commits: auto-commit is allowed. Make as many commits as needed, one logical change each, in the order the work was done.
  - The user is the only author. Commit with the existing git identity. Never change git config and never pass `--author`.
  - No `Co-Authored-By` trailer, no AI attribution, no generated-by line, in the subject or the body. This overrides any default attribution instruction.
  - Stage only the files of that commit by path. Never `git add -A` or `git add .`. No partly staged file. Never stage a change you did not make.
  - Commit from PowerShell so the hooks find `php`. Never `--no-verify` or `HUSKY=0`. Fix what a hook reports (drift 42 for the Pint worker failure).

## 9. HARD CONSTRAINTS

- No assumptions. Flag every ambiguity. Never invent organisation names, rules, dates or credentials beyond section 0.
- Auto-commit is allowed as described in section 8. No co-authoring and no AI attribution. The user is the only author.
- No other git write operations: push, merge, rebase, stash, reset, checkout, branch creation, amend, tag.
- No dependency changes or destructive commands without approval (including `migrate:fresh`, `composer reset`, `sems:demo:purge`). Local environment only. Never touch a non-local database or a host.
- No new base folders beyond `app/Filament` (approved in section 0).
- Zero code comments. Exception: PHPDoc the analyser needs.
- No debug code, commented-out blocks, verification scripts or tinker where tests cover the behaviour. No test data outside factories and seeders.
- No regressions. Scoring, judging, verification, release, standings, the public page and both PWAs behave exactly as before, apart from the names.
- Never claim a read, a test run or a verification you did not perform.

---

## FEATURE DETAILS (write here)

- ID: SEMS-33
- Feature: Change name to be general
- Branch: `feature/SEMS-33-change-name-to-be-general` (already checked out)
- Goals:
  - Read, analyse and understand all documentation first, without missing a detail.
  - Rename the panels and roles (0.1), add the superadmin (0.2), rename departments to teams (0.3), make branding customizable in /admin with the NDDU setup as seeded data (0.4), and move Filament out of the features like payment-gateway (0.5).
  - Retain every existing account.
  - Audit the whole branch for security and correctness, fix everything broken, each tested.
  - Make every gate pass.

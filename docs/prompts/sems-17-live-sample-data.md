# SEMS: FEATURE PROMPT (SEMS-17 Live sample data)

Scoring and Event Monitoring System for NDDU Intramurals 2026. JPG builds it. SSG, COA and TVP use it. This prompt builds a seeder that simulates a real intramurals, runs it, and fixes what the simulation exposes. The general template is `docs/prompts/feature-prompt.md`. Run this from the repository root.

## 1. LOAD

- Read FEATURE DETAILS at the bottom first.
- Read `CLAUDE.md` fully. Load state, pending queue, constraints, known bugs and drift. Its constraints are binding and win over this prompt where they are stricter.
- Read every doc fully, every line: the numbered files `docs/01` to `docs/31`, `docs/README.md`, every file in `docs/guides/`, `docs/reference/README.md`, `docs/reference/trackbase-information.txt`, both schedule PDFs `docs/reference/flora-2026.pdf` and `docs/reference/sidhi-2026.pdf` (Read tool without `pages` if `pdftoppm` is missing), `PRODUCT.md`, `DESIGN.md`, `README.md`. Use parallel `Explore` agents split by file range, then read yourself every file you will edit or depend on. Never claim a read an agent did without saying so.
- Read the code the seeder depends on, fully: `database/seeders/*.php`, `tests/Feature/DemoRehearsalSeederTest.php`, `tests/Feature/LocalAccountsSeederTest.php`, `tests/Feature/EndToEndTest.php`, `tests/Feature/JudgedPathTest.php`, every Action it will call and their DTOs and policies, `app/Shared/Authorization/ActorData.php`, `app/Shared/Support/Clock.php`, `EloquentCurrentEdition`, `PublicSnapshotLocator`, `ReleaseDueAction`, `OfficialScope`, `ReleaseAt`, `PhotoGuard`, `RoundTabulator`, `config/sems.php`, `app/Shared/Settings/SettingKey.php`, `database/factories`.
- Docs and code disagree: code wins for what exists, docs win for intent. Report the difference and record it in the drift list of `CLAUDE.md`.
- Read `.ai/rules/index.md` and every matching rule file if `.ai/rules` exists. It does not exist today.
- List all available skills. Read fully every skill relevant to the task before using it (at least `laravel-best-practices`, `testing-best-practices`, `run`).
- Laravel Boost MCP: `search-docs` before any Laravel ecosystem API, `database-schema` before touching tables, `database-query` for read-only checks of the seeded data. If it fails to connect, say so and fall back to `vendor/` source.
- Work on the checked-out branch. Confirm it with `git branch --show-current`. Check `git status` and leave any change you did not make unstaged and untouched (for example a modified `package-lock.json`), and report it.
- State the current project state in one sentence, with the date of the `CLAUDE.md` state line and today's date.

## 2. CLARIFY (gate)

Ask numbered questions, each with a recommended default. Skip what the files answer. These must be asked because the files leave them open or in conflict:

1. Edition kind. A rehearsal edition never reaches the public snapshot, the public page or an outside channel (ADR-39, PUB rules), and `ReleaseDueAction` only releases for the single active real edition. A real-kind demo edition shows the public page live but conflicts with D41 (demo points only in rehearsal), PRV-08 (fake data only in rehearsal) and takes the one active real slot. Recommended: a real-kind edition named so nobody can mistake it (for example "SEMS Demo Intramurals"), created only when `APP_ENV` is `local` or `testing`, refused when any other real edition exists, with a new D row that scopes D41 and PRV-08 to allow it locally, and a purge path for it. Alternative: rehearsal only, public page stays empty.
2. Existing accounts. Recommended: keep `LocalAccountsSeeder` and `DemoRehearsalSeeder` accounts untouched and add separate demo accounts. Cleaning up existing accounts is destructive and needs explicit approval.
3. Demo credentials. Recommended: generated passwords and PINs, hashed, printed once in a table like `DemoRehearsalSeeder`. Alternative: reuse `SEMS_LOCAL_ACCOUNTS_PASSWORD` for staff and volunteers.
4. Event list. Recommended: the 2026 merged intramurals as the information file describes it, the union of the FLORA 2026 and SIDHI 2025 events in `docs/29-reference-data.md`, with ceremonies, Masses and other rows marked not scored (OI-46, OI-47), gender splits as separate events named like "Basketball (Men)" (OI-08, OI-54). Each data-quality fix (DQ-F, DQ-S) the seeder applies is listed and recorded as ASSUMED for the demo only.
5. Timeline. Recommended: the edition spans days relative to today in Asia/Manila (never a hard-coded calendar date, OI-43 is open), with "today" as a middle day so past days are finished, today is in progress and later days are scheduled.
6. Points, ties and judging. Recommended: the demo points table 10, 8, 6, 4, 2 (D41) labelled demo, tie policy `average` and forfeit `close_gap` (ASSUMED A1, A2), no three-way tie that hits the open rounding rule (OI-57), judged events with method `average`, three criteria weighted to 100, scale 0 to 10 step 0.5, one judged final round each (OI-02, OI-50 open).
7. Live mode. Recommended: the seeder builds the mid-event state, and a separate local-only console command (for example `sems:demo:advance`) moves the simulation one step at a time through the real Actions, so panels, PWAs and Reverb update live during a demo. Alternative: seeder only.
8. Time control. Actions read the injected `Clock`. Recommended: a small production-safe clock the seeder and command bind in the container while they run, to backdate history through the real Actions, instead of `Carbon::setTestNow` or the test-only `FrozenClock` classes. Ask before adding it to `app/Shared/Support`.
9. Privacy notice. The PWAs refuse sign-in while the SSG notice is empty (OI-90). The text belongs to SSG and the DPO. Recommended: the demo command seeds a notice that says plainly it is a demo placeholder, only for the demo edition and only locally, or leave it empty and say the PWAs stay blocked.
10. Photos. Recommended: no photos (`photosExpected` 0), or a small generated image with no handwriting, faces or names, stored through `PhotoStore`. Real score sheets are never used.
11. Local database. Running the seeder against the local MySQL `sems` database is allowed. `migrate:fresh` or any wipe is destructive and needs approval each time.
12. Scope of fixes. Recommended: fix every code bug the simulation exposes, each with a test and its own commit. Fix doc misalignments in the owning doc. Record anything that needs an owner decision as an OI row and never decide it.

- Ticket ID missing from FEATURE DETAILS: ask for it.
- Never invent point values, judging formulas, organisation rules, real dates, real names, phone numbers or server specs. A demo value is allowed only when labelled demo and recorded.
- Give a proposed approach, no code: the scenario outline (days, events per day, how many results in each state), files to add and edit, the guards, the tests, the docs, the skills and agents, the planned commits.
- STOP until answers or "use defaults".

## 3. PROJECT

- Stack: PHP 8.5 target (floor 8.4), Laravel 13.35, Filament 5.10 panels, Livewire 4.4, Inertia 3 with Vue 3.5 and TypeScript 5.9, Wayfinder 0.1, Sanctum 4.3, Reverb 1.12, spatie/laravel-backup 10, Vite 8 with vite-plus 0.3 (`vp`: oxlint, oxfmt, Vitest), Tailwind 4.3, Pest 5.3, Larastan 3.13 on PHPStan 2.3 with strict rules, Pint, Rector 2.7, Husky 9. PWAs use pinia, vue-router, workbox, vite-plugin-pwa, Dexie 4, zod 4, laravel-echo, reka-ui. MySQL 8.4 in production, local MySQL `sems`, SQLite in memory for tests. Queue, cache and sessions on the `database` driver. Exact versions: `CLAUDE.md` Stack and `docs/06-tech-stack.md`.
- Key paths: `database/seeders` (`DatabaseSeeder`, `DepartmentSeeder`, `CategorySeeder`, `VenueSeeder`, `LocalAccountsSeeder`, `DemoRehearsalSeeder`), `database/factories`, `app/Features/<Feature>/{Actions,Console,DTOs,Enums,Models,Policies,Providers,Support,Tests}`, `app/Shared/{Authorization,Audit,Support,Settings,Media,Rehearsal}`, `routes/console.php`, `config/sems.php`, `tests/Feature`, `docs/23-runbook.md` (rehearsal data section and commands table), `docs/29-reference-data.md`, `docs/31-agent-recipes.md`, `docs/prompts/`.
- Commands: test `composer test` | single `php artisan test --compact --filter=Name` or a file path | analyze `composer types:check` and `npm run types:check` | lint `composer lint:check`, `composer refactor:check` and `npm run check` | format `vendor/bin/pint --dirty --format agent` and `npm run check:fix` | frontend tests `npm test` | full gate `composer ci:check` (14 to 25 minutes locally) | audit `composer audit` and `npm audit --omit=dev` | seed `php artisan db:seed` then `php artisan db:seed --class=<NewSeeder>` | release `php artisan sems:release-due` | rehearsal reset `php artisan sems:rehearsal:reset {edition?} --force`.
- Environment: Windows with Herd. Run `php`, `composer`, `artisan` and git commits from PowerShell. Composer scripts hang when piped, so redirect their output to a file. Herd serves `scoring-and-event-monitoring-system.test`.
- Conventions: `declare(strict_types=1)`, `final` classes, constructor promotion, explicit types, curly braces always. Actions are `<Verb><Noun>Action` with one public `execute`. Console commands are `sems:<feature>:<verb>` and call Actions (R-9 in `docs/31-agent-recipes.md`). `readonly` DTOs. Enum cases TitleCase with snake_case values. Glossary terms from `docs/28-glossary.md`. Create files with `php artisan make:* --no-interaction`. Times stored UTC, shown Asia/Manila. Points `decimal(6,1)`, raw scores `decimal(8,3)` passed as integer thousandths. Zero code comments. Doc IDs stable.
- Agents: `Explore` for parallel read-only reading and audits, `Plan` for the scenario and implementation plan, `general-purpose` for multi-step research. `impeccable-finish-reviewer` when judging how the seeded screens look.
- Skills:
  - `laravel-best-practices`: the seeder, the command, any Action fix.
  - `testing-best-practices`: before writing the seeder tests and any regression test.
  - `run`: launch the app and look at every surface with the seeded data.
  - `anthropic-skills:built-in-browser` or `anthropic-skills:chrome-browser`: only if available, to see the panels, PWAs and public page.
  - `inertia-vue-development`, `wayfinder-development`, `tailwindcss-development`: only when a fix touches the public page, frontend calls or classes.
  - `impeccable` with `PRODUCT.md` and `DESIGN.md`: when a fix touches how a screen shows seeded data.
  - `code-review` and `security-review`: review the branch diff before the final report.
  - `infer-conventions`: only when the user asks for it by name.
  - `deploying-to-cloud`: does not apply (D20).

## 4. IMPLEMENT

### 4.1 Design first

- Restate acceptance criteria as testable checks before writing code, each mapped to an FR, NFR, PRV, SEC, ARC, D or OI id (FR-SET-004, FR-SET-008, PRV-08 at least).
- Place every responsibility in its layer:
  - Entry points: the seeder class in `database/seeders` and, if approved, the console command in the owning feature's `Console`, registered in its feature provider. They translate only.
  - Validation and authorization: the real Actions, their DTOs and their policies. The seeder never bypasses them. It acts as the right actor for each step (`ActorData::system()` for system work, a COA `ActorData` for verification, the assigned volunteer for submissions, a Judge `ActorData` for scores).
  - Business logic: the existing Actions decide (submit, claim, approve, reject, correct, lock, reopen, recompute, tabulate, release). New rules go in an Action, never in the seeder.
  - Persistence: through the Actions. A direct model write is allowed only where no Action exists, and each one is named and justified in the report (the existing precedent is `Round::query()->create` in `DemoRehearsalSeeder`).
  - Presentation: unchanged unless a bug fix needs it.
- Reuse existing units first: the reference seeders, the `DemoRehearsalSeeder` structure, `CreateStaffUserAction`, `CreateVolunteerAction`, `SaveEventAction`, `SaveSessionAction`, `SaveEntriesAction`, `SavePointsTableAction`, `AssignVolunteersAction`, `SaveRoundAction`, `CreateJudgingSetupAction`, `SaveJudgingSetupAction`, `AssignJudgeAction`, `SubmitResultAction`, `EditResultAction`, `ReportForfeitAction`, `ResolveForfeitReportAction`, `OpenResultAction`, `ApproveResultAction`, `RejectResultAction`, `CorrectResultAction`, `WaivePhotosAction`, `LockEventAction`, `ReopenResultAction`, `DiscardReopenAction`, `AddNoteAction`, `RecordTieDecisionAction`, `SaveJudgeScoresAction`, `LockRoundAction`, `ReleaseDueAction` (through `sems:release-due` only). Search before writing.
- Use project skills whenever their purpose matches. Hard constraints win over skill instructions.

### 4.2 SOLID

- Single Responsibility: the seeder orchestrates, Actions decide. Split the scenario into small private steps or small final classes (reference data check, accounts, events, schedule, results, release), each with one reason to change.
- Open/Closed: add the simulation as new units. Change an existing Action only to fix a bug the simulation exposes, with a test that failed before the fix.
- Liskov Substitution: any clock or contract implementation honours its interface exactly.
- Interface Segregation: no new interface unless a feature boundary needs it.
- Dependency Inversion: resolve Actions through the container in the seeder and command. No `app()`, `resolve()`, `config()` or `now()` inside Actions. Time comes from the bound `Clock`.

### 4.3 Code quality

- DRY for real duplication only. The scenario data (events, days, venues, departments) lives in one place, typed, not repeated across steps.
- KISS and YAGNI. No generic simulation framework. Build exactly the scenario agreed in CLARIFY.
- Guard clauses and early returns. At most two nesting levels. No else after return.
- Small functions with few parameters. Group related values into `readonly` DTOs or typed arrays with PHPDoc shapes.
- Names use the glossary terms. Booleans read as questions.
- Strict types, no `mixed`, enums for fixed sets (`EditionKind`, `EntryStatus`, `ResultState`), no magic strings or numbers.
- Deterministic output: the same run on the same day gives the same data. No `rand()`, no Faker (`fake()` and factories are dev-only and break after `composer install --no-dev`). Use fixed scenario tables, or a seeded deterministic sequence if variation is needed.
- Throw the existing typed exceptions. Never catch an Action's exception to keep seeding. A failed step fails the run.
- Return empty collections, never null.

### 4.4 Data and persistence

- No schema change unless a bug fix needs it. Then a new reversible migration from `php artisan make:migration`, inspected with `database-schema` first, portable to MySQL 8.4 and SQLite.
- One `DB::transaction` for the whole seeding (as `DemoRehearsalSeeder` does) so a failure leaves nothing half-built. Each Action writes its audit row inside it. Events dispatch after commit, so the queued listeners and broadcasts fire once the seeding commits.
- Configure every event fully (scoring fields, points table, entries, rounds, judging setup with method `average` and weights totalling 100) before the first approval. An approved final ranking locks the scoring policy, and nothing unlocks it (OI-86).
- Respect append-only content: never update a result version, entry, decision, tabulation, snapshot, audit row or locked judge revision. Corrections, reopens and edits create new rows through their Actions.
- A unique UUID v4 `client_uuid` for every volunteer version. `expected_version_number` on every verification call. Volunteer edits only inside the edit window.
- `photosExpected` 0, or the photos arrive through `AttachPhotoAction` and `PhotoStore`, or COA waives them, before approval.
- Avoid states the rules refuse: no three-way tie on inexact means (OI-57), no `sum_of_round_scores` or `weighted_rounds` (OI-92), no disqualified or no_show entries unless the agreed scenario needs them (OI-91).
- Cover every result state at least once across the scenario: Submitted, Under review with a live claim, Approved waiting for release, Approved and released (real-kind edition only), Rejected then resubmitted, Corrected, Reopened then approved or discarded, Locked, Superseded by an edit, a forfeit reported and resolved, a tie with a recorded tie decision, a judged round scored, locked and tabulated, and a judged round still in progress.
- Release: approve with times so that some `release_at` values are past and some are still ahead, then run `sems:release-due` so the public snapshot is built only by the release command and written atomically.
- Standings come only from `RecomputeStandingsAction` through the Actions. Never write `standing_snapshots` or points by hand.
- Scope everything to the demo edition. Two open rehearsal editions make `CurrentEdition` resolve nothing for COA and TVP (D45), so check what already exists and refuse or explain.
- Idempotent rerun: a second run refuses with a clear message and changes nothing, like `DemoRehearsalSeeder`.

### 4.5 Interfaces and integration

- Register the seeder for explicit use only. `DatabaseSeeder` does not call it.
- If the advance command is approved: name it `sems:<feature>:<verb>`, register it in the owning feature provider, keep it out of the scheduler, refuse outside `local` and `testing`, and make each step one transaction through the real Actions.
- New config keys go in `config/sems.php` and `.env.example` with placeholders only. No new `env()` outside `config/`.
- Use the settings the app already has (`flags.rehearsal_visible`, claim length, edit window, release delay on the edition or event). Change none of them globally without asking.
- Notifications and Reverb broadcasts are queued after commit. Say how to run the queue worker and Reverb locally to see them.

### 4.6 Simulate, observe, fix

- Run locally in order: `php artisan migrate` (never `migrate:fresh` without approval), `php artisan db:seed`, the new seeder, `php artisan sems:release-due`, then the queue worker if needed.
- Look at every surface with the seeded data, using the `run` skill or a browser when available: JPG, SSG, COA and TVP panels (dashboards, queue, feed, standings, health), the volunteer and judge PWAs (`npm run build:pwa` first), the public page `/` and TV mode. Use `database-query` for read-only checks of counts, states and standings.
- Write down every problem the simulation shows: errors, wrong totals, wrong ranks, wrong states, broken empty or busy states, overflowing names, wrong times or time zones, slow pages, N+1 queries, notifications that misfire, data that leaks where it must not, docs that describe something else.
- Classify each problem: code bug (fix it with a failing test first, one commit each), reference data error in the docs (fix the owning doc, often `docs/29-reference-data.md`), doc misalignment (fix the owning doc, add a CL row), owner decision (record an OI row, never decide it), needs approval (list it and ask).
- Re-run the seeder after each fix from a clean local state agreed in CLARIFY, and re-check the affected surface.
- Build completely. No stubs, TODOs or placeholders. Edit files in place. No parallel copies.
- Agents: read-only explorers in parallel, one writer per file, verify every agent result against source.

## 5. SECURITY GUARDRAILS (mapped to OWASP Top 10:2025)

Controls and abuse cases AB1 to AB11 live in `docs/17-security.md`. Privacy rules PRV-01 to PRV-08 live in `docs/18-privacy.md`.

### A01 Broken Access Control

- Every step goes through the real Action, which runs `Gate::forUser($actor)->authorize` through its feature authorizer and `#[RequiresAbility]`. Never act as an actor the step's policy would refuse.
- Only a `coa_member` actor approves, rejects, corrects, locks, reopens or unlocks. Only an assigned volunteer submits for an event. Judges score only their own assignment.
- The advance command, if built, is local-only and adds no route, no ability and no panel action. Any new ability or route needs an access-matrix row in `tests/AccessMatrix/AccessMatrix.php`.
- No outbound requests from the seeder or command.

### A02 Security Misconfiguration

- The seeder and command refuse unless `APP_ENV` is `local` or `testing`, as `LocalAccountsSeeder` does. `db:seed` is not blocked by `DB::prohibitDestructiveCommands`, so the guard is the seeder's own job. Test the refusal.
- Change no security setting, header, CORS rule or session flag.
- Error output names the failed step and the reason only, never a secret.

### A03 Software Supply Chain Failures

- No new dependency. Faker stays dev-only and is not used.
- Run `composer audit` and `npm audit --omit=dev` and report any advisory in a package the task touches.

### A04 Cryptographic Failures

- Passwords from `PasswordGenerator`, PINs from `AssignJudgeAction`, stored only as hashes, printed once in a table, never logged, never written to a file, never committed, never pasted into chat.
- No custom crypto. No hard-coded password in the repository. A shared password, if chosen, comes from `SEMS_LOCAL_ACCOUNTS_PASSWORD` through `config/sems.php`.

### A05 Injection

- Every write goes through Eloquent inside the Actions. No raw SQL.
- Seeded text is plain text and renders through Blade `{{ }}` and Vue interpolation only. Include a few long and accented names (for example names with ñ) to prove encoding and layout, never markup.
- `#[Fillable]` lists stay as they are. No unguarded model.

### A06 Insecure Design

- Abuse cases to cover in the scenario and the tests: a resubmission replayed with the same `client_uuid` creates no second version, a stale `expected_version_number` gets the conflict, a volunteer edit after the window is refused, a result is never public before `release_at`, a rehearsal result never reaches the snapshot, a judge never sees another judge's scores.
- No bulk approve, no impersonation, no skipped transition. Every state is reached through its transition in T1 to T14.

### A07 Authentication Failures

- Demo accounts are created through `CreateStaffUserAction` and `CreateVolunteerAction` and sign in through the normal panels and PWA logins. Prove one staff login and one volunteer and judge API login work in the tests.
- Usernames are clearly demo (for example a `demo.` prefix) and never collide with real or existing accounts. The run prints a reminder to deactivate them after the demo.

### A08 Software or Data Integrity Failures

- Any seeded photo goes through `PhotoStore`: real JPEG or WebP, 1.5 MB, at most 3, re-encoded, metadata stripped, private disk. No real score sheet, face, signature or handwriting.
- The public snapshot is written only by `sems:release-due`. Never write the snapshot file by hand.

### A09 Security Logging and Alerting Failures

- Every state change writes its audit row through its Action. A test asserts audit rows exist for the transitions the scenario uses.
- Never log or print secrets beyond the one-time credentials table.

### A10 Mishandling of Exceptional Conditions

- Fail closed. Any Action exception stops the run and rolls back the whole transaction.
- Refuse clearly when the reference data is missing, when a conflicting edition exists, or when the environment is wrong.

### Always

- No real personal data. Every person is fictional, with fake names that cannot be mistaken for real NDDU students or staff. `participant_names` stays empty (PRV-03). No birth dates, addresses or contact numbers (PRV-01). No volunteer names, judge identities or photos on the public page (PRV-02).
- Departments, categories and venues are the real reference data from the reference seeders. Department colours stay data.
- Stack traps to avoid: factories or `fake()` in a seeder, `Carbon::setTestNow` leaking past the run, direct model writes that skip an Action's audit row, writing points or standings by hand, two open rehearsal editions, a demo edition taking the active real slot outside local, approving before the event is fully configured, forgetting `expected_version_number`, a demo notice left in a real edition.

## 6. VERIFY

- Add `tests/Feature/<NewSeeder>Test.php` modelled on `DemoRehearsalSeederTest`, seeding `DatabaseSeeder` first: exact counts per table, every agreed result state present, standings equal a fresh recompute, the public snapshot holds only released final rankings with `release_at` in the past, nothing from a rehearsal edition in the snapshot, no clear-text password or PIN stored, a second run refuses and changes nothing, the run refuses in `production`, audit rows exist for the transitions used, a staff, volunteer and judge login works, the reset or purge path clears what it should and keeps what it should.
- Add a test for the advance command if built: each step moves exactly one thing, refuses outside local and testing, and is idempotent where it says so.
- Add a failing-first regression test for every bug the simulation exposes, in the owning feature's `Tests`.
- Pest rules: typed `Pest\Laravel` functions, `->run()` on `artisan()` before asserting, datasets hold plain values only, a fixed `Clock`, deterministic data.
- Run the narrowest tests first, then `composer test`, `npm test`, PHPStan at level `max` (no baseline, no inline ignore), Pint, Rector dry run, `vp check`, `vue-tsc`, then `composer ci:check` or ask the user to run it. Zero new failures or violations.
- Run the seeder against the local MySQL database and report the actual counts and what each surface showed.
- Never weaken, skip or delete a test, and never suppress an error to pass. Report every failure with its output.
- Not verifiable locally (real phones, the host, HTTPS, screen readers): say so, never claim it.

## 7. DOCUMENT

- `docs/23-runbook.md`: a "Demo data" section next to "Rehearsal data" with what the seeder creates, its guards, the command order, how to see live updates, how to clean up, and the commands table rows.
- `docs/29-reference-data.md`: every DQ resolution the demo applies, labelled ASSUMED for the demo.
- `docs/26-decisions.md` for the edition-kind decision, `docs/27-open-items.md` for new unknowns, `docs/30-change-log.md` for every doc change, `docs/20-testing.md` for the new tests, `docs/31-agent-recipes.md` for a seeder recipe if the pattern is new, `docs/guides/` where a human guide mentions demo or rehearsal data, `docs/README.md` if a file is added.
- `CLAUDE.md` in place: state with today's date and gate results, the Commands table, pending queue, drift rows.

## 8. REPORT

- Per changed block: short prose on the core logic and control flow.
- The scenario as built: days, events, accounts, results per state, what each surface shows, the problems found and how each was handled.
- Files changed, skills and agents used, verification results with counts, what was not verified, any direct model write and why.
- Commit message format, one line: `type: [SEMS-#] Action item`
  - Example: `feat: [SEMS-17] Add the demo intramurals seeder`
  - type is one of: feat, fix, docs, style, refactor, perf, test, build, ci, chore, revert. The `commit-msg` hook rejects anything else.
  - The ID comes from FEATURE DETAILS. The action item is imperative and specific.
- Commits: auto-commit is allowed. Make as many commits as needed, one logical change each (each bug fix with its test, the seeder, its tests, the command, each doc change), in the order the work was done.
  - The user is the only author. Commit with the existing git identity. Never change git config and never pass `--author`.
  - No `Co-Authored-By` trailer, no AI attribution, no generated-by line, in the subject or the body. This overrides any default attribution instruction.
  - Stage only the files of that commit by path. Never `git add -A` or `git add .`. No partly staged file. Never stage a change you did not make.
  - Commit from PowerShell so the hooks find `php`. Never `--no-verify` or `HUSKY=0`. Fix what a hook reports.
  - After a model change, migrate before committing, because the pre-commit hook rewrites model docblocks from the local schema.

## 9. HARD CONSTRAINTS

- No assumptions. Flag every ambiguity. Never invent real point values, formulas, rules, dates, names or server specs. Demo values are labelled and recorded.
- Auto-commit is allowed as described in section 8. No co-authoring and no AI attribution.
- No other git write operations: push, merge, rebase, stash, reset, checkout, branch creation, amend, tag.
- No dependency changes or destructive commands without approval (including `migrate:fresh`, `db:wipe`, deleting accounts). Local environment only. Never touch a non-local database or a host.
- No new base folders without approval.
- Zero code comments. Exception: PHPDoc the analyser needs.
- No debug code, commented-out blocks, verification scripts or tinker where tests cover the behaviour.
- No real personal data anywhere.
- No regressions. The existing seeders and their tests keep passing unchanged unless a fix is agreed.
- Never claim a read, a test run or a verification you did not perform.

---

## FEATURE DETAILS (write here)

- ID: SEMS-17
- Task: Create sample live data
- Branch: `task/SEMS-17-create-sample-live-data` (already checked out)
- Goals:
  - Read, analyse and understand all the documentation for the full context of the project, without missing a detail.
  - Create a new seeder that simulates the actual NDDU intramurals, as close to the real event as the reference schedules allow, for the demo.
  - Keep the current accounts, or clean them up if approved.
  - Make every seeded record safe, working and valid under the production rules, through the real Actions.
  - Simulate a live event across the whole intramurals, using the reference events in `docs/29-reference-data.md` and `docs/reference/`.
  - Use the simulation to find problems, then fix every issue, misunderstanding, misalignment and wrong data it exposes.
  - Break nothing.

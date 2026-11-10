# SEMS: FEATURE PROMPT (SEMS-34 Have a not publish option for verified results)

Scoring and Event Monitoring System (SEMS). Laravel 13 with four Filament 5 panels (`admin`, `organizer`, `tabulator`, `publication`), two Vue PWAs and one Inertia public page. The NDDU deployment labels the roles JPG, SSG, COA and TVP (branding, D55, D58). The general template is `docs/prompts/feature-prompt.md`. Run this from the repository root.

## 0. THE TICKET (read this first, it is the bulk of the task)

The owner's words, in short: "All I mean is for the verified results to have an option for COA to not post. Maybe when they verify a result there is a confirmation modal to not publish it, a checkbox or a button. The default should still be to publish. This is more on the tabulator side."

And: update the verification workflow in the Tabulator panel. The verify (approve) action opens a confirmation modal with an opt-out (checkbox or toggle) that lets the tabulator withhold the verified result from publication. The default stays "publish". The Organizer and Publication panels still see a withheld result as "Verified", with a distinct sub-status (badge or column) that tells "Published" from "Unpublished" verified results. Nothing unpublished ever reaches the public.

This is a small feature. Keep it small. Read, analyse and understand the documentation first, without missing a detail (section 1), so the small change lands in the right places.

### 0.1 What the code already gives you (verified 2026-11-10, re-check before relying on it)

- Approve is T4, approve revision is T10, correct and approve is T5 (`docs/11-verification-and-audit.md`). `ApproveResultAction` (`app/Features/Verification/Actions`) sets `release_at` through `Support/ReleaseAt::for($event)` and passes it to Submissions' `TransitionResultVersionAction` in `TransitionData`. `CorrectResultAction` does the same for T5.
- `result_versions.release_at` is nullable (`2026_10_10_000700_create_result_versions_table`), and `TransitionResultVersionAction` already writes `$input->releaseAt?->utc()`.
- The release query `EloquentReleasableResults::due` (`app/Features/Submissions/Models/Queries`) already requires `whereNotNull('release_at')`. So an approved final ranking with `release_at` null is never released by `sems:release-due` (`ReleaseDueAction`).
- `release_at` and `published_at` are lifecycle columns (`ResultVersion::LIFECYCLE_COLUMNS`, D26). Changing them later is allowed, content is not.
- Only final rankings (`round_id` null) are ever public (PUB-01). Round results are never released, so the option means nothing for them.
- Staff views: Tabulator `ReviewPage` (approve action at `approveAction()`), `ReviewQueuePage`, `EventLifecyclePage`. Organizer `ResultMonitor` resource. Publication `ResultFeed` resource and the widgets `UpcomingReleasesWidget`, `ReleaseStatusWidget`, `RecentResultsWidget` (base `app/Filament/Components/Widgets/UpcomingReleasesWidgetBase.php`). Columns come from `ResultVersionTableTrait` (`app/Features/Submissions/Models/Traits/Tables`) and the `SummaryTag` enum (`app/Features/Submissions/Support`, cases Submitted, UnderReview, Verified, Corrected, Rejected).
- D46: `CloseEditionAction` refuses to close a real edition while an official final ranking has no `published_at` (`EditionCloseGuard`).

### 0.2 Recommended design (confirm in CLARIFY, do not build past it)

- Withhold = approve with `release_at` null. No new column, no migration, unless reading the code proves one is needed. Then ask first.
- The approve modal (and the approve revision, correct and approve, and mark-entry-and-approve modals) shows a checkbox "Publish after the release delay", checked by default, only for a final-ranking version. Checked: exactly today's behaviour, byte for byte. Unchecked: the result is approved, counts in official and projected standings for staff, and gets no `release_at`.
- A tabulator-only action "Publish now" (or "Schedule release") on a withheld Approved or Locked final ranking sets `release_at`, so the next release run publishes it. Without it a withheld result can never be published and D46 blocks the edition from closing forever. It is part of the feature, not an extra.
- The withhold choice travels in the Action's input DTO (`ApproveResultData`, `CorrectResultData` and siblings) as a boolean with default publish. Filament and any API caller go through the same Action.
- Sub-status for staff: a Verified result reads "Verified" plus one of "Published" (`published_at` set), "Release at hh:mm" (`release_at` set, not yet published) or "Not published" (withheld). One source for that rule, used by every panel that lists results. Volunteers and the public see nothing new.
- Audit: the approve row records the withheld choice (`release_at` null in `after`, or a reason such as `withheld`). Publishing later writes its own audit row and a `verification_decisions` row if the transition table says so.

### 0.3 Things to decide in CLARIFY (ask, each with the default)

1. Storage: `release_at` null as the withheld marker. Default yes, no migration.
2. Which approve paths get the checkbox. Default all four in `ReviewPage`, final rankings only.
3. Publish later: `release_at` = now (TVP already saw it) or now plus the release delay. Default now.
4. Can a scheduled result be withheld again before it publishes, or a published one unpublished. Default no for both (YAGNI, public numbers never change silently, PUB-08).
5. D46: a withheld result keeps blocking the edition close, and the refusal names it. Default yes.
6. A correction or reopen revision of an already published result is withheld: the public keeps the last published numbers until it is published. Confirm in code how released standings treat the superseded published version, test it, and ask if the behaviour is not that.
7. Notifications: `ResultApproved` carries `releaseAt`. Withheld: notify with "not scheduled for publication" wording and no release time. Health release lag ignores withheld results (the query already does).
8. A new ability (for example `VerificationAbilities::PUBLISH`) for the publish-later action, tabulator only, in the access matrix. Default yes.
9. New D row, new transition or note in `docs/11`, glossary term "Withheld" or "Not published". Default: D59, glossary "Not published".

## 1. LOAD

- Read FEATURE DETAILS at the bottom first, then section 0.
- Read `CLAUDE.md` fully. Load state, pending queue, constraints, known bugs and drift. Its constraints are binding.
- Read every doc fully, every line: `docs/01` to `docs/31`, `docs/README.md`, `docs/guides/`, `PRODUCT.md`, `DESIGN.md`, `README.md`. Use parallel `Explore` agents by file range and say which reads an agent did. Must-read yourself: `02` (FR-VER, FR-PUB), `07`, `08`, `09`, `11`, `13`, `14`, `15`, `16`, `17`, `26`, `27`, `28`, `31`.
- Read the code fully before any edit: `app/Features/Verification`, `app/Features/Submissions` (Actions, DTOs, Enums, Queries, Support, table traits), `app/Features/PublicRanking/Actions/ReleaseDueAction.php`, `app/Features/Editions` close path, `app/Features/Notifications` listeners of `ResultApproved`, `app/Features/Health` release lag, `app/Filament/{Tabulator,Organizer,Publication}` and `app/Filament/Components/Widgets`, their tests, `tests/AccessMatrix`, `tests/Architecture/FeatureMap.php`.
- Grep every reach of `release_at`, `releaseAt`, `published_at`, `SummaryTag`, `ResultApproved`.
- Read `.ai/rules/index.md` if `.ai/rules` exists. It does not today.
- List all skills. Read fully every relevant one before use.
- Boost MCP: `search-docs` before Filament action, modal and form APIs, `database-schema` before any migration. If it fails to connect (drift 13), say so and read `vendor/filament`.
- Confirm the branch `feature/SEMS-34-have-a-not-publish-option-for-verified-results` with `git branch --show-current`. Check `git status`, leave changes you did not make untouched and report them.
- State the current project state in one sentence, with the `CLAUDE.md` state date and today's date.

## 2. CLARIFY (gate)

- Ask the section 0.3 questions that the code did not answer, plus anything new: scope, roles, inputs, data, interfaces, UI states, edge cases, abuse cases, security. Numbered, each with a recommended default.
- Ticket ID missing from FEATURE DETAILS: ask for it.
- Give a proposed approach, no code: files to edit, units to add, tests, docs, skills and agents, planned commits.
- STOP until answers or "use defaults".

## 3. PROJECT

- Stack: PHP 8.5 (floor 8.4), Laravel 13.35, Filament 5.10, Livewire 4.4, Inertia 3 with Vue 3.5 and TypeScript 5.9, Wayfinder 0.1, Sanctum 4.3, Reverb 1.12, Vite 8 with vite-plus 0.3 (`vp`: oxlint, oxfmt, Vitest), Tailwind 4.3, Pest 5.3, Larastan 3.13 on PHPStan 2.3 with strict rules, Pint, Rector 2.7, Husky 9. Local MySQL `sems`, SQLite in memory for tests. Exact versions: `CLAUDE.md` Stack.
- Key paths: `app/Features/<Feature>/{Actions,Api,Contracts,DTOs,Enums,Events,Exceptions,Models,Models/Queries,Models/Traits/{Forms,Tables,Infolists},Policies,Support,Tests}`, `app/Filament/{Admin,Organizer,Tabulator,Publication,Components}`, `app/Shared`, `database/{migrations,factories,seeders}`, `tests/{Architecture,AccessMatrix,Feature}`, `docs/`.
- Commands: test `composer test` (or `php artisan test --compact` if Composer's 300 s timeout stops it) | single `php artisan test --compact --filter=Name` or a file path | analyze `composer types:check` and `npm run types:check` | lint `composer lint:check`, `composer refactor:check`, `npm run check` | format `vendor/bin/pint --dirty --format agent` and `npm run check:fix` | full gate `composer ci:check` | audit `composer audit` and `npm audit --omit=dev`.
- Environment: Windows with Herd. Run `php`, `composer` and git commits from PowerShell. Redirect Composer script output to a file. Run `php artisan optimize:clear` before tests when config or routes are cached (cached config points the tests at the local MySQL).
- Conventions: `declare(strict_types=1)`, `final` classes, constructor promotion, explicit types, curly braces always. Actions `<Verb><Noun>Action` with one public `execute`. `readonly` DTOs. Enum cases TitleCase with snake_case values. Events past tense, `ShouldDispatchAfterCommit`. Errors RFC 9457 problem+json or a Filament notification. Times stored UTC, ISO 8601 with `+08:00` in responses, shown Asia/Manila (`DisplayTime`). Names from `docs/28-glossary.md`. Zero code comments. Next free ids read from the files (D59, OI-149, CL-283, change-log section S on 2026-11-10).
- Agents: `sems-explorer` for the reach of `release_at` and the status labels, `sems-backend` for the Actions, DTOs and abilities, `sems-filament` for the modals, badges and columns, `sems-tests` for Pest tests, `sems-docs` for docs and `CLAUDE.md`, `sems-gate` for the gates, `sems-reviewer` and `sems-security` on the final diff. One writer per file.
- Skills:
  - `laravel-best-practices`: Actions, DTOs, policies, any migration.
  - `testing-best-practices`: before writing any test.
  - `infer-conventions`: when a sibling file's pattern is unclear.
  - `tailwindcss-development`: only if a badge needs theme CSS.
  - `inertia-vue-development`, `wayfinder-development`: only if the public page or a PWA must change (expected: they do not).
  - `deploying-to-cloud`: does not apply (D20).

## 4. IMPLEMENT

### 4.1 Design first

- Restate acceptance criteria as testable checks before code, mapped to FR ids (FR-VER, FR-PUB), at least:
  - Approve with the default (checkbox checked) behaves exactly as today: same `release_at`, audit, decision, notification, standings.
  - Approve with the checkbox unchecked: state Approved, `release_at` null, official and projected standings include it, `sems:release-due` never publishes it, the public snapshot, `/board/standings.json` and `/api/v1/public/standings` never contain it.
  - The checkbox appears only for final-ranking versions and only to `tabulator`.
  - Organizer `ResultMonitor`, Publication `ResultFeed` and the publication widgets show "Verified" with "Not published", "Release at hh:mm" or "Published".
  - "Publish now" sets `release_at` on a withheld Approved or Locked final ranking, audited, and the next release run publishes it. Any other role gets 403, audited `auth.denied`.
  - D46 behaviour matches the CLARIFY answer.
- Place every responsibility in its layer:
  - Entry points: `ReviewPage` actions in `app/Filament/Tabulator/Pages` (modal form, checkbox, `PanelAccess::allows`, `PanelActor::current()`), the read-only tables and widgets in the Organizer and Publication panels. They translate and delegate only.
  - Validation: the Action input DTOs (`ApproveResultData` and siblings), backed by the existing `expected_version_number` check (`ConcurrencyGuard`).
  - Authorization: `#[RequiresAbility]` on the Action, `VerificationAuthorizer::authorize` (which audits a denial), policies and `PanelAccess` in the panel, `canAccessPanel` through `StaffPanel`, the access matrix.
  - Business logic: `ApproveResultAction`, `CorrectResultAction` and the new publish-later Action in `app/Features/Verification/Actions`, using `ReleaseAt` and Submissions' `TransitionResultVersionAction` (the public cross-feature write).
  - Persistence: `ResultVersion` lifecycle columns through `TransitionResultVersionAction` and `ResultVersionWriter`, `VersionAuditor`, `DecisionRecorder`.
  - Presentation: `ResultVersionTableTrait`, `SummaryTag` or a sibling enum, `UpcomingReleasesWidgetBase`.
- Reuse first: `ReleaseAt`, `TransitionResultVersionAction`, `TransitionData`, `ConcurrencyGuard`, `Subjects::lockedVersion`, `DecisionRecorder`, `AuditRecorder`, `Clock`, `SummaryTag`, `DisplayTime`, `performAndNotify` in `ReviewPage`. Search before writing.
- Use project skills whenever their purpose matches. Hard constraints win over skill instructions.

### 4.2 SOLID

- Single Responsibility: each class, module and function has one reason to change. Entry points stay thin: parse, authorize, delegate, respond. The withhold rule lives in the Action, never in `ReviewPage`, a table trait or the model.
- Open/Closed: add the withhold flag and the publish-later Action as new units or extension points. The default path keeps today's behaviour unchanged.
- Liskov Substitution: subtypes honour parent contracts. `ReleasableResults` and `EditionCloseGuard` implementations keep their contracts. No narrowed inputs, widened outputs, surprise exceptions or empty overrides.
- Interface Segregation: small, role-specific contracts. No consumer depends on methods it does not call. A new contract only if a feature boundary needs it.
- Dependency Inversion: inject through the Laravel container (constructor injection, feature provider bindings). No `app()`, `resolve()`, `config()` or domain facades inside Actions and engines. Time from `Clock`.

### 4.3 Code quality

- DRY: one authoritative source for "withheld", "scheduled" and "published". Every panel reads the same rule. Extract real duplication. Leave coincidental similarity alone.
- KISS and YAGNI: a nullable `release_at` and a checkbox. No new state, no unpublish, no per-edition default, no bulk publish (FR-VER-013 forbids bulk approve).
- Guard clauses and early returns. Max two nesting levels. No else after return.
- Small functions with one purpose and few parameters. Group related parameters into a typed DTO.
- Names reveal intent and use domain terms. Booleans read as questions (`shouldPublish`, `isWithheld`). No unclear abbreviations.
- Strict typing: declared parameter and return types, no `mixed`, enums for fixed sets, no magic strings or numbers.
- Prefer immutable values (`CarbonImmutable`, `readonly` DTOs). Keep side effects at the edges. Separate commands from queries.
- Talk only to direct collaborators. No long call chains through other objects.
- Errors: specific typed exceptions (for example publishing a version that is not a withheld Approved or Locked final ranking), converted to problem+json or a Filament notification at the boundary. Never swallow.
- Return empty collections, never null. Make optional values explicit (`?CarbonImmutable $releaseAt`).

### 4.4 Data and persistence

- Expected: no schema change. If one is needed: new reversible migration through `php artisan make:migration`, never edit an applied one, inspect with `database-schema` first, MySQL 8.4 and SQLite, ask first.
- Back every validation rule with a storage constraint: unique, foreign key, not null, check.
- Index columns used in lookups, joins and sorting (`release_at, published_at` is already indexed).
- No per-item queries in loops. Eager load relations. Select only needed columns. Paginate every list (25 default, 100 max, cursor for feeds).
- One `DB::transaction` per write, with the audit row and the decision row in it, under the version row lock (ADR-42). Events dispatch after commit. Publish-later is idempotent: a second call on an already scheduled or published version changes nothing or answers 409, never moves `release_at` twice.
- Result content stays append-only (D26). Only `release_at` moves. Standings are recomputed, never edited. Store time in UTC.

### 4.5 Interfaces and integration

- Match existing response shapes, status codes and problem types exactly. The volunteer and judge API and the public JSON do not change. A withheld result reads "Approved" to the volunteer as today.
- Keep public interfaces backward compatible. A DTO flag gets a default that keeps current callers on "publish". Ask before any breaking change.
- Wire every integration point: the modal forms in `ReviewPage`, the new action's visibility, the ability in `VerificationAbilities` and the role map, the access-matrix dataset, the Organizer and Publication columns, badges and filters, the widgets, `ResultApproved` listeners and notification copy, Health release lag, the edition close guard, `EventLifecyclePage` stages.
- New config keys go in `.env.example` with placeholder values only, read through `config/sems.php`. None expected.
- No external calls. Cache only with a defined invalidation rule. None expected.

### 4.6 Completion

- Build the feature completely, end to end. No stubs, TODOs or placeholders.
- Edit files in place. No duplicate or parallel files. New files only inside the established structure.
- Refactor only what the feature needs. A bug the work finds gets a failing-first test and its own commit, or an OI row when it needs an owner decision.
- Agents: use the project agents by name. Read-only explorers in parallel. One writer per file. Verify every agent result against source.

## 5. SECURITY GUARDRAILS (mapped to OWASP Top 10:2025)

Controls and abuse cases live in `docs/17-security.md`. Read it first.

### A01 Broken Access Control

- Deny by default. Authorize every entry point server-side: policies, `canAccessPanel`, `PanelAccess`, `#[RequiresAbility]` and `Gate::forUser($actor)->authorize` (through `VerificationAuthorizer`) inside every privileged Action.
- Check ownership and scope on every record: the version belongs to an event of the current edition, is a final ranking, and is in an allowed state. Never trust a client-supplied id, flag or role.
- Only `tabulator` withholds or publishes. The checkbox hidden in the UI is not a control: a forged Livewire call from `organizer`, `publication`, `admin` or `super_admin` is refused and audited. Verification routes stay unreachable with PWA tokens. Extend the access-matrix dataset.
- No outbound requests from user input.

### A02 Security Misconfiguration

- Debug off outside local. The secure default is "publish", so an absent or malformed flag never withholds silently and never publishes early.
- Keep the security headers, CSP and `config/cors.php` (no allowed origin) unchanged.
- Minimal error detail in problem+json and Filament notifications. Full detail to logs only.

### A03 Software Supply Chain Failures

- No new dependency. Respect both lockfiles. Run `composer audit` and `npm audit --omit=dev` and report any advisory in a package the feature touches (drift 36 lists the known ones).

### A04 Cryptographic Failures

- Nothing cryptographic changes. Laravel hashing and `Crypt` only if ever needed. Secrets from the environment only.

### A05 Injection

- Eloquent and bindings only. No string-built queries.
- Encode all output. Badge labels and times never pass through `{!! !!}`, `v-html` or `->html()`.
- Never pass user input to shell commands, file paths, templates or headers.
- Keep explicit `$fillable` lists. The flag never reaches a mass assignment.
- Validate the flag on the server as a strict boolean in the DTO, and `expected_version_number` as today.

### A06 Insecure Design

- Abuse cases to test: a non-tabulator approving with the flag, a forged publish call on a round result, a rejected, superseded, submitted or already published version, a version of another edition or a rehearsal edition, a replayed publish, two tabulators publishing at once, a withheld result leaking through the release run, the snapshot, the republish after a team change (`RepublishSnapshotAction`), the Reverb broadcast or the public API, skipping straight from withheld to published without a tabulator.
- Enforce the valid state transitions server-side under the row lock.
- No bulk publish. Keep the existing rate limiters.

### A07 Authentication Failures

- Use the existing Filament login (`SemsLogin`) and session only.
- CSRF through Laravel's session middleware and Livewire on every panel action.
- No change to sign-in, sessions or tokens.

### A08 Software or Data Integrity Failures

- No uploads change. Never `unserialize` untrusted data. The public snapshot is built only by the release command (and the D52 republish from released standings), never from a withheld version.

### A09 Security Logging and Alerting Failures

- Audit every withhold, every publish-later and every denied attempt, with actor, subject, before, after and reason, in the same transaction (AUD-01, AUD-04).
- Never log secrets, tokens, PINs, passwords or needless personal data.

### A10 Mishandling of Exceptional Conditions

- Fail closed. An error never publishes a withheld result and never skips the authorization or the state check.
- Roll back partial writes. No swallowed exceptions.
- Handle a missing version, a stale `expected_version_number` (409) and an edition with no active release explicitly.

### Always

- Collect and expose only the data the feature needs. No personal data, judge identities, volunteer names or photos on the public page.
- Keep secrets out of code, logs, errors and responses.
- Stack traps to avoid: a Filament action without an authorization check, the rule placed in `ReviewPage` instead of the Action, a Livewire public property that trusts the checkbox state, a `release_at` set outside `TransitionResultVersionAction`, a query that treats null `release_at` as "due", a cross-feature model import (arch tests), a stale route or config cache hiding a broken test.

## 6. VERIFY

- Tests first for each new behaviour, in `app/Features/Verification/Tests`, `app/Features/Submissions/Tests`, `app/Filament/{Tabulator,Organizer,Publication}/Tests`, `tests/AccessMatrix` and one end-to-end case in `tests/Feature` (withheld, release run publishes nothing, publish now, release run publishes it). Cover happy path, edge cases, invalid input, unauthorized access, the A06 abuse cases, failure paths. Deterministic only: fixed `Clock`, factories.
- Pest rules: typed `Pest\Laravel` functions, `->run()` on `artisan()` before asserting.
- Run the narrowest tests first, then `php artisan test --compact`, PHPStan at level `max` (no baseline, no inline ignore), Pint, Rector dry run, `vp check`, `npm run types:check`, and at the end `composer ci:check` as one command. Zero new failures or violations.
- Never weaken, skip or delete a test, never suppress an error to pass. Report every failure with its output and say plainly what was not seen in a browser.

## 7. DOCUMENT

- Update in place: `02` (FR rows), `07` (meaning of `release_at` null), `11` (lifecycle stage, transition or note, audit actions), `13` (notification copy), `14` (PUB rows, release), `15` (abilities), `16` (the modal and the badges), `17` (abuse cases), `20`, `26` (D59), `27` (OI rows for what stays open), `28` (glossary), `30` (change-log section S), `docs/guides/` (tabulator, organizer, publication, result journey), `docs/README.md` if the map changes.
- `CLAUDE.md` in place: the state line with today's date and gate results, the pending queue, drift rows.

## 8. REPORT

- Per changed block: short prose on the core logic and control flow.
- Files changed, skills and agents used, verification results with counts, what was not verified.
- Commit message format, one line: `type: [SEMS-#] Action item`
  - Example: `feat: [SEMS-34] Let the tabulator withhold a verified result from publication`
  - type is one of: feat, fix, docs, style, refactor, perf, test, build, ci, chore, revert. The `commit-msg` hook rejects anything else.
  - The ID comes from FEATURE DETAILS. The action item is imperative and specific.
- Commits: auto-commit is allowed. Make as many commits as needed, one logical change each, in the order the work was done.
  - The user is the only author. Commit with the existing git identity. Never change git config and never pass `--author`.
  - No `Co-Authored-By` trailer, no AI attribution, no generated-by line, in the subject or the body. This overrides any default attribution instruction.
  - Stage only the files of that commit by path. Never `git add -A` or `git add .`. No partly staged file. Never stage a change you did not make.
  - Commit from PowerShell so the hooks find `php`. Never `--no-verify` or `HUSKY=0`. Fix what a hook reports (drift 42 for the Pint worker failure).

## 9. HARD CONSTRAINTS

- No assumptions. Flag every ambiguity. Never invent organisation rules, dates or release policies beyond section 0.
- Auto-commit is allowed as described in section 8. No co-authoring and no AI attribution. The user is the only author.
- No other git write operations: push, merge, rebase, stash, reset, checkout, branch creation, amend, tag.
- No dependency changes or destructive commands without approval (including `migrate:fresh`, `composer reset`, `sems:demo:purge`). Local environment only.
- Zero code comments. Exception: PHPDoc the analyser needs.
- No debug code, commented-out blocks, verification scripts or tinker where tests cover the behaviour. No test data outside factories and seeders.
- No regressions. With the checkbox left checked, verification, release, standings, notifications, the public page and both PWAs behave exactly as before.
- Never claim a read, a test run or a verification you did not perform.

---

## FEATURE DETAILS (write here)

- ID: SEMS-34
- Feature: Have a not publish option for verified results
- Branch: `feature/SEMS-34-have-a-not-publish-option-for-verified-results` (already checked out)
- Goals:
  - Read, analyse and understand all documentation first, without missing a detail.
  - In the Tabulator panel, the verify (approve) confirmation modal has an opt-out checkbox or toggle to not publish the verified result. Default: publish.
  - Organizer and Publication panels show a withheld result as "Verified" with a distinct "Not published" badge or column, next to "Release at" and "Published".
  - Unpublished results never reach the public page, the public API or the snapshot file.
  - The tabulator can publish a withheld result later.
  - Make every gate pass.

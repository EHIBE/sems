# SEMS: FEATURE PROMPT (SEMS-19 Fix colour grading)

Scoring and Event Monitoring System for NDDU Intramurals 2026. JPG builds it. SSG, COA and TVP use it. This prompt makes a department's colours and names, saved in the SSG panel, show at once on every staff screen and on the public page, without waiting for the next release. The general template is `docs/prompts/feature-prompt.md`. Run this from the repository root.

## 0. THE BUG (read this first, it is the bulk of the task)

What the owner saw: in SSG, Departments, CHS was changed from white to blue. The save worked. The SSG dashboard and the public site still showed CHS white.

Why (investigated on 2026-11-02, re-check every claim against the code before relying on it):
- `SaveDepartmentAction` (`app/Features/Directory/Actions/SaveDepartmentAction.php`) saves `code`, `name`, `team_name`, `color_fill`, `color_text` and `color_outline` and writes an audit row (`AuditAction::DirectoryUpdated`). It does nothing else. Screens that read the department row directly (the department list, event entry lists) show the new colour at once.
- Staff standings copy the department identity in. `RecomputeStandingsAction` loads departments through `StandingsInputLoader`, `ComputeStandings` puts the colours on every `StandingRowData`, and `StandingsSnapshotCodec` stores them in `standing_snapshots`. The COA, SSG and TVP standings pages, `StandingsByDepartmentChart` and `StandingsPreviewWidget` read that stored copy. It changes only at the next recompute: a COA approval, the COA "Recompute standings" button, or a save on the Overall scoring or tie-break pages (SEMS-18).
- `StandingsInputHasher` already includes `code`, `name`, `team_name` and the three colours in `inputs_hash`. A recompute after a department change therefore writes a new `standing_snapshots` row. Confirm this with a test.
- The public page copies them again. `ReleaseDueAction` recomputes the released view and `SnapshotPublisher::store` writes `standings[].department` (`code`, `name`, `team_name`, `colors` with `fill`, `text`, `outline`) into `published_snapshots` and the snapshot file. The public page, TV mode, `/board/standings.json` and `/api/v1/public/standings` read only that document (`Leaderboard.vue`, `TeamChip.vue`, `colors.ts` `stripePaint`). When nothing is due, `ReleaseDueAction` calls `RewriteSnapshotFileAction`, which rewrites the existing document unchanged.

What the owner wants (binding):
- "YEAH PLEASE THE COLOR SHOULD CHANGE." A saved department change (colours, name, team name, code) shows at once on every staff dashboard, standings page and widget, and on the public page and TV mode, without waiting for `sems:release-due` to release a new result.
- Saving a department triggers a standings recompute, the same way SEMS-18 made tie-break and overall scoring saves trigger one.
- Saving a department also republishes the public snapshot right away, so the public page shows the new identity. This relaxes the rule "the public snapshot is rebuilt only by the release command" (`CLAUDE.md` Data constraints, `docs/14-public-ranking.md`). Record the relaxed rule as a new decision row and update every place that states the old rule.
- Keep architectural integrity: the republish releases nothing new. It carries exactly the results already published, with only the department identity refreshed.

Boundaries that shape the fix (from `tests/Architecture/FeatureMap.php`):
- `Directory` depends on no feature, so `SaveDepartmentAction` must not import Standings or PublicRanking. Calling `RecomputeStandingsAction` from it directly fails the architecture tests.
- `Standings` depends on Submissions, Events, Editions and Scoring, not Directory. `PublicRanking` depends on Standings, Submissions, Editions, Settings and Audit, not Directory. `Events` depends on Directory.
- SEMS-18 precedent: `Editions\Contracts\StandingsRefresh` is a contract in the lower feature, bound to `Standings\Support\RecomputeAfterScoringChange` in the higher one (a null-default contract rebound by a higher feature, FEA-12). Follow this pattern unless CLARIFY picks another.

## 1. LOAD

- Read FEATURE DETAILS at the bottom first, then section 0.
- Read `CLAUDE.md` fully. Load state, pending queue, constraints, known bugs and drift. Its constraints are binding and win over this prompt where they are stricter, except the snapshot rule the owner relaxed in section 0, which needs a decision row.
- Read every doc fully, every line: the numbered files `docs/01` to `docs/31`, `docs/README.md`, every file in `docs/guides/`, `PRODUCT.md`, `DESIGN.md`, `README.md`. Use parallel `Explore` agents split by file range, then read yourself every file you will edit or depend on. Never claim a read an agent did without saying so. Must-read: `docs/04-architecture.md`, `docs/05-feature-map.md`, `docs/07-data-model.md` (`departments`, `standing_snapshots`, `published_snapshots`), `docs/09-scoring-rules.md` (determinism and recalculation), `docs/14-public-ranking.md` (purpose and rules, release process, snapshot content, caching), `docs/12-realtime-and-offline-sync.md`, `docs/13-notifications.md`, `docs/15-roles-and-permissions.md`, `docs/17-security.md`, `docs/25-adrs.md` and `docs/26-decisions.md` (every row about the public snapshot and release), `docs/29-reference-data.md` (department colours), `docs/guides/role-ssg.md`, `docs/guides/result-journey.md`.
- Read the code fully before any edit:
  - Directory: `Actions/SaveDepartmentAction.php`, `DTOs/{DepartmentData,SaveDepartmentData}.php`, `Models/Department.php`, `Policies/DirectoryAccess.php`, `Providers/DirectoryFeatureProvider.php`, `Filament/Ssg/Resources/DepartmentResource` and its pages, and the feature's tests. Check whether categories have the same gap (`SaveCategoryAction`, category names in `recent[]` and in the weights hash).
  - Standings: `Actions/RecomputeStandingsAction.php`, `Support/{RecomputeAfterScoringChange,StandingsInputLoader,StandingsInputHasher,StandingsSnapshotCodec}.php`, `Filament/{Coa,Ssg,Tvp,Support}`, `Providers`, tests.
  - Editions: `Contracts/StandingsRefresh.php`, `Actions/{SaveTieBreakRulesAction,SaveOverallScoringAction}.php`, `Contracts/CurrentEdition.php`, `EloquentCurrentEdition`.
  - PublicRanking: `Actions/{ReleaseDueAction,RewriteSnapshotFileAction,FinalizeClosedEditionAction,ShowPublishedSnapshotAction,ServeBoardSnapshotAction}.php`, `Actions/Engines/SnapshotBuilder.php`, `Support/{SnapshotPublisher,SnapshotDelivery,SnapshotFile,SnapshotJson,SnapshotResponder,PublicSnapshotSettings}.php`, `Models/Queries/PublicSnapshotLocator.php`, the public controllers, `Console/ReleaseDueCommand.php`, tests.
  - Notifications and broadcasting: every listener of `ReleaseCompleted` and `StandingsRecomputed`, `routes/channels.php`.
  - Frontend: `resources/js/pages/Ranking.vue`, `resources/js/components/public/{Leaderboard,TeamChip,RecentResults,TrackArt}.vue`, `colors.ts`, `snapshot.ts`, `useSnapshotPolling.ts` and their tests.
  - `tests/Architecture/FeatureMap.php`, `tests/AccessMatrix/AccessMatrix.php`, `tests/Feature/EndToEndTest.php`, `database/seeders/DepartmentSeeder.php`.
- Docs and code disagree: code wins for what exists, docs win for intent. Report the difference and record it in the drift list of `CLAUDE.md`.
- Read `.ai/rules/index.md` and every matching rule file if `.ai/rules` exists. It does not exist today.
- List all available skills. Read fully every skill relevant to the task before using it.
- Laravel Boost MCP: `search-docs` before any Laravel, Filament or Livewire API, `database-query` for read-only checks of the local data. If it fails to connect (drift 13), say so and fall back to `vendor/` source.
- Work on the checked-out branch. Confirm it with `git branch --show-current` (expected `bug/SEMS-19-fix-color-grading`) and `git log --oneline main..HEAD`. Check `git status` and leave any change you did not make unstaged and untouched, and report it.
- State the current project state in one sentence, with the date of the `CLAUDE.md` state line and today's date.

## 2. CLARIFY (gate)

Ask numbered questions, each with a recommended default. Skip what the files answer:

1. Wiring across the boundary. Recommended: a contract in Directory (for example `Directory\Contracts\DirectoryChangeFollowUp` with `afterDepartmentChange(): void`) with a null default bound in `DirectoryFeatureProvider`, rebound in a higher feature that may reach both Standings and PublicRanking. PublicRanking reaches Standings, so its implementation can recompute and republish, but it needs a new edge PublicRanking to Directory (Contracts only) in `FeatureMap.php`, which needs approval and a decision row. Alternatives: a `DepartmentUpdated` domain event in `Directory\Events` with listeners (needs the same edge or an `EVENT_LISTENERS` change), or calling the follow-up from the Filament page (rejected: Filament and the API must call the same Action and pages stay thin).
2. Same transaction or after commit. Recommended: recompute inside the department save transaction, as SEMS-18 does, so a failed recompute rolls the save back. Republish the public snapshot in the same transaction through `SnapshotPublisher`, so the row and the file move together, with the file write following its existing atomic rename path.
3. Which editions recompute. Departments are global (`docs/07-data-model.md`). Recommended: every edition that is not closed (real, rehearsal and demo), official and projected views. Closed editions and their `final` snapshot never change, because they are the historical record. Ask whether a closed edition's standings should show the new colours.
4. Which edition republishes. Recommended: only the current public edition (the active real one, as `ReleaseDueAction` resolves it), and only when it already has a published snapshot. Never a rehearsal edition. No published snapshot yet: nothing to republish.
5. What a republish contains. Recommended: a new `published_snapshots` version (version plus 1, new `generated_at`, new ETag) built from the released view recomputed with exactly the versions already published, so no result with a future `release_at` and no unreleased version can appear. `recent[]`, `corrected` and `previous_ranks` stay as they were. A test proves the released set is identical before and after.
6. Notifications and broadcasts on a republish. Recommended: no "results released" notification and no `ReleaseCompleted`-driven message to TVP, because nothing new was released. Only the signal the public page needs to refetch (its polling and ETag already handle it). Ask whether TVP wants a quiet note.
7. Which fields trigger it. Recommended: any change to `code`, `name`, `team_name`, `color_fill`, `color_text` or `color_outline`. A save with no change triggers nothing (the Action already returns early on no dirty fields). A new department triggers a recompute only if it can appear in standings.
8. Categories. A renamed category has the same gap (`recent[].category`, the weights hash). Recommended: fix it the same way in this ticket, since it is the same bug. Alternative: record it as an OI row only.
9. Audit. Recommended: keep the `DirectoryUpdated` row, and let the recompute and the republish write their own existing audit rows with actor and reason (for example "department identity changed"). No secrets, no personal data.
10. Rate and cost. Recommended: no throttle, because SSG saves departments rarely and five departments are fixed (D2). Record the measured recompute time in the report.
11. Local data. Recommended: after the fix, check on the local MySQL `sems` that CHS shows its saved colour on the SSG dashboard and the public page. Run only non-destructive commands.

- Ticket ID missing from FEATURE DETAILS: ask for it.
- Never invent colours, names or rules. Department colours are data owned by SSG.
- Any change that needs approval (the new feature edge, a new decision relaxing the snapshot rule, a dependency, a destructive command, a breaking snapshot or API change): list it and ask.
- Give a proposed approach, no code: the wiring, files to add and edit, the decision row, the tests, the docs, the skills and agents, the planned commits.
- STOP until answers or "use defaults".

## 3. PROJECT

- Stack: PHP 8.5 target (floor 8.4), Laravel 13.35, Filament 5.10 panels, Livewire 4.4, Inertia 3 with Vue 3.5 and TypeScript 5.9, Wayfinder 0.1, Sanctum 4.3, Reverb 1.12, Vite 8 with vite-plus 0.3 (`vp`: oxlint, oxfmt, Vitest), Tailwind 4.3, Pest 5.3, Larastan 3.13 on PHPStan 2.3 with strict rules, Pint, Rector 2.7, Husky 9. MySQL 8.4 in production, local MySQL `sems`, SQLite in memory for tests. Queue, cache and sessions on the `database` driver. Exact versions: `CLAUDE.md` Stack and `docs/06-tech-stack.md`.
- Key paths: `app/Features/{Directory,Standings,PublicRanking,Editions}/{Actions,Actions/Engines,Contracts,DTOs,Events,Exceptions,Filament/<Panel>,Models,Models/Queries,Policies,Providers,Support,Tests/{Unit,Feature,Support}}`, `app/Shared/{Audit,Authorization,Support}`, `resources/js/components/public`, `tests/{Architecture,AccessMatrix,Feature}`, `docs/`, `docs/guides/`, `docs/prompts/`.
- Commands: test `composer test` (or `php artisan test --compact` if Composer's 300 s timeout stops it) | single `php artisan test --compact --filter=Name` or a file path | analyze `composer types:check` and `npm run types:check` | lint `composer lint:check`, `composer refactor:check` and `npm run check` | format `vendor/bin/pint --dirty --format agent` and `npm run check:fix` | frontend tests `npm test` | full gate `composer ci:check` | audit `composer audit` and `npm audit --omit=dev` | release `php artisan sems:release-due`.
- Environment: Windows with Herd. Run `php`, `composer`, `artisan` and git commits from PowerShell. Composer scripts hang when piped, so redirect their output to a file. Herd serves `scoring-and-event-monitoring-system.test`.
- Conventions: `declare(strict_types=1)`, `final` classes, constructor promotion, explicit types, curly braces always. Actions are `<Verb><Noun>Action` with one public `execute`. Contracts in `Contracts`, implementations in the higher feature's `Support` or `Models/Queries`, bound in its provider. Events past tense with `ShouldDispatchAfterCommit`. `readonly` DTOs. Enum cases TitleCase with snake_case values. Times stored UTC, shown Asia/Manila. Zero code comments. Doc IDs stable, next free ids from the files (D52, OI-103, CL-191, change-log section O at the time of writing, re-check).
- Agents: `Explore` for parallel read-only reading, `Plan` for the implementation plan, `general-purpose` for multi-step research, `impeccable-finish-reviewer` if a screen's look changes.
- Skills:
  - `laravel-best-practices`: the Action, contract, binding, transaction.
  - `testing-best-practices`: before writing any test.
  - `inertia-vue-development` and `tailwindcss-development`: only if the public page code changes.
  - `run`: launch the app and confirm the colour on the dashboard and the public page.
  - `code-review` and `security-review`: review the branch diff before the final report.
  - `simplify`: quality pass on changed code.
  - `deploying-to-cloud`: does not apply (D20).

## 4. IMPLEMENT

### 4.1 Design first

- Restate acceptance criteria as testable checks before code, mapped to ids (FR-SCR-010, FR-SET-008, the public ranking rules in `docs/14-public-ranking.md`, the new decision). At least:
  - After SSG saves a department colour, the next read of the COA, SSG and TVP standings pages, `StandingsByDepartmentChart` and `StandingsPreviewWidget` shows the new colour, with no COA action.
  - After the same save, `published_snapshots` for the current public edition has a new version whose `standings[].department` carries the new colours and names, the snapshot file matches it, and the board and API serve it with a new ETag.
  - The republished document has the same released results, ranks, points, `recent[]` and corrections as before. No version whose `release_at` is in the future and no unapproved version appears.
  - A rehearsal edition is recomputed but never published. A closed edition and its final snapshot do not change unless CLARIFY says otherwise.
  - A save with no changed field writes no audit row, no standings row and no snapshot.
  - A failure in the recompute or the republish rolls back the department save and reports a clear error.
- Place every responsibility in its layer:
  - Entry point: `DepartmentResource` pages stay thin and call `SaveDepartmentAction` only.
  - Validation: `SaveDepartmentData` and the Filament form rules, unchanged unless a gap is found.
  - Authorization: `DirectoryAccess::authorizeManagement` and `#[RequiresAbility(DirectoryAccess::MANAGE_ABILITY)]` stay. The follow-up runs as `ActorData::system()` (as `RecomputeAfterScoringChange` does), after the actor was authorized.
  - Business logic: `SaveDepartmentAction` calls the Directory contract after a real change, inside its transaction. The higher feature's implementation calls `RecomputeStandingsAction` for the agreed editions and a new PublicRanking Action (for example `RepublishSnapshotAction`) for the public edition.
  - Republish: reuse `SnapshotPublisher::store` and the released-view recompute. Build only from versions already published. Never call `ReleaseDueAction` to force it, because that releases due results as a side effect.
  - Persistence: no schema change expected. If one is needed, a new reversible migration.
  - Presentation: unchanged. The pages already read the stored copy, which is now fresh.
- Reuse existing units first: `StandingsRefresh` and `RecomputeAfterScoringChange` as the pattern, `RecomputeStandingsAction`, `SnapshotPublisher`, `PublicSnapshotLocator`, `CurrentEdition`, `AuditRecorder`, `Clock`, the Directory, Standings and PublicRanking test builders and factories. Search before writing.
- Use project skills whenever their purpose matches. Hard constraints win over skill instructions.

### 4.2 SOLID

- Single Responsibility: Directory saves and announces a change. Standings recomputes. PublicRanking republishes. Each piece has one reason to change.
- Open/Closed: add the follow-up through a contract and a binding. Do not change how results are released.
- Liskov Substitution: the null default and the real implementation honour the same contract with no surprise exceptions.
- Interface Segregation: one small contract with one method for department changes (and one for category changes if CLARIFY includes them).
- Dependency Inversion: constructor injection and provider bindings. No `app()`, `resolve()`, `config()` or `now()` inside Actions. Time from `Clock`.

### 4.3 Code quality

- DRY for real duplication only. One place decides which editions recompute and which one republishes.
- KISS and YAGNI. No generic cache-invalidation framework. Refresh exactly what shows department identity.
- Guard clauses and early returns. At most two nesting levels. No else after return.
- Small functions with few parameters. Typed DTOs for anything passed across features.
- Names use the glossary terms (department, edition, standings, public snapshot, release). Booleans read as questions.
- Strict types: no `mixed`, enums for fixed sets, no magic strings or numbers.
- Throw typed exceptions that implement `ProvidesProblem`. Convert to a Filament notification at the boundary. Never swallow.
- Return empty collections, never null.

### 4.4 Data and persistence

- One `DB::transaction` for the save, the recompute and the republish, with each audit row inside it. Events dispatch after commit.
- Standings are recomputed, never edited. `standing_snapshots`, `published_snapshots` and audit rows stay append-only. A recompute with an unchanged `inputs_hash` writes no row.
- The republished snapshot is written through the existing atomic file path and gets a new version. Old versions stay.
- Scope every query by edition. Rehearsal editions never reach the public snapshot. Closed editions keep their final snapshot.
- No per-edition queries inside loops beyond the small, fixed set of open editions. Load departments once.
- Lock what the release path locks, so a release running at the same moment cannot interleave with a republish and lose a version.

### 4.5 Interfaces and integration

- Keep `/api/v1/public/standings`, `/board/standings.json` and the Inertia props unchanged in shape. Only values change.
- Wire every point: the Directory contract and its null binding, the higher feature's implementation and binding, the new edge in `FeatureMap.php` if approved, the republish Action, the audit actions, and the access-matrix dataset if any ability or route is added (none expected).
- No new `env()` and no new config key unless needed.
- The public page picks up the new version through its existing polling and ETag. Check that TV mode and the race-in animation do not replay as if a new result was released.

### 4.6 Completion

- Build the fix completely, end to end. No stubs, TODOs or placeholders.
- Edit files in place. No parallel copies. New files only inside the established structure.
- Fix every related bug, inconsistency and misalignment found on the way, each with a failing-first test and its own commit. Record what needs an owner decision as an OI row.
- Agents: read-only explorers in parallel, one writer per file, verify every agent result against source.

## 5. SECURITY GUARDRAILS (mapped to OWASP Top 10:2025)

Controls and abuse cases AB1 to AB11 live in `docs/17-security.md`.

### A01 Broken Access Control

- Deny by default. Only the roles `DirectoryAccess` already allows save departments. The follow-up runs only after that check, as the system actor, and adds no route, ability or panel action.
- A forged Livewire call on the department pages still goes through `SaveDepartmentAction` and its policy. Test it.
- No outbound requests.

### A02 Security Misconfiguration

- Change no header, CORS rule, CSP or session setting. Error detail stays minimal in Filament notifications.

### A03 Software Supply Chain Failures

- No new dependency. Run `composer audit` and `npm audit --omit=dev` and report any advisory in a package the fix touches.

### A04 Cryptographic Failures

- No secrets here. Keep `inputs_hash` and the ETag on the existing SHA-256 helpers.

### A05 Injection

- Eloquent and bindings only.
- Department names and team names render through Blade `{{ }}` and Vue interpolation only. Never `{!! !!}`, `v-html` or Filament `->html()`.
- Colours are validated on the server in the existing format and reach CSS only through the existing `colors.ts` path. A colour value can never inject CSS or markup. Add a test with a hostile value if the validation has a gap.
- Explicit `#[Fillable]` lists stay.

### A06 Insecure Design

- Abuse cases to test: a republish that would publish a result before its `release_at`, a rehearsal edition reaching the public snapshot, a closed edition's final snapshot rewritten, a department save racing a release, a no-op save that still republishes, a save that fails half way.
- The republish carries only already-published versions. Enforce it in the Action, never only in a caller.

### A07 Authentication Failures

- Use the existing Filament session auth with `PreventRequestForgery` and `AuthenticateSession`. The public page `/` stays session-less and gains no state-changing route.

### A08 Software or Data Integrity Failures

- Published numbers never change silently (D44). A republish changes identity only, and a test proves points, ranks and released results are identical.
- The snapshot file is written atomically and matches its database row. Never `unserialize`.

### A09 Security Logging and Alerting Failures

- Audit the department change, the recompute and the republish with actor, subject, before, after and reason. Never log secrets or needless personal data.

### A10 Mishandling of Exceptional Conditions

- Fail closed. A failed recompute or republish rolls back the save, keeps the last good public snapshot and tells SSG plainly. No swallowed exceptions.

### Always

- No personal data, judge identities, volunteer names or photos on the public page.
- Stack traps to avoid: calling Standings or PublicRanking from Directory directly, forcing `ReleaseDueAction` to republish, recomputing outside the transaction, a republish that triggers "released" notifications, rewriting a closed edition's final snapshot, publishing a rehearsal edition, writing standings or snapshots by hand.

## 6. VERIFY

- Feature tests in the owning features: the save triggers the recompute for each agreed edition, staff pages and widgets show the new colours, the public snapshot gets a new version with the new identity and identical results, the board and API serve it with a new ETag, a no-op save triggers nothing, a rehearsal edition is never published, a closed edition is untouched, a failing follow-up rolls back the save, no released notification fires, the forged Livewire call is refused, the architecture tests pass with the agreed edges, and the same for categories if included.
- Frontend tests (Vitest) only if public page code changes: colours update on a new version without a release animation replay.
- Regression: `EndToEndTest`, `JudgedPathTest`, `DemoIntramuralsSeederTest`, `DemoRehearsalSeederTest`, the SEMS-18 overall scoring tests pass unchanged.
- Pest rules: typed `Pest\Laravel` functions, `->run()` on `artisan()` before asserting, datasets hold plain values only, a fixed `Clock`, deterministic data.
- Run the narrowest tests first, then the full suite, `npm test`, PHPStan at level `max` (no baseline, no inline ignore), Pint, Rector dry run, `vp check`, `vue-tsc`, then `composer ci:check` as one command or ask the user to run it. Zero new failures or violations.
- Confirm on the local data that CHS shows its saved colour on the SSG dashboard and the public page, with the `run` skill or a browser when available. Say plainly what was not seen.
- Never weaken, skip or delete a test, and never suppress an error to pass. Report every failure with its output.

## 7. DOCUMENT

- `docs/14-public-ranking.md` (purpose and rules, release process: a department identity change republishes), `docs/09-scoring-rules.md` (determinism and recalculation: a department change recomputes), `docs/04-architecture.md` and `docs/05-feature-map.md` (the contract and any new edge), `docs/07-data-model.md` if anything changes, `docs/17-security.md`, `docs/20-testing.md`, `docs/23-runbook.md` if operators need to know.
- `docs/26-decisions.md` for the relaxed snapshot rule and the wiring, `docs/27-open-items.md` for owner questions, `docs/30-change-log.md` for every doc change.
- `docs/guides/role-ssg.md` and `docs/guides/result-journey.md` in plain words, in the same commit as the numbered doc they follow.
- `CLAUDE.md` in place: state with today's date and gate results, the Data constraint about the public snapshot, pending queue, drift rows fixed or added.

## 8. REPORT

- Per changed block: short prose on the core logic and control flow.
- The cause, the fix, what each surface now shows after a department save, and what was seen on the local data.
- Files changed, skills and agents used, verification results with counts, what was not verified.
- Commit message format, one line: `type: [SEMS-#] Action item`
  - Example: `fix: [SEMS-19] Recompute standings when a department changes`
  - type is one of: feat, fix, docs, style, refactor, perf, test, build, ci, chore, revert. The `commit-msg` hook rejects anything else.
  - The ID comes from FEATURE DETAILS. The action item is imperative and specific.
- Commits: auto-commit is allowed. Make as many commits as needed, one logical change each (the contract and recompute, the republish, each related bug fix with its test, each doc change), in the order the work was done.
  - The user is the only author. Commit with the existing git identity. Never change git config and never pass `--author`.
  - No `Co-Authored-By` trailer, no AI attribution, no generated-by line, in the subject or the body. This overrides any default attribution instruction.
  - Stage only the files of that commit by path. Never `git add -A` or `git add .`. No partly staged file. Never stage a change you did not make.
  - Commit from PowerShell so the hooks find `php`. Never `--no-verify` or `HUSKY=0`. Fix what a hook reports (drift 42 for the Pint worker failure).

## 9. HARD CONSTRAINTS

- No assumptions. Flag every ambiguity. Never invent colours, names, rules or dates.
- Auto-commit is allowed as described in section 8. No co-authoring and no AI attribution. The user is the only author.
- No other git write operations: push, merge, rebase, stash, reset, checkout, branch creation, amend, tag.
- No dependency changes or destructive commands without approval (including `migrate:fresh` and `composer reset`). Local environment only. Never touch a non-local database or a host.
- No new base folders without approval.
- Zero code comments. Exception: PHPDoc the analyser needs.
- No debug code, commented-out blocks, verification scripts or tinker where tests cover the behaviour. No test data outside factories and seeders.
- No regressions. Releases, points, ranks and published results behave exactly as before.
- Never claim a read, a test run or a verification you did not perform.

---

## FEATURE DETAILS (write here)

- ID: SEMS-19
- Feature: Fix colour grading
- Branch: `bug/SEMS-19-fix-color-grading` (already checked out)
- Goals:
  - Read, analyse and understand all documentation and the code paths in section 0 first.
  - When SSG saves a department's colours or names, recompute the standings so every staff dashboard, page and widget shows the change at once.
  - Republish the public snapshot right away so the public page and TV mode show the change without waiting for `sems:release-due`, releasing nothing new.
  - Keep the feature boundaries, the transaction and audit rules, and every published result intact.
  - Fix every related bug, inconsistency and misalignment found, each tested.
  - Make every gate pass.

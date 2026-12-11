# 20 Testing

| Field | Value |
|---|---|
| Topic | How the system is verified: test layers, golden scoring tests, access-matrix and state-machine tests, local git hooks, CI gates, rehearsal and the hand checks before an event |
| Answers | Which tool tests what. Where tests live. What runs before each commit and push. What must pass before a change merges. Which flows are checked by hand before the event. When the rehearsal happens |
| Owns IDs | Rules `TST-01` to `TST-13` |
| Decisions | D21, D24, D37, D51, ADR-16, ADR-19, ADR-32 in [26-decisions.md](26-decisions.md) and [25-adrs.md](25-adrs.md) |
| Related | [05-feature-map.md](05-feature-map.md), [09-scoring-rules.md](09-scoring-rules.md), [11-verification-and-audit.md](11-verification-and-audit.md), [15-roles-and-permissions.md](15-roles-and-permissions.md), [17-security.md](17-security.md) |
| Status | Matches the hooks, the gate and CI as of 2026-11-01. The MariaDB syntax guard noted on 2026-12-04 (SEMS-81, D223, ADR-47). The SEMS-80 tests were added on 2026-12-03 (the access matrix rows `audit.view_scoped` and `audit.view_scoped.account_rows`, the FeatureMap edge PublicRanking to Events). The SEMS-79 tests were added on 2026-12-03 (no new ability or audit action). The SEMS-78 tests were added on 2026-12-03 (the access matrix gained `scoring.settle_league_tie`). The SEMS-77 tests were added on 2026-12-02 (the access matrix gained `submissions.enter_segment_scores`, `scoring.add_tiebreaker_round` and `verification.open_tiebreaker`). The SEMS-73 tests were added on 2026-12-01 (the access matrix gained `reports.export.day-points`). The SEMS-72 tests were added on 2026-12-01. The SEMS-71 tests were added on 2026-11-30. Every count carries its date. The SEMS-18 tests were added on 2026-11-02, the SEMS-19 tests on 2026-11-03. The SEMS-33 panel test layout, migration tests, TestCase seeding and matrix actors on 2026-11-09. The SEMS-42 query budgets and stress tests on 2026-11-10. The SEMS-45 schedule page tests on 2026-11-12. The SEMS-51 final deliberation tests on 2026-11-15. The SEMS-52 additions tests on 2026-11-18. The SEMS-57 impersonation, wrong-panel and error page tests updated 2026-11-22. The SEMS-60 Telegram tests added 2026-11-25. The SEMS-65 QA fix tests added 2026-11-27. The SEMS-67 round, match and assignment tests added 2026-11-28 (the access matrix is unchanged: no new ability). The SEMS-70 bracket, listener, page and infolist tests added 2026-11-30 (the access matrix is unchanged: no new ability). History in [30-change-log.md](30-change-log.md) sections L, M (SEMS-17), N (SEMS-18) and O (SEMS-19) |

## Rules

| ID | Rule |
|---|---|
| TST-01 | Pest 5 is the PHP test runner. Most tests are feature tests. Create them with `php artisan make:test --pest` |
| TST-02 | Feature tests live in `app/Features/<Feature>/Tests`, with `Feature`, `Unit` and `Support` folders. Cross-feature tests (architecture, access matrix, spikes, end to end, browser) stay in root `tests/` by default (OI-53) |
| TST-03 | Tests use SQLite in memory (`phpunit.xml`: `DB_DATABASE=:memory:`, array cache and session, sync queue, array mail, null broadcast). As read from the files, not observed in a run: the `<env>` entries of `phpunit.xml` carry no `force="true"`, so a value already set in the environment wins, and the CI job `ci` sets `DB_DATABASE` to `database/database.sqlite` in the workspace, so that job most likely runs the suite on a SQLite file rather than in memory. A CI job, `mysql`, also runs the migrations and the whole suite on MySQL 8.4 to catch engine differences such as generated columns |
| TST-04 | Models in tests come from the central factories in `database/factories`. Use a factory's custom states before setting attributes by hand. Faker is `fake()`, which is the existing convention |
| TST-05 | A behaviour covered by a test is not re-checked with a verification script or tinker |
| TST-06 | Run the narrowest set of tests that covers the change first, then the wider suite. Tests are re-run after each change to them |
| TST-07 | A test is never weakened, skipped or deleted to make a change pass. Deleting a test needs approval |
| TST-08 | Each Gherkin scenario in [02-functional-requirements.md](02-functional-requirements.md) has one named Pest test. Test names say the behaviour |
| TST-09 | Each protected route, Action or Filament action is in the access-matrix dataset (ACL-12) |
| TST-10 | PHPStan runs at level `max` with `phpstan-strict-rules` and the Pest extension on `app/`, `bootstrap/app.php`, `config/`, `database/`, `routes/` and `tests/`, which includes feature tests. There is no baseline |
| TST-11 | Three git hooks run through Husky: `commit-msg` checks the subject, `pre-commit` fixes and formats, `pre-push` runs the full gate. They call project scripts for every code check. Apart from that the hooks hold only the commit message pattern (`commit-msg`) and the staging guard (`pre-commit`). They are never skipped (`--no-verify`, `HUSKY=0`) |
| TST-12 | `composer ci:check` is the one gate. The pre-push hook and the CI workflow run the same command, so the two cannot drift |
| TST-13 | A PHPStan error is fixed in the code. There is no baseline and no inline `@phpstan-ignore`. An `ignoreErrors` entry in `phpstan.neon` is allowed only with an identifier, a path and a written reason, and is removed when the cause goes away |

## Test layout

`phpunit.xml` defines five suites, and `tests/Pest.php` binds `Tests\TestCase` and `RefreshDatabase` to the folders that need a database.

| Suite | Folders | Contents |
|---|---|---|
| Unit | `tests/Unit`, `app/Features/*/Tests/Unit` | Pure engines, DTOs, value objects, policies without a database. 75 files in the features (2026-11-02, after SEMS-18) |
| Feature | `tests/Feature`, `app/Features/*/Tests/Feature`, `app/Filament` | Actions, models and constraints, policies, API endpoints, console commands, providers, Filament pages (since SEMS-33 under `app/Filament`). 264 files in the features (2026-11-02, after SEMS-18). `tests/Feature` holds the end-to-end flows and the shared kernel tests (below) |
| Architecture | `tests/Architecture` | `arch()` rules, the feature dependency map and a scan that no raw SQL string aliases a column to a MySQL reserved word (`RawSqlTest`), no database |
| AccessMatrix | `tests/AccessMatrix` | The role by ability and role by route matrix |
| Spikes | `tests/Spikes` | The Phase 0 spikes kept as tests: S2 (Filament action closure injection), S6 (panel discovery, since SEMS-33 per panel folder in `PanelFolderDiscoveryTest`, which replaced `FeaturePanelDiscoveryTest`) and S8 (generated columns and circular foreign keys) |

The Pest binding covers `Feature`, `AccessMatrix`, `Spikes`, `../app/Features/*/Tests/Feature` and `../app/Filament`, so the unit and architecture suites run without a database. `Tests\TestCase` carries `#[Seeder(BrandingTextSeeder::class)]`, so every database test starts with the NDDU branding texts and the panel labels read JPG, SSG, COA and TVP (D58).

Panel tests (SEMS-33, ADR-44) live in `app/Filament/<Panel>/Tests`, `app/Filament/Components/<Kind>/Tests` and `app/Filament/Tests/<Feature>`. They never sit in `Resources`, `Pages`, `Widgets` or `Livewire` of a panel folder, because the panel provider discovers every class there; `StructureTest` ("keeps tests out of the folders panel discovery loads") fails the build if one does. On 2026-11-09 there were 57 `*Test.php` files under `app/Filament`. Root `tests/` also has `Fixtures` (a fake feature and a fake protected action used to prove the arch and matrix tests detect violations), `Support` and the base `TestCase`. On 2026-11-01 the repository had 334 `*Test.php` files under `app/Features` (72 unit, 262 feature) and 28 under `tests/` (4 architecture, 3 access matrix, 3 spikes, 16 feature, 2 unit). SEMS-17 added two files under `tests/Feature`, so on 2026-11-01 after SEMS-17 there were 30 under `tests/` (18 feature) and still 334 under `app/Features`. SEMS-18 added five files under `app/Features` (three unit, two feature), so on 2026-11-02 there were 339 (75 unit, 264 feature) and still 30 under `tests/`. Earlier counts are in [30-change-log.md](30-change-log.md).

Each feature keeps its own `Tests/Support` folder with a "world" builder (for example `VerificationWorld`, `JudgeApi`, `PublicRankingWorld`) so a test states only what differs. Models come from the factories in `database/factories`.

`tests/Feature` end-to-end tests:

| File | Flow |
|---|---|
| `EndToEndTest.php` | A rank result goes from the volunteer API through COA approval and the release delay to the public snapshot and page, and a result nobody approved never reaches the snapshot, and a result the tabulator withheld reaches it only after **Publish now** (SEMS-34) |
| `JudgedPathTest.php` | A judged event goes from PIN login through blind scoring and lock to a COA decision. Judge tokens stay off the volunteer and review surfaces. A wrong PIN and an unknown handle answer alike. No clear-text PIN is stored. Scores outside the scale write nothing |
| `DemoRehearsalSeederTest.php` | The demo seeder builds one rehearsal edition, stores no clear-text secret, leaves the reference data alone, and `sems:rehearsal:reset` clears the results and keeps the scenario |
| `Shared/ScheduleTest.php` | The nightly `backup:run` (with `--isolated`) and `backup:clean` run at 02:00 and 02:30 in Asia/Manila and never overlap. The release and the claim expiry run every minute without overlap |
| `Shared/EnsureUsableStaffAccountTest.php` | An active account that has changed its password gets a channel signature. A deactivated account, or one with `must_change_password`, gets 403 on `/broadcasting/auth`, and a guest gets 401 (ADR-41). The staff attachment route has the same cases in `StaffAttachmentAccountStateTest` |
| `Shared/GuestApiResponseTest.php` | A guest on a protected `api/*` route gets 401 without an `Accept: application/json` header, for a `GET` and for a form `POST` |
| `Shared/BroadcastingAuthPathTest.php` | The literal `BROADCASTING_AUTH_PATH` of `@sems/api-client` is a registered `POST` route |
| `DemoIntramuralsSeederTest.php` | The Vivo Marista demo seeder (D50, D74 to D78): exact counts (events, splits, sessions, points rows per tier, rounds by kind, criteria, judges, versions by state), every promised result state, the audit actions used, releases only past `release_at` through `sems:release-due`, standings equal to a fresh recompute, no clear-text secret, a staff, volunteer and judge sign-in and a refused judge of a past event, the privacy notice seeded only when empty, refusal on a second run, in `production` and beside another real edition, a rehearsal kept out of the snapshot, every panel, review and event page rendering with the data, a dataset over every event with rounds (each round ranks every entry as a valid competition ranking and has a session named after it), the round derivation from pairings and its refusal of a draw or a stranger, and a lock refused while the Basketball (Men) Semifinals is unapproved, then allowed |
| `ScheduleSeederTest.php` | The schedule seeder (D271 to D275): exact counts by category, sessions, rounds, sides, points rows and criteria. The 176 schedule rows on their days. A Manila time stored as UTC. Empty end times and venues. Idempotency, an organizer edit kept and a deleted row not restored. Refusals with no change for no organizer, missing teams or venues and an open real edition. Rollback of a failed step. A run in production with no account, judge or result. Judging sets that total 100, a valid scale and a method. Contiguous points tables. Every bracket match checked against the grid through the real planner. A query budget. The pageants. The public pages and every panel loading on the seeded data |
| `DemoIntramuralsCommandsTest.php` | `sems:demo:advance` approves, then opens, one step per run, finishes the judged round in progress and plays Vivo Marista to the end, rounds first, then the final rankings, then every lock, and refuses outside `local` and `testing` or without a demo edition. `sems:demo:purge` clears the results and snapshots, closes the edition, clears the demo notice, deactivates the demo accounts and keeps the rehearsal and the audit rows, and refuses in `production` |
| `TeamIdentityRefreshTest.php` | SSG changes CHS to blue on the real Filament page, and the SSG chart and the public board show it at once. A TVP user's forged edit is refused (403) and changes nothing (D52) |
| `LocalAccountsSeederTest.php` | The local accounts seeder refuses outside `local` and `testing`, reads its password from the environment and skips existing accounts. Since SEMS-33 it also seeds the `super_admin` from `SEMS_SUPERADMIN_PASSWORD` and creates nothing when that is empty |
| `Migrations/RenameStaffRoleValuesTest.php` | The SEMS-33 role migration moves `jpg_admin`, `ssg_officer`, `coa_member` and `tvp_staff` to the new values and back (D55) |
| `Migrations/RenameDepartmentsToTeamsTest.php` | The SEMS-33 rename of `departments` to `teams` and its columns, and back (D56) |
| `Shared/PanelShellTest.php`, `Shared/PwaShellTest.php` | The panel shell and the session-less PWA shell routes |
| `Shared/*` (the rest) | Photo store, problem+json renderer, public pages without cookies (`/` and `/schedule`), rate limiters, security headers (the public policy test runs for both pages). `ExampleTest.php` is the starter kit's smoke test |

Conventions that cost time in TB-11 and are binding for new tests:

1. Use the typed functions of `Pest\Laravel` (`get()`, `postJson()`, `actingAs()`, `artisan()`), not `$this->`. Pest closures do not give PHPStan the type of `$this`.
2. `artisan()` returns a `PendingCommand` that executes only when it is run or destroyed. Call `->run()` (or assert on it) before reading the state the command changes.
3. `withToken()` keeps the bearer header for the rest of the test, and the framework caches the resolved guard. Make guest requests first, or call `AuthManager::forgetGuards()` between actors.
4. Datasets are built before the application boots. They hold plain values and small value objects, never models, factories or anything that needs the container. The matrix tests build the actor inside the test body.
5. A MySQL-only behaviour is a test skipped on other engines with the reason in the skip message. The Action must enforce the same rule on SQLite and have its own test.
6. A pure engine never reads a clock, a random source or the database. The arch test enforces it, and tests pass a fixed clock and seeded input.

`phpstan.neon` covers `app/`, `bootstrap/app.php`, `config/`, `database/`, `routes/` and `tests/`, so every test file above is analysed at level `max`.

## Test layers

| Layer | Tool | Status | What it covers | Target |
|---|---|---|---|---|
| Unit | Pest 5.3.1 | Installed, in use | Standings function, tie policies, forfeit, judging methods, state machine guards | 100 percent of the worked examples in [09-scoring-rules.md](09-scoring-rules.md) and [10-judging-rules.md](10-judging-rules.md). EX-A to EX-I have golden tests, EX-G as a placeholder bound that waits for OI-57, and EX-H and EX-I with illustrative weights that wait for OI-99 |
| Feature | Pest with `pest-plugin-laravel` 5.0.1 | Installed, in use | Actions, policies, API endpoints, idempotency, release scheduler | Every FR with a Gherkin example (TST-08 is not yet checked mechanically) |
| Architecture | Pest `arch()` and reflection rules | Installed, in use | Feature isolation, no cross-feature model imports, Actions as the only entry into business logic, readonly DTOs, no `env()` outside `config/` | All rules in [05-feature-map.md](05-feature-map.md) enforced. See the table below |
| Static | Larastan 3.13.0 on PHPStan 2.3.1, with `phpstan-strict-rules` 2.1.0 and the Pest extension | Installed, level `max` | Types and strict rules | Zero errors, no baseline |
| Refactor | Rector 2.7.0 (PHP sets, dead code, code quality, coding style, type declarations) | Installed | Missing types, dead code, and `declare(strict_types=1)` where Rector can prove it safe (see drift 22 in the [drift list](27-open-items.md#repository-drift)). Applied migrations (`database/migrations`) are skipped. `composer refactor:check` is a dry run that fails on any pending change | Zero pending changes |
| Browser (panels) | `pest-plugin-browser` 5.1.1 | Planned, needs approval. Spike S7 not run | Filament panels: COA approve, reject, correct | 5 key flows. The panels are tested through Livewire component tests instead |
| Frontend unit | Vitest through `vp test` (4.1.11, a dependency of vite-plus), run as `npm test` | Installed, in use. 132 test files and 2,914 tests passing after SEMS-15 (2026-10-26). The split per workspace on 2026-10-10 was 6 for the Inertia page and its components, 13 `api-client`, 5 `echo`, 15 `offline-queue`, 17 `ui`, 31 volunteer app and 23 judge app. Part of `composer ci:check` since the end of TB-11 | Outbox logic, stores, formatters, sync engine, API schemas, PWA stores and views, the public page | The outbox state machine fully covered. No DOM: components render to a string, and the Dexie stores are not run against IndexedDB |
| E2E and offline | Playwright 1.63.0 | Planned, needs approval | Volunteer and judge PWAs: offline submit, reconnect sync | Spike S3 scenarios, also on real devices |
| Accessibility | axe-core with Playwright 4.13.0 | Planned, needs approval | Contrast, labels, focus | No serious or critical issues |
| Load | k6 2.3.0 | Planned, needs approval | [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) | Pass criteria met |
| Stress (local) | `pestphp/pest-plugin-stressless` 5.0.2, which runs k6 2.1.0 | Installed (dev), SEMS-42, widened in SEMS-58 (D114). Not part of `composer ci:check` | Public, volunteer and judge read paths, cross-role refusal and one duplicate-submission storm on the local Herd site | No failure. See "Query budgets and stress runs" |
| Query budgets | Pest with `QueryCounter` | Installed, in use | The number of queries of each hot page, read and command | Constant in the number of rows, at most the budget. See "Query budgets and stress runs" |

Coverage targets (NFR-MAINT-003): 90 percent line coverage for Scoring and Verification, 70 percent elsewhere. CI runs with `coverage: none`, so a coverage driver is added when the targets are enforced.

## Golden tests for scoring

The worked examples EX-A to EX-M in [09-scoring-rules.md](09-scoring-rules.md) and the judging examples are stored as data-driven fixtures next to the engine tests (`app/Features/Scoring/Tests`, `app/Features/Standings/Tests`, `app/Features/Judging/Tests`). EX-H and EX-I are in `app/Features/Standings/Tests/Support/WorkedExamples.php` and run in `ComputeOverallScoresTest`. EX-K has no test file of its own: its numbers are asserted in `PlanBracketsTest`, `ResolveBracketTest`, `ComputePeriodTotalsTest`, `SettleLeagueTieActionTest` and `ApplyOnePlacePerCollegeTest`. A scoring change cannot merge if any fixture fails. The engines are pure, so property tests also check these invariants:

| Invariant | Statement |
|---|---|
| Determinism | The same inputs give the same output and the same `inputs_hash` |
| Accumulated hash pinned | The `inputs_hash` of an Accumulated edition is the value it had before the overall scoring method existed. A test pins the literal value, so stored hashes stay valid (D51) |
| Percentage hash | In Percentage mode a change of the method, of a weight or of a weighted category's name changes the `inputs_hash` |
| Order independence | Shuffling input rows does not change standings. In Percentage mode the order of the weights and of the teams does not change any score |
| Conservation under ties | With the `average` policy, the sum of points awarded across tied places equals the sum of those places' configured points whenever the mean is a multiple of 0.1. For other means the rounding rule applies (OI-57, EX-G) and the sum is within 0.05 per tied entry |
| Forfeit | A forfeit gets 0 points and no rank, and the others stay contiguous under `close_gap` |
| Round isolation | Round results never change standings |
| Integer arithmetic | Engines work in integer tenths and thousandths, and results are identical on SQLite and MySQL. `ComputeOverallScores` works in integer hundredths of a percent with points in tenths, rounds each contribution half up, and the overall score is the sum of the rounded contributions, so the breakdown always adds up (weight 25, points 1, leader 8 gives 3.13) |
| Fail closed | A counted event in a category without a weight stops the Percentage recompute (`category_without_weight`) and stores nothing |
| Idempotent recompute | Recomputing twice stores the same rows |

## Access-matrix test

One dataset built from the matrix in [15-roles-and-permissions.md](15-roles-and-permissions.md) runs every role against every protected action and asserts allow or deny (ACL-12). A coverage test enumerates the application's routes and Actions that need authorisation and fails if one is missing from the dataset.

As built (`tests/AccessMatrix`):

| File | What it does |
|---|---|
| `AccessMatrix.php` | The data: a `MatrixRow` per ability (77 rows at the time of TB-11, 78 since SEMS-18 added `editions.overall_scoring.manage`, and SEMS-51 added `standings.deliberate` and SEMS-52 `standings.award`, both tabulator only, SEMS-57 `accounts.impersonate`, `super_admin` only, and SEMS-69 `standings.manage_awards`, organizer only, and `standings.assign_award_winner`, tabulator only) and per authenticated API route (18 rows), each with the actors allowed (`super_admin`, `admin`, `organizer`, `tabulator`, `publication`, `volunteer`, `judge`, `guest`; a row that allows `admin` also allows `super_admin`, `MatrixRow`) and a probe closure that exercises the real policy or route |
| `AbilityMatrixTest.php` | Every ability row against every `Role`: allowed exactly as listed, denied otherwise |
| `RouteMatrixTest.php` | Every authenticated route against every `Role` with a bearer token, allowed exactly as listed, and every route answers a guest with 401. The positive judge case is covered by the judge API tests (`JudgeTokenScopingApiTest` and the others in `app/Features/Judging/Tests/Feature/Api`), because a judge is not a `Role` |
| `AccessMatrixCoverageTest.php` | Scans `app/Features` for every `#[RequiresAbility]` and the route table for every `auth:sanctum` route and fails on any that has no row. Two self-tests prove a missing ability and a missing route are caught |
| `ProtectedSurface.php` | The scanner the coverage test uses |

The export matrix has one row per report, `reports.export.<report>`, plus `reports.export` (SEMS-53). `ExportReportActionTest` runs every report against every role. Still outside the matrix: Filament table and page actions (the panels have their own Livewire tests per feature), and a check that every denied privileged attempt writes an audit row (each Action test asserts its own audit row).

## State machine tests

Table-driven from the transition table T1 to T14 in [11-verification-and-audit.md](11-verification-and-audit.md):

1. Each transition succeeds for its allowed actor with its guard satisfied, and writes the expected `verification_decisions` row, audit row, pointer update, standings recompute and notification.
2. Each transition is refused for every other role (403) and every invalid source state (409).
3. Content columns of a version and all of its entries reject updates once it leaves Draft (D26).
4. Two COA members acting at once: one succeeds, the other gets "already handled" with the current state.
5. A claim expires after 10 minutes and the version returns to Submitted.
6. Approval is refused while photos are pending unless a photo waiver exists.
7. A volunteer edit inside the window creates a new version and supersedes the old one (T13). After the window it is refused.

As built, these checks are one Action test per transition under `app/Features/Verification/Tests/Feature/Actions` and `app/Features/Submissions/Tests/Feature/Actions` (open, claim and expiry, approve, correct, reject, lock, reopen and its two outcomes, supersede, photo waiver, note, edit and submit), the model immutability tests, and `LifecycleIntegrationTest.php`, which walks one result through the lifecycle. One table-driven test exists: `app/Features/Submissions/Tests/Unit/VersionStateMachineTest.php` checks, from a dataset, the allowed source states and the target state of T2, T3, T4, T6, T8, T10, T11 and T12 to T14, that no transition leaves a terminal state, and the revision targets. It does not check side effects (decision rows, audit rows, events) or roles, which the Action tests above cover.

## API and security tests

Listed in [08-api.md](08-api.md) and [17-security.md](17-security.md): idempotency replay (same key and payload, same key and different payload), problem+json shape, version conflicts, rate limits, the judge allow-list serialiser test, upload validation, the lockout response being identical for real and unknown handles, and the release boundary (nothing before `release_at`, rehearsal editions never released, a stopped scheduler never leaks).

Suites added by the TB-11 review pass, each named for the defect it keeps fixed (CL-59 to CL-85):

| File | Covers |
|---|---|
| `app/Features/Judging/Tests/Feature/Actions/LoginJudgeTokenLifetimeTest.php` | A judge token for a session with no end, or an event with no session, is stored with the UTC instant of D42. The failures of an unknown handle are counted as long as those of a real handle |
| `app/Features/Accounts/Tests/Feature/AccountAccessRevokerTest.php` | Ending sessions rotates the remember token, and leaving sessions alone keeps it |
| `app/Features/Accounts/Tests/Feature/ChangePasswordSessionsTest.php` | A panel password change ends the account's other web sessions and keeps the current one. A change that did not come from a web session leaves them |
| `app/Features/Submissions/Tests/Feature/Api/StaffAttachmentAccountStateTest.php` | The staff photo route serves an active account that changed its password, refuses a deactivated one and one that must change it, and answers a guest 401 |
| `app/Features/Verification/Tests/Feature/Actions/ClaimRaceTest.php` | A claim taken between the first read and the lock is honoured by approve, reject, correct, waive photos and open (ADR-42). Its helpers are `Tests/Support/ClaimRace.php` and `RacingResultVersions.php` |
| `app/Features/Verification/Tests/Feature/Queries/UnpublishedApprovedResultsTest.php` | The close guard counts approved final rankings with no release, not rounds, not other editions, and a rehearsal edition closes anyway (D46) |
| `app/Features/PublicRanking/Tests/Feature/Models/PublicSnapshotLocatorTest.php` | The payload carries the `edition.id` of its row, also for a stored payload without one |
| `app/Features/Submissions/Tests/Unit/ResultPayloadTest.php` and `RawScoreTest.php` | A raw score that is not a plain decimal is refused and never stored as 0 |
| `app/Features/Verification/Tests/Feature/Support/CorrectionSummaryTest.php` | The changed-fields summary that a correction sends to the volunteer |
| `tests/Feature/Shared/ScheduleTest.php`, `EnsureUsableStaffAccountTest.php`, `GuestApiResponseTest.php`, `BroadcastingAuthPathTest.php` | See the table of `tests/Feature` above |

Tests added by SEMS-18 for the overall scoring method (D51, FR-SCR-019, FR-SCR-020, FR-SET-010):

| File | Covers |
|---|---|
| `app/Features/Standings/Tests/Unit/Engines/ComputeOverallScoresTest.php` | EX-H and EX-I, the accumulated points of EX-H, the category breakdown, tied category leaders, a tie broken by the tie-break rules, an empty category, a missing weight, half-up rounding and order independence |
| `app/Features/Standings/Tests/Unit/Support/StandingsInputHasherTest.php` | The Accumulated hash pinned to its earlier value. A changed weight or weighted category name changes the hash |
| `app/Features/Standings/Tests/Unit/Support/StandingsSnapshotCodecTest.php` | A version 1 payload reads as Accumulated, a version 2 round trip, a version 2 payload without a method is refused |
| `app/Features/Editions/Tests/Feature/Actions/SaveOverallScoringActionTest.php` | Save, audit, recompute, switching back to Accumulated, a no-op save, every validation rule, the lock and its `auth.denied` row, roles, an unknown edition |
| `app/Filament/Organizer/Tests/Pages/OverallScoringPageTest.php` | The Livewire page: the panel door, the default method, save and audit, the stored values, a refused total, the lock, a forged save after the lock, a forged edition id, no edition |
| `app/Features/Editions/Tests/Unit/Policies/OverallScoringPolicyTest.php` and `Tests/Unit/Support/WeightFormatTest.php` | Who views and who saves. Weights to and from hundredths |
| `app/Features/Events/Tests/Feature/Actions/SaveEventActionTest.php` | A scored event in a category without a weight is refused in Percentage mode and accepted in Accumulated mode |
| `app/Features/Editions/Tests/Feature/Actions/SaveTieBreakRulesActionTest.php` | A changed tie-break list recomputes the official and projected standings |
| `app/Features/Directory/Tests/Feature/Actions/DeleteCategoryActionTest.php` | A category that carries a weight cannot be deleted |
| `app/Filament/Tests/Standings/StandingsPagesTest.php` and `PanelWidgetsTest.php` | The staff pages rank by the overall score and break it down by category, no score column for Accumulated, the TVP preview and the SSG chart |
| `app/Features/PublicRanking/Tests/Unit/Engines/SnapshotBuilderTest.php` and `Tests/Feature/Actions/ReleaseDueActionTest.php` | A Percentage document adds the method and each `score_percent`, an Accumulated document leaves both out, and a release publishes the overall score next to the points |
| `resources/js/components/public/snapshot.test.ts` and `Scoreboard.test.ts` (Vitest) | Parsing with and without a method, refusal of an unknown method, a non-numeric score or a percentage row without a score, the race sentence in percentage points, the lanes on the overall score, no method text for Accumulated |

Tests added by SEMS-19 for the team and category identity refresh (D52, FR-PUB-014):

| File | Covers |
|---|---|
| `app/Features/Directory/Tests/Feature/Actions/SaveTeamActionTest.php` and `SaveCategoryActionTest.php` | The follow-up is called once on a real change, never for a new record or a save with no change (a category: never when the name stays), and a failing follow-up rolls the save and its audit row back |
| `app/Features/Directory/Tests/Feature/Providers/DirectoryFeatureProviderTest.php` | The do-nothing default `NoDirectoryFollowUp` |
| `app/Features/PublicRanking/Tests/Feature/Support/RefreshAfterDirectoryChangeTest.php` | The app binds `RefreshAfterDirectoryChange`. Official and projected standings show the new colours with rank and points unchanged. A rehearsal and a draft edition with standings are recomputed. A closed edition and an edition without standings are untouched. A category rename recomputes |
| `app/Features/PublicRanking/Tests/Feature/Actions/RepublishSnapshotActionTest.php` | A new version with the new colours and an otherwise identical document, the file equals the row, the released standings are not recomputed, a `release.run` audit row with the reason and `versions_released` 0, no `ReleaseCompleted`. A result with a future `release_at` is never published. A code rename reaches `recent[].ranks` and a category rename reaches `recent[].category`. Board and API serve the new version with a new ETag. A rehearsal is never published, a closed edition's final snapshot is untouched, nothing before the first release. Only the system may republish (audited `auth.denied`). A failing file write is reported, the save stays, and the next release run repairs the file |
| `app/Features/PublicRanking/Tests/Unit/Engines/RefreshDirectoryIdentityTest.php` | The pure identity engine |
| `tests/Feature/TeamIdentityRefreshTest.php` | See the table of `tests/Feature` above |

Not tested, because SQLite cannot run two transactions at once: the conflict refusal when a release commits during a team save, and a release that computed its standings before the save committed and then publishes one version with the old identity (drift 47 in the [drift list](27-open-items.md#repository-drift)).

Tests added by SEMS-45 for the public schedule (D64, FR-PUB-015):

| File | Covers |
|---|---|
| `app/Features/Events/Tests/Feature/Api/SchedulePageTest.php` (10 tests) | No session, cookie or user. The route starts no session and its `Cache-Control` equals `/`. The exact allow-listed key sets, with no `participant_names`. The active real edition only, never a rehearsal. A rehearsal-only install gives a null schedule. The newest closed real edition is the fallback, with final true. Soft-deleted sessions and events are left out. Ordering, UTC times, a null end time and venue, label and day 1.5. The rescheduled time of the latest change, and no tag for an edit made one second before the first Manila day of the edition. A constant query budget (at most 10) for 1 or many sessions |
| `app/Features/Editions/Tests/Feature/Models/Queries/EloquentCurrentEditionTest.php` | 2 tests for `publicCandidates` |
| `tests/Feature/Shared/SecurityHeadersTest.php` | The public policy test runs for `/` and `/schedule` |
| `resources/js/components/schedule/schedule.test.ts` (Vitest, 13 tests) | Day grouping, the initial day, day labels, duration, Done, Now, Started and Up next, filters, the allow list, and `readQuery`, which keeps known address values and drops unknown or crafted ones |
| `resources/js/components/schedule/SchedulePage.test.ts` (Vitest, 5 tests) | The empty states (null and no sessions). Today's rows with the announced gaps. Team chips versus "All N teams". The rescheduled tag. The nav link with `aria-current="page"`, no TV mode link and the footer privacy line |

Not tested: the filter with no match has only the `matches` unit test, with no DOM mount test, because the root has no `@vue/test-utils`. The page was not seen in a real browser (OI-156).

Tests added by SEMS-51 for the final deliberation and deductions (D79 to D86):

| File | Covers |
|---|---|
| `app/Features/Standings/Tests/Unit/Engines/ComputeStandingsDeductionsTest.php` | Exact subtraction, several deductions per team and event, a deduction equal to the points, a tie broken and a tie created, percentage scoring, a view that does not count the event, the inputs hash, and the COA 2026 academic golden replay with team codes only |
| `app/Features/Standings/Tests/Unit/Support/StandingsSnapshotCodecTest.php` | `deducted_tenths` round trip, a missing key reads 0, a damaged value |
| `app/Features/Standings/Tests/Feature/Support/StandingsInputLoaderTest.php` | The query budget of 11 with 100 deductions, and which view applies them |
| `app/Features/Standings/Tests/Feature/Actions/DeliberationActionsTest.php` | Every Action allowed and refused per status and per role, the audit rows, rollback with `FailingAuditRecorder`, the cap per team and event, the edition scope, an HTML-looking reason |
| `app/Features/Standings/Tests/Feature/Actions/PurgeStandingsActionTest.php` | A rehearsal reset deletes deliberations and deductions |
| `app/Features/Standings/Tests/Feature/Models/DeliberationAndDeductionTest.php` | No single delete, no change once finalized, only the one soft removal |
| `app/Features/Standings/Tests/Feature/Providers/StandingsFeatureProviderTest.php` | The rebound `DeliberationCloseGuard` answers from the deliberation of the edition |
| `app/Features/Editions/Tests/Feature/Actions/CloseEditionActionTest.php` | Close is refused while in deliberation, real and rehearsal |
| `app/Features/Audit/Tests/Unit/AuditCatalogueTest.php` | The four new audit actions and two subjects |
| `app/Filament/Tabulator/Tests/Widgets/DeliberationWidgetTest.php` | The widget per status, start and finalize, and who may see it |
| `app/Filament/Tabulator/Tests/Pages/ConsolidationDeliberationTest.php` | Record, remove, the list, finalized with every control gone, the "deductions exceed points" flag, escaping, the controls per role, and the `DeliberationPanel` query budget |
| `app/Features/PublicRanking/Tests/Unit/Engines/SnapshotBuilderTest.php` | Adjusted points and history in the public snapshot, with no deduction or reason key |
| `tests/AccessMatrix/AccessMatrix.php` | The row `standings.deliberate` |

Not tested: the MySQL check constraints run only on MySQL (the Actions enforce the same rules), and the start-versus-close race (OI-188).

Tests added by SEMS-52 for COA additions (D87 to D96):

| File | Covers |
|---|---|
| `app/Features/Standings/Tests/Unit/Engines/ComputeStandingsAdditionsTest.php` | The total changes exactly by the additions while event lines, places, medals and events stay, stacked awards summed by day, a team with no event points, a tie broken and a tie made, the `category_points` rule ignores additions, the `percentage` score unchanged, deductions and additions apart, the same result and hash in any order and a new hash when one changes, and the COA 2026 summary golden replay with team codes only (categories after deductions plus total bonus give the grand total, category ranks ignore the bonus) |
| `app/Features/Standings/Tests/Unit/Support/StandingsSnapshotCodecTest.php` | `additions_tenths` and `additions_by_day` round trip, an old payload reads as none |
| `app/Features/Standings/Tests/Feature/Support/StandingsInputLoaderTest.php` | The query budget of 12 with 100 deductions and 20 additions |
| `app/Features/Standings/Tests/Feature/Actions/AdditionActionsTest.php` | Record, ranking and removal allowed and refused per window (Not started, In deliberation, Finalized, draft and closed edition) and per role, every input limit, the first and last edition day, scope, the trimmed and case-folded duplicate rule and the unique `active_key`, stacked awards, a tied ranking, a whole ranking refused by one row, one answer for unknown, foreign and removed ids, the audit rows, rollback with `FailingAuditRecorder`, and Released unchanged until it is recomputed |
| `app/Features/Standings/Tests/Feature/Actions/PurgeStandingsActionTest.php` | A rehearsal reset deletes the edition's additions, active or removed, and nothing else |
| `app/Features/Standings/Tests/Feature/Models/AdditionTest.php` | No single delete, only the one soft removal, the factory duplicate key |
| `app/Features/Standings/Tests/Feature/Actions/DeliberationActionsTest.php` | `deliberation.finalized` counts the active additions |
| `app/Features/Standings/Tests/Unit/Policies/StandingsAccessTest.php` | Only COA holds `standings.award` in the access and the policy |
| `app/Features/Audit/Tests/Unit/AuditCatalogueTest.php` | `addition.recorded`, `addition.removed` and the subject `addition` |
| `app/Filament/Tabulator/Tests/Pages/AdditionsPageTest.php` | Who opens the page, the empty state, record with the board and standings figure, the form regex, a refusal as a notification, a tied ranking from the modal, removal, an HTML-looking title and note as text, the frozen state, the page, board and standings page query budgets, and the export with a formula-like title neutralised |
| `app/Features/PublicRanking/Tests/Unit/Engines/SnapshotBuilderTest.php` | Released additions on their awarded day in `history`, a day after the generation day left out, totals only with no title or place |
| `tests/AccessMatrix/AccessMatrix.php` | The row `standings.award` |

Not tested: the MySQL check constraints of `additions` run only on MySQL (the Actions enforce the same rules), and a release run that carries the additions end to end (the Released view is tested at the Action and builder level, OI-190).

Tests added by SEMS-69 for awards (D142 to D146):

| File | Covers |
|---|---|
| `app/Features/Standings/Tests/Feature/Actions/AwardCatalogueActionsTest.php` | Create, edit, delete and archive with audit rows; every input limit (title length, one line, control characters, points 0 to 100000, an event of another edition); one open title per event, case folded; organizer only with `auth.denied` for admin, tabulator, publication, volunteer and the system actor; locked by an active winner, after Finalize and in a closed edition; rollback when the audit row fails |
| `app/Features/Standings/Tests/Feature/Actions/AwardWinnerActionsTest.php` | A winner with points is one linked addition and the total grows by exactly those points while event lines and medals stay; a 0-point award adds nothing; the day held inside the edition; removal drops the addition and the total, then a reassign works; a second winner, a replay and a short reason refused; a team without a place and an unknown team refused; one answer for unknown, foreign and archived awards; Not started and Finalized refused; tabulator only with `auth.denied`; the Additions removal refused for a linked addition; rollback when an audit row fails; `deliberation.finalized` counts `award_winners` |
| `app/Features/Standings/Tests/Feature/Models/AwardWinnerTest.php` | No single delete, only the one soft removal, the active key is the award id |
| `app/Features/Standings/Tests/Feature/Models/Queries/EloquentDeliberationQueryAwardeesTest.php` | No awardee before Finalize; after it only active winners of open awards, newest first |
| `app/Features/Standings/Tests/Feature/Actions/PurgeStandingsActionTest.php` | A rehearsal reset deletes the award winners and their additions and keeps the awards |
| `app/Features/Standings/Tests/Unit/Policies/StandingsAccessTest.php` | Only SSG manages awards and only COA assigns winners, in the access, the policy and `AwardPolicy` |
| `app/Features/Audit/Tests/Unit/AuditCatalogueTest.php` | The six `award.*` actions and the subjects `award` and `award_winner` |
| `app/Filament/Organizer/Tests/Resources/Awards/AwardResourceTest.php` | Organizer only; the list of the current edition with event, points and winner status; create, validate, a duplicate as a problem, edit, delete; another edition's award is 404; an escaped title; a fixed query count for 1 and 21 awards with winners |
| `app/Filament/Tabulator/Tests/Pages/ConsolidationAwardsTest.php` | Assign with only the placed teams offered, a team without a place refused on submit, remove, the escaped award list, the controls hidden before start and after Finalize, the Finalize modal list, a forged assign call by admin, organizer and publication ignored |
| `app/Filament/Tabulator/Tests/Pages/AdditionsPageTest.php` | The Award winner column, escaped, no Remove on a linked addition, the export columns |
| `app/Features/PublicRanking/Tests/Unit/Engines/SnapshotBuilderTest.php` | `awards` after `recent` with team code and points, no key without awardees, none under the curtain, no team in anonymous mode |
| `app/Features/PublicRanking/Tests/Feature/Http/AwardeesFeedTest.php` | Both feeds carry the finalized awardee with `schema_version` 2; nothing while In deliberation |
| `resources/js/components/public/snapshot.test.ts` | Parsing awardees, an anonymous one, a missing or broken key read as none, none behind the curtain, the points wording |
| `resources/js/components/public/Scoreboard.test.ts` | The Awards group with winner, squad and points, escaped; no group without awardees |
| `resources/js/components/public/TvSlide.test.ts` | Up to two awardees after the results on the Latest results slide, escaped |
| `tests/Feature/DemoIntramuralsSeederTest.php` | The two demo awards and no winner |
| `tests/AccessMatrix/AccessMatrix.php` | The rows `standings.manage_awards` and `standings.assign_award_winner` |

Not tested: the MySQL check `awards_points_range` runs only on MySQL (the Actions enforce the same rule), and the whole flow by hand in a browser (OI-242).

Standings curtain (SEMS-56):

| Test | What it proves |
|---|---|
| `app/Features/PublicRanking/Tests/Unit/Engines/SnapshotBuilderTest.php` | With no curtain the document is unchanged. Curtain: the exact top-level keys with `curtain` last, empty `standings`, `history` and `notes`, `recent` kept, the reveal time in Manila time. Anonymous: the exact standing keys with `team` null and no code, name, squad name or colour in `standings`, tied rows ordered by numbers and not by team code, `score_percent` kept in a percentage edition |
| `app/Features/PublicRanking/Tests/Feature/Actions/StandingsCurtainActionsTest.php` | Hide in both modes stores a new version, writes the file, sends no `ReleaseCompleted` and writes `standings.hidden` and `release.run` rows. The same values store nothing, an edit writes `standings.curtain_updated` with before and after. A release while hidden stays masked, the closed-edition final snapshot stays hidden until the reveal, a curtain saved before the first release applies to it. Reveal now restores the full standings, a reveal of shown standings is refused, the system reveals only once `reveal_at` has passed and never without one. Every other role (and the system on a hide) is refused with `auth.denied`, every copy limit and a past reveal time is refused, a rehearsal-only setup is refused, and a failing audit write rolls back the row and the version |
| `app/Features/PublicRanking/Tests/Feature/Console/ReleaseDueCommandTest.php` | `sems:release-due` reveals a due curtain before releasing, leaves a curtain alone before its time, and reports a failed reveal while the release still runs |
| `StandingsCurtainActionsTest.php` (file failure) | A failed file write after a hide removes the old unmasked file, and the board then serves the masked row |
| `app/Features/PublicRanking/Tests/Feature/Http/StandingsCurtainHttpTest.php` | `/board/standings.json`, `/api/v1/public/standings` and the `snapshot` prop of `/` carry the same masked payload with no cookie, in both modes; the ETag changes on the hide and the reveal; a shown document has no `curtain` key |
| `app/Filament/Organizer/Tests/Pages/PublicStandingsPageTest.php` | Hide from the page with the default headline, trimmed text and a Manila reveal time stored in UTC; the hidden state and Reveal now; a refusal as a notification; HTML-looking text escaped; no action without a public edition; the page refused to every other role, the tabulator included; the page opens in the organizer panel in the Results group; `/tabulator/public-standings` is 404 and the tabulator navigation has no link; six changes a minute |
| `app/Filament/Tests/PublicRanking/ReleaseWidgetsTest.php` | The publication release status warns while hidden, names the organizer panel when no reveal time is set, and says nothing while shown |
| `resources/js/components/public/StandingsCurtain.test.ts` | The parser reads all three shapes and refuses a null team without an anonymous curtain, a team in anonymous standings and a malformed curtain; `isNewer` takes a hide and a reveal; the countdown in minutes and "Revealing shortly"; the curtain on the page with escaped text and no lanes; mystery bibs with no code, name or colour |
| `app/Features/Audit/Tests/Unit/AuditCatalogueTest.php`, `tests/AccessMatrix/AccessMatrix.php` | The three audit actions and the subject; the rows `publicranking.curtain` and `publicranking.reveal` (organizer only, D141) |

Not tested: the race between a hide and a release, which needs MySQL (OI-199), and a real browser on the venue TV.

TV slideshow (SEMS-66, D126 to D131):

| Test | What it proves |
|---|---|
| `app/Features/PublicRanking/Tests/Feature/Actions/SlideActionsTest.php` | The five built-in slides in order with their durations; create, edit, image replacement, toggle, reorder and delete, each with one `slideshow.updated` row; the old file removed only after commit and nothing left when the audit write fails; SVG, HTML renamed to PNG and oversized files refused; alt text, duration bounds, the 30-slide cap and the 10-a-minute upload limit; built-in slides refuse content and delete, Standings refuses off; super admin, admin, tabulator, publication and volunteer refused on every Action with `auth.denied` |
| `app/Features/PublicRanking/Tests/Feature/Http/SlideshowHttpTest.php` | The exact `slides` prop (active slides in order, four keys, no id or path), one query for the slides, `GET /slides/{file}` with type, `nosniff`, 5-minute cache and no cookie, and 404 for a missing file, a bad name, path traversal, an SVG and a slide that is off or deleted |
| `app/Filament/Organizer/Tests/Resources/Slides/SlideResourceTest.php` | The list in order with a constant number of queries, escaped alt text (markup and quotes), create from an upload, required fields and the duration range, a broken upload refused with a notification, built-in slides edited for duration only, toggle, reorder and delete through the Actions, 403 for every other staff role and the login redirect for a guest |
| `app/Features/Audit/Tests/Unit/AuditCatalogueTest.php`, `tests/AccessMatrix/AccessMatrix.php` | The action `slideshow.updated`, the subject `slide` and the row `publicranking.manage_slides` (organizer only) |
| `resources/js/components/public/tvSlides.test.ts` | The parser drops unknown kinds, bad durations and incomplete image slides and falls back to Standings; skip rules, never empty, stepping and following a reorder |
| `resources/js/components/public/useSlideshow.test.ts` | Durations and the loop, skipping results, a list change at the next boundary, pause and resume with the time left, hold on focus and hidden tab, keys, a failed image, the 5-minute refresh and a clean stop |
| `resources/js/components/public/TvSlide.test.ts`, `LandingPage.test.ts` | Every slide kind renders with escaped text, the controls are labelled in words, TV mode opens on Standings with the progress bar and controls, and the normal page has no slideshow part |

Not tested: a real browser (OI-217).

Super admin View as, the wrong-panel page and the error pages (SEMS-57, D108 to D113):

| File | Covers |
|---|---|
| `tests/Unit/Shared/ActorDataTest.php` | `impersonatedBy`, and no admin rights leak to an impersonated actor |
| `app/Features/Accounts/Tests/Feature/UserPolicyTest.php` | Every role against every target role, the refused targets, nesting refused, the model delegation |
| `app/Features/Accounts/Tests/Feature/StartImpersonationActionTest.php` | Every role refused with `auth.denied`, every refused target with its reason, rollback with `FailingAuditRecorder` (`app/Features/Accounts/Tests/Support`) |
| `app/Features/Accounts/Tests/Feature/ImpersonationSessionTest.php` | The session id and CSRF token rotate on start and on return, the end rows, the forced end |
| `app/Features/Accounts/Tests/Feature/ImpersonationContextTest.php` | The impersonator id read from the session |
| `app/Features/Audit/Tests/Feature/RecordAuditActionTest.php` and `AuditLogViewerTest.php` | The impersonator stamp, null when not impersonating, never on own or system rows; the viewer label |
| `app/Filament/Tests/Reporting/ExportActionsTest.php` | The impersonator in the audit export label |
| `app/Filament/Tests/Accounts/ViewAsActionTest.php` | Start, land, act with the impersonator stamped on a real Action row (`CreateVolunteerAction`), the target's rights only, forged calls ignored, disabled rows with their reason, nesting refused, return to `/admin/staff-users`, the rate limit, the escaped modal, sign out ends both, `AuthenticateSession` keeps the session and drops it after a target password change, the hash re-stored after return |
| `app/Filament/Tests/Accounts/ImpersonationBannerTest.php` | The banner on every page, escaped names, absent when not impersonating, no script |
| `app/Filament/Tests/Accounts/WrongPanelPageTest.php` | Every staff role on every other panel, inactive and volunteer signed out, nothing of the refused panel shown, JSON and Livewire keep a plain 403, the banner with escaped names, a target deactivated mid-session ends with a record |
| `app/Filament/Components/Panel/Tests/StaffPanelTest.php` and `app/Filament/Components/Auth/Tests/SemsLoginTest.php` | Staff of another panel signed in, inactive and volunteer accounts refused |
| `tests/Feature/Shared/ErrorPagesTest.php` | The styled 403, 404, 419 and 500, the own-panel link, the request id, no trace, `api/*` and `staff/*` unchanged, a guest still gets the login, retired paths 404, the 404 inside the session |
| `tests/Feature/Shared/EndFailedImpersonationTest.php` | A failed restore on return signs out and audits |
| `tests/AccessMatrix/AccessMatrix.php` | The row `accounts.impersonate` (`super_admin` only) |

Not tested: the local check in a browser as each role, light and dark, keyboard only, 320 px (OI-203).

Telegram (SEMS-60, D117 to D119). Every Telegram call is faked with `Http::fake` and `preventStrayRequests`, so no test reaches Telegram:

| File | Covers |
|---|---|
| `app/Features/Telegram/Tests/Feature/TelegramClientTest.php` | JSON to the fixed host, HTML with link previews off, the 429 retry hint, permanent and temporary failures, the new chat id of an upgraded group, no token in the error of an unreachable API, no call without a token |
| `app/Features/Telegram/Tests/Feature/MessageFormatterTest.php` | The alert lines with Manila time and the Open button, escaping, whole blocks dropped to stay in the limit, callback data within 64 bytes |
| `app/Features/Telegram/Tests/Feature/TelegramAlertTest.php` | Staff groups only (never the judge part), the admin group only for a system alert, skips while the flag is off or the token is missing, nothing for a role without a group, 429 release, a removed bot failing at once, temporary failures retried, the per-chat hold |
| `app/Features/Telegram/Tests/Feature/TelegramRehearsalAlertTest.php` | A rehearsal edition writes `skipped` and sends nothing (NTF-04) |
| `app/Features/Telegram/Tests/Feature/PublicBoardCommandsTest.php` | `/standings`, `/medals`, `/results` and `/department` from the released snapshot, the percentage score, no standings before the first release or for a rehearsal, the curtain, exact and partial event names, expired buttons, the reply limits |
| `app/Features/Telegram/Tests/Feature/ScheduleCommandsTest.php` | `/schedule` for today, tomorrow and a date with day buttons, a refused day, `/live`, `/upcoming` grouped by day, and nothing live or ahead |
| `app/Features/Telegram/Tests/Feature/StaffCommandsTest.php` | `/link`, `/pending` refused outside the tabulator group (the organizer group too since SEMS-81, D217), the waiting results and today's events without a result, and the review queue read in a constant number of queries |
| `app/Features/Telegram/Tests/Feature/UpdateDispatcherTest.php` | Routing a command and a button press, unknown commands, malformed button data, the 20 commands a minute per chat, `/help` and `/start` from the registry, the update job's 429 release and permanent failure |
| `app/Features/Telegram/Tests/Feature/TelegramWebhookTest.php` | The secret header, no secret configured, a repeated `update_id`, an unhandled update, the per-IP limit |
| `app/Features/Telegram/Tests/Feature/TelegramConsoleTest.php` | `sems:telegram:webhook` (set, refused without a valid secret or over http, `--delete`), `sems:telegram:commands`, `sems:telegram:poll` (drains once, keeps the offset, refused outside local) |
| `app/Features/Telegram/Tests/Feature/TelegramFeatureProviderTest.php` | The provider is in `bootstrap/providers.php`, listens to `NotificationPrepared`, serves the throttled webhook route, and registers every command once and the three console commands |
| `app/Features/Telegram/Tests/Unit/UpdateParsingTest.php` | Update shapes, command parsing and button data |
| Settings tests (`UpdateSettingActionTest`, `DatabaseSettingsReaderTest`, `SettingGroupTest`, `SettingPolicyTest`) and `app/Filament/Admin/Tests/Pages/SystemSettingsPageTest.php` | The chat id rule, the fallback to empty, the `telegram` group for admins only, the "Telegram groups" section saved and a bad chat id refused |
| `EventsFeatureProviderTest`, `VerificationFeatureProviderTest` | The bindings of `PublicSchedule` and `PendingReviews` |

Not tested: a real bot, a real group and the real Bot API (OI-210).

QA fixes (SEMS-65, D121 to D125):

| File | Covers |
|---|---|
| `app/Features/Judging/Tests/Feature/Actions/JudgeAssignmentActionsTest.php` | A judge locked after 5 wrong PINs signs in with the reset PIN at once and the old PIN fails; the reset audit row carries the cleared lockout; a failed audit write rolls the PIN and the clear back |
| `LoginJudgeActionTest.php` (same folder) and `app/Features/Judging/Tests/Feature/Api/JudgeLoginApiTest.php` | A right PIN after the window gets `403` `sign-in-window-closed` and still never counts toward the lockout; a wrong PIN keeps the generic `401` |
| `app/Filament/Organizer/Tests/Resources/JudgingSetups/JudgesRelationManagerTest.php`, `app/Filament/Admin/Tests/Pages/JudgeResetToolsPageTest.php` | The Status badge for each state, a wrong PIN from another device shown on the next refresh, the 5 s poll |
| `app/Filament/Components/Auth/Tests/SemsLoginTest.php` | The panel session cookie has no expiry on every panel; the remember cookie is queued only when Remember me is checked |
| `frontend/packages/ui/src/components/form/form.test.ts`, `frontend/apps/volunteer/src/features/auth/auth.view.test.ts` | `PasswordInput`: hidden by default, its name and `aria-pressed`, attributes on the input, FormField wiring, the value never on the button; the eye button on the volunteer sign-in and on each change-password field |
| `frontend/packages/ui/src/components/layout/layout.test.ts` | The side rail classes at `md` (768 px) and none without navigation |
| `frontend/apps/judge/src/features/auth/session.test.ts`, `frontend/packages/api-client/src/errors.test.ts` | The window-closed message, any other `403` still generic, and `isSignInWindowClosed` |

Not tested by Vitest (no DOM, OI-74): the click on the eye button and the sticky public nav, the anchor offset and the scale labels. They were checked in headless Chromium on 2026-11-27 at 320, 360, 375, 390, 414, 767, 768, 910, 1024, 1093, 1280 and 1366 px (SEMS-65).
Rounds, matches and per-round assignment (SEMS-67, D133 to D139):

| File | Covers |
|---|---|
| `app/Features/Scoring/Tests/Feature/Actions/SaveMatchRoundActionTest.php` | A four-round bracket from teams and the winners and losers of earlier rounds; replacing sides with one audit row; refused sides (own round, later round, other event, a cycle, a bad pair, an unreadable choice); overlapping rounds at one venue; an end without a start; sides and format locked once the round has a result; a blank name read as "Round {sequence}"; a Manila start stored as the same moment in UTC |
| `app/Features/Scoring/Tests/Unit/Support/SideResolverTest.php`, `app/Features/Scoring/Tests/Feature/Support/RoundSidesTest.php` | Winner and loser from an official win and walkover, both placeholders after a draw, unresolved sides as "Winner of Round 1" |
| `app/Features/Submissions/Tests/Feature/Actions/SubmitMatchResultActionTest.php` | Only the assigned round, with an `auth.denied` row for another; a whole-event assignment for the final ranking only; a win, a draw and a walkover stored as two entries; another entry or no winner refused; a side still waiting refused |
| `app/Features/Verification/Tests/Feature/Actions/DependentRoundGuardTest.php` | A new winner refused while the next round has a result, allowed once that round is reopened, and a correction that keeps the winner passes |
| `app/Features/Verification/Tests/Feature/Actions/LockEventActionTest.php` | The blocker names a round called "Round 1" once |
| `app/Features/Events/Tests/Feature/Actions/AssignVolunteersActionTest.php`, `app/Filament/Tabulator/Tests/Resources/Events/VolunteerAssignmentsRelationManagerTest.php` | One primary per round, a whole-event row beside round rows, a round of another event refused, one form row with several rounds or none |
| `app/Filament/Tabulator/Tests/Resources/Volunteers/AssignedRoundsRelationManagerTest.php` | The assigned rounds with day, date, time, venue, event and matchup by start time, the day filter, the empty state, a constant query count, and the View page for the tabulator only |
| `app/Features/Events/Tests/Feature/Queries/EloquentEventSpansTest.php`, `EloquentEventsForVolunteerTest.php`, `app/Features/Events/Tests/Feature/Api/ListVolunteerAssignmentsApiTest.php`, `app/Features/Submissions/Tests/Feature/Api/VolunteerReadApiTest.php` | The derived span, the round buckets by their own start, `whole_event`, `days`, and only the assigned rounds in the event read |
| `app/Features/Events/Tests/Feature/Api/SchedulePageTest.php`, `app/Features/Telegram/Tests/Feature/ScheduleCommandsTest.php`, `resources/js/components/schedule/SchedulePage.test.ts` | Scheduled rounds beside sessions with sides, placeholders and spans, no result fields, and the budget of 11 |
| `app/Features/Judging/Tests/Feature/Actions/LoginJudgeActionTest.php` | The token expiry from the latest end of the rounds or sessions (D138) |
| `tests/Feature/Migrations/MoveRoundSessionsIntoRoundsTest.php` | Up, down and up keep every session, round, team and assignment |
| `frontend/packages/api-client/src/schemas/schemas.test.ts`, `frontend/apps/volunteer/src/shared/repository.test.ts`, `src/features/events/{rounds,events.view}.test.ts`, `src/features/results/{match,form.view}.test.ts`, `src/features/outbox/transport.test.ts` | Old and new shapes, fresh and cached; round cards, card order and scopes without the final ranking; the match logic and the match form payload; old queued results still sync |

Not tested: the PWA by hand at 360 px and offline in a browser (OI-235), and editing or resending a match result sent before the update (OI-238).

Hiyas pageant corrections (SEMS-77, D183 to D191):

| File | Covers |
|---|---|
| `app/Features/Events/Tests/Feature/Actions/SaveSegmentsActionTest.php` (changed), `app/Filament/Organizer/Tests/Resources/Events/{SegmentsRelationManagerTest,PageantEventFormTest}.php` (changed) | A not-judged segment without a judging setup, switching to judged, the choice locked once there are results or judge scores; the Judged toggle and the template prefill (Hiyas on the Go not judged) |
| `app/Features/Judging/Tests/Feature/Queries/EloquentJudgeScoreGuardTest.php`, `app/Features/Judging/Tests/Feature/Actions/CopyJudgesToSegmentsActionTest.php` (changed) | The guard bound to the Events contract and true only when a round holds a judge score; Copy judges refuses a not-judged segment |
| `app/Features/Submissions/Tests/Feature/Actions/EnterSegmentScoresActionTest.php`, `app/Filament/Tests/Events/PageantReadOnlyScreensTest.php` (changed) | COA scores with ranks, the tally photo and the audit row; the same scores return the same version; every invalid input, other roles refused with `auth.denied`, the photo deleted on failure; Enter scores for COA only |
| `app/Features/Standings/Tests/Feature/Actions/SegmentDeductionReportTest.php`, `DeductionReportFilingTest.php` (changed), `app/Filament/Organizer/Tests/Resources/DeductionReports/DeductionReportResourceTest.php` (changed) | Each kind filed and audited, a kind or percent that does not fit refused, approval applied at once with `SegmentDeductionsChanged`, refused after crown approval until reopen, return to pending, left out at Start; the Kind and Percent fields |
| `app/Features/Verification/Tests/Unit/Engines/ApplySegmentDeductionsTest.php` | Every kind off the raw score, half up once, never below zero (D185) |
| `app/Features/Scoring/Tests/Feature/Actions/AddTiebreakerRoundActionTest.php`, `app/Features/Judging/Tests/Feature/Actions/TiebreakerRoundJudgingTest.php` | The tiebreaker round with only the tied entries and its audit, the final ranking round unchanged, no edit through the round form, COA only; judges see, score and tabulate only the tied entries |
| `app/Features/Verification/Tests/Unit/Engines/ComputePageantRankingTest.php` (changed), `app/Features/Verification/Tests/Feature/Listeners/SubmitPageantRankingTest.php` (changed) | A tiebreaker orders only its tie, keeps totals, can tie again and a stale one is ignored; the crown rebuilt after a deduction and in a reopened revision, segment changes while reopened, Open tiebreaker and its refusals (D186, D187) |
| `app/Features/Verification/Tests/Unit/Engines/WorkedExampleJTest.php` | EX-J: the deductions, the tied crown at 85.018 and the Final Q and A tiebreaker |
| `app/Features/Standings/Tests/Feature/Actions/{AwardCatalogueActionsTest,AwardWinnerActionsTest}.php` (changed), `app/Features/Standings/Tests/Feature/Models/Queries/EloquentDeliberationQueryAwardeesTest.php` (changed) | Titles unique across the edition, edition-wide awards, places with non-rising points and at most five; each place its own addition, taken or unoffered places and a second place for a team refused; awardees with place points |
| `app/Features/Verification/Tests/Unit/Engines/SuggestAwardPlacesTest.php` | Weighted segment scores after deductions into places, shared places, nothing until every segment is approved (D190) |
| `app/Filament/Organizer/Tests/Resources/Awards/AwardResourceTest.php` (changed), `app/Filament/Tabulator/Tests/Pages/{PageantMonitorPageTest,ConsolidationAwardsTest}.php` (changed) | More places and Best in segments on the form; Open tiebreaker and the Tiebreakers and Best in sections; the Place select and every team for a whole-edition award |
| `tests/Feature/DemoIntramuralsSeederTest.php` (changed), `tests/AccessMatrix/AccessMatrix.php` (changed), `app/Features/Audit/Tests/Unit/AuditCatalogueTest.php` (changed) | The demo Best Float and Best Advocacy awards with places and segments; the three new abilities per role; the two new audit actions |

Not tested by hand: the SEMS-77 screens at phone and laptop width and a full Hiyas demo run (OI-279).

Bracket corrections (SEMS-78, D192 to D200):

| File | Covers |
|---|---|
| `app/Features/Events/Tests/Feature/Actions/SaveEventActionTest.php` (changed), `app/Filament/Organizer/Tests/Resources/Events/MatchSettingsEventFormTest.php` | The reset, period settings and college rule saved, validated, locked after results or approval and audited; the form fields, their visibility and the event page entries |
| `app/Features/Scoring/Tests/Unit/Engines/PlanBracketsTest.php` (changed) | Double elimination without a reset for 2, 3, 4, 5, 8 and 16 teams (2n minus 2 matches, no conditional match) and unchanged with it on; the 5-team reference bracket without a reset; round robin and final for 2 to 6 teams, and the 5-team plan of 10 league matches in 5 rounds and one Final |
| `app/Features/Scoring/Tests/Feature/Actions/GenerateBracketActionTest.php` (changed), `app/Features/Scoring/Tests/Feature/Support/RoundSidesTest.php` | The event's reset setting at build time; the league final written without sides and resolved for the volunteer app and the schedule |
| `app/Features/Scoring/Tests/Unit/Engines/ResolveBracketTest.php` (changed) | Placings without a reset; the final waiting for the whole league; final then league places with shared ranks; "Waiting for the league tie"; a 2-team league after a draw (EX-K) |
| `app/Features/Scoring/Tests/Feature/Actions/SettleLeagueTieActionTest.php`, `app/Filament/Tests/Events/{LeagueTiePageTest,EventBracketPageTest}.php` | The ability, the settled finalists and the audit row, refusals that write nothing, the certain finalist, other roles refused, the bracket page action and the league final section |
| `app/Features/Verification/Tests/Feature/Listeners/SubmitBracketRankingTest.php` (changed) | The round robin and final ranking submitted from the final and the league |
| `app/Features/Scoring/Tests/Unit/Engines/ComputePeriodTotalsTest.php` | Sets won and summed quarters, the final count on the deciding match, missing, extra, level, uneven and out of range periods, the DreamBreaker and Overtime, `DecidingMatch` |
| `app/Features/Submissions/Tests/Feature/Actions/SubmitPeriodScoresTest.php`, `app/Features/Submissions/Tests/Unit/ResultPayloadTest.php` (changed), `app/Features/Submissions/Tests/Feature/Api/{SubmitResultApiTest,VolunteerReadApiTest,ResourceShapesTest}.php` (changed) | Period payloads stored and returned, refusals, the winner with remarks, a walkover, a correction keeping the source periods, `periods` and `is_deciding_match` in the volunteer event, whole numbers read back |
| `app/Features/Standings/Tests/Unit/Engines/ApplyOnePlacePerCollegeTest.php` | One place per college with sweeps, shared ranks, non-competing entries and the standings points (EX-K) |
| `app/Filament/Tabulator/Tests/Pages/ReviewPageTest.php` (changed), `app/Filament/Publication/Tests/Resources/ResultFeed/ResultFeedResourceTest.php` (changed) | The "Match score" line and the entry periods for COA; the score line in the TVP result feed |
| `app/Features/Events/Tests/Feature/Api/SchedulePageTest.php` (changed), `tests/Feature/EndToEndTest.php` (changed) | Labelled entries named apart on the public schedule; no `raw_score` or period key in the public standings JSON |
| `app/Filament/Tabulator/Tests/Pages/ConsolidationPageTest.php` (changed) | Every entry of a college on the consolidation board and in the category total |
| `tests/AccessMatrix/AccessMatrix.php` (changed), `app/Features/Audit/Tests/Unit/AuditCatalogueTest.php` (changed) | The `scoring.settle_league_tie` row and the `bracket.league_tie_settled` action |
| `frontend/apps/volunteer/src/features/results/{periods,form.view,draftTools}.test.ts`, `frontend/apps/volunteer/src/features/history/rows.test.ts`, `frontend/packages/api-client/src/{builders,schemas/schemas}.test.ts` | Period fields by label and count, the final count, the winner under both rules, the override reason, validation messages, the payload shape, labelled sides, history rows with event, round, team names and score line, the client schemas |

Not tested by hand: the SEMS-78 screens at phone and laptop width in light and dark, and the public page without scores (OI-282).

Public page corrections (SEMS-80, D210 to D215):

| File | Covers |
|---|---|
| `app/Features/Standings/Tests/Unit/Engines/RankByCategoryTest.php` | The category ranking: the silver tie-break, event and category deductions, additions left out, the same raw points in a percentage edition, a full tie, an empty category, the counted categories, and EX-M |
| `app/Features/Standings/Tests/Unit/Engines/ComputeStandingsCategoryDeductionsTest.php` (changed), `app/Features/Standings/Tests/Unit/Support/StandingsSnapshotCodecTest.php` (changed) | `categoryDeductions` on the row and its stored `category_deductions` |
| `app/Features/PublicRanking/Tests/Unit/Engines/SnapshotBuilderTest.php` (changed) | `categories[]` in order with colour, points and ties, absent with no counted category and under the curtain |
| `app/Features/PublicRanking/Tests/Feature/Actions/CategoryFilterActionTest.php` | Off: no key in the document, file, board, API or `/`; on: a republish with no number changed, the audit row and reason; a repeat save writes nothing; hide again; unreleased results kept out; the curtain; refusals for every other role and the system actor; no public edition |
| `app/Filament/Organizer/Tests/Pages/PublicStandingsPageTest.php` (changed) | The Show and Hide the category filter action and its callout |
| `app/Filament/Tests/Standings/StandingsPagesTest.php` (changed) | The staff category select on the three panels, a forged parameter and the query budget |
| `app/Features/Events/Tests/Unit/ListUpcomingSessionsTest.php` | Sessions under way and to come, ended ones dropped, a session without an end, the limit |
| `app/Features/PublicRanking/Tests/Feature/Http/SlideshowHttpTest.php` (changed), `app/Features/PublicRanking/Tests/Feature/Actions/SlideActionsTest.php` (changed) | The sixth built-in slide, `upcoming` only on the slideshow reload, no schedule query on a normal load, an empty list |
| `app/Filament/Organizer/Tests/Resources/AuditLogs/AuditLogResourceTest.php`, `app/Filament/Tests/TableLayoutTest.php` (changed), `tests/AccessMatrix/AccessMatrix.php` (changed) | The SSG scope (current edition, shared directory and slide rows, never accounts, settings or other editions), no IP column, edition filter, export or Request section, a forged subject filter, `viewScoped`, refusals at the door and on the component |
| `resources/js/components/public/{categoryView,snapshot,tvSlides,useSlideshow,TvSlide}.test.ts`, `resources/js/components/landing/LandingPage.test.ts` (changed) | The category parse and URL handling, the filter control and a hostile name, the slide kind and session parse, the reload with `upcoming`, the Coming up slide full, limited, empty and with a hostile name |

Not tested by hand: the public page with and without the filter, TV mode with the Coming up slide full and empty, the three staff standings pages and the Organizer audit page at 390, 768, 1280 and 1920 px, light and dark, reduced motion and keyboard only (OI-296).

Judge setup corrections (SEMS-79, D201 to D209):

| File | Covers |
|---|---|
| `app/Features/Judging/Tests/Unit/ScaleDataTest.php` | `maximumFor` and `contains` with and without scoring out of the weight |
| `app/Features/Judging/Tests/Unit/TabulateOutOfWeightTest.php`, `TabulateAverageTest.php` (changed), `TabulateRankSumTest.php` (changed) | Each criterion against its own maximum, the common maximum, a range check per criterion, and EX-L: 40/35/25 out of the weight gives the same totals and ranks as a 0 to 10 scale |
| `app/Features/Judging/Tests/Feature/Actions/TabulateRoundActionTest.php` (changed) | A round scored out of the weight tabulates like the 0 to 10 scale |
| `app/Features/Judging/Tests/Feature/Api/JudgeRoundsApiTest.php` (changed), `app/Features/Judging/Tests/Feature/Actions/EnterJudgeScoresForAbsentJudgeActionTest.php` (changed) | `maximum` only when the setup scores out of the weight; a score above the criterion maximum refused with 422 per criterion, in the API and the absent judge entry |
| `app/Features/Judging/Tests/Feature/Actions/SaveJudgingSetupActionTest.php` (changed), `app/Filament/Organizer/Tests/Resources/JudgingSetups/JudgingSetupResourceTest.php` (changed) | The toggle saved with `scale_max` 100, frozen with the scale, audited, a weight off the increment refused; the toggle, Score increment, the roomy form and the list text |
| `app/Filament/Tests/Judging/JudgingProgressPagesTest.php` (changed) | A judge sheet totalled out of 100, the paper tally capped at the criterion maximum, a hostile criterion name kept as text |
| `app/Features/Standings/Tests/Unit/Engines/ComputeStandingsCategoryDeductionsTest.php`, `ComputeDayPointsTest.php` (changed), `app/Features/Standings/Tests/Unit/Support/StandingsSnapshotCodecTest.php` (changed) | A category deduction off the category points and total only, never a line, place or medal; the day of a category deduction; `category_deductions_by_day` stored only when not empty; EX-L in the standings |
| `app/Features/Standings/Tests/Feature/Actions/CategoryDeductionReportTest.php` | Filing, the refusals (event or round with a category, kind, foreign category, team not entered), approval, the cap, Start deliberation, reopen, withdraw and Finalize |
| `app/Filament/Organizer/Tests/Resources/DeductionReports/DeductionReportResourceTest.php` (changed) | The category target on the report form |
| `app/Features/Standings/Tests/Feature/Actions/AdditionActionsTest.php` (changed), `app/Filament/Tabulator/Tests/Pages/AdditionsPageTest.php` (changed) | A ranking with no place, the same points for every team, a duplicate refused; a hostile addition title kept as text |
| `tests/Feature/DemoRehearsalSeederTest.php` (changed), `tests/Feature/DemoIntramuralsSeederTest.php` (changed) | The rehearsal Hiyas out of the weight; the demo category total report and WOW for every team |
| `frontend/apps/judge/src/features/scoring/{scale,weighted}.test.ts`, `frontend/apps/judge/src/features/rounds/{model,scoring.flow,rounds.view}.test.ts`, `frontend/apps/judge/src/shared/repository.test.ts`, `frontend/packages/api-client/src/schemas/schemas.test.ts`, `frontend/packages/ui/src/components/layout/layout.test.ts` | The criterion scale and message, the common maximum mirror, an older cache without the maximum, the sheet, entry and review out of the weight, a hostile criterion name, the optional `maximum` in the judge schema, and the shell width |

Not tested by hand: the judge and volunteer apps at 390, 768, 1280 and 1536 px in light and dark (OI-287).

Day points, end-of-day curtain, resource widgets and tables (SEMS-73, D174 to D182):

| File | Covers |
|---|---|
| `app/Features/Standings/Tests/Unit/Engines/ComputeDayPointsTest.php` | The day rule (last round end, additions on their day, deductions on the event day, unscheduled events listed), running total, rank and change, Final, Provisional and No scored events, "Final as of", the default and fallback day, percentage editions |
| `app/Features/Standings/Tests/Feature/Models/Queries/EloquentDayPointsQueryTest.php` | The read from the stored Official and Projected snapshots and the event spans, and the query budget (at most 4 with a fake catalog) |
| `app/Filament/Tests/Standings/DayPointsPagesTest.php` | The page in the organizer, tabulator and publication panels and none for others, the day select, the status callout, the columns, Copy for posting and the export |
| `app/Filament/Components/Widgets/Tests/TodaysPointsWidgetTest.php` | The Today's points widget per panel, its rows, description and link |
| `app/Features/PublicRanking/Tests/Feature/Actions/CurtainScheduleActionsTest.php` | Saving the schedule (organizer only, the system refused, no write when unchanged, audit), the scheduled hide (system only, at the time and when the day is Final, once a day, no hide over a curtain, none after a reveal, never a rehearsal or closed edition), the follow link rules |
| `app/Filament/Organizer/Tests/Pages/PublicStandingsPageTest.php` (added) | Schedule the curtain and its callout, the follow link on Hide, and the callout refreshed after each action |
| `resources/js/components/public/StandingsCurtain.test.ts` (added) | The follow link shown only when valid, new tab with `rel="noopener noreferrer"` and the screen reader text |
| `app/Filament/Tests/ResourceWidgetsTest.php` | Each resource widget's counts and its visibility per role |
| `app/Filament/Tests/TableLayoutTest.php` (D181) | Every table: default visible columns within its cap (6, or the OI-274 exceptions), at most one inline row action, groups holding two or more, a grouped destructive action still hidden from a refused role |

Not tested by hand: every SEMS-73 screen in a browser (OI-268).

Deduction reports and tally toggles (SEMS-72, D167 to D173):

| File | Covers |
|---|---|
| `app/Features/Standings/Tests/Feature/Models/DeductionReportTest.php` | No delete, a decided report frozen, an approved report only back to pending, photo rows never updated |
| `app/Features/Standings/Tests/Feature/Actions/DeductionReportFilingTest.php` | Filing with photos, audit and the `DeductionReported` event and no standings change; every invalid input (points, photo count, article, note, future time, team, event, round, a renamed text file, an oversized photo) storing nothing; another edition, an unscored event and a segment; file cleanup on rollback; every other role refused with `auth.denied`; the filing window; edit with and without new photos; withdraw once; another officer's report as not found; hostile text kept as text |
| `app/Features/Standings/Tests/Feature/Actions/DeductionReportReviewTest.php` | Approval before the deliberation counted at Start, approval during it at once and linked, the cap, a second decision, rollback, rejection and its reason length, return to pending before and during the deliberation and through Remove deduction, the over-cap report at Start, the Finalize guard naming the report, every other role refused, a foreign report |
| `app/Features/Standings/Tests/Feature/Api/EvidencePhotoStreamTest.php` | The stream for admin, SSG and COA with its headers, 403 with `auth.denied` for others, 401 for a guest, 404 for an unknown photo and a missing file |
| `app/Features/Standings/Tests/Feature/Actions/PurgeDeductionReportsActionTest.php` | Reports, photo rows and files of the edition only, a full rehearsal reset with a linked deduction, the purge order after the standings purger |
| `app/Features/Standings/Tests/Feature/Support/TallyPreviewTest.php` | All four toggle combinations, both on equal to the stored snapshot in Projected and Official, no snapshot written, at most 4 queries |
| `app/Features/Standings/Tests/Unit/Policies/StandingsAccessTest.php` (added), `tests/AccessMatrix/AccessMatrix.php` (added) | The report abilities per role and the `staff.evidence-photos.show` route row |
| `app/Features/Notifications/Tests/Feature/{RecipientMatrixTest,ComposerWordingTest,NotificationsFeatureProviderTest}.php`, `app/Features/Notifications/Tests/Unit/NotificationTypeTest.php` (added) | `deduction.reported` to the COA group only, its wording and deep link, eighteen notified events and types |
| `app/Filament/Organizer/Tests/Resources/DeductionReports/DeductionReportResourceTest.php` | SSG-only access, filing with photos through the form, required fields, a future time, the list with filters and order, edit and withdraw only on the own pending report, the View page with the private photo URL and escaped text |
| `app/Filament/Tabulator/Tests/Resources/DeductionReportReviewTest.php` | COA-only access, the pending badge, Approve from the table, Reject with a reason from the View page and its minimum length, Return to pending, no create or edit page |
| `app/Filament/Tabulator/Tests/Pages/ConsolidationDeliberationTest.php` (changed) | No Record deduction action, the Deduction reports link, an approved report on the board cells, every toggle combination with no snapshot written, the deduction dropped from the cells when off, Finalize disabled while a report is pending |

Pageants, round view and credentials (SEMS-71, D157 to D166):

| File | Covers |
|---|---|
| `app/Features/Verification/Tests/Unit/Engines/ComputePageantRankingTest.php` | The 2026 COA CONSOLIDATED crowns for Binibini and Ginoo from the flattened weights, each segment's contribution, a non-competing entry at zero, shared places, rounding half up at three decimals, weights not at 100 and no entries |
| `app/Features/Verification/Tests/Feature/Listeners/SubmitPageantRankingTest.php` | The pageant ranking submitted once by the system when the last segment is approved, a no-show at zero, a replayed approval, a typed pageant ranking refused with `auth.denied`, a segment change refused after the crown is approved |
| `app/Features/Events/Tests/Unit/EventTallyRuleTest.php` | `countsTowardStandings()` and `releasesPublicly()` for an event, a pageant, a segment, an unscored event and a never-released event |
| `app/Features/Events/Tests/Feature/Actions/SaveSegmentsActionTest.php` | Segments created with names, weights, entries and an audit row; totals not at 100; duplicate and blank names; a plain event and a segment refused; update and remove; removal with results refused; the lock after an approved segment result; a foreign segment; roles refused; rollback |
| `app/Features/Events/Tests/Feature/Actions/PageantGuardsTest.php` | Entries synced to segments and refused on a segment; delete, points table, lock, session and pageant flag rules; segment rename with the pageant |
| `app/Features/Judging/Tests/Feature/Actions/CopyJudgesToSegmentsActionTest.php` | Judges copied to chosen segments with new PINs, seats skipped, a replay, foreign and unknown ids, roles refused, rank sum refused on a segment |
| `app/Features/Events/Tests/Feature/Actions/CopyVolunteersToSegmentsActionTest.php` | Volunteers added to chosen segments, kept assignments, a replay, foreign segments and deactivated volunteers, roles refused, rollback |
| `app/Features/Standings/Tests/Feature/Actions/RecomputeStandingsActionTest.php` (added) | A segment's approved result never changes the standings; the pageant's does |
| `app/Features/Submissions/Tests/Feature/Queries/EloquentReleasableResultsTest.php` and `app/Features/Verification/Tests/Feature/Actions/PublishResultActionTest.php` (added) | Segment and never-released results are not due; a manual publish of a never-released result is refused |
| `app/Features/Scoring/Tests/Feature/Actions/SaveRoundActionTest.php` (added) | A round on a pageant is refused |
| `app/Features/Accounts/Tests/Feature/{CredentialVaultTest,ShowPasswordActionTest}.php`, `app/Features/Judging/Tests/Feature/Actions/ShowJudgePinActionTest.php` | The encrypted vault, 30-minute expiry with `FrozenClock`, replacement and clearing; reopen by the issuer and by admins in the Admin panel; refusal for other users, panels and impersonation with `auth.denied`; `credential.viewed` without the value |
| `app/Filament/Tests/Events/RoundMatchupTest.php` | The Matchup column texts and query budget, View round on every Rounds relation manager and the Rounds resource, escaping |
| `app/Filament/Organizer/Tests/Resources/Events/{PageantEventFormTest,SegmentsRelationManagerTest}.php`, `app/Filament/Tests/Events/PageantReadOnlyScreensTest.php` | The pageant and visibility form, Edit segments with the 2026 prefill and the total refusal, Copy judges with the credential modal, Copy volunteers, the Pageant breakdown, escaping and query budgets |
| `app/Filament/Tabulator/Tests/Pages/PageantMonitorPageTest.php` | The live monitor states, the review link, the picker re-check, empty states, escaping, a constant query count and COA-only access |
| `app/Features/Events/Tests/Feature/Api/SchedulePageTest.php` (added), `resources/js/components/schedule/SchedulePage.test.ts` (added) | `open_to_public` in the schedule payload and the "Closed to the public" tag |

Brackets and infolists (SEMS-70, D148 to D156):

| File | Covers |
|---|---|
| `app/Features/Scoring/Tests/Unit/Engines/PlanBracketsTest.php` | For n from 2 to 16: single elimination with n minus 1 matches and the byes on the top seeds, the Battle for Third only with two semifinals, double elimination with 2n minus 1 matches where every team but the champion loses twice, round robin where every pair meets once and nobody plays twice in a round; seeds 1 and 2 apart until the final; the 8-team single elimination, 5-team and 8-team double elimination reference structures (5 teams: P 8, 3 byes, seed 4 v seed 5, 8 matches and the reset); round robin names; refused seedings; the same plan for the same seeding; the 64-entry double elimination |
| `app/Features/Scoring/Tests/Unit/Engines/ResolveBracketTest.php` | Winners advance and losers drop on the next read; awaiting approval; the reset skipped when the winners champion wins the Grand Final and played when the losers champion wins it, with the champion on 4 wins and the runner-up on 5; single elimination places with and without the Battle for Third; what if picks and a pick for a match whose teams are not known; the league table with draws, the head-to-head tie-break and shared ranks |
| `app/Features/Scoring/Tests/Feature/Actions/GenerateBracketActionTest.php` | The ability; a 5-team double elimination audited once; numbering after hand-made rounds; the last sequence; rebuild and remove; refused Final ranking only, judged, after results, a bad seeding, another edition and other roles with `auth.denied`; no round when the audit row fails; swaps and their refusals; a renamed generated match that keeps its sides, format and existence |
| `app/Features/Scoring/Tests/Feature/Models/EloquentBracketViewTest.php` | Advancing from an approved match, awaiting approval for a submitted one, an empty bracket without generated rounds, and the query budget |
| `app/Features/Scoring/Tests/Feature/Support/SkippedRoundsTest.php` | The Grand Final Reset is skipped only after the winners champion wins the Grand Final, and left out of the round schedule then |
| `app/Features/Verification/Tests/Feature/Listeners/SubmitBracketRankingTest.php` | The final ranking submitted for COA once the last match is approved, the wait for the Grand Final, and a Final ranking only event left to its volunteer |
| `app/Features/Submissions/Tests/Feature/Actions/SubmitMatchResultActionTest.php` (added) | A typed final ranking refused for each generated format with `auth.denied`; a draw refused in each elimination bracket and accepted in a round robin; a result for a reset that is not needed refused |
| `app/Features/Verification/Tests/Feature/Actions/LockEventActionTest.php` (added) | A double elimination event locks without its reset once the winners champion wins the Grand Final, and is refused while the reset waits when the losers champion won |
| `app/Features/Events/Tests/Feature/Actions/SaveEventActionTest.php` (added) | The competition format saved apart from the scoring format and audited, refused on a judged event, and locked once the event has a result version |
| `app/Filament/Tests/Events/EventBracketPageTest.php` | Every format in the organizer, tabulator and publication panels with state labels and the poll; the empty state; a hostile round and squad name encoded; an event of another edition; a volunteer refused; preview, what if and reset write nothing; build, edit, swap and pick refused from a read-only panel |
| `app/Filament/Organizer/Tests/Resources/Events/EventBracketTest.php` | Edit match keeps the teams and refuses a round of another event; swap and its hidden action on a winner-of side; build, rebuild and a duplicate seed; remove and the hidden link; the View page with the Rounds relation and the Bracket action; the Rounds relation manager through the Actions; a flat event list query count |
| `app/Filament/Tests/Events/ReadOnlyRoundsRelationManagerTest.php` | The tabulator and publication Rounds tab lists rounds with no create, edit or delete |
| `app/Filament/Tests/Standings/StandingsPagesTest.php` (added) | Team and event names with markup encoded in the Breakdown, and a deduction shown with the points that count |
| `tests/Feature/DemoIntramuralsSeederTest.php` (added) | The three demo brackets built through the generator with their match states, the walkover and the two round robin draws, and the demo bracket refusals |

Not tested by hand: the pages in a browser and at phone widths (OI-249). The access matrix is unchanged: `scoring.manage_rounds` is reused.

## Architecture tests

| Test | Rule |
|---|---|
| Feature isolation | One `arch()` expectation per feature. `tests/Architecture/FeatureMap.php` holds the allowed dependencies. The internal namespaces of any other feature (`Api`, `Listeners`, `Models`, `Policies`, `Providers`) are never usable. The public namespaces (`Actions`, `Contracts`, `DTOs`, `Enums`, `Events`, `Exceptions`) are usable only for a declared dependency, and `Notifications` and `Health` may use the `Events` of any feature. `App\Shared` never depends on a feature (FEA-01) |
| Actions | `final`, name ends in `Action`, exactly one public method `execute` |
| Engines | `final`, exactly one public method `execute`. The classes in `Actions/Engines` of Scoring, Standings, Judging and PublicRanking use no facade, database, clock, `Str`, `now()`, `time()`, `date()` or random function |
| Controllers | `final`, invokable, no other public method |
| Events | Implement `ShouldDispatchAfterCommit` |
| Listeners | Implement `ShouldQueue` |
| DTOs | `final` and `readonly` (or every property readonly) |
| Classes | Concrete feature and shared classes are `final`. Every feature provider is in `bootstrap/providers.php`. The horizontal layer folders (`app/Models`, `app/Services` and similar) stay empty. No test sits in a folder a panel discovers |
| Panel layout (SEMS-33) | `tests/Architecture/FilamentLayoutTest.php`: `App\Filament` never uses `DB`, `ConnectionInterface` or `AuditRecorder`; a feature reaches `App\Filament` only from its `Models\Traits` and its tests; model traits never use `DB`, `ConnectionInterface`, `AuditRecorder` or the feature's `Actions` (ADR-44) |
| Config | No `env()` in `App` |
| Hygiene | `App` declares `strict_types`. No `dd`, `ddd`, `dump`, `var_dump` or `ray` |

The rules are enforced with `FeatureClasses` and `ClassRules` helpers that list the classes and return violation messages, so a failure names the class. A fixture feature under `tests/Fixtures/Features` proves that panel discovery loads only the resources a feature keeps in the folder of that panel.

## Local checks

Husky 9.1.7 installs the hooks in `.husky/`. `composer setup` runs `npm run prepare` to register them, because `.npmrc` sets `ignore-scripts=true` and `npm install` alone would not (TST-11, ADR-32).

| Hook | Runs | Blocks when |
|---|---|---|
| `commit-msg` | A pattern check on the first line that is not a comment | The subject is not `type: [SEMS-#] Action item` with a conventional type and a ticket. `Merge `, `Revert "`, `fixup!` and `squash!` subjects are exempt |
| `pre-commit` | `npm run pre-commit`: Rector, `ide-helper:generate`, `ide-helper:models -RW`, Pint, then `vp check --fix` | A staged file also has unstaged changes (checked first), or a tool fails |
| `pre-push` | `npm run ci:check`, which is `composer ci:check` | Any gate fails |

How `pre-commit` treats the working tree:

| Situation | Behaviour |
|---|---|
| Tools run on the whole project | Rector, Pint and `vp check --fix` rewrite files in place |
| After the tools | Only the paths that were already staged are staged again, so their fixes join the commit. Nothing else is staged |
| Untracked and unstaged files | Stay out of the commit. A tool may still rewrite them in the working tree, and they stay unstaged |
| A file that is partly staged | The commit is refused before any tool runs, with the file names. Stage the rest of the file or undo the unstaged part |
| Generated ide-helper output | `_ide_helper.php` and `.phpstorm.meta.php` are git-ignored, and so is `_ide_helper_models.php`, which `-W` does not write. The model docblocks that `-RW` writes are part of the model file and are committed with it |
| Model docblocks | `ide-helper:models -RW` removes every `@property`, `@property-read`, `@property-write`, `@method` and `@mixin` tag from a model class docblock, hand-written ones included, and writes them again from the local database schema. A model whose table is missing gets no property tags, and a failing model is reported and skipped while the command still exits 0. Run the migrations before committing a model or migration change. Do not hand-edit those tags |

The gate is one command. Its parts are defined here, and other files link to this section instead of repeating them:

| Command | What it runs |
|---|---|
| `composer ci:check` | `composer check`, then `npm test` (Vitest), then `composer test` |
| `composer check` | `refactor:check` (Rector dry run), `lint:check` (Pint test mode), `types:check` (PHPStan), `npm run check` (`vp check`), `npm run types:check` (`vue-tsc`) |
| `composer test` | `artisan config:clear`, `route:clear` and `event:clear`, then `artisan test --parallel` (D115, SEMS-58; was `artisan test`). A route cache (left by `composer reset`, which runs `optimize`) names unnamed routes `generated::...`, and the access-matrix coverage test would report `broadcasting/auth` as missing |
| `composer fix` | Rector, Pint, then `npm run check:fix` |

## Query budgets and stress runs

SEMS-42 (2026-11-10, D61). Speed is proven in the suite by query counts, never by a timing assertion. A budget test builds one row and then many (distinct events, so a per-event read shows), counts the queries of the same read with `QueryCounter::during` (in `app/Features/Submissions/Tests/Support` and `app/Features/Verification/Tests/Support`), and expects the count with many rows to equal the count with one and to stay within the budget. A Livewire page test calls `app()->forgetScopedInstances()` before each count, because `ResultListingContext` is a scoped singleton that would otherwise keep the first render's events.

| Read | Budget | Test |
|---|---|---|
| Event lifecycle page (`EventLifecycle::page`) | 9 | `app/Features/Verification/Tests/Feature/Queries/EventLifecycleTest.php` |
| Activity feed (`ActivityFeed::page`, through `Decisions::feed`) | 10 | `DecisionQueriesTest.php`, same folder |
| Review queue (`ReviewQueue::rows`) | 8 | `ReviewQueueTest.php`, same folder |
| Publication result feed | 10 | `app/Filament/Publication/Tests/Resources/ResultFeed/ResultFeedResourceTest.php` |
| Organizer result monitor | 7 | `app/Filament/Organizer/Tests/Resources/ResultMonitor/ResultMonitorResourceTest.php` |
| Judging progress (`ProgressBoard::rows`) | 10 | `app/Features/Judging/Tests/Feature/Queries/ProgressBoardTest.php` |
| A list export (teams, 30 and 499 rows, read in one 500-row chunk) | 12, constant | `app/Filament/Tests/Reporting/ExportActionsTest.php` |
| Standings facts of a recompute (`StandingsInputLoader::facts`, inside every approval, correction and tie decision) | 12 (9 until SEMS-51 added the deliberation status and the active deductions, 11 until SEMS-52 added the active additions) | `app/Features/Standings/Tests/Feature/Support/StandingsInputLoaderTest.php` |
| Deliberation reads of the consolidation board (`DeliberationPanel`, 1 event and 1 deduction against 30 events and 50 deductions) | 17, constant | `app/Filament/Tabulator/Tests/Pages/ConsolidationDeliberationTest.php` |
| Additions page, consolidation board and standings page (1 addition against 200 additions) | Constant | `app/Filament/Tabulator/Tests/Pages/AdditionsPageTest.php` |
| Telegram `/pending` (`PendingReviews::rows` and today's events, 3 waiting results against 7) | Constant (SEMS-60) | `app/Features/Telegram/Tests/Feature/StaffCommandsTest.php` |
| Organizer Judges table (2 judges against 12, one refresh of the 5 s poll) | Constant (SEMS-65) | `app/Filament/Organizer/Tests/Resources/JudgingSetups/JudgesRelationManagerTest.php` |
| Tabulator Assigned rounds list of a volunteer (few rounds against many) | Constant (SEMS-67) | `app/Filament/Tabulator/Tests/Resources/Volunteers/AssignedRoundsRelationManagerTest.php` |
| Bracket read (`EloquentBracketView::forEvent`, 4 teams against 16) | At most 4, constant (SEMS-70) | `app/Features/Scoring/Tests/Feature/Models/EloquentBracketViewTest.php` |
| Organizer event list with the Bracket action (few events against many) | Constant (SEMS-70) | `app/Filament/Organizer/Tests/Resources/Events/EventBracketTest.php` |
| Public schedule (`PublicScheduleQuery::forPublicEdition`, `/schedule`) | 11 (constant, 10 warm since SEMS-59: one more read for the session teams; 11 since SEMS-67: one read for the scheduled rounds) | `app/Features/Events/Tests/Feature/Api/SchedulePageTest.php` |
| Batch contract reads (`forEvents`, `entriesForEvents`, `sessionsForEvents`, `pointsTablesForEvents`, `latestPerScopeForEvents`, `findMany`) | 1 or 2 each, 0 for an empty list | The catalog query tests of Scoring, Events and Submissions |

Page loads measured before and after on the demo data (`DemoIntramuralsSeeder`, 52 scored events, 31 result versions): the queries of the first GET of each page, counted with `DB::listen` in a temporary test that was not kept (2026-11-10).

Measured again on the SEMS-48 demo data (59 scored events, 142 rounds, 92 result versions, 2026-11-15, same method): Tabulator event lifecycle 39, Publication result feed 12, Organizer and Publication tabulator activity 14, Tabulator dashboard 40, Organizer and Tabulator judging progress 13, Tabulator verification queue 24, Tabulator review page of a round result 19, Organizer rounds 8, sessions calendar 10, Tabulator standings 6, `/` 2, `/schedule` 9. Every query reads a set (`where ... in`), none runs once per row. The lifecycle page is higher than its 18 above because the panel navigation badges now count 11 waiting versions, not because of a per-row read.

| Page | Before | After | What changed |
|---|---|---|---|
| Tabulator event lifecycle | 93 | 18 | Newest version per scope, official versions and sessions read once per page |
| Publication result feed | 53 | 9 | Entry codes read once per edition, not once per event |
| Organizer tabulator activity | 40 | 16 | Result versions of the page read in one query, round names in one |
| Publication tabulator activity | 39 | 15 | The same |
| Tabulator dashboard | 54 | 42 | Its widgets read rounds and decision versions in one query each. What is left is a fixed number of edition and event lookups per widget (OI-152) |
| Organizer judging progress | 20 | 16 | Rounds of every judged event in one query |
| Tabulator and publication judging progress | 19 | 15 | The same |
| Tabulator verification queue | 25 | 25 | Already constant. It pages its 100 oldest rows at 25, 50 or 100 (OI-152) |
| Tabulator review page | 20 | 20 | Constant |
| Every other panel page | 6 to 16 | Unchanged | Constant |
| `/`, `/board/standings.json`, `/api/v1/public/standings` | 2 | 2 | The edition and the newest snapshot. No per-viewer query beyond that |
| Volunteer and judge API reads | 4 to 14 | Unchanged | Constant |
| `sems:release-due` | 7 | 7 | Constant |

Before SEMS-42 the standings facts read the teams, the entries and the points table once per scored event (three queries per event, read from the code, not measured). After it they take 9 queries for any number of events.

`EXPLAIN` on the local MySQL 8.0 (read-only, 2026-11-10): the hot queries use the indexes of [07-data-model.md](07-data-model.md). Only the unfiltered newest-first lists of the admin audit log and notification log scan the table (`type: ALL`, `Using filesort`), and MySQL kept that plan even with an index on the sort column at the local volume, so none was added (OI-153).

`EXPLAIN ANALYZE` again in SEMS-58 (local MySQL 8.0.46, not 8.4, 2026-11-24). The admin audit log list (`App\Filament\Components\Tables\AuditLogTable`, `defaultSort('occurred_at', 'desc')`, 25 per page) runs `SELECT * FROM audit_log ORDER BY occurred_at DESC, id DESC LIMIT 25`. At 1,041 demo rows MySQL now chooses an index on the sort column, so `audit_log (occurred_at)` was added (migration `2026_11_24_145125_add_occurred_at_index_to_audit_log_table`, reversible, rollback tested). This reverses the SEMS-42 finding for the audit log. It was the only speed fix in SEMS-58.

| Plan | Audit log list |
|---|---|
| Before | `Sort: occurred_at DESC, id DESC` over `Table scan on audit_log` (1,041 rows), 6.2 ms |
| After | `Index scan on audit_log using audit_log_occurred_at_index (reverse)` (25 rows), 0.10 ms |

The edition-filtered list keeps `audit_log_edition_id_occurred_at_index` (reverse range scan, unchanged). The review queue uses `result_versions_state_submitted_at_index` (0.06 ms), no change needed. The notification log stays without an index: it has 0 rows in the demo, so no plan can prove one (OI-153 stays open for it). No query budget above changed in SEMS-58, and no new hot read was found: the stressed volunteer and judge reads are the "Volunteer and judge API reads" row (4 to 14).

Stress runs (`tests/Stress`) hit only the local Herd site `https://scoring-and-event-monitoring-system.test`. No suite in `phpunit.xml` includes `tests/Stress`, so `composer ci:check` and CI never run them. SEMS-42 stressed read paths only (D61). SEMS-58 widened that (D114): the suite also signs in as a demo volunteer and a demo judge, stresses every volunteer and judge read, proves each role is refused the other's reads under load, and storms one result submission. Stress writes run only on the local demo edition. Panels are not stressed (the Filament sign-in is a Livewire form, and the panel query budgets cover them). The tests assert zero failed requests only, never a time.

| File | What it proves |
|---|---|
| `Stress.php` | Shared class `Tests\Stress\Stress`: the host, `SECONDS` 10, `LIMITED_SECONDS` 5, `PUBLIC_VIEWERS` 50, `STORM_CLIENTS` 2, `STORM_SECONDS` 3, a sign-in helper per actor, sign-out, and `measured()`, which prints one benchmark row per run from the stressless Duration API |
| `ReadPathsStressTest.php` | `/`, `/schedule` and `/board/standings.json` at 50 clients for 10 s, and `/api/v1/public/standings`, `/api/v1/branding` and `/api/v1/privacy-notice` at 1 client for 5 s, with no failure |
| `VolunteerReadsStressTest.php` | `/api/v1/me`, `/api/v1/volunteer/assignments`, `/api/v1/volunteer/results` and `/api/v1/volunteer/events/{first assignment}` at 1 client for 5 s each, then every request to `/api/v1/judge/assignments` is refused (403) |
| `JudgeReadsStressTest.php` | `/api/v1/me`, `/api/v1/judge/assignments`, `/api/v1/judge/rounds/{first round}` and its `my-scores`, then every request to `/api/v1/volunteer/assignments` is refused (403) |
| `SubmissionStormStressTest.php` | Finds the first unlocked assignment with an unsubmitted scope, posts one ranked result with one `Idempotency-Key` from 2 clients for 3 s, expects zero failures and version 1 for that scope |

Each signed-in test signs in once and signs out in `finally`. The whole run uses 3 sign-ins, inside the login limit of 5 per minute per IP. Paths behind `sems-api-read` (240 per minute) run as one client inside its limit, because many clients from one IP get 429, which is the limiter working. The credentials come from shell variables, read through the `stress` keys of `config/sems.php` (placeholders in `.env.example`): `SEMS_STRESS_VOLUNTEER`, `SEMS_STRESS_VOLUNTEER_PASSWORD`, `SEMS_STRESS_JUDGE` and `SEMS_STRESS_JUDGE_PIN`. Without them the signed-in tests are skipped. They are never committed. The old `volunteer1` sign-in (`SEMS_LOCAL_ACCOUNTS_PASSWORD`) is no longer used, because `volunteer1` has no assignments and read empty lists.

How to run, with Herd serving the site:

1. `php artisan optimize:clear`, then `php artisan migrate:fresh --seed` and `php artisan db:seed --class=DemoIntramuralsSeeder`. The seeder prints the demo passwords and judge PINs once. Keep them out of the repo.
2. Sign in once in the volunteer PWA as a demo volunteer (for example `demo.vol1`) and change the password. A demo volunteer must change it before any read (`403 password-change-required`).
3. Pick a judge of an event that is still open (for example `DMO-TLM-J1`, Talumpati). A judge of a past event is refused at sign-in.
4. Set the variables, run, then clear them:

   ```powershell
   $env:SEMS_STRESS_VOLUNTEER = 'demo.vol1'
   $env:SEMS_STRESS_VOLUNTEER_PASSWORD = '<new password>'
   $env:SEMS_STRESS_JUDGE = 'DMO-TLM-J1'
   $env:SEMS_STRESS_JUDGE_PIN = '<pin>'
   vendor/bin/pest tests/Stress
   Remove-Item Env:SEMS_STRESS_*
   ```

5. Each storm uses up one result scope. When none is left the storm test fails with a message to reseed. Restore the local data afterwards (`composer reset`, or the `migrate:fresh` and demo seed of step 1).

Run `php artisan view:cache` first after any `optimize:clear`: on a cold view cache, 50 clients compile the same Blade view at once and Windows refuses the overlapping `rename()` of the compiled file, so a few requests answer 500 (seen once in SEMS-58 on `/`: 2 of 104 failed, then 0 with warm views). The host never sees this, because `deploy/deploy.sh` and the container entrypoint run `php artisan optimize`, which compiles the views before traffic.

Ad hoc: `vendor/bin/pest stress <url> --concurrency=50 --duration=10`. On its first run the plugin downloads k6 2.1.0 from GitHub releases into `vendor/pestphp/pest-plugin-stressless/bin` without a checksum, so run it only on a developer machine, never in CI or on a host.

### Benchmark 2026-11-25

SEMS-58, run 2: all 9 tests passed, 36 assertions, 132 s. Local MySQL 8.0.46.

| Path | Clients | Run | Requests | Rate | Success | Avg ms | Med ms | p90 ms | p95 ms |
|---|---|---|---|---|---|---|---|---|---|
| `/` | 50 | 16.0 s | 126 | 7.89/s | 100.0 % | 5015 | 6169 | 6790 | 7072 |
| `/schedule` | 50 | 17.0 s | 113 | 6.66/s | 100.0 % | 5760 | 6639 | 7522 | 7652 |
| `/board/standings.json` | 50 | 11.1 s | 267 | 24.08/s | 100.0 % | 1902 | 2037 | 2213 | 2261 |
| `/api/v1/public/standings` | 1 | 5.0 s | 29 | 5.78/s | 100.0 % | 172 | 153 | 219 | 238 |
| `/api/v1/branding` | 1 | 5.0 s | 26 | 5.18/s | 100.0 % | 191 | 168 | 197 | 287 |
| `/api/v1/privacy-notice` | 1 | 5.1 s | 26 | 5.10/s | 100.0 % | 194 | 182 | 220 | 298 |
| `/api/v1/me` (volunteer) | 1 | 5.1 s | 25 | 4.92/s | 100.0 % | 201 | 191 | 241 | 302 |
| `/api/v1/volunteer/assignments` | 1 | 5.2 s | 21 | 4.07/s | 100.0 % | 244 | 224 | 276 | 360 |
| `/api/v1/volunteer/results` | 1 | 5.1 s | 21 | 4.13/s | 100.0 % | 240 | 226 | 271 | 368 |
| `/api/v1/volunteer/events/51` | 1 | 5.1 s | 20 | 3.91/s | 100.0 % | 253 | 234 | 357 | 411 |
| `/api/v1/judge/assignments` as the volunteer (refused) | 1 | 5.2 s | 24 | 4.62/s | 0.0 % (every request 403, expected) | 213 | 198 | 243 | 352 |
| `/api/v1/me` (judge) | 1 | 5.1 s | 19 | 3.71/s | 100.0 % | 267 | 215 | 355 | 691 |
| `/api/v1/judge/assignments` | 1 | 5.1 s | 21 | 4.12/s | 100.0 % | 240 | 205 | 253 | 356 |
| `/api/v1/judge/rounds/133` | 1 | 5.1 s | 21 | 4.12/s | 100.0 % | 240 | 214 | 342 | 466 |
| `/api/v1/judge/rounds/133/my-scores` | 1 | 5.1 s | 24 | 4.68/s | 100.0 % | 212 | 180 | 252 | 370 |
| `/api/v1/volunteer/assignments` as the judge (refused) | 1 | 5.3 s | 28 | 5.30/s | 0.0 % (every request 403, expected) | 187 | 171 | 213 | 306 |
| `POST /api/v1/volunteer/events/51/results` storm, one key | 2 | 3.1 s | 29 | 9.35/s | 100.0 % (1 created, 28 replayed 200 with `Idempotency-Replayed: true`) | 208 | 182 | 321 | 366 |

A replayed submission returns the same fields as the 201 body in a different key order (MySQL JSON storage). That is equal JSON, not a bug. No speed fix was made to these paths in SEMS-58, so the difference from 2026-11-10 is Herd load, not code.

### Benchmark 2026-11-10 (before)

SEMS-42. The plugin printed the average request time only. A queue worker was delivering the demo notifications during the run.

| Path | Clients | Requests | Success | Average |
|---|---|---|---|---|
| `/` | 50 for 10 s | 110 (6.2 per second) | 100 percent | 7,357 ms |
| `/board/standings.json` | 50 for 10 s | 159 (11.4 per second) | 100 percent | 3,956 ms |
| `/api/v1/public/standings` | 1 for 5 s | 14 | 100 percent | 356 ms |
| `/api/v1/branding` | 1 for 5 s | 13 | 100 percent | 369 ms |
| `/api/v1/me` | 1 for 5 s | Not recorded | 100 percent | 426 ms |
| `/api/v1/volunteer/assignments` | 1 for 5 s | 10 | 100 percent | 471 ms |
| `/api/v1/volunteer/results` | 1 for 5 s | 11 | 100 percent | 445 ms |

A single request to Laravel's empty `/up` takes 0.5 to 1.1 s through Herd on this machine (0.5 to 0.8 s on 2026-11-10), and at 50 clients Herd serves 6 to 24 requests per second, so these times measure the local Herd PHP workers, not SEMS. `/api/v1/branding` at 50 clients from one IP answered 429 with `Retry-After`. NFR-PERF-002, 004 and 006 stay unmeasured until the k6 load test on the host (OI-70). Judge reads are stressed since SEMS-58 (D114), signed in as a demo judge of an open event. Until then they were not, because the local data had no judge with a known PIN.

## CI gates

The workflow `.github/workflows/tests.yml` (TST-12) has three jobs since SEMS-58 (D115). Until then one `ci` job ran `composer setup` and `composer ci:check` serially, and a `mysql` job ran the whole suite on MySQL 8.4.

| Job | Runs | Timeout |
|---|---|---|
| `check` | `composer setup`, `composer check`, `npm test` | 30 min |
| `tests` (matrix, `shard: [1, 2, 3, 4]`) | `./vendor/bin/pest --parallel --shard=N/4` on SQLite | 45 min |
| `mysql` (matrix, `shard: [1, 2, 3, 4]`) | `./vendor/bin/pest --parallel --shard=N/4` on a MySQL 8.4 service. `migrate:fresh --seed` runs on shard 1 only | 45 min (was 90) |

Both matrices set `fail-fast: false`, so one failing shard does not cancel the others. The runner has no MySQL, so the `check` and `tests` jobs create `database/database.sqlite` and set `DB_CONNECTION=sqlite` and `DB_DATABASE`, because `.env.example` points at MySQL. In `mysql`, `DB_CONNECTION=mysql` overrides the SQLite value of `phpunit.xml`. Tests compare JSON columns through `Tests\Support\CanonicalJson`, because MySQL returns object keys in a different order than SQLite. Pinned action SHAs, `contents: read`, `persist-credentials: false` and the concurrency group are kept: a new run on the same branch cancels the older one, except on `main`. Composer downloads are cached on `composer.lock` and npm downloads on `package-lock.json`.

Measured locally on 2026-11-24 (16 logical cores):

| Run | Tests | Result | Time |
|---|---|---|---|
| Serial `php artisan test --compact` | 8,674 | 8,673 passed, 1 skipped, 93,312 assertions | 1,696 s (28.3 min), slightly high because other local work ran beside it |
| `vendor/bin/pest --parallel --compact` | 8,674 | 8,673 passed, 1 skipped, 93,312 assertions | 412 s (6.9 min), 4.1 times faster |
| `vendor/bin/pest --shard=N/4 --list-tests` | 3,078 + 1,922 + 1,850 + 1,824 = 8,674 | Same count as serial | Not timed |

Pest splits shards by test file without a timing file, so shard 1 is the heaviest. `--update-shards` (a committed `tests/.pest/shards.json`) would balance them by time and was not added, because it is not needed yet. The first parallel run failed at load: `tests/Feature/EndToEndTest.php`, `tests/Feature/JudgedPathTest.php` and `app/Features/Notifications/Tests/Feature/DeliveryPipelineTest.php` had `use LogicException;` in files without a namespace. PHP warns that such a `use` has no effect, and under paratest the file loads after Laravel's error handler, which turns the warning into an exception. The three no-op imports were removed (commit a3f0bd4).

The new matrix has not run on GitHub yet. It needs a push by the owner, then all 8 shard jobs and the `check` job must be green (drift 59). A local hook can be skipped, so the CI check is the backstop. It must be made a required check on `main` in the GitHub branch rules, now under the new job names `check`, `tests (1..4)` and `mysql (1..4)` (drift 21). That is a repository setting for the owner and is not done by the code (tracked in the [drift list](27-open-items.md#repository-drift)).

| Gate | Command | Status |
|---|---|---|
| Refactor | `composer refactor:check` (Rector dry run) | Wired in `composer check` |
| PHP style | `composer lint:check` (Pint test mode) | Wired in `composer check` |
| PHP types | `composer types:check` (PHPStan) | Wired in `composer check`, level `max` |
| JS lint and format | `npm run check` | Wired in `composer check` |
| JS types | `npm run types:check` | Wired in `composer check` |
| PHP tests | `php artisan test --parallel` locally, `./vendor/bin/pest --parallel --shard=N/4` in CI | Wired in `composer test` and the CI `tests` matrix (D115, SEMS-58). Matrix not yet seen on GitHub (drift 59) |
| MySQL 8.4 migration job | CI matrix `mysql`, `migrate:fresh --seed` on shard 1 | Wired. Green on `main` on 2026-10-11 as one job. The 4-shard form is not yet seen on GitHub (drift 59) |
| MariaDB syntax guard | `tests/Feature/Migrations/MariaDbSyntaxTest.php` in the normal suite | Production runs MariaDB 10.11 (D223, ADR-47) and CI has no MariaDB job. The test scans the SQL in the code and migrations and refuses `JSON_` functions, `GROUP_CONCAT`, `FIELD(`, `ON DUPLICATE` and `drop check`. The SEMS-81 migrations still need a replay on the MariaDB QA database (OI-300) |
| Dependency audits | `composer audit`, `npm audit --omit=dev` | Run by hand in SEMS-58 (2026-11-25): 14 Composer advisories and 1 npm advisory, reported only, bumps need owner approval (OI-208). Still not wired in CI (drift 8) |
| Frontend unit | `npm test` (`vp test run`) | Wired in `composer ci:check`, after `composer check` and before `composer test`, so the pre-push hook and CI run it. 132 files, no DOM (OI-74) |
| Browser, E2E, axe | Pest browser, Playwright | Planned, needs approval |
| Test server deploy | `Jenkinsfile` on `testing` | Wired since SEMS-55. Builds the Docker image and redeploys the QA test server, then waits for `/api/v1/health`. It runs no gate and no test, so a branch reaches `testing` only after the GitHub CI check passes ([19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md#test-server)) |

After feature tests pass, ask for the full suite to be run with `php artisan optimize:clear` and then `vendor/bin/pest --parallel` (was `php artisan test --compact`, which takes about 28 minutes serially).

## Critical flows to test by hand before every event

| # | Flow | Pass |
|---|---|---|
| 1 | A volunteer submits offline, reconnects, and the result appears once | Yes |
| 2 | COA approves, the release delay passes, and the public page updates | Yes |
| 3 | COA corrects a score, and the audit shows before and after | Yes |
| 4 | A judge scores two events and cannot see other judges | Yes |
| 5 | SSG resets a judge PIN and the old token fails | Yes |
| 6 | The scheduler is stopped for 5 minutes, the page does not leak, and it recovers | Yes |
| 7 | Restore from backup on staging | Yes |

Automated coverage of these flows at the time of TB-11: flow 1 by the frontend sync engine tests (in-memory stores) and the API idempotency tests (`IdempotencyMiddlewareTest`), flow 2 by `tests/Feature/EndToEndTest.php`, flow 3 by the correction Action test (before and after in the audit row), flow 4 by `tests/Feature/JudgedPathTest.php` and the judge token scoping tests, and flow 5 by the PIN reset test that revokes the judge's tokens. Flows 6 and 7 are not automated and have never been done. None of the seven has been done by hand on a device or a real host.

## Rehearsal edition

The Rehearsal edition kind (FR-SET-004, [07-data-model.md](07-data-model.md)) runs a mock full day with fake events and fake accounts on the five real teams (the NDDU departments, D2), using real devices and real staff roles. For a local demo with live-looking history, `DemoIntramuralsSeeder` builds a separate local demo edition ([23-runbook.md](23-runbook.md#demo-data), D50). The delivery plan puts it in Phase 4, after the Nov 27 freeze, with the exit "clean rehearsal" on Dec 5, one week before the event ([21-delivery-plan.md](21-delivery-plan.md)). A smaller dry run on staging happens at the Nov 20 checkpoint. The earlier PRD draft said the clean rehearsal was due "at least one week before the freeze (Nov 20)", which contradicted the plan. The corrected reading is one week before the event.

## Definition of done

A story is done when:

1. Its FR has passing feature tests, and its Gherkin scenarios have named tests.
2. Rector, Pint and Larastan (level `max` with the strict rules) are clean, and no baseline or inline ignore was added.
3. The access-matrix test covers any new route, Action or panel action.
4. Audit rows exist for state changes.
5. The UI passes axe on the new screen.
6. The docs are updated in place, with IDs kept stable ([README.md](README.md)).
7. `composer ci:check` is green.

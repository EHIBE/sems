# 20 Testing

| Field | Value |
|---|---|
| Topic | How the system is verified: test layers, golden scoring tests, access-matrix and state-machine tests, CI gates, rehearsal and the hand checks before an event |
| Answers | Which tool tests what. Where tests live. What must pass before a change merges. Which flows are checked by hand before the event. When the rehearsal happens |
| Owns IDs | Rules `TST-01` to `TST-10` |
| Decisions | D21, D24, ADR-16, ADR-19 in [26-decisions.md](26-decisions.md) and [25-adrs.md](25-adrs.md) |
| Related | [05-feature-map.md](05-feature-map.md), [09-scoring-rules.md](09-scoring-rules.md), [11-verification-and-audit.md](11-verification-and-audit.md), [15-roles-and-permissions.md](15-roles-and-permissions.md), [17-security.md](17-security.md) |
| Status | Rewritten in TB-2, 2026-10-09. Only the starter example tests exist today |

## Rules

| ID | Rule |
|---|---|
| TST-01 | Pest 5 is the PHP test runner. Most tests are feature tests. Create them with `php artisan make:test --pest` |
| TST-02 | Feature tests live in `app/Features/<Feature>/Tests`. Cross-feature tests (architecture, access matrix, browser) stay in root `tests/` by default (OI-53) |
| TST-03 | Tests use SQLite in memory (`phpunit.xml`: `DB_DATABASE=:memory:`, array cache and session, sync queue, array mail, null broadcast). A CI job also runs the migrations on MySQL 8.4 to catch engine differences such as generated columns (planned) |
| TST-04 | Models in tests come from the central factories in `database/factories`. Use a factory's custom states before setting attributes by hand. Faker is `fake()`, which is the existing convention |
| TST-05 | A behaviour covered by a test is not re-checked with a verification script or tinker |
| TST-06 | Run the narrowest set of tests that covers the change first, then the wider suite. Tests are re-run after each change to them |
| TST-07 | A test is never weakened, skipped or deleted to make a change pass. Deleting a test needs approval |
| TST-08 | Each Gherkin scenario in [02-functional-requirements.md](02-functional-requirements.md) has one named Pest test. Test names say the behaviour |
| TST-09 | Each protected route, Action or Filament action is in the access-matrix dataset (ACL-12) |
| TST-10 | PHPStan runs at level `max` on all of `app/`, including feature tests. There is no baseline growth |

Pending repo changes, tracked in [../CLAUDE.md](../CLAUDE.md): `phpunit.xml` has testsuites for `tests/Unit` and `tests/Feature` only. `tests/Pest.php` binds `Tests\TestCase` and `RefreshDatabase` to `Feature` only. `phpstan.neon` is level 7. The PHP test paths, the Pest binding and the level change when the first feature is built.

## Test layers

| Layer | Tool | Status | What it covers | Target |
|---|---|---|---|---|
| Unit | Pest 5.3.1 | Installed | Standings function, tie policies, forfeit, judging methods, state machine guards | 100 percent of the worked examples in [09-scoring-rules.md](09-scoring-rules.md) and [10-judging-rules.md](10-judging-rules.md) |
| Feature | Pest with `pest-plugin-laravel` 5.0.1 | Installed | Actions, policies, API endpoints, idempotency, release scheduler | Every FR with a Gherkin example |
| Architecture | Pest `arch()` | Installed with Pest | Feature isolation, no cross-feature model imports, Actions as the only entry into business logic, readonly DTOs, no `env()` outside `config/` | All rules in [05-feature-map.md](05-feature-map.md) enforced |
| Static | Larastan 3.13.0 on PHPStan 2.3.1 | Installed | Types | Level `max`, zero errors, no baseline growth |
| Browser (panels) | `pest-plugin-browser` 5.1.1 | Planned, needs approval | Filament panels: COA approve, reject, correct | 5 key flows |
| Frontend unit | Vitest through `vp test` (4.1.11, a dependency of vite-plus) with Vue Test Utils 2.5.1 | Vitest provided by vite-plus, Vue Test Utils planned | Outbox logic, stores, formatters | The outbox state machine fully covered |
| E2E and offline | Playwright 1.63.0 | Planned, needs approval | Volunteer and judge PWAs: offline submit, reconnect sync | Spike S3 scenarios, also on real devices |
| Accessibility | axe-core with Playwright 4.13.0 | Planned, needs approval | Contrast, labels, focus | No serious or critical issues |
| Load | k6 2.3.0 | Planned, needs approval | [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) | Pass criteria met |

Coverage targets (NFR-MAINT-003): 90 percent line coverage for Scoring and Verification, 70 percent elsewhere. CI runs with `coverage: none`, so a coverage driver is added when the targets are enforced.

## Golden tests for scoring

The worked examples EX-A to EX-G in [09-scoring-rules.md](09-scoring-rules.md) and the judging examples are stored as data-driven fixtures next to the engine tests (`app/Features/Scoring/Tests`, `app/Features/Standings/Tests`, `app/Features/Judging/Tests`). A scoring change cannot merge if any fixture fails. The engines are pure, so property tests also check these invariants:

| Invariant | Statement |
|---|---|
| Determinism | The same inputs give the same output and the same `inputs_hash` |
| Order independence | Shuffling input rows does not change standings |
| Conservation under ties | With the `average` policy, the sum of points awarded across tied places equals the sum of those places' configured points whenever the mean is a multiple of 0.1. For other means the rounding rule applies (OI-57, EX-G) and the sum is within 0.05 per tied entry |
| Forfeit | A forfeit gets 0 points and no rank, and the others stay contiguous under `close_gap` |
| Round isolation | Round results never change standings |
| Integer arithmetic | Engines work in integer tenths and thousandths, and results are identical on SQLite and MySQL |
| Idempotent recompute | Recomputing twice stores the same rows |

## Access-matrix test

One dataset built from the matrix in [15-roles-and-permissions.md](15-roles-and-permissions.md) runs every role against every protected action and asserts allow or deny (ACL-12). A coverage test enumerates the application's routes, Actions and Filament actions that need authorisation and fails if one is missing from the dataset. It also covers every panel for every role, the verification routes with PWA tokens, and denied attempts writing an audit row.

## State machine tests

Table-driven from the transition table T1 to T14 in [11-verification-and-audit.md](11-verification-and-audit.md):

1. Each transition succeeds for its allowed actor with its guard satisfied, and writes the expected `verification_decisions` row, audit row, pointer update, standings recompute and notification.
2. Each transition is refused for every other role (403) and every invalid source state (409).
3. Content columns of a version and all of its entries reject updates once it leaves Draft (D26).
4. Two COA members acting at once: one succeeds, the other gets "already handled" with the current state.
5. A claim expires after 10 minutes and the version returns to Submitted.
6. Approval is refused while photos are pending unless a photo waiver exists.
7. A volunteer edit inside the window creates a new version and supersedes the old one (T13). After the window it is refused.

## API and security tests

Listed in [08-api.md](08-api.md) and [17-security.md](17-security.md): idempotency replay (same key and payload, same key and different payload), problem+json shape, version conflicts, rate limits, the judge allow-list serialiser test, upload validation, the lockout response being identical for real and unknown handles, and the release boundary (nothing before `release_at`, rehearsal editions never released, a stopped scheduler never leaks).

## Architecture tests

| Test | Rule |
|---|---|
| No cross-feature models | One test per feature against every other feature's `Models` namespace (FEA-01) |
| Actions | `final`, name ends in `Action`, one public method `execute` |
| Controllers | Invokable |
| Events | Implement `ShouldDispatchAfterCommit` |
| DTOs | `readonly` |
| Engines | No `DB`, no `Date`, no `now()`, no random functions |
| Config | No `env()` outside `config/` |
| Hygiene | `declare(strict_types=1)` in every file. No `dd`, `dump` or `var_dump` |

## CI gates

| Gate | Command | Status |
|---|---|---|
| JS lint and format | `npm run check` | Wired in `composer ci:check` |
| JS types | `npm run types:check` | Wired |
| PHP style | `composer lint:check` (Pint test mode, inside `composer test`) | Wired |
| PHP types | `composer types:check` (PHPStan, inside `composer test`) | Wired at level 7. Target `max` |
| PHP tests | `php artisan test` (inside `composer test`) | Wired |
| MySQL 8.4 migration job | New CI job | Planned |
| Dependency audits | `composer audit`, `npm audit` | Planned |
| Frontend unit | `vp test` | Planned |
| Browser, E2E, axe | Pest browser, Playwright | Planned, needs approval |

After feature tests pass, ask for the full suite to be run with `php artisan test --compact`.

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

## Rehearsal edition

The Rehearsal edition kind (FR-SET-004, [07-data-model.md](07-data-model.md)) runs a mock full day with fake events and fake departments, using real devices and real staff roles. The delivery plan puts it in Phase 4, after the Nov 27 freeze, with the exit "clean rehearsal" on Dec 5, one week before the event ([21-delivery-plan.md](21-delivery-plan.md)). A smaller dry run on staging happens at the Nov 20 checkpoint. The earlier PRD draft said the clean rehearsal was due "at least one week before the freeze (Nov 20)", which contradicted the plan. The corrected reading is one week before the event.

## Definition of done

A story is done when:

1. Its FR has passing feature tests, and its Gherkin scenarios have named tests.
2. Pint and Larastan are clean, and no baseline was added.
3. The access-matrix test covers any new route, Action or panel action.
4. Audit rows exist for state changes.
5. The UI passes axe on the new screen.
6. The docs are updated in place, with IDs kept stable ([README.md](README.md)).
7. `composer ci:check` is green.

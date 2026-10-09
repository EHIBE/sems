# 20 Testing

| Field | Value |
|---|---|
| Topic | How the system is verified: test layers, golden scoring tests, access-matrix and state-machine tests, local git hooks, CI gates, rehearsal and the hand checks before an event |
| Answers | Which tool tests what. Where tests live. What runs before each commit and push. What must pass before a change merges. Which flows are checked by hand before the event. When the rehearsal happens |
| Owns IDs | Rules `TST-01` to `TST-13` |
| Decisions | D21, D24, D37, ADR-16, ADR-19, ADR-32 in [26-decisions.md](26-decisions.md) and [25-adrs.md](25-adrs.md) |
| Related | [05-feature-map.md](05-feature-map.md), [09-scoring-rules.md](09-scoring-rules.md), [11-verification-and-audit.md](11-verification-and-audit.md), [15-roles-and-permissions.md](15-roles-and-permissions.md), [17-security.md](17-security.md) |
| Status | Rewritten in TB-2, 2026-10-09. Local hooks, the single gate and PHPStan level `max` added in TB-10, 2026-10-09. Only the starter example tests exist today |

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
| TST-10 | PHPStan runs at level `max` with `phpstan-strict-rules` and the Pest extension on `app/`, `bootstrap/app.php`, `config/`, `database/`, `routes/` and `tests/`, which includes feature tests. There is no baseline |
| TST-11 | Three git hooks run through Husky: `commit-msg` checks the subject, `pre-commit` fixes and formats, `pre-push` runs the full gate. They call project scripts for every code check. Apart from that the hooks hold only the commit message pattern (`commit-msg`) and the staging guard (`pre-commit`). They are never skipped (`--no-verify`, `HUSKY=0`) |
| TST-12 | `composer ci:check` is the one gate. The pre-push hook and the CI workflow run the same command, so the two cannot drift |
| TST-13 | A PHPStan error is fixed in the code. There is no baseline and no inline `@phpstan-ignore`. An `ignoreErrors` entry in `phpstan.neon` is allowed only with an identifier, a path and a written reason, and is removed when the cause goes away |

Pending repo changes, tracked in [../CLAUDE.md](../CLAUDE.md): `phpunit.xml` has testsuites for `tests/Unit` and `tests/Feature` only. `tests/Pest.php` binds `Tests\TestCase` and `RefreshDatabase` to `Feature` only. The PHP test paths and the Pest binding change when the first feature is built. `phpstan.neon` already covers `app/`, so feature tests under `app/Features/<Feature>/Tests` are analysed without a change.

Pest closures do not give PHPStan the type of `$this`. Tests therefore call the typed functions of `pest-plugin-laravel` (`get()`, `actingAs()` and the rest of `Pest\Laravel`) and avoid `$this->` helpers where a function exists.

## Test layers

| Layer | Tool | Status | What it covers | Target |
|---|---|---|---|---|
| Unit | Pest 5.3.1 | Installed | Standings function, tie policies, forfeit, judging methods, state machine guards | 100 percent of the worked examples in [09-scoring-rules.md](09-scoring-rules.md) and [10-judging-rules.md](10-judging-rules.md) |
| Feature | Pest with `pest-plugin-laravel` 5.0.1 | Installed | Actions, policies, API endpoints, idempotency, release scheduler | Every FR with a Gherkin example |
| Architecture | Pest `arch()` | Installed with Pest | Feature isolation, no cross-feature model imports, Actions as the only entry into business logic, readonly DTOs, no `env()` outside `config/` | All rules in [05-feature-map.md](05-feature-map.md) enforced |
| Static | Larastan 3.13.0 on PHPStan 2.3.1, with `phpstan-strict-rules` 2.1.0 and the Pest extension | Installed, level `max` | Types and strict rules | Zero errors, no baseline |
| Refactor | Rector 2.7.0 (PHP sets, dead code, code quality, coding style, type declarations) | Installed | Missing types, dead code, and `declare(strict_types=1)` where Rector can prove it safe (see drift 22 in [../CLAUDE.md](../CLAUDE.md)). Applied migrations (`database/migrations`) are skipped. `composer refactor:check` is a dry run that fails on any pending change | Zero pending changes |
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

## Local checks

Husky 9.1.7 installs the hooks in `.husky/`. `composer setup` runs `npm run prepare` to register them, because `.npmrc` sets `ignore-scripts=true` and `npm install` alone would not (TST-11, ADR-32).

| Hook | Runs | Blocks when |
|---|---|---|
| `commit-msg` | A pattern check on the first line that is not a comment | The subject is not `type: [TB-#] Action item` with a conventional type and a ticket. `Merge `, `Revert "`, `fixup!` and `squash!` subjects are exempt |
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
| `composer ci:check` | `composer check`, then `composer test` |
| `composer check` | `refactor:check` (Rector dry run), `lint:check` (Pint test mode), `types:check` (PHPStan), `npm run check` (`vp check`), `npm run types:check` (`vue-tsc`) |
| `composer test` | `artisan config:clear`, then `artisan test` |
| `composer fix` | Rector, Pint, then `npm run check:fix` |

## CI gates

The workflow `.github/workflows/tests.yml` runs `composer setup` and then `composer ci:check` (TST-12). A new run on the same branch cancels the older one, except on `main`. The job times out after 20 minutes. Composer downloads are cached on `composer.lock` and npm downloads on `package-lock.json`. A local hook can be skipped, so the CI check is the backstop. It must be made a required check on `main` in the GitHub branch rules. That is a repository setting for the owner and is not done by the code (tracked in [../CLAUDE.md](../CLAUDE.md)).

| Gate | Command | Status |
|---|---|---|
| Refactor | `composer refactor:check` (Rector dry run) | Wired in `composer check` |
| PHP style | `composer lint:check` (Pint test mode) | Wired in `composer check` |
| PHP types | `composer types:check` (PHPStan) | Wired in `composer check`, level `max` |
| JS lint and format | `npm run check` | Wired in `composer check` |
| JS types | `npm run types:check` | Wired in `composer check` |
| PHP tests | `php artisan test` | Wired in `composer test` |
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
2. Rector, Pint and Larastan (level `max` with the strict rules) are clean, and no baseline or inline ignore was added.
3. The access-matrix test covers any new route, Action or panel action.
4. Audit rows exist for state changes.
5. The UI passes axe on the new screen.
6. The docs are updated in place, with IDs kept stable ([README.md](README.md)).
7. `composer ci:check` is green.

# Developer onboarding

For a new JPG developer joining SEMS. Read this first, then [README.md](../../README.md) to set up your machine.

## The shape of the code

SEMS is one Laravel 13 application, split by feature, not by layer.

```mermaid
flowchart TB
    subgraph Entry["Entry points: translate only"]
        API["API controllers"]
        FIL["Filament panels"]
        CLI["Console commands"]
    end
    subgraph Feature["A feature in app/Features"]
        ACT["Actions: decide, one transaction, audit row"]
        ENG["Engines: pure computation"]
        MOD["Models: persist"]
    end
    API -->|"call"| ACT
    FIL -->|"call the same"| ACT
    CLI -->|"call as system"| ACT
    ACT -->|"compute with"| ENG
    ACT -->|"read and write"| MOD
    ACT -->|"talk to other features through"| CON["Contracts, DTOs, public Actions"]
```

- **17 features** live in `app/Features` (Accounts, Editions, Directory, Events, Submissions, Verification, Scoring, Judging, Standings, PublicRanking, Notifications, Reporting, Audit, Settings, Health, Telegram, Coverage). Each holds its own Actions, models, API, Filament screens, tests and provider.
- **`app/Shared`** holds what every feature needs and none owns: roles and actors, the audit recorder, settings, the clock, problem responses, HTTP middleware.
- **Four Filament panels**: `admin`, `organizer`, `tabulator`, `publication` (JPG, SSG, COA and TVP at NDDU). Panel screens live in `app/Filament/<Panel>`, shared panel parts in `app/Filament/Components`, and each feature's models carry the traits that build their forms and tables. The panel finds its own folder only.
- **Two Vue apps** for phones, in `frontend/apps/volunteer` and `frontend/apps/judge`, on shared packages in `frontend/packages`. They talk to `/api/v1` with tokens.
- **The public pages** are two Inertia pages: `/` reads a static standings file, and `/schedule` (owned by Events, D64) renders the public edition's sessions and scheduled rounds through an allow-listed DTO.
- **Project agents** live in `.claude/agents` and are tracked in git (D65, D66). Each owns one kind of work, named in its one-line description: `sems-navigator` (lookups, read-only), `sems-planner` (plans, read-only), `sems-builder` (backend PHP), `sems-frontend` (Vue, PWA and panel UI), `sems-auth-data` (auth, tokens, policies, privacy allow lists, security fixes), `sems-tests` (tests for existing code), `sems-bug-fixer` (bugs with a regression test) and `sems-security` (security review, read-only). Subagents never commit.
- **Project skills** `sems-quality-gate` (run and fix the gate at the root) and `sems-security-review` (OWASP checks mapped to SEMS controls) live in `.claude/skills/sems-*` and are tracked (D66). They link to the rules here and never restate them. The Laravel Boost skills in `.claude/skills`, `CLAUDE.md` and `.claude/settings.local.json` stay local and ignored.

A feature may use another feature only through its contracts, DTOs or public Actions, and only along an edge listed in `tests/Architecture/FeatureMap.php`. A test fails the build otherwise.

## Rules you will meet on day one

| Rule | Why |
|---|---|
| The panel and the API call the same Action | A rule lives in one place |
| Every privileged Action checks permission again inside, and writes an audit row | Hiding a button is not security |
| No `app()`, `config()` or `now()` inside Actions and engines | They take what they need through the constructor, and time through `Clock` |
| Points and scores are exact decimals, computed as integers | No rounding surprises |
| Results are never edited, only new versions are added | Every change stays traceable |
| No code comments | Names and tests explain the code |
| No new package, no destructive command, no new top-level folder without approval | The owners must agree |

The full list is in [Project rules](#project-rules). It is binding.

## From commit to CI

```mermaid
flowchart LR
    A["git commit"] -->|"pre-commit"| B["Rector, model docblocks, Pint, vp check, re-stage"]
    B -->|"commit-msg"| C["Subject is type: [SEMS-n] Action item"]
    C -->|"git push, pre-push"| D["composer ci:check"]
    D -->|"push"| G["GitHub Actions: check job"]
    D -->|"push"| E["GitHub Actions: tests, 4 shards on SQLite"]
    D -->|"push"| F["GitHub Actions: mysql, 4 shards on MySQL 8.4"]
```

`composer ci:check` runs Rector in dry run, Pint, PHPStan at the strictest level, `vp check`, the TypeScript checks, Vitest and Pest. It took 14 to 25 minutes locally before SEMS-58. Pest now runs with `--parallel` (D115): `composer test` clears the config, route and event caches, then runs `php artisan test --parallel`. The full suite took 412 s against 1,696 s serial on a 16-thread machine (2026-11-24). Never skip a hook. Fix what it reports.

Tests:

- Run `php artisan optimize:clear` before any test run. Cached config overrides the test database in `phpunit.xml`, and the run would wipe your local MySQL.
- One file or one test: `php artisan test --compact tests/Feature/SomeTest.php` or `php artisan test --compact --filter=Name`. These stay serial and are fast enough.
- The whole suite: `composer test`.
- The stress suite (`tests/Stress`) runs only against your local Herd site, never in CI or on a host. Steps in [23-runbook.md](../23-runbook.md#stress-run), coverage and benchmarks in [20-testing.md](../20-testing.md#query-budgets-and-stress-runs).

On Windows the pre-commit hook can fail or hang after `ide-helper:models -RW` rewrites the model docblocks: `pint --parallel` stops with `Failed to write file ... no reason available`, or its workers sit idle (drift 42, seen again in SEMS-58). Run `vendor/bin/pint <changed model files>` (serial), then retry the commit. It passed within four tries in SEMS-58. Never skip the hook.

## Your first week

1. Set up the machine with [README.md](../../README.md). On Windows, run `php`, `composer` and git commits from PowerShell.
2. Run `php artisan db:seed --class=DemoRehearsalSeeder` and click through every panel and both apps. For a live-looking Vivo Marista, with named rounds, COA tiers and judged rounds, run `php artisan db:seed --class=DemoIntramuralsSeeder` instead on a database with no real edition, then `php artisan sems:demo:advance` to move it one step at a time. Clean up with `php artisan sems:demo:purge --force`.
3. Read [docs/README.md](../README.md) and follow one task row of its task index end to end.
4. Read [How to add things](#how-to-add-things) before you add an endpoint, a screen or a table.
5. Pick a ticket from the [plan to the event](../21-delivery-plan.md#plan-to-the-event). Commit as `type: [SEMS-#] Action item`.

## Project rules

These rules bind every change. Each links the file that owns it.

Design

- Turn the acceptance criteria into testable checks before you code, and map them to FR ids ([02](../02-functional-requirements.md)). Entry points translate, Actions decide, pure engines compute, models persist ([04 Layers](../04-architecture.md#layers-and-where-responsibilities-live)).
- The panel and the API call the same Action. A rule never lives in both ([04 Rules](../04-architecture.md#rules)).
- A feature never imports another feature's `Models` and never defines an Eloquent relation across features. Reads go through contracts and DTOs, writes call the other feature's public Action inside the caller's transaction. Architecture tests enforce it ([05](../05-feature-map.md)).
- Inject dependencies through the container. No `app()`, `resolve()`, `config()` or domain facades inside Actions and engines, and time comes from `Clock`. No repository layer, and no interface with one implementation unless a feature boundary needs it ([04 Rules](../04-architecture.md#rules)).
- Guard clauses, early returns, at most two levels of nesting. Throw specific typed exceptions and turn them into problem+json or a panel notification at the boundary. Never swallow one. Return empty collections, never null ([04 Conventions](../04-architecture.md#conventions)).
- Remove real duplication only, keep it simple, build nothing for later, reuse what exists, and name things with the [glossary](../28-glossary.md) terms.

Data

- Every schema change is a new reversible migration made with `php artisan make:migration`. Never edit an applied one. Read the live schema first (`php artisan db:table <table>`). Migrations run on MariaDB 10.11 in production, MySQL 8.4 in CI and SQLite in tests, so engine-specific SQL needs a driver guard ([07](../07-data-model.md)).
- Back every validation rule with a storage constraint. Index lookups and joins. No query per item in a loop. Paginate every list: cursor pagination for feeds, 25 by default, 100 at most. Short lists such as assignments and rounds are exempt (API-06 in [08](../08-api.md#conventions)).
- One `DB::transaction` per multi-step write, with its audit row inside. Events dispatch after commit.
- Result versions, result entries, verification decisions, locked judge scores, tie decisions and audit rows are append-only. Only the lifecycle columns of `result_versions` move (D26). Standings are recomputed, never edited ([11](../11-verification-and-audit.md)).
- Every volunteer create (result, forfeit report, photo) takes an `Idempotency-Key` header, stored in `idempotency_keys`. The judge lock is idempotent by its natural key, result versions carry a unique `client_uuid`, and updates send `expected_version_number` and get 409 on a mismatch ([08](../08-api.md)).
- Scope edition queries by edition. Rehearsal editions never reach the public snapshot or an external channel. Only the release command rebuilds the public snapshot, written atomically. The exceptions are D52, a department or category save republishes the active real edition's snapshot with only the identity refreshed, and D104, a standings curtain hide, edit or reveal republishes the public edition's snapshot the same way; neither ever releases a result ([14](../14-public-ranking.md)).

Security (controls in [17](../17-security.md))

- Deny by default. A policy at every entry point and `Gate::forUser($actor)->authorize` inside every privileged Action. Each panel checks `canAccessPanel`. Hiding a button is never a control, and Livewire actions can be forged.
- Build panel actors with `PanelActor::current()`. Audit rows get the impersonator automatically through `ImpersonationContext` and `PanelActor` during a View as session (D109). Filament ignores a forged call to an action that is hidden or disabled for the role, and the Action still re-authorises (D111).
- Check ownership on every record and never trust a client id or role. Only `tabulator` approves, rejects, corrects, locks, reopens or unlocks, withholds a verified result or publishes it later (D59), and volunteer and judge tokens never reach a verification route. Judge responses are allow lists that never carry another judge's data. Only `super_admin` changes branding or grants, changes or removes a `super_admin` ([15](../15-roles-and-permissions.md)). Every new protected action gets an access-matrix row ([20](../20-testing.md#access-matrix-test)).
- Parameterise every query. Encode all output: no `{!! !!}`, `v-html` or Filament `->html()` on user content. Explicit `Fillable` lists. Validate every input on the server in a Form Request or DTO. Data from the app outbox is untrusted.
- Secrets come only from the environment through `config/`. No new `env()` outside `config/`, and every new key goes in `.env.example` with a placeholder. Hash PINs and passwords, show a generated secret once, and use only Laravel hashing and `Crypt`.
- Audit every state change and every refused privileged attempt. Never log secrets, tokens, PINs, passwords or personal data you do not need. Fail closed.
- Uploads: real JPEG or WebP content, 1.5 MB, 3 per result, re-encoded, metadata stripped, on the private disk behind an authorised route.
- The public page shows no personal data, judge identities, volunteer names or photos. `HandleInertiaRequests` shares only the user fields a page needs ([18](../18-privacy.md)).
- `DB::prohibitDestructiveCommands` stays as configured. Never run a destructive command against a database that is not local.

Process

- Do not guess. Never invent point values, judging formulas, organisation rules, dates or server specs. Record an unknown as an open item in [27](../27-open-items.md).
- No dependency change, destructive command or new top-level folder without approval ([06](../06-tech-stack.md)). Work in the local environment only.
- No code comments. PHPDoc only for analyser types (generics, array shapes, `@property`, `@return`).
- Tests prove behaviour, not one-off scripts or tinker. Never weaken or delete a test or silence an error to pass. PHPStan runs at level `max` with no baseline and no inline ignore, and an `ignoreErrors` entry needs an identifier, a path and a written reason (TST-13). Tests use the typed `Pest\Laravel` functions (`get()`, `actingAs()`), and call `->run()` on `artisan()` before asserting the state it changes ([20](../20-testing.md#rules)).
- Run `vendor/bin/pint --dirty` after any PHP change, then the narrowest tests, then the full suite with `composer test` (parallel). Run `php artisan optimize:clear` first.
- Build a feature completely, with no stubs or placeholders. Edit files in place, never in a parallel copy. Update the owning doc and the [docs map](../README.md), and record a new difference between docs and code in the [drift list](../27-open-items.md#repository-drift).
- Git: commit as one line `type: [SEMS-#] Action item` with a conventional type (D49). Stage only the files of the commit, never `git add -A` or `git add .`. Never skip a hook with `--no-verify` or `HUSKY=0`, fix what it reports. No push, merge, rebase, reset or amend unless the ticket allows it.
- Ticket prompts go in `docs/prompts/`, which git ignores. Delete a ticket's prompt file once the owner says the work is good for push (D62).

## How to add things

Paths are shortened: `F/<Feature>` is `app/Features/<Feature>`, `S/` is `app/Shared/`, `P/<Panel>` is `app/Filament/<Panel>` and `C/<Kind>` is `app/Filament/Components/<Kind>`. Each list names one reference example. Copy its shape, not its domain logic. Create PHP files with `php artisan make:<type> --no-interaction` and move them into the feature folder.

Before you start, check:

- Which feature owns the table or the rule: [05](../05-feature-map.md).
- Whether the call crosses a feature edge, and whether `tests/Architecture/FeatureMap.php` allows that edge. A new edge needs approval and a decision row. When a feature must trigger work in a feature it may not import, declare a contract in the calling feature and bind it in the other one, as `F/Editions/Contracts/StandingsRefresh.php` is implemented by `F/Standings` (`RecomputeAfterScoringChange`).
- Which requirement ids the change maps to: [02](../02-functional-requirements.md).
- Whether an open item blocks it: [27](../27-open-items.md).

### API endpoint under `/api/v1`

Reference: volunteer result submission, `POST volunteer/events/{event}/results`, route name `api.volunteer.results.store`.

1. `F/Submissions/Api/routes.php`: the route inside the middleware group `auth:sanctum`, `CheckAbilities::class.':'.TokenAbilities::VOLUNTEER` (judges use `TokenAbilities::judgeEvent($id)`), `EnsurePasswordChanged`, then `throttle:`+`RateLimiters::API_WRITE` or `API_READ`. Name every route `api.<actor>.<resource>.<verb>` and constrain ids with `whereNumber`.
2. `F/Submissions/Providers/SubmissionsFeatureProvider.php`: `ApiRouteGroup::register(__DIR__.'/../Api/routes.php')` in `boot()`. `S/Http/ApiRouteGroup.php` adds the `api/v1` prefix and the `api` middleware.
3. `F/Submissions/Api/Requests/SubmitResultRequest.php`: extends `VolunteerRequest` (`authorize()` checks for an `Actor`, `actor()` returns `ActorData`). `toData()` returns a `readonly` DTO. Shared rules live in one place (`ResultPayload::rules()`).
4. `F/Submissions/Api/Controllers/SubmitResultController.php`: `final`, invokable, injects the Action into `__invoke`, returns the Resource. No logic.
5. `F/Submissions/Actions/SubmitResultAction.php`: see [Action](#action).
6. `F/Submissions/Api/Resources/ResultVersionResource.php`: an explicit allow list of fields. Judge resources never carry another judge's data.
7. `F/Submissions/Exceptions/VersionConflictException.php`: extends `S/Core/Problems/ProblemException` and returns a `ProblemType` case (PT-01 to PT-11 in [08](../08-api.md#problem-types)). `bootstrap/app.php` renders it as problem+json.
8. `F/Submissions/Api/Middleware/EnforceIdempotency.php`: add it to every volunteer create. The Action also replays on `client_uuid`.
9. `frontend/packages/api-client/src/routes.ts`, `client.ts`, `schemas/*.ts`: run `npm run types:check` (it runs `wayfinder:pwa`), import the generated route in `routes.ts`, and add a typed call in `client.ts` that parses the answer with a zod schema.
10. `tests/AccessMatrix/AccessMatrix.php`: a `MatrixRow::route(...)` row, see [Access-matrix row](#access-matrix-row).

Tests (copy `F/Submissions/Tests/Feature/Api/SubmitResultApiTest.php`): the happy path with its status code, 401 for a guest, 403 for a token without the ability, 404 for another actor's id, 409 on a version conflict, 422 on invalid input, 429 from the limiter, the replay with `Idempotency-Replayed: true` (`IdempotencyMiddlewareTest.php`), and the exact resource shape (`ResourceShapesTest.php`). Helpers are in `F/Submissions/Tests/Support/` (`Api.php`, `ApiVolunteer.php`, `Problems.php`).

Easy to miss: the access-matrix row, the Wayfinder regeneration, the `Retry-After` header on 429, and the `X-Request-Id` header on every response.

### Panel screen or action

Reference: the tabulator approve on `P/Tabulator/Pages/ReviewPage.php`, method `approveAction()`. For a resource: `P/Organizer/Resources/Teams/` (`TeamResource.php`, `Schemas/TeamForm.php`, `Tables/TeamTable.php`) with `F/Directory/Models/Traits/Forms/TeamFormTrait.php` and `Tables/TeamTableTrait.php`.

1. Put the page in `P/<Panel>/Pages`, the widget in `P/<Panel>/Widgets`, the Livewire component in `P/<Panel>/Livewire`, or the resource in `P/<Panel>/Resources/<Plural>/` with `<Name>Resource.php`, `Pages`, `Schemas/<Name>Form.php`, `Tables/<Name>Table.php` and `RelationManagers`. `app/Providers/Filament/FeaturePanelProvider.php` discovers those four folders. Anything two panels share goes in `C/<Kind>` (for example `C/Concerns`, `C/Notification`, `C/Pages` for a page base class), which is not discovered (ADR-44).
2. Build the fields and columns on the model: a trait `F/<Feature>/Models/Traits/Forms/<Model>FormTrait.php` with `public static function getForm(): array` (or a named variant such as `getVolunteerForm`), `Tables/<Model>TableTrait.php` with `getTableSchema` and `getFilters`, `Infolists/<Model>InfolistTrait.php` with `getInfolist`, used by the model. `Schemas/<Name>Form.php` and `Tables/<Name>Table.php` are a thin `configure()` that calls them. A trait never writes and never calls an Action (`tests/Architecture/FilamentLayoutTest.php`).
3. Inject the Action into the action closure: `->action(function (ApproveResultAction $approve) { ... })`. The container resolves it (spike S2, `tests/Spikes/FilamentActionInjectionTest.php`). Never call `app()`.
4. Pass the actor from the panel helper (`C/Concerns/PanelActor::current()`). Never take a role or a user id from Livewire state.
5. Gate visibility with the policy (`C/Concerns/PanelAccess::allows('approve')`). This only hides the button. The Action authorises again, because Livewire calls can be forged.
6. Turn a `ProblemException` into a notification and halt (`ReviewPage::guarded()` with `C/Notification/VerificationActionFeedback::halt()`). On success send `Notification::make()->success()`.
7. Lock ids that must not change with `#[Locked]` on Livewire properties.

Tests (copy `P/Tabulator/Tests/Pages/ReviewPageTest.php`, and for a resource `P/Organizer/Tests/Resources/Teams/TeamResourceTest.php`) go in `P/<Panel>/Tests`, never inside `Resources`, `Pages`, `Widgets` or `Livewire`, which the panel discovers (`StructureTest`): `Livewire::test(...)->callAction('approve')->assertNotified(...)`, a visibility dataset per state with `assertActionVisible` and `assertActionHidden`, and the domain refusal shown as a notification.

### Action

Reference: `F/Verification/Actions/ApproveResultAction.php`.

1. Shape: `#[RequiresAbility(VerificationAbilities::APPROVE)] final readonly class`, constructor injection, one public `execute(ActorData $actor, <Input>Data $input)`.
2. Authorise first: `$this->authorizer->authorize($actor, 'approve', VerificationAbilities::APPROVE, AuditSubject::ResultVersion, $id)`. The authorizer (`F/<Feature>/Support/<Feature>Authorizer`, or `DirectoryAccess` and `RoundAccess` in `Policies`) uses `Gate::forUser($actor)`, writes `auth.denied` on a refusal and throws.
3. One transaction: `$this->database->transaction(...)` on an injected `Illuminate\Database\ConnectionInterface`, with the audit row (`S/Audit/AuditRecorder`) inside it.
4. Events after commit: `$this->dispatcher->dispatch(new ResultApproved(...))`. The event is `final readonly` and implements `ShouldDispatchAfterCommit`.
5. Time: inject `S/Support/Clock`. Never `now()`.
6. Cross-feature write: call the other feature's public Action inside the transaction (here `TransitionResultVersionAction` from Submissions).

Tests (copy `F/Verification/Tests/Feature/Actions/ApproveResultActionTest.php`): the change and its audit row, every other role refused with an `auth.denied` row, and a rollback when the last step fails (`F/<Feature>/Tests/Support/FailingAuditRecorder.php`). Use the feature's `World` builder and `FrozenClock` (`F/<Feature>/Tests/Support/`). Add the new ability to the access matrix, or `AccessMatrixCoverageTest` fails.

### Pure engine

Reference: `F/Scoring/Actions/Engines/ComputeEventPoints.php`. Others: `ValidateRanking`, `ComputeStandings`, `TabulateAverage`, `SnapshotBuilder`.

1. Place and shape: `F/<Feature>/Actions/Engines`, `final readonly`, one public `execute(Input): Result`, typed input and output DTOs.
2. Purity: no database, facades, Carbon, clock, `config()`, `app()`, time or random functions. `tests/Architecture/HygieneTest.php` and `StructureTest.php` fail the build otherwise.
3. Numbers: integer tenths for points and thousandths for raw scores. Never float.

Tests in `F/<Feature>/Tests/Unit/Engines/`: a golden dataset of the worked examples EX-A to EX-I ([09](../09-scoring-rules.md)), edge cases and properties (copy `ComputeEventPointsGoldenTest.php`, `ComputeEventPointsEdgeCasesTest.php`, `ComputeEventPointsPropertiesTest.php`, and `F/Standings/Tests/Unit/Engines/ComputeOverallScoresTest.php` for EX-H and EX-I).

### Migration, model and factory

Reference: `database/migrations/2026_10_10_000730_create_attachments_table.php`, `F/Submissions/Models/Attachment.php`, `database/factories/AttachmentFactory.php`.

1. Read the table in [07](../07-data-model.md) and the live schema first (`php artisan db:table <table>`, or the migration files).
2. `php artisan make:migration --no-interaction`. Never edit an applied migration. Every validation rule has a storage constraint, every lookup column an index.
3. A CHECK constraint goes behind `if (DB::getDriverName() === 'mysql')`. SQLite runs the tests, MySQL 8.4 runs the CI job `mysql` and may run locally, and MariaDB 10.11 runs production (ADR-47). Keep SQL portable to both: `MariaDbSyntaxTest` refuses `JSON_` functions, `GROUP_CONCAT`, `FIELD(` and `ON DUPLICATE`. A server on the `mariadb` driver skips the guarded checks (OI-301).
4. The model is `final`, has `#[Fillable([...])]`, `casts()` and `newFactory()`. It lives in the feature's `Models` folder, with no relation to another feature's model.
5. The factory is `final` in `database/factories` with the states tests need.
6. Run `php artisan migrate` locally before committing, because the pre-commit hook rewrites the model docblock from the schema (`ide-helper:models -RW`).
7. Append-only content (D26) throws `ImmutableRecordException` on update and delete.

Tests: the model's immutability in `F/<Feature>/Tests/Feature/Models`, and a portability case in `tests/Spikes/SchemaPortabilityTest.php` for generated columns or circular keys. `tests/Architecture/RawSqlTest.php` covers raw SQL aliases.

### Broadcast channel

Reference: `F/Notifications/Broadcasting/TabulatorChannel.php` on `EditionRoleChannel`.

1. A channel class with a `PATTERN` built by `ChannelName`, joined only by the right role for an edition that exists (`EditionRoleChannel::join`).
2. Register it in `routes/channels.php` with `Broadcast::channel(X::PATTERN, X::class)`.
3. The event implements `ShouldBroadcastNow` and `ShouldDispatchAfterCommit`, and returns a `PrivateChannel` and an allow-list payload. Rehearsal data never reaches a public channel.
4. The apps subscribe through `frontend/packages/echo` (`subscribeUser`, `subscribeJudge`).

Tests (copy `F/Notifications/Tests/Feature/BroadcastAuthEndpointsTest.php` and `ChannelAuthorisationTest.php`): the pattern is registered, the right role and edition join, and every other role and an app token are refused.

### Access-matrix row

Every new ability and every new authenticated route needs a row in `tests/AccessMatrix/AccessMatrix.php`:

```php
MatrixRow::route('api.volunteer.results.store', ['volunteer'],
    fn (User $actor): bool => self::apiAllows($actor, 'api.volunteer.results.store')),
MatrixRow::ability('verification.approve', ['tabulator'],
    fn (User $actor): bool => Gate::forUser($actor)->allows('approve', Decision::class)),
```

`AccessMatrixCoverageTest.php` fails when an Action carries a `#[RequiresAbility]` or a route carries `auth`, `can:` or an ability middleware without a row (`ProtectedSurface.php` collects them). `AbilityMatrixTest.php` and `RouteMatrixTest.php` run every actor against every row. A row that allows `admin` also allows `super_admin` (`MatrixRow`). Panel entry is tested apart in `F/Accounts/Tests/Feature/PanelAccessTest.php`.

### Volunteer or judge app screen

Reference: the volunteer History screen.

1. Route in `frontend/apps/volunteer/src/router.ts` with `lazyView(() => import(...))`. Guards are in `features/auth/guards.ts`.
2. View in `features/<area>/<Name>View.vue`, built from `@sems/ui` components (`frontend/packages/ui`) and the kit tokens. States: loading (`SkeletonRows`), empty (`EmptyState`), error (`ErrorState`), offline and conflict.
3. Pinia store in `features/<area>/use<Name>Store.ts`. Reads go through the repository (`shared/repository.ts`) with the cache fallback. Writes go through the outbox (`@sems/offline-queue`).
4. API calls only through `@sems/api-client` (Wayfinder routes, zod schemas). Never a hard-coded URL.
5. A store whose response can land after a sign-out needs the generation guard the other loaders use (OI-85).

Tests: colocated `*.test.ts` (copy `features/history/history.view.test.ts`), with the harness in `src/testing/{world,fakes,fixtures}.ts`. Run `npm test`. Vitest has no DOM, so a view renders to a string (OI-74).

### Console command and scheduled task

Reference: `F/Verification/Console/ExpireClaimsCommand.php`.

1. A `final` command with the signature `sems:<feature>:<verb>`. `handle()` calls the Action with `ActorData::system()`.
2. Register it in the feature provider with `$this->commands([...])`.
3. Schedule it in `routes/console.php` with `->withoutOverlapping()` where a second run must not start.
4. Add it to the commands table of [23](../23-runbook.md) and the schedule of [19](../19-infrastructure-and-deployment.md).

Tests: `tests/Feature/Shared/ScheduleTest.php` pins the cadence. The provider test (`F/<Feature>/Tests/Feature/Providers/<Feature>FeatureProviderTest.php`) checks the registration. Call `artisan(...)->run()` before asserting state.

### New feature or provider

1. Approval first: a new feature or edge changes `tests/Architecture/FeatureMap.php` and needs a decision row.
2. `F/<Feature>/Providers/<Feature>FeatureProvider.php` (`final`), listed in `bootstrap/providers.php`.
3. Bindings in `register()`, policies, routes and commands in `boot()`. A rehearsal purger is tagged `RehearsalPurger::class`.

Tests: `<Feature>FeatureProviderTest.php` ("is listed in the bootstrap providers", "serves its pages from the right panels only"), and `tests/Architecture/FeatureIsolationTest.php` picks the feature up from the map.

### Demo or simulation seeder

1. Seeder in `database/seeders`, helpers in a subfolder (copy `database/seeders/DemoIntramuralsSeeder.php` and `database/seeders/Demo/`). Never called by `DatabaseSeeder`.
2. Guard first (copy `Demo/DemoGuard.php`): `APP_ENV` `local` or `testing`, the reference data exists, and the data it would create does not. Refuse with one line and change nothing.
3. Bind a `ScenarioClock` with `Demo/DemoClockScope.php` and resolve the helpers inside it, so every Action gets the scenario clock. The system clock comes back in `finally`.
4. One `DB::transaction` for the whole run. Act as the real actor of each step through the real Actions. A direct model write only where no Action exists.
5. Release only through `sems:release-due`. Standings only through the Actions.
6. Print generated passwords and PINs once in a table. Store nothing in clear text.
7. Helper commands that no feature owns go in `routes/console.php`, local only and never scheduled.

Tests (copy `tests/Feature/DemoIntramuralsSeederTest.php`): seed `DatabaseSeeder` first, then assert exact counts, the states, the audit rows and every refusal. When the seeder calls Artisan itself, capture its output with a `BufferedOutput` passed to `Kernel::call`, because a nested call replaces `Kernel::output()`.

### Finish every change

1. `php artisan optimize:clear`, Pint, then the narrowest tests, then `composer test`.
2. `composer types:check` and `npm run types:check` when types changed.
3. Update the owning doc, the [docs map](../README.md) if a file was added, and the [drift list](../27-open-items.md#repository-drift) if docs and code now differ.
4. Commit as `type: [SEMS-#] Action item` from PowerShell, staging only the files of that commit (D49).

## Where to ask

| Question | Look in |
|---|---|
| What is decided | [26 Decisions](../26-decisions.md) and [25 ADRs](../25-adrs.md) |
| What is not decided | [27 Open items](../27-open-items.md) |
| Where the docs and the code disagree | The [drift list](../27-open-items.md#repository-drift). The code wins for what exists |
| What a word means | [28 Glossary](../28-glossary.md) |

Sources: [04-architecture.md](../04-architecture.md) (ARC rules), [05-feature-map.md](../05-feature-map.md), [08-api.md](../08-api.md) (API, PT), [15-roles-and-permissions.md](../15-roles-and-permissions.md) (ACL), [17-security.md](../17-security.md), [20-testing.md](../20-testing.md) (TST-11, TST-12, TST-13), D26, D37, D49, D52, D59, D62, D64, D65, ADR-32, ADR-33, ADR-44.

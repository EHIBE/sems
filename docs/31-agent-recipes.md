# 31 Agent recipes

| Field | Value |
|---|---|
| Topic | Step-by-step recipes for adding each kind of entry point, with the real classes to copy and the tests each one needs |
| Answers | Which files to create or touch to add an API endpoint, a Filament action, an Action, an engine, a migration, a channel, an access-matrix row, a PWA screen or a scheduled command. Which tests prove it. Which registration step is easy to miss |
| Owns IDs | none. The rules these recipes follow are owned by [04-architecture.md](04-architecture.md) (ARC), [05-feature-map.md](05-feature-map.md) (FEA), [08-api.md](08-api.md) (API, PT), [15-roles-and-permissions.md](15-roles-and-permissions.md) (ACL) and [20-testing.md](20-testing.md) (TST) |
| Related | [../CLAUDE.md](../CLAUDE.md) (binding constraints), [README.md](README.md) (task-to-files index) |
| Status | Written 2026-11-01 (SEMS-16) from the code. R-11 added in SEMS-17. The reverse contract check and the EX-H and EX-I golden tests added in SEMS-18 (2026-11-02). R-2 rewritten for the `app/Filament` layout and the model traits, R-6 and R-7 renamed, and the project agents added in SEMS-33 (2026-11-09). Every path below was checked to exist on the date it was added |

Paths are shortened: `F/<Feature>` is `app/Features/<Feature>`, `S/` is `app/Shared/`, `P/<Panel>` is `app/Filament/<Panel>` and `C/<Kind>` is `app/Filament/Components/<Kind>`. Each recipe names one reference example. Copy its shape, not its domain logic. Create PHP files with `php artisan make:<type> --no-interaction` and move them into the feature folder. Run `vendor/bin/pint --dirty --format agent` after any PHP change, then the narrowest tests.

## Before any recipe

| Check | Where |
|---|---|
| Which feature owns the table or the rule | [05-feature-map.md](05-feature-map.md) |
| Whether the call crosses a feature edge, and whether that edge is allowed | `tests/Architecture/FeatureMap.php`. A new edge needs approval and a decision row. When a feature must trigger work in a feature it may not import, declare a contract in the calling feature and bind it in the other one, as `F/Editions/Contracts/StandingsRefresh.php` is implemented by `F/Standings` (`RecomputeAfterScoringChange`) |
| Which requirement IDs the change maps to | [02-functional-requirements.md](02-functional-requirements.md) |
| Whether an open item blocks it | [27-open-items.md](27-open-items.md) |
| Which project skill to load | `laravel-best-practices` (PHP), `testing-best-practices` (tests), `inertia-vue-development` (the public page), `wayfinder-development` (frontend calls), `tailwindcss-development` (classes) |
| Which project agent fits (when the user asks for agents) | The tracked agents in `.claude/agents` (SEMS-33): `sems-explorer` (read-only reach finder before a rename), `sems-backend` (Actions, engines, DTOs, policies, API), `sems-filament` (panel code and model traits), `sems-frontend` (Vue, PWAs), `sems-data` (migrations, factories, seeders), `sems-tests` (Pest and Vitest), `sems-security` and `sems-reviewer` (read-only reviews), `sems-docs` (these docs), `sems-gate` (the quality gates). `.gitignore` ignores `/.claude/*` except `/.claude/agents/` |

## R-1 API endpoint under `/api/v1`

Reference: volunteer result submission, `POST volunteer/events/{event}/results`, route name `api.volunteer.results.store`.

| Step | File | What to copy |
|---|---|---|
| 1 | `F/Submissions/Api/routes.php` | The route inside the middleware group: `auth:sanctum`, `CheckAbilities::class.':'.TokenAbilities::VOLUNTEER` (judges use `TokenAbilities::judgeEvent($id)`), `EnsurePasswordChanged`, then `throttle:`+`RateLimiters::API_WRITE` or `API_READ`. Name every route `api.<actor>.<resource>.<verb>`. Constrain ids with `whereNumber` |
| 2 | `F/Submissions/Providers/SubmissionsFeatureProvider.php` | `ApiRouteGroup::register(__DIR__.'/../Api/routes.php')` in `boot()`. `S/Http/ApiRouteGroup.php` adds the `api/v1` prefix and the `api` middleware |
| 3 | `F/Submissions/Api/Requests/SubmitResultRequest.php` | Extends `VolunteerRequest` (`authorize()` checks for an `Actor`, `actor()` returns `ActorData`). `toData()` returns a `readonly` DTO. Shared rules live in one place (`ResultPayload::rules()`) |
| 4 | `F/Submissions/Api/Controllers/SubmitResultController.php` | `final`, invokable, injects the Action into `__invoke`, returns the Resource. No logic |
| 5 | `F/Submissions/Actions/SubmitResultAction.php` | See R-3 |
| 6 | `F/Submissions/Api/Resources/ResultVersionResource.php` | An explicit allow list of fields. Judge resources never carry another judge's data |
| 7 | `F/Submissions/Exceptions/VersionConflictException.php` | Extends `S/Core/Problems/ProblemException` and returns a `ProblemType` case (PT-01 to PT-11 in [08-api.md](08-api.md)). `bootstrap/app.php` renders it as problem+json |
| 8 | `F/Submissions/Api/Middleware/EnforceIdempotency.php` | Add it to every volunteer create. The Action also replays on `client_uuid` |
| 9 | `frontend/packages/api-client/src/routes.ts`, `client.ts`, `schemas/*.ts` | Run `npm run types:check` (it runs `wayfinder:pwa`), import the generated route in `routes.ts`, add a typed call in `client.ts` that parses the answer with a zod schema |
| 10 | `tests/AccessMatrix/AccessMatrix.php` | A `MatrixRow::route(...)` row. See R-7 |

Tests to write (copy `F/Submissions/Tests/Feature/Api/SubmitResultApiTest.php`): the happy path with its status code, 401 for a guest, 403 for a token without the ability, 404 for another actor's id, 409 on a version conflict, 422 on invalid input, 429 from the limiter, the replay with `Idempotency-Replayed: true` (`IdempotencyMiddlewareTest.php`), and the exact resource shape (`ResourceShapesTest.php`). Helpers are in `F/Submissions/Tests/Support/` (`Api.php`, `ApiVolunteer.php`, `Problems.php`).

Easy to miss: the access-matrix row, the Wayfinder regeneration, the `Retry-After` header on 429, and the rule that every response carries `X-Request-Id`.

## R-2 Filament action in a panel

Reference: the tabulator approve on `P/Tabulator/Pages/ReviewPage.php`, method `approveAction()`. For a resource: `P/Organizer/Resources/Teams/` (`TeamResource.php`, `Schemas/TeamForm.php`, `Tables/TeamTable.php`) with `F/Directory/Models/Traits/Forms/TeamFormTrait.php` and `Tables/TeamTableTrait.php`.

| Step | What to do |
|---|---|
| 1 | Put the page in `P/<Panel>/Pages`, the widget in `P/<Panel>/Widgets`, the Livewire component in `P/<Panel>/Livewire`, or the resource in `P/<Panel>/Resources/<Plural>/` with `<Name>Resource.php`, `Pages`, `Schemas/<Name>Form.php`, `Tables/<Name>Table.php` and `RelationManagers`. `app/Providers/Filament/FeaturePanelProvider.php` discovers those four folders. Anything two panels share goes in `C/<Kind>` (for example `C/Concerns`, `C/Notification`, `C/Pages` for a page base class), which is not discovered (ADR-44) |
| 1a | Build the fields and columns on the model: a trait `F/<Feature>/Models/Traits/Forms/<Model>FormTrait.php` with `public static function getForm(): array` (or a named variant such as `getVolunteerForm`), `Tables/<Model>TableTrait.php` with `getTableSchema` and `getFilters`, `Infolists/<Model>InfolistTrait.php` with `getInfolist`, used by the model. `Schemas/<Name>Form.php` and `Tables/<Name>Table.php` are a thin `configure()` that calls them. A trait never writes and never calls an Action (`tests/Architecture/FilamentLayoutTest.php`) |
| 2 | Inject the Action into the action closure: `->action(function (ApproveResultAction $approve) { ... })`. The container resolves it (spike S2, `tests/Spikes/FilamentActionInjectionTest.php`). Never call `app()` |
| 3 | Pass the actor from the panel helper (`C/Concerns/PanelActor::current()`). Never take a role or a user id from Livewire state |
| 4 | Gate visibility with the policy (`C/Concerns/PanelAccess::allows('approve')`). This only hides the button. The Action authorises again (R-3), because Livewire calls are forgeable |
| 5 | Turn a `ProblemException` into a notification and halt (`ReviewPage::guarded()` with `C/Notification/VerificationActionFeedback::halt()`). On success send `Notification::make()->success()` |
| 6 | Lock ids that must not change with `#[Locked]` on Livewire properties |

Tests (copy `P/Tabulator/Tests/Pages/ReviewPageTest.php`, and for a resource `P/Organizer/Tests/Resources/Teams/TeamResourceTest.php`). Put them in `P/<Panel>/Tests`, never inside `Resources`, `Pages`, `Widgets` or `Livewire`, which the panel discovers (`StructureTest`): `Livewire::test(...)->callAction('approve')->assertNotified(...)`, a visibility dataset per state with `assertActionVisible` and `assertActionHidden`, and the domain refusal shown as a notification.

## R-3 Action

Reference: `F/Verification/Actions/ApproveResultAction.php`.

| Rule | How the reference does it |
|---|---|
| Shape | `#[RequiresAbility(VerificationAbilities::APPROVE)] final readonly class`, constructor injection, one public `execute(ActorData $actor, <Input>Data $input)` |
| Authorise first | `$this->authorizer->authorize($actor, 'approve', VerificationAbilities::APPROVE, AuditSubject::ResultVersion, $id)`. The authorizer (`F/<Feature>/Support/<Feature>Authorizer`, or `DirectoryAccess` and `RoundAccess` in `Policies`) uses `Gate::forUser($actor)`, writes `auth.denied` on a refusal and throws |
| One transaction | `$this->database->transaction(...)` on an injected `Illuminate\Database\ConnectionInterface`, with the audit row (`S/Audit/AuditRecorder`) inside it |
| Events after commit | `$this->dispatcher->dispatch(new ResultApproved(...))`. The event is `final readonly` and implements `ShouldDispatchAfterCommit` |
| Time | Inject `S/Support/Clock`. Never `now()` |
| Cross-feature write | Call the other feature's public Action inside the transaction (here `TransitionResultVersionAction` from Submissions) |

Tests (copy `F/Verification/Tests/Feature/Actions/ApproveResultActionTest.php`): the change and its audit row, every other role refused with an `auth.denied` row, and a rollback when the last step fails (`F/<Feature>/Tests/Support/FailingAuditRecorder.php`). Use the feature's `World` builder and `FrozenClock` (`F/<Feature>/Tests/Support/`). Add the new ability to the access matrix (R-7), or `AccessMatrixCoverageTest` fails.

## R-4 Pure engine

Reference: `F/Scoring/Actions/Engines/ComputeEventPoints.php`. Others: `ValidateRanking`, `ComputeStandings`, `TabulateAverage`, `SnapshotBuilder`.

| Rule | Detail |
|---|---|
| Place and shape | `F/<Feature>/Actions/Engines`, `final readonly`, one public `execute(Input): Result`, typed input and output DTOs |
| Purity | No database, facades, Carbon, clock, `config()`, `app()`, time or random functions. `tests/Architecture/HygieneTest.php` and `StructureTest.php` fail the build otherwise |
| Numbers | Integer tenths for points and thousandths for raw scores. Never float |

Tests in `F/<Feature>/Tests/Unit/Engines/`: a golden dataset of the worked examples EX-A to EX-I ([09-scoring-rules.md](09-scoring-rules.md)), edge cases and properties (copy `ComputeEventPointsGoldenTest.php`, `ComputeEventPointsEdgeCasesTest.php`, `ComputeEventPointsPropertiesTest.php`, and `F/Standings/Tests/Unit/Engines/ComputeOverallScoresTest.php` for EX-H and EX-I).

## R-5 Migration, model and factory

Reference: `database/migrations/2026_10_10_000730_create_attachments_table.php`, `F/Submissions/Models/Attachment.php`, `database/factories/AttachmentFactory.php`.

| Step | What to do |
|---|---|
| 1 | Read the table in [07-data-model.md](07-data-model.md) and the live schema first (Boost `database-schema`, or the migration files when the MCP is down) |
| 2 | `php artisan make:migration --no-interaction`. Never edit an applied migration. Every validation rule has a storage constraint, every lookup column an index |
| 3 | A CHECK constraint goes behind `if (DB::getDriverName() === 'mysql')`. SQLite runs the tests, MySQL 8.4 runs production and the CI job `mysql` |
| 4 | The model is `final`, has `#[Fillable([...])]`, `casts()`, and `newFactory()`. It lives in the feature's `Models` folder. No relation to another feature's model |
| 5 | The factory is `final` in `database/factories` with the states tests need |
| 6 | Run `php artisan migrate` locally before committing, because the pre-commit hook rewrites the model docblock from the schema (`ide-helper:models -RW`) |
| 7 | Append-only content (D26) throws `ImmutableRecordException` on update and delete |

Tests: the model's immutability in `F/<Feature>/Tests/Feature/Models`, a portability case in `tests/Spikes/SchemaPortabilityTest.php` for generated columns or circular keys, and `tests/Architecture/RawSqlTest.php` covers raw SQL aliases.

## R-6 Broadcast channel

Reference: `F/Notifications/Broadcasting/TabulatorChannel.php` on `EditionRoleChannel`.

| Step | What to do |
|---|---|
| 1 | A channel class with a `PATTERN` built by `ChannelName`, joined only by the right role for an edition that exists (`EditionRoleChannel::join`) |
| 2 | Register it in `routes/channels.php` with `Broadcast::channel(X::PATTERN, X::class)` |
| 3 | The event implements `ShouldBroadcastNow` and `ShouldDispatchAfterCommit`, returns a `PrivateChannel` and an allow-list payload. Rehearsal data never reaches a public channel |
| 4 | The PWAs subscribe through `frontend/packages/echo` (`subscribeUser`, `subscribeJudge`) |

Tests (copy `F/Notifications/Tests/Feature/BroadcastAuthEndpointsTest.php` and `ChannelAuthorisationTest.php`): the pattern is registered, the right role and edition join, every other role and a PWA token are refused.

## R-7 Access-matrix row

Every new ability and every new authenticated route needs a row in `tests/AccessMatrix/AccessMatrix.php`:

```php
MatrixRow::route('api.volunteer.results.store', ['volunteer'],
    fn (User $actor): bool => self::apiAllows($actor, 'api.volunteer.results.store')),
MatrixRow::ability('verification.approve', ['tabulator'],
    fn (User $actor): bool => Gate::forUser($actor)->allows('approve', Decision::class)),
```

`AccessMatrixCoverageTest.php` fails when an Action carries a `#[RequiresAbility]` or a route carries `auth`, `can:` or an ability middleware without a row (`ProtectedSurface.php` collects them). `AbilityMatrixTest.php` and `RouteMatrixTest.php` run every actor against every row. A row that allows `admin` also allows `super_admin` (`MatrixRow`). Panel entry is tested apart in `F/Accounts/Tests/Feature/PanelAccessTest.php`.

## R-8 PWA screen

Reference: the volunteer History screen.

| Step | File |
|---|---|
| 1 | Route in `frontend/apps/volunteer/src/router.ts` with `lazyView(() => import(...))`. Guards are in `features/auth/guards.ts` |
| 2 | View in `features/<area>/<Name>View.vue`, built from `@sems/ui` components (`frontend/packages/ui`) and the kit tokens. States: loading (`SkeletonRows`), empty (`EmptyState`), error (`ErrorState`), offline and conflict |
| 3 | Pinia store in `features/<area>/use<Name>Store.ts`. Reads go through the repository (`shared/repository.ts`) with the cache fallback. Writes go through the outbox (`@sems/offline-queue`) |
| 4 | API calls only through `@sems/api-client` (Wayfinder routes, zod schemas). Never a hard-coded URL |
| 5 | A store whose response can land after a sign-out needs the generation guard the other loaders use (OI-85) |

Tests: colocated `*.test.ts` (copy `features/history/history.view.test.ts`), with the harness in `src/testing/{world,fakes,fixtures}.ts`. Run `npm test`. Vitest has no DOM, so a view renders to a string (OI-74).

## R-9 Console command and scheduled task

Reference: `F/Verification/Console/ExpireClaimsCommand.php`.

| Step | What to do |
|---|---|
| 1 | `final` command with the signature `sems:<feature>:<verb>`. `handle()` calls the Action with `ActorData::system()` |
| 2 | Register it in the feature provider with `$this->commands([...])` |
| 3 | Schedule it in `routes/console.php` with `->withoutOverlapping()` where a second run must not start |
| 4 | Add it to the commands table of [23-runbook.md](23-runbook.md) and the schedule of [19-infrastructure-and-deployment.md](19-infrastructure-and-deployment.md) |

Tests: `tests/Feature/Shared/ScheduleTest.php` pins the cadence. The provider test (`F/<Feature>/Tests/Feature/Providers/<Feature>FeatureProviderTest.php`) checks the registration. Call `artisan(...)->run()` before asserting state.

## R-10 New feature or provider

| Step | What to do |
|---|---|
| 1 | Approval first: a new feature or edge changes `tests/Architecture/FeatureMap.php` and needs a decision row |
| 2 | `F/<Feature>/Providers/<Feature>FeatureProvider.php` (`final`), listed in `bootstrap/providers.php` |
| 3 | Bindings in `register()`, policies, routes and commands in `boot()`. A rehearsal purger is tagged `RehearsalPurger::class` |

Tests: `<Feature>FeatureProviderTest.php` ("is listed in the bootstrap providers", "serves its pages from the right panels only"), and `tests/Architecture/FeatureIsolationTest.php` picks the feature up from the map.

## R-11 Demo or simulation seeder

| Step | What to do |
|---|---|
| 1 | Seeder in `database/seeders`, helpers in a subfolder (copy `database/seeders/DemoIntramuralsSeeder.php` and `database/seeders/Demo/`). Never called by `DatabaseSeeder` |
| 2 | Guard first (copy `Demo/DemoGuard.php`): `APP_ENV` `local` or `testing`, the reference data exists, and the data it would create does not. Refuse with one line and change nothing |
| 3 | Bind a `ScenarioClock` with `Demo/DemoClockScope.php` and resolve the helpers inside it, so every Action gets the scenario clock. The system clock comes back in `finally` |
| 4 | One `DB::transaction` for the whole run. Act as the real actor of each step through the real Actions. A direct model write only where no Action exists |
| 5 | Release only through `sems:release-due`. Standings only through the Actions |
| 6 | Print generated passwords and PINs once in a table. Store nothing in clear text |
| 7 | Helper commands that no feature owns go in `routes/console.php`, local only and never scheduled |

Tests (copy `tests/Feature/DemoIntramuralsSeederTest.php`): seed `DatabaseSeeder` first, then assert exact counts, the states, the audit rows and every refusal. When the seeder calls Artisan itself, capture its output with a `BufferedOutput` passed to `Kernel::call`, because a nested call replaces `Kernel::output()`.

## Finish every recipe

1. Pint, then the narrowest tests, then ask for `php artisan test --compact`.
2. `composer types:check` and `npm run types:check` when types changed.
3. Update the owning doc, [README.md](README.md) if a file was added, and [../CLAUDE.md](../CLAUDE.md) state, queue and drift.
4. Commit as `type: [SEMS-#] Action item` from PowerShell, staging only the files of that commit (D49).

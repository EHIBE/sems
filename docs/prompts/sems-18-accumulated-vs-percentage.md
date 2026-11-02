# SEMS: FEATURE PROMPT (SEMS-18 Accumulated vs. percentage overall scoring)

Scoring and Event Monitoring System for NDDU Intramurals 2026. JPG builds it. SSG, COA and TVP use it. This prompt adds a configurable overall scoring method: Accumulated points (today's behaviour) or Percentage-based, where each category carries a fixed share of 100 percent. The general template is `docs/prompts/feature-prompt.md`. Run this from the repository root.

## 0. THE FEATURE (read this first, it is the bulk of the task)

What exists today (checked 2026-11-02, re-check before relying on it):
- Overall standings are accumulated points. `ComputeStandings` (`app/Features/Standings/Actions/Engines/ComputeStandings.php`) sums each department's event points (from `ComputeEventPoints` in Scoring) across every counted final ranking and orders by total points, then the edition's tie-break rules (`TieBreakOrdering`, `TieRuleType`). `docs/09-scoring-rules.md` "Overall standings" says the same: "Per department: sum of points from all entries of that department in all counted events".
- Categories are global data in Directory (`categories`: `slug`, `name`, `color_token`, `sort`). `CategorySeeder` seeds Sports, Academic, Socio-Cultural, Hiyas and Partner Clubs. Every event has one `category_id`. `EventPointsLineData` and `StandingEventInput` already carry `categoryId`.
- Per-edition scoring configuration already has a pattern: `tie_break_rules` with `SaveTieBreakRulesAction`, `TieBreakRulesValidator`, `TieBreakRulesPage` (SSG), the `TieBreakRules` and `TieBreakParameterOptions` contracts, and the `category_points` rule with `param_category_id`.
- Edition settings: `editions` table (`name`, `year`, `starts_on`, `ends_on`, `status`, `kind`, `release_delay_minutes`), `SaveEditionAction`, `SaveEditionData`, `EditionResource` with `CreateEdition` and `EditEdition` in the SSG panel, `EditionFormData`.
- Per-category standings (FR-SCR-015) and the snapshot field `categories[]` are Release 2 and not built (`docs/14-public-ranking.md` "Snapshot content").
- No doc, decision, open item or reference file records a past percentage rule. The owner says it has been used in an earlier intramurals. Ask for the rule sheet or the year it was used.

What the owner asked for:
- A setting, chosen by an authorised SSG user when creating or editing the edition (or the place that best fits the architecture, confirm in CLARIFY), to pick the overall scoring method: Accumulated or Percentage-based.
- Accumulated: the department with the highest total points across all categories leads. This must behave exactly as today.
- Percentage-based: each category contributes a configurable percentage of the overall score, and the weights total exactly 100 percent (for example Academic 25, Socio-Cultural 25, Sports 25, Hiyas 25). Raw points of different scales must not distort the result: Sports at 50,000 accumulated points and Academic at 20,000 still weigh 25 percent each.
- The SSG President's message, verbatim, is the authoritative reference: "bale if DAOG sa per category makakuhag set of percentage out of 100%. Example: Acads - 25%, Socio - 25 %, Sports - 25 %, Hiyas - 25 %. So maskin ang sports Kay ang total accumulated points Kay 50k tapos ang sa acads Kay 20k lang. Same lang sila 25%". In English: "if you win a category, you get that category's set percentage out of 100 percent. Even if Sports totals 50k accumulated points and Academic only 20k, both are the same 25 percent".
- Apply it across the whole project: edition configuration, data model, migrations, Actions, engines, standings views (official, projected, released), COA, SSG and TVP standings pages and widgets, the public page, TV mode, `/board/standings.json`, `/api/v1/public/standings`, the public snapshot, the stored standings snapshots, historical and closed editions, the rehearsal and demo editions, docs, guides and the paper fallback. Preserve every existing behaviour for Accumulated editions.
- Fix every bug, inconsistency, misalignment, type gap, validation gap and security issue found on the way, each as its own tested change.

Candidate calculations for Percentage-based (none is decided, the agent must present them with numbers and ask):
- M1 Leader-relative: `contribution = weight x department category points / highest category points in that category`. The category winner gets the full weight, the others get a share by performance. Fits both "if you win a category you get its percentage" and "based on its performance within that category".
- M2 Share of category: `contribution = weight x department category points / sum of all departments' category points`. Every category's weight is split among departments, so all contributions add up to 100.
- M3 Winner takes the category: the category winner (by category points, then a tie rule) gets the full weight, every other department gets 0. The literal reading of the message, it throws away second to fifth place.
- M4 Category rank table: departments are ranked inside each category, and the rank maps to a share of the weight from a table SSG enters.
- Show each method on the same five-department example, including the president's Sports 50k versus Academic 20k case, a category tie, a category with no results yet and a department with zero points. Recommend M1 as the default to confirm, because it satisfies both sentences of the owner's request, and record the choice as a decision only after the owner answers.

## 1. LOAD

- Read FEATURE DETAILS at the bottom first, then section 0.
- Read `CLAUDE.md` fully. Load state, pending queue, constraints, known bugs and drift. Its constraints are binding and win over this prompt where they are stricter.
- Read every doc fully, every line: the numbered files `docs/01` to `docs/31`, `docs/README.md`, every file in `docs/guides/`, `docs/reference/README.md`, `docs/reference/trackbase-information.txt`, `PRODUCT.md`, `DESIGN.md`, `README.md`. Use parallel `Explore` agents split by file range, then read yourself every file you will edit or depend on. Never claim a read an agent did without saying so. Must-read for this feature: `docs/09-scoring-rules.md`, `docs/02-functional-requirements.md` (FR-SCR, FR-SET, FR-EVT), `docs/07-data-model.md` (`editions`, `categories`, `tie_break_rules`, `standing_snapshots`, `published_snapshots`, check constraints, enums), `docs/14-public-ranking.md`, `docs/15-roles-and-permissions.md`, `docs/16-ux-and-ui.md`, `docs/17-security.md`, `docs/20-testing.md`, `docs/22-risks-and-contingencies.md` (Fallback B formula tab), `docs/26-decisions.md` (D12 to D14, D28, D44), `docs/27-open-items.md` (OI-07, OI-16, OI-57, OI-86), `docs/28-glossary.md`, `docs/29-reference-data.md`, `docs/guides/role-ssg.md`, `docs/guides/role-coa.md`, `docs/guides/role-tvp.md`, `docs/guides/result-journey.md`.
- Read the code fully before any edit:
  - Standings: `Actions/Engines/ComputeStandings.php`, `Actions/RecomputeStandingsAction.php`, `Actions/RecordTieDecisionAction.php`, `Actions/PurgeStandingsAction.php`, every DTO in `DTOs`, `Support/{DepartmentTally,TieBreakOrdering,TiedGroups,StandingsInputLoader,StandingsInputHasher,StandingsSnapshotCodec,SnapshotReader,PointsText,StandingsAuthorizer}.php`, `Contracts/StandingsQuery.php`, `Enums/StandingView.php`, `Filament/{Coa,Ssg,Tvp,Support}`, and the feature's tests.
  - Scoring: `Actions/Engines/ComputeEventPoints.php` and its DTOs.
  - Editions: every Action, DTO, contract, enum, exception, `Filament/Ssg`, `Filament/Jpg`, `Filament/Support`, `Support/TieBreakRulesValidator.php`, `Models`, the tests and `Tests/Support` builders.
  - Directory: `Models/Category.php`, `Contracts/CategoryList.php`, `DTOs/CategoryData.php`, `Actions/SaveCategoryAction.php`, `Actions/DeleteCategoryAction.php`, `CategoryResource`.
  - Events: `Models/Event.php`, `Models/Queries/EloquentTieBreakParameterOptions.php`, `Models/Queries/EloquentEventCatalog.php`.
  - PublicRanking: `Actions/Engines/SnapshotBuilder.php`, `Actions/ReleaseDueAction.php`, `Actions/FinalizeClosedEditionAction.php`, `DTOs/SnapshotDocument.php`, `DTOs/SnapshotInput.php`, `Support/SnapshotPublisher.php`, the public controllers.
  - Verification: every caller of `RecomputeStandingsAction`.
  - Frontend: `resources/js/pages/Ranking.vue`, every file in `resources/js/components/public` (`snapshot.ts`, `types.ts`, `Leaderboard.vue`, `AnimatedPoints.vue`, `TrackArt.vue`, `fixtures.ts` and their tests).
  - Seeders and tests: `database/seeders/{CategorySeeder,DemoRehearsalSeeder,DemoIntramuralsSeeder}.php`, `database/seeders/Demo`, `tests/Architecture/FeatureMap.php`, `tests/AccessMatrix/AccessMatrix.php`, `tests/Feature/EndToEndTest.php`, the migrations for `editions`, `categories`, `tie_break_rules`, `standing_snapshots`, `published_snapshots`.
- Docs and code disagree: code wins for what exists, docs win for intent. Report the difference and record it in the drift list of `CLAUDE.md`.
- Read `.ai/rules/index.md` and every matching rule file if `.ai/rules` exists. It does not exist today.
- List all available skills. Read fully every skill relevant to the task before using it.
- Laravel Boost MCP: `search-docs` before any Laravel, Filament, Livewire or Inertia API, `database-schema` before the migration, `database-query` for read-only checks. It has failed to connect before (drift 13). If it fails, say so and fall back to `vendor/` source and the generated skills.
- Work on the checked-out branch. Confirm it with `git branch --show-current` and `git log --oneline main..HEAD`. The branch already holds `feat: [SEMS-18] Save logos`. Check `git status` and leave any change you did not make unstaged and untouched, and report it.
- State the current project state in one sentence, with the date of the `CLAUDE.md` state line and today's date.

## 2. CLARIFY (gate)

Ask numbered questions, each with a recommended default. Skip what the files answer. These must be asked because the files leave them open:

1. Calculation. Which of M1 to M4 (section 0), shown with worked numbers. Recommended: M1 leader-relative, recorded as ASSUMED until SSG and COA confirm, with an OI row.
2. Earlier use. Which intramurals used a percentage rule, and is its rule sheet available. Recommended: the answer to question 1 wins, and the past sheet becomes a reference file if provided.
3. Where it is set. The method applies to the overall standings, so the unit is the edition. "Upon creating the event" most likely means the edition. Recommended: on the SSG edition create and edit form (`EditionResource`), plus a dedicated SSG page next to `TieBreakRulesPage` if the weights list is long. Alternative: a per-event setting, which needs a definition of what it would mean.
4. Which categories carry weight. Categories are global and five are seeded, and the president's example lists four (no Partner Clubs). Recommended: SSG enters a weight for every category that has at least one scored event in the edition, each weight greater than 0, total exactly 100.00. A scored event in a category with no weight blocks saving. Ask whether a weight of 0 (count nothing) is allowed.
5. Precision and rounding. Recommended: weights with two decimals like criteria weights, stored as exact decimals, engines in integer hundredths of a percent or finer, displayed with two decimals, rounding half up recorded as ASSUMED next to OI-57.
6. A category with no counted results yet (mid-event and the released view). Recommended: it contributes 0 to everyone, never renormalised, so public numbers only rise as results arrive. Alternative: renormalise over categories with results.
7. Zero and ties inside a category. Recommended: when the category leader has 0 points every department gets 0 from it (no division by zero). Under M1 tied leaders each get the full weight. Under M3 ask how a category tie is split.
8. Tie-breaks between departments. Recommended: `total_points` compares the overall percentage in Percentage mode and total points in Accumulated mode. `category_points`, medal counts, `event_rank`, `fewer_forfeits` and `manual` stay as they are. Equality is exact on the stored precision.
9. Locks. Published numbers never change silently (D44). Recommended: the method and the weights are editable until the first final ranking of the edition is approved, then locked with a typed exception like `PointsTableLockedException`. A change after that needs a COA-approved path that the owner defines, recorded as an OI row.
10. Who may change it. Recommended: `ssg_officer` (and `jpg_admin` only if it already manages editions). COA, TVP and volunteers read it only. Every change is audited with before and after.
11. Defaults and history. Recommended: every existing and new edition defaults to Accumulated, so nothing changes until SSG opts in. Closed editions and their final snapshots never change. Stored `standing_snapshots` and `published_snapshots` written before the change stay readable.
12. Display. Recommended: in Percentage mode the public page, TV mode and staff pages show the overall score as a percentage with two decimals and label the method. Staff pages (COA, SSG, TVP) also show the per-category breakdown: raw category points, category score and weighted contribution. The public page shows the overall percentage only, because per-category public standings are R2 (FR-SCR-015). The race track scale becomes 0 to 100 percent.
13. Snapshot and API shape. Recommended: add `scoring_method` and the per-department overall score to the public snapshot, keep the existing `points` field with its current meaning so `/api/v1/public/standings` and `/board/standings.json` stay backward compatible, and bump `StandingsSnapshotCodec::SCHEMA_VERSION` to 2 while still reading 1. Any removed or renamed field is a breaking change and needs approval.
14. Feature boundary. The weights reference categories (Directory), and Editions depends only on Settings in `tests/Architecture/FeatureMap.php`. Recommended: follow the `TieBreakParameterOptions` pattern (a contract in Editions, implemented by a feature that already reaches categories), so no new edge is needed. A new edge such as Editions to Directory needs approval and a decision row.
15. Rehearsal and demo. Recommended: a rehearsal edition copies the method and weights of its source if it copies the scoring setup today (check `CreateRehearsalEditionAction`), `DemoIntramuralsSeeder` stays Accumulated unchanged, and a separate test scenario covers Percentage mode. Ask before changing the local demo data.
16. Fallback B. Recommended: update the Google Sheets formula tab description in `docs/22-risks-and-contingencies.md` and the paper kit notes so both methods can be computed by hand.

- Ticket ID missing from FEATURE DETAILS: ask for it. IDs are `SEMS-#`.
- Never invent weights, percentages, point values, formulas, organisation rules or dates. Demonstration values (25, 25, 25, 25) are labelled illustrative.
- Any change that needs approval (a dependency, a destructive command, a new base folder, a new feature edge, a breaking API or snapshot change): list it and ask.
- Give a proposed approach, no code: the chosen formula with a worked example, files to add and edit, the migration, the Actions and engine changes, the panels and frontend changes, the tests, the docs, the skills and agents, the planned commits.
- STOP until answers or "use defaults".

## 3. PROJECT

- Stack: PHP 8.5 target (floor 8.4), Laravel 13.35, Filament 5.10 panels, Livewire 4.4, Inertia 3 with Vue 3.5 and TypeScript 5.9, Wayfinder 0.1, Sanctum 4.3, Reverb 1.12, spatie/laravel-backup 10, Vite 8 with vite-plus 0.3 (`vp`: oxlint, oxfmt, Vitest), Tailwind 4.3, Pest 5.3, Larastan 3.13 on PHPStan 2.3 with strict rules, Pint, Rector 2.7, Husky 9. PWAs use pinia, vue-router, workbox, vite-plugin-pwa, Dexie 4, zod 4, laravel-echo, reka-ui. MySQL 8.4 in production, local MySQL `sems`, SQLite in memory for tests. Queue, cache and sessions on the `database` driver. Exact versions: `CLAUDE.md` Stack and `docs/06-tech-stack.md`.
- Key paths: `app/Features/{Standings,Editions,Scoring,Directory,Events,PublicRanking,Verification}/{Actions,Actions/Engines,Contracts,DTOs,Enums,Exceptions,Filament/<Panel>,Models,Models/Queries,Policies,Providers,Support,Tests/{Unit,Feature,Support}}`, `app/Shared/{Audit,Authorization,Support}`, `database/{migrations,factories,seeders}`, `resources/js/pages/Ranking.vue`, `resources/js/components/public`, `tests/{Architecture,AccessMatrix,Feature}`, `docs/`, `docs/guides/`, `docs/prompts/`.
- Commands: test `composer test` | single `php artisan test --compact --filter=Name` or a file path | analyze `composer types:check` and `npm run types:check` | lint `composer lint:check`, `composer refactor:check` and `npm run check` | format `vendor/bin/pint --dirty --format agent` and `npm run check:fix` | frontend tests `npm test` | all static checks `composer check` | full gate `composer ci:check` (14 to 25 minutes locally) | audit `composer audit` and `npm audit --omit=dev` | build `npm run build` | release `php artisan sems:release-due`.
- Environment: Windows with Herd. Run `php`, `composer`, `artisan` and git commits from PowerShell, because the hooks need `php` and it is not on the Bash PATH. Composer scripts hang when piped, so redirect their output to a file. Herd serves `scoring-and-event-monitoring-system.test`. After `composer reset`, run `php artisan optimize:clear` before `php artisan test`.
- Conventions: `declare(strict_types=1)`, `final` classes, constructor promotion, explicit types, curly braces always. Actions are `<Verb><Noun>Action` with one public `execute`. Pure engines in `Actions/Engines` with no database, clock, randomness, `config()` or facades. Events past tense with `ShouldDispatchAfterCommit`. `readonly` DTOs. Enum cases TitleCase with snake_case values (for example an `OverallScoringMethod` enum with `Accumulated = 'accumulated'` and `Percentage = 'percentage'`, name confirmed against the glossary). Errors are RFC 9457 problem+json at the API and a Filament notification in panels. Times stored UTC, shown Asia/Manila. Points `decimal(6,1)` computed in integer tenths, never float. Percentages as exact decimals computed in integers, never float. Wayfinder for frontend routes. Zero code comments. Doc IDs stable, next free ids from the files (D51, OI-99, A17, CL-165, change-log section N, EX-H at the time of writing, re-check).
- Agents: `Explore` for parallel read-only doc and code reading, `Plan` for the implementation plan, `general-purpose` for multi-step research, `impeccable-finish-reviewer` to review the changed screens against `DESIGN.md`.
- Skills:
  - `laravel-best-practices`: the migration, models, Actions, engine, policies, Filament forms.
  - `testing-best-practices`: before writing any test.
  - `inertia-vue-development`: the public page `Ranking.vue` and its components.
  - `wayfinder-development`: only if a frontend call to a backend route changes.
  - `tailwindcss-development`: any class change on the public page.
  - `impeccable` with `PRODUCT.md` and `DESIGN.md`: how the method, percentages and breakdown appear on every surface.
  - `dataviz`: the standings chart, the breakdown and the race track scale.
  - `run`: launch the app and look at the changed surfaces.
  - `code-review` and `security-review`: review the branch diff before the final report.
  - `simplify`: quality pass on changed code.
  - `deploying-to-cloud`: does not apply (D20).

## 4. IMPLEMENT

### 4.1 Design first

- Restate acceptance criteria as testable checks before code, each mapped to an id. Add new FR rows in `docs/02-functional-requirements.md` (next free FR-SCR and FR-SET ids) and reference FR-SCR-003, FR-SCR-010 to FR-SCR-013, FR-SET-001 and FR-SET-003. At least:
  - An Accumulated edition gives byte-identical standings, ranks and snapshots to today (golden EX-A to EX-G unchanged).
  - A Percentage edition with weights 25, 25, 25, 25 gives Sports and Academic equal influence whatever their raw totals (the president's 50k versus 20k case as a golden test).
  - Weights that do not total exactly 100, a negative or over-100 weight, an unknown category, a duplicate category or a missing weight for a category with scored events are refused on the server.
  - The method and weights lock as agreed in CLARIFY and the refusal is typed and audited.
  - Every view (official, projected, released) and every surface shows the same method and numbers.
  - Recomputing twice gives the same rows and the same `inputs_hash`, and changing the method or a weight changes the hash.
- Place every responsibility in its layer:
  - Entry points translate only: the SSG edition form (`EditionResource`, `CreateEdition`, `EditEdition`, `EditionFormData`) or a dedicated SSG page, the public controllers, the console commands.
  - Validation: a `readonly` DTO (extend `SaveEditionData` or add a weights DTO like `SaveTieBreakRulesData`), a validator like `TieBreakRulesValidator`, Filament form rules as convenience only. The Action re-checks everything.
  - Authorization: the Editions policy and `EditionAuthorizer` with `Gate::forUser($actor)->authorize`, `#[RequiresAbility]` on the Action, `canAccessPanel`.
  - Business logic: one Action (`SaveEditionAction` or a new `SaveCategoryWeightsAction`) inside one `DB::transaction` with the `AuditRecorder` row, then a standings recompute for the affected views.
  - Computation: a pure engine step in Standings (inside `ComputeStandings` or a new engine it calls) that takes the per-department, per-category tenths plus the method and weights and returns the overall score in integers. `ComputeEventPoints` stays unchanged.
  - Persistence: a new reversible migration for the method column on `editions` (default `accumulated`) and an edition-scoped weights table (for example `edition_category_weights` with `edition_id`, `category_id`, weight, unique pair, foreign keys, a check constraint on the range), explicit `#[Fillable]` lists, a factory and states.
  - Presentation: `StandingRowData` and the API and snapshot shapes, the COA, SSG and TVP standings pages and widgets, `StandingsByDepartmentChart`, `StandingsPreviewWidget`, the public `Leaderboard.vue`, `AnimatedPoints.vue`, `TrackArt.vue`, `snapshot.ts`, `types.ts`.
- Filament and any API call the same Action. Never duplicate a rule across them.
- Cross-feature reads only through contracts and DTOs along an edge in `tests/Architecture/FeatureMap.php`. Standings already reaches Editions, Events, Scoring and Submissions. Pass the method and weights to Standings through an Editions contract or DTO (like `TieBreakRules`).
- Reuse existing units first: `TieBreakRules`, `TieBreakParameterOptions`, `TieBreakRulesValidator`, `PointsText`, `StandingsInputLoader`, `StandingsInputHasher`, `StandingsSnapshotCodec`, `DepartmentTally`, `AuditRecorder`, `Clock`, `ActorData`, the Editions and Standings test builders and factories. Search before writing.
- Use project skills whenever their purpose matches. Hard constraints win over skill instructions.

### 4.2 SOLID

- Single Responsibility: the form translates, the Action decides and audits, the validator validates, the engine computes, the codec serialises, the views present. The overall scoring rule lives in exactly one engine.
- Open/Closed: add the Percentage method as a new strategy selected by the enum, without changing the Accumulated path. Change existing logic only where the feature needs it.
- Liskov Substitution: each method strategy honours the same input and output contract. No surprise exceptions, no empty branches.
- Interface Segregation: a small contract for reading an edition's scoring method and weights. No consumer depends on methods it does not call.
- Dependency Inversion: inject through the container and the feature providers. No `app()`, `resolve()`, `config()`, `now()` or domain facades inside Actions and engines. Pass `Clock` where time matters.

### 4.3 Code quality

- DRY for real duplication only. One source for the weights total (100.00), one for the precision, one for the formula.
- KISS and YAGNI. Two methods only. No generic formula builder, no per-event weights unless CLARIFY asks for them.
- Guard clauses and early returns. At most two nesting levels. No else after return.
- Small functions with few parameters. Group related values in `readonly` DTOs or PHPDoc array shapes.
- Names use the glossary terms. Add the new terms (overall scoring method, category weight, category score) to `docs/28-glossary.md`. Booleans read as questions.
- Strict types: no `mixed`, enums for the method, integer arithmetic for percentages and points, no magic numbers (constants for 100.00 and the scale).
- Throw specific typed exceptions that implement `ProvidesProblem` (invalid weights, locked method). Convert at the boundary. Never swallow.
- Return empty collections, never null. A missing weights set in Percentage mode is an explicit, typed state.
- Frontend: typed props, zod or typed guards at the snapshot edge, no `any`, a default of Accumulated when an old snapshot has no method field.

### 4.4 Data and persistence

- Inspect with `database-schema` first. New reversible migration through `php artisan make:migration`. Never edit an applied one. Portable to MySQL 8.4 and SQLite, driver guard for any check constraint, as the existing migrations do.
- Back every rule with a constraint: method not null with default `accumulated`, weights unique per edition and category, foreign keys to `editions` and `categories`, a range check. The total of exactly 100 is enforced in the Action and the validator.
- Index the edition lookup. No per-category or per-department queries in loops. Load weights once per recompute.
- One `DB::transaction` for each save with its audit row. A change of method or weights recomputes standings inside the same transaction, writing a new `standing_snapshots` row only when `inputs_hash` changes. Events dispatch after commit.
- Standings are recomputed, never edited. Snapshots, tie decisions and audit rows stay append-only. Old `standing_snapshots` and `published_snapshots` stay readable.
- The public snapshot is still built only by `sems:release-due` and written atomically. A method or weight change reaches the public page only at the next release run.
- Scope every query by edition. Rehearsal editions never reach the public snapshot.
- Deleting a category that carries a weight is refused (extend `DeleteCategoryAction` and `RecordInUseException`).
- After a model change, migrate the local database before committing, because the pre-commit hook rewrites model docblocks from the local schema.

### 4.5 Interfaces and integration

- Keep `/api/v1/public/standings`, `/board/standings.json` and the Inertia props backward compatible. Add fields, never repurpose `points`. A breaking change needs approval.
- Wire every point: the migration, the model and factory, the Editions provider binding, the contract implementation, `StandingsInputLoader` and `StandingsInputHasher`, `RecomputeStandingsAction`, `StandingsSnapshotCodec` (version 2, reads 1), `SnapshotBuilder` and `SnapshotDocument`, `FinalizeClosedEditionAction`, the COA, SSG and TVP standings pages and widgets, the SSG edition form and navigation, the public page and TV mode, the access-matrix dataset, the audit action names, the rehearsal copy if agreed.
- No new `env()` and no new config key unless needed. Any new key goes in `config/sems.php` and `.env.example` with a placeholder.
- Cache only with a defined invalidation rule. The ETag changes with the body.

### 4.6 Completion

- Build the feature completely, end to end. No stubs, TODOs or placeholders.
- Edit files in place. No duplicate or parallel files. New files only inside the established structure.
- Fix every bug, inconsistency, misalignment, type gap and security issue found on the way, each with a failing-first test and its own commit. Record what needs an owner decision as an OI row and never decide it.
- Agents: read-only explorers in parallel, one writer per file, verify every agent result against source.

## 5. SECURITY GUARDRAILS (mapped to OWASP Top 10:2025)

Controls and abuse cases AB1 to AB11 live in `docs/17-security.md`. Read it before changing a protected surface.

### A01 Broken Access Control

- Deny by default. Only the role agreed in CLARIFY saves the method and weights: policy at the Filament page or action, `Gate::forUser($actor)->authorize` inside the Action through `EditionAuthorizer`, `#[RequiresAbility]`, `canAccessPanel`.
- COA, TVP, volunteers, judges and the public never change it. Hidden fields are never a control. Livewire actions and public properties are forgeable, so lock the edition id and re-check it in the Action.
- Check the edition is the actor's current or selected edition and that each category id exists. Never trust a client id.
- Extend `tests/AccessMatrix/AccessMatrix.php` for every new ability, page and action.
- No outbound requests.

### A02 Security Misconfiguration

- Secure defaults: a missing or unknown method value fails closed to a refusal, never to a silent guess. Existing editions default to Accumulated through the migration.
- Change no header, CORS rule, CSP or session setting. Error detail stays minimal in problem+json and Filament notifications.

### A03 Software Supply Chain Failures

- No new dependency. Run `composer audit` and `npm audit --omit=dev` and report any advisory in a package the feature touches (drift 36 lists the known ones).

### A04 Cryptographic Failures

- No secrets in this feature. No custom crypto. Keep `inputs_hash` on SHA-256 through the existing hasher.

### A05 Injection

- Eloquent and bindings only. No user input in column names or `orderBy`.
- Category names and the method label render through Blade `{{ }}` and Vue interpolation only. Never `{!! !!}`, `v-html` or Filament `->html()`.
- Explicit `#[Fillable]` lists. Method and weights are never filled from raw request data outside the validated DTO.
- Validate on the server: the method from the enum allow list, each weight a decimal in range with at most two decimals, the total exactly 100.00, category ids that exist, no duplicates.

### A06 Insecure Design

- Abuse cases to test: a forged Livewire call that changes another edition's weights, weights totalling 99.99 or 100.01, negative or over-100 weights, a category id from nowhere, a method change after the lock, a change that would alter already published numbers without a release, a rehearsal edition's method leaking to the public snapshot, a division by zero when a category has no points, a float rounding drift.
- Enforce the lock and every limit in the Action, never only in the form.

### A07 Authentication Failures

- Use the existing Filament session auth. Panels keep `PreventRequestForgery` and `AuthenticateSession`. The public page `/` stays session-less and gains no state-changing route.

### A08 Software or Data Integrity Failures

- Published numbers never change silently (D44). Every method or weight change writes an audit row with before and after, and reaches the public page only through the release run with its version and ETag.
- The snapshot codec reads both schema versions and rejects anything else with `CorruptSnapshotException`. Never `unserialize`.

### A09 Security Logging and Alerting Failures

- Audit every save, every refused lock attempt and every denied attempt (`auth.denied`) with actor, subject `edition`, before, after and reason. Never log secrets or needless personal data.

### A10 Mishandling of Exceptional Conditions

- Fail closed. Missing weights in Percentage mode stop the recompute with a typed exception and leave the last good standings in place. A partial save rolls back. No swallowed exceptions.

### Always

- No personal data, judge identities, volunteer names or photos on the public page. Only the needed fields in snapshots and `HandleInertiaRequests`.
- Stack traps to avoid: float maths for percentages, comparing rounded displays to break ties, a Filament form that saves without the Action, forged Livewire properties, recomputing outside the transaction, writing standings or snapshots by hand, editing an applied migration, reusing `points` for a percentage, losing old snapshots on a codec change, a rehearsal leak, an unscoped edition query.

## 6. VERIFY

- Unit tests for the engine: golden examples for both methods (add EX-H and later ids to `docs/09-scoring-rules.md`), the president's 50k versus 20k case, ties inside a category, a category with no results, all-zero categories, uneven weights such as 40, 30, 20, 10, input order invariance, exact integer results with no float.
- Feature tests: the Action saves, validates, locks and audits, the recompute changes `inputs_hash`, each standings view, the codec reads version 1 and 2, the public snapshot carries the method and stays backward compatible, closed editions stay unchanged, the rehearsal copy if agreed, the category delete refusal, the Filament form and page (Livewire tests including a forged call), the access-matrix rows, the architecture tests.
- Frontend tests (Vitest): `snapshot.ts` parsing with and without the method field, the leaderboard showing percentages and labels, the track scale.
- Regression: EX-A to EX-G, `DemoIntramuralsSeederTest`, `DemoRehearsalSeederTest`, `EndToEndTest` and `JudgedPathTest` pass unchanged.
- Pest rules: typed `Pest\Laravel` functions, `->run()` on `artisan()` before asserting, datasets hold plain values only, a fixed `Clock`, deterministic data.
- Run the narrowest tests first, then `composer test`, `npm test`, PHPStan at level `max` (no baseline, no inline ignore), Pint, Rector dry run, `vp check`, `vue-tsc`, `npm run build`, then `composer ci:check` as one command or ask the user to run it. Zero new failures or violations.
- Look at the changed surfaces with the `run` skill or a browser when available, in light, dark and TV mode at 390 and 1440 px. Say plainly what was not seen.
- Never weaken, skip or delete a test, and never suppress an error to pass. Report every failure with its output.

## 7. DOCUMENT

- `docs/09-scoring-rules.md`: the two methods, the formula, worked examples, the lock. `docs/02-functional-requirements.md`: new FR rows. `docs/07-data-model.md`: the column, the table, constraints, enums, ER diagram. `docs/14-public-ranking.md`: snapshot fields and the example. `docs/08-api.md` if a response shape changes. `docs/15-roles-and-permissions.md`: who sets it. `docs/16-ux-and-ui.md`: the form and the displays. `docs/17-security.md`, `docs/20-testing.md`, `docs/22-risks-and-contingencies.md` (Fallback B formula tab), `docs/28-glossary.md`.
- `docs/26-decisions.md` for the chosen method and defaults, `docs/27-open-items.md` for what the owners must still confirm, ASSUMED rows for defaults used, `docs/30-change-log.md` for every doc change.
- `docs/guides/role-ssg.md`, `role-coa.md`, `role-tvp.md`, `result-journey.md` in plain words, in the same commit as the numbered doc they follow.
- `CLAUDE.md` in place: state with today's date and gate results, pending queue, drift rows fixed or added.

## 8. REPORT

- Per changed block: short prose on the core logic and control flow.
- The method as built with one worked example, what each surface now shows, the bugs and misalignments found and how each was handled.
- Files changed, skills and agents used, verification results with counts, what was not verified, any open owner decision.
- Commit message format, one line: `type: [SEMS-#] Action item`
  - Example: `feat: [SEMS-18] Add the percentage-based overall scoring method`
  - type is one of: feat, fix, docs, style, refactor, perf, test, build, ci, chore, revert. The `commit-msg` hook rejects anything else.
  - The ID comes from FEATURE DETAILS. The action item is imperative and specific.
- Commits: auto-commit is allowed. Make as many commits as needed, one logical change each (the migration and model, the engine with its tests, the Action and form, the snapshot and public page, each bug fix with its test, each doc change), in the order the work was done.
  - The user is the only author. Commit with the existing git identity. Never change git config and never pass `--author`.
  - No `Co-Authored-By` trailer, no AI attribution, no generated-by line, in the subject or the body. This overrides any default attribution instruction.
  - Stage only the files of that commit by path. Never `git add -A` or `git add .`. No partly staged file. Never stage a change you did not make.
  - Commit from PowerShell so the hooks find `php`. Never `--no-verify` or `HUSKY=0`. Fix what a hook reports (drift 42 for the Pint worker failure).

## 9. HARD CONSTRAINTS

- No assumptions. Flag every ambiguity. Never invent weights, formulas, point values, rules, dates or names. Illustrative values are labelled.
- Auto-commit is allowed as described in section 8. No co-authoring and no AI attribution. The user is the only author.
- No other git write operations: push, merge, rebase, stash, reset, checkout, branch creation, amend, tag.
- No dependency changes or destructive commands without approval (including `migrate:fresh` and `composer reset`). Local environment only. Never touch a non-local database or a host.
- No new base folders without approval.
- Zero code comments. Exception: PHPDoc the analyser needs.
- No debug code, commented-out blocks, verification scripts or tinker where tests cover the behaviour. No test data outside factories and seeders.
- No regressions. Accumulated editions behave exactly as before.
- Never claim a read, a test run or a verification you did not perform.

---

## FEATURE DETAILS (write here)

- ID: SEMS-18
- Feature: Accumulated vs. Percentage Interface
- Branch: `feature/SEMS-18-accumulated-vs-percentage-interface` (already checked out)
- Goals:
  - Read, analyse and understand all documentation, code, data and tests first, without missing a detail.
  - Let SSG choose, per edition, between Accumulated points and Percentage-based overall scoring, with category weights that total exactly 100 percent.
  - Implement the President's rule (section 0) after CLARIFY confirms the formula, across every surface, view, snapshot and doc.
  - Keep every Accumulated behaviour and every historical record unchanged.
  - Fix every bug, inconsistency, misalignment and security gap found, each tested.
  - Make every gate pass.
